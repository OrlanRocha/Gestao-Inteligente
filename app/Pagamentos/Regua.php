<?php
declare(strict_types=1);

namespace App\Pagamentos;

use App\Models\IntegracaoModel;
use App\Services\{EmailService,EvolutionApiService};
use DomainException;
use PDO;

final class Regua
{
    public function __construct(private PDO $db, private ?\Closure $transporte=null) {}

    private function sql(string $sql, array $args=[]): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public function configurar(array $dados): void
    {
        foreach (['tolerancia','antecedencia'] as $nome) {
            if (filter_var($dados[$nome] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>30]])===false) {
                throw new DomainException('Informe de 0 a 30 dias.');
            }
        }
        $this->sql('UPDATE gateway_regua SET email=?,whatsapp=?,suspender=?,tolerancia=?,antecedencia=? WHERE id=1',
            [(int)!empty($dados['email']),(int)!empty($dados['whatsapp']),(int)!empty($dados['suspender']),
             $dados['tolerancia'],$dados['antecedencia']]);
    }

    public function painel(): array
    {
        $regua=$this->sql('SELECT * FROM gateway_regua WHERE id=1')->fetch();
        $metricas=$this->sql("SELECT COUNT(*) contratos,COALESCE(SUM(r.valor),0) mrr
            FROM gateway_recorrencias r JOIN lojistas l ON l.id=r.lojista_id
            WHERE r.estado='authorized' AND r.ambiente='producao' AND l.status='ativo'")->fetch();
        $risco=$this->sql("SELECT COUNT(*) faturas,COALESCE(SUM(r.valor),0) risco
            FROM gateway_atrasos a JOIN gateway_recorrencias r ON r.chave=a.recorrencia
            WHERE r.ambiente='producao' AND a.recuperado IS NULL")->fetch();
        $historico=$this->sql('SELECT * FROM gateway_lembretes ORDER BY atualizado DESC LIMIT 25')->fetchAll();
        return compact('regua','metricas','risco','historico');
    }

    // Preserva o maior período já concedido à loja ou à assinatura local.
    private const string LOJAS = "SELECT l.id,l.email,l.telefone,l.status,l.suspenso_regua,a.id assinatura,
        GREATEST(COALESCE(l.vencimento,a.fim_vigencia),COALESCE(a.fim_vigencia,l.vencimento)) vence
        FROM lojistas l JOIN planos p ON p.id=l.plano_id
        LEFT JOIN empresa e ON e.lojista_id=l.id LEFT JOIN assinaturas a ON a.id=e.assinatura_id
        WHERE (l.status='ativo' OR (l.status='suspenso' AND l.suspenso_regua=1))
        AND (a.id IS NULL OR a.status='ativa' OR (a.status='suspensa' AND a.suspensa_regua=1))
        AND COALESCE(a.valor_mensal,p.valor_mensal)>0";

    private function etapa(int $dias,array $cfg): ?string
    {
        return match(true) {
            $dias<-(int)$cfg['antecedencia']=>null,
            $dias<0=>'antes',
            $dias===0=>'hoje',
            $dias<=(int)$cfg['tolerancia']=>'atraso',
            default=>'limite',
        };
    }

    public function processar(): int
    {
        $cfg=$this->sql('SELECT * FROM gateway_regua WHERE id=1')->fetch();
        if (!$cfg['email'] && !$cfg['whatsapp'] && !$cfg['suspender']) return 0;
        $hoje=$this->sql('SELECT CURDATE()')->fetchColumn();
        $canais=(new IntegracaoModel($this->db))->getByEscopo('plataforma');
        $lojas=$this->sql(self::LOJAS.' HAVING vence IS NOT NULL AND DATEDIFF(?,vence)>=?',
            [$hoje,-(int)$cfg['antecedencia']])->fetchAll();
        foreach ($lojas as $l) {
            $dias=(int)(new \DateTimeImmutable($l['vence']))->diff(new \DateTimeImmutable($hoje))->format('%r%a');
            $etapa=$this->etapa($dias,$cfg);
            if ($etapa==='limite' && $cfg['suspender'] && $l['status']==='ativo') {
                $this->sql("UPDATE lojistas l LEFT JOIN empresa e ON e.lojista_id=l.id
                    LEFT JOIN assinaturas a ON a.id=e.assinatura_id
                    SET l.status='suspenso',l.suspenso_regua=1,a.status='suspensa',a.suspensa_regua=1
                    WHERE l.id=? AND l.status='ativo' AND (a.id IS NULL OR a.status='ativa')
                    AND (l.vencimento IS NULL OR l.vencimento<=?) AND (a.fim_vigencia IS NULL OR a.fim_vigencia<=?)
                    AND (l.vencimento=? OR a.fim_vigencia=?)",[$l['id'],$l['vence'],$l['vence'],$l['vence'],$l['vence']]);
            }
            foreach (['email','whatsapp'] as $canal) {
                if (!$cfg[$canal]) continue;
                $this->sql('INSERT IGNORE INTO gateway_lembretes(loja,vencimento,etapa,canal) VALUES (?,?,?,?)',
                    [$l['id'],$l['vence'],$etapa,$canal]);
            }
        }
        $this->sql("UPDATE gateway_lembretes SET estado='conferir' WHERE estado='enviando'
            AND atualizado<NOW()-INTERVAL 30 MINUTE");
        $fila=$this->sql("SELECT * FROM gateway_lembretes WHERE estado='pendente' AND proxima<=?
            ORDER BY proxima,atualizado LIMIT 20",[time()])->fetchAll();
        $falhas=0;
        foreach ($fila as $r) {
            $canal=$r['canal'];
            $args=[$r['loja'],$r['vencimento'],$r['etapa'],$canal];
            $onde=' WHERE loja=? AND vencimento=? AND etapa=? AND canal=?';
            if (!$this->sql("UPDATE gateway_lembretes SET estado='enviando',tentativas=tentativas+1".$onde.
                " AND estado='pendente' AND proxima<=?",[...$args,time()])->rowCount()) continue;
            $l=$this->sql(self::LOJAS.' AND l.id=?',[$r['loja']])->fetch();
            $dias=(int)(new \DateTimeImmutable($r['vencimento']))->diff(new \DateTimeImmutable($hoje))->format('%r%a');
            $estado='cancelado';
            if ($l && $l['vence']===$r['vencimento'] && $cfg[$canal] && $r['etapa']===$this->etapa($dias,$cfg)) {
                $destino=$l[$canal==='email'?'email':'telefone'];
                $data=date('d/m/Y',strtotime($l['vence']));
                $prazo=$dias<0 ? "vence em $data" : ($dias===0 ? 'vence hoje' : "venceu em $data");
                $texto="GEIN · Seu plano $prazo. Consulte Meu Plano para verificar a renovação. Se já pagou, desconsidere.";
                $base=rtrim((string)\App\Core\Empresas::url('GEIN_PUBLIC_URL'),'/');
                if (preg_match('~^https://[a-z0-9.-]+(:[0-9]+)?$~iD',$base)) $texto.=" $base/meu-plano";
                try {
                    $ok=$this->transporte ? ($this->transporte)($canal,$destino,$texto)
                        : (!empty($canais[$canal.'_ativo']) && ($canal==='email'
                            ? (new EmailService())->enviar($canais,$destino,'Renovação do plano GEIN',$texto)
                            : (new EvolutionApiService())->enviarTexto($canais,$destino,$texto))['ok']);
                } catch (\Throwable) {
                    $ok=false;
                }
                $estado=$ok ? 'enviado' : ($r['tentativas']>=2 ? 'falhou' : 'pendente');
                if (!$ok) $falhas++;
            }
            $this->sql('UPDATE gateway_lembretes SET estado=?,proxima=?'.$onde,[$estado,time()+900,...$args]);
        }
        return $falhas;
    }
}
