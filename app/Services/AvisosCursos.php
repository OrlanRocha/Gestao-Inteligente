<?php
declare(strict_types=1);
namespace App\Services;

use App\Models\{IntegracaoModel,PerfilModel,PessoalModel,RecursosModel,RedeModel};
use DomainException;
use PDO;

final class AvisosCursos
{
    public function __construct(private PDO $db) {}

    private function sql(string $sql,array $params=[]): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($params);
        return $q;
    }

    public function equipe(): array
    {
        $rows=$this->sql("SELECT u.id,u.nome,u.email,u.perfil,p.permissoes,r.modulos
            FROM uo_usuarios u JOIN perfis_permissoes p ON p.codigo=u.perfil
            LEFT JOIN rede_efetivos r ON r.usuario=u.id AND r.unidade=gein_unidade()
            WHERE u.ativo=1 ORDER BY u.nome")->fetchAll(PDO::FETCH_ASSOC);
        $lista=[];
        foreach ($rows as $r) {
            $perfil=PerfilModel::normalizarMatriz($r['permissoes']);
            $modulos=json_decode($r['modulos'] ?? 'null',true);
            $r['gestor']=$r['perfil']==='dono' || (!empty($perfil['pessoal']['ver']) && !empty($perfil['dp_cursos']['ver'])
                && ($modulos===null || !array_diff(['pessoal','dp_cursos'],$modulos)));
            unset($r['permissoes'],$r['modulos']);
            $lista[$r['id']]=$r;
        }
        return $lista;
    }

    public function config(): array
    {
        $json=$this->sql('SELECT dados FROM cursos_avisos WHERE unidade_id=gein_unidade()')->fetchColumn();
        return $json ? json_decode($json,true,flags:JSON_THROW_ON_ERROR) :
            ['prazos'=>[30,15,7,1,0],'repetir'=>7,'canais'=>[],'gestores'=>[],'telefones'=>[]];
    }

    public function salvar(array $d,int $autor): void
    {
        $prazos=[];
        foreach (explode(',',(string)($d['prazos'] ?? '')) as $n) {
            $n=trim($n);
            if (!preg_match('/^(0|[1-9]\d{0,2})$/D',$n) || (int)$n>365) throw new DomainException('Informe dias de 0 a 365 separados por vírgulas.');
            $prazos[]=(int)$n;
        }
        $prazos=array_unique($prazos);
        rsort($prazos);
        if (count($prazos)>12) throw new DomainException('Use até 12 prazos diferentes.');
        $repetir=filter_var($d['repetir'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>365]]);
        if ($repetir===false) throw new DomainException('Confira o intervalo após o vencimento.');
        $equipe=$this->equipe();
        $gestores=$telefones=$canais=[];
        foreach (['pessoa','gestor'] as $grupo) {
            foreach (['email','whatsapp'] as $canal) {
                if (!empty($d['canais'][$grupo][$canal])) $canais[$grupo][]=$canal;
            }
        }
        foreach ($d['gestores'] ?? [] as $id) {
            if (empty($equipe[$id]['gestor'])) throw new DomainException('Escolha gestores com acesso aos cursos nesta filial.');
            $gestores[]=(int)$id;
        }
        if (!empty($canais['gestor']) && !$gestores) throw new DomainException('Escolha pelo menos um gestor para receber os avisos.');
        foreach ($d['telefones'] ?? [] as $id=>$fone) {
            if (trim($fone)==='') continue;
            if (!isset($equipe[$id]) || !preg_match('/^[0-9 +().-]+$/D',$fone)) throw new DomainException('Confira a pessoa e o telefone.');
            $numero=(new EvolutionApiService())->normalizarTelefone($fone);
            if (!preg_match('/^55[1-9]\d{9,10}$/D',$numero)) throw new DomainException('Use um telefone brasileiro com DDD.');
            $telefones[$id]=$numero;
        }
        $cfg=compact('prazos','repetir','canais','gestores','telefones');
        $this->sql('INSERT INTO cursos_avisos(unidade_id,dados,autor) VALUES(gein_unidade(),?,?)
            ON DUPLICATE KEY UPDATE dados=VALUES(dados),autor=VALUES(autor)',[json_encode($cfg,JSON_THROW_ON_ERROR),$autor]);
    }

    public function historico(): array
    {
        return $this->sql('SELECT d.atualizado,d.canal,d.estado,d.tentativas,u.nome,e.descricao FROM cursos_disparos d
            JOIN pessoal_eventos e ON e.id=d.curso AND e.unidade_id=d.unidade_id
            JOIN uo_usuarios u ON u.id=d.usuario WHERE d.unidade_id=gein_unidade()
            ORDER BY d.atualizado DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
    }

    // Usa somente o prazo mais recente, mesmo ao voltar de uma interrupção.
    public static function etapa(int $dias,array $cfg): ?int
    {
        if ($dias<0) {
            $intervalo=$cfg['repetir'];
            return $intervalo && -$dias>=$intervalo ? -intdiv(-$dias,$intervalo)*$intervalo : null;
        }
        $etapa=null;
        foreach ($cfg['prazos'] as $prazo) if ($dias<=$prazo) $etapa=$prazo;
        return $etapa;
    }

    private function reservar(array $chave): bool
    {
        $q=$this->sql("INSERT IGNORE INTO cursos_disparos(unidade_id,curso,usuario,canal,etapa,estado)
            VALUES(gein_unidade(),?,?,?,?,'processando')",$chave);
        if ($q->rowCount()) return true;
        return (bool)$this->sql("UPDATE cursos_disparos SET tentativas=IF(estado IN ('sem contato','canal inativo'),1,tentativas+1),estado='processando',atualizado=NOW()
            WHERE unidade_id=gein_unidade() AND curso=? AND usuario=? AND canal=? AND etapa=?
            AND ((estado='falha' AND tentativas<3 AND atualizado<=NOW()-INTERVAL 1 HOUR)
                OR (estado IN ('sem contato','canal inativo') AND atualizado<=NOW()-INTERVAL 1 HOUR))",$chave)->rowCount();
    }

    public function executar(bool $simular=true,?callable $transporte=null): array
    {
        $total=['previstos'=>0,'enviados'=>0,'falhas'=>0,'pendentes'=>0];
        $rede=new RedeModel($this->db);
        $plano=(new RecursosModel($this->db))->plano();
        foreach (['pessoal','dp_cursos','avisos_cursos','integracoes'] as $modulo) {
            if (!RecursosModel::permite($plano,$modulo)) return $total;
        }
        if (!$this->sql("SELECT 1 FROM lojistas WHERE id=? AND status IN ('ativo','trial')",[$rede->loja()])->fetchColumn()) return $total;
        $cfg=$this->config();
        if (!$cfg['canais']) return $total;
        $uo=(int)$this->sql('SELECT gein_unidade()')->fetchColumn();
        $filial=$rede->unidades()[$uo] ?? null;
        if ($filial===null) return $total;
        $api=(new IntegracaoModel($this->db))->getEfetiva();
        $equipe=$this->equipe();
        $hoje=new \DateTimeImmutable('today');
        $eventos=(new PessoalModel($this->db))->alertasCursos(max($cfg['prazos']));
        foreach ($eventos as $e) {
            $fim=new \DateTimeImmutable($e['fim']);
            $dias=(int)$hoje->diff($fim)->format('%r%a');
            $etapa=self::etapa($dias,$cfg);
            if ($etapa===null || !isset($equipe[$e['pessoa']])) continue;
            $destinos=[];
            foreach ($cfg['gestores'] as $id) {
                if (!empty($equipe[$id]['gestor'])) foreach ($cfg['canais']['gestor'] ?? [] as $canal) $destinos[$id][$canal]=true;
            }
            foreach ($cfg['canais']['pessoa'] ?? [] as $canal) $destinos[$e['pessoa']][$canal]=true;
            $quando=$dias<0?'venceu em':($dias===0?'vence hoje,':'vence em');
            foreach ($destinos as $id=>$canais) {
                $proprio=(int)$id===(int)$e['pessoa'];
                $quem=$proprio?'Seu certificado':"O certificado de {$e['nome']}";
                $acao=$proprio?'Providencie a renovação com o departamento pessoal.':'Acompanhe a renovação em Departamento pessoal, na aba Cursos e certificados.';
                $texto="GEIN · $filial\n$quem do curso {$e['descricao']} $quando ".$fim->format('d/m/Y').".\n$acao";
                foreach (array_keys($canais) as $canal) {
                    $chave=[$e['id'],$id,$canal,$etapa];
                    $destino=$canal==='email'?filter_var($equipe[$id]['email'],FILTER_VALIDATE_EMAIL):($cfg['telefones'][$id] ?? '');
                    $pronto=$destino && ($transporte || !empty($api[$canal.'_ativo']));
                    if ($simular) {
                        if (!$this->sql('SELECT 1 FROM cursos_disparos WHERE unidade_id=gein_unidade() AND curso=? AND usuario=? AND canal=? AND etapa=? AND estado IN ("enviado","processando")',$chave)->fetchColumn())
                            $total[$pronto?'previstos':'pendentes']++;
                        continue;
                    }
                    if (!$this->reservar($chave)) continue;
                    $estado='sem contato';
                    if ($pronto) {
                        try {
                            $ok=$transporte ? $transporte($canal,$destino,$texto) : ($canal==='email'
                                ? (new EmailService())->enviar($api,$destino,'Renovação de certificado',$texto)
                                : (new EvolutionApiService())->enviarTexto($api,$destino,$texto))['ok'];
                            $estado=$ok?'enviado':'falha';
                        } catch (\Throwable) { $estado='falha'; }
                    } elseif ($destino) $estado='canal inativo';
                    $this->sql('UPDATE cursos_disparos SET estado=?,atualizado=NOW() WHERE unidade_id=gein_unidade() AND curso=? AND usuario=? AND canal=? AND etapa=?',[$estado,...$chave]);
                    $total[$estado==='enviado'?'enviados':($estado==='falha'?'falhas':'pendentes')]++;
                }
            }
        }
        return $total;
    }
}
