<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Empresas;
use DomainException;
use PDO;

final class PainelSaas
{
    public function __construct(private PDO $db, private int $autor) {}

    private function sql(string $sql, array $args=[]): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    private function log(string $id,string $acao): void
    {
        $this->sql('INSERT INTO painel_eventos(empresa,autor,evento) VALUES(?,?,?)',[$id,$this->autor,$acao]);
    }

    public static function dominio(string $url): string
    {
        $url=strtolower(rtrim(trim($url),'/'));
        $local=preg_match('~^http://[a-z0-9-]+\.localhost(:[0-9]{1,5})?$~D',$url);
        if ($local && !str_starts_with(Empresas::urls()['principal'] ?? '', 'http://127.0.0.1:')
            && !str_starts_with(Empresas::urls()['principal'] ?? '', 'http://localhost:')) {
            throw new DomainException('Domínios locais exigem uma instalação local.');
        }
        if (!$local && (!preg_match('~^https://[a-z0-9.-]+$~D',$url)
            || !in_array(substr($url,8),array_map('trim',explode(',',(string)getenv('GEIN_DOMINIOS'))),true))) {
            throw new DomainException('Use um domínio HTTPS liberado no servidor ou um subdomínio local.');
        }
        if (!filter_var($url,FILTER_VALIDATE_URL)) throw new DomainException('URL inválida.');
        return $url;
    }

    public function solicitar(array $d,bool $nova): void
    {
        $id=trim((string)$d['empresa_id']);
        $url=self::dominio($d['url']);
        if (!preg_match('/^[a-z][a-z0-9_]{0,31}$/D',$id) || $id==='principal'
            || $nova===isset(Empresas::urls()[$id])) throw new DomainException('Confira o identificador da empresa.');
        $dados=null;
        if ($nova) {
            $campos=array_intersect_key($d,array_flip(['empresa','responsavel','documento','email','admin','senha','senha_admin','plano']));
            if (!in_array((string)$d['plano'],['1','2','3'],true)) throw new DomainException('Plano inválido.');
            $dados=json_encode(ProvisionarEmpresa::preparar($campos),JSON_THROW_ON_ERROR);
        }
        foreach (Empresas::urls() as $atual) {
            if (parse_url($atual,PHP_URL_HOST)===parse_url($url,PHP_URL_HOST)) throw new DomainException('Domínio já cadastrado.');
        }
        if ($this->sql("SELECT id FROM painel_fila WHERE (empresa=? OR url=?) AND estado IN ('pendente','processando')",[$id,$url])->fetchColumn()) {
            throw new DomainException('Já existe uma solicitação em andamento.');
        }
        $this->sql('INSERT INTO painel_fila(empresa,url,dados,autor) VALUES(?,?,?,?)',[$id,$url,$dados,$this->autor]);
        $this->log($id,($nova?'Cadastro solicitado em ':'Alteração de domínio para ').$url);
    }

    public static function contrato(PDO $db,string $acao,array $d): void
    {
        $db->beginTransaction();
        try {
            $r=$db->query("SELECT l.id,l.status,l.suspenso_regua,a.id contrato,a.status situacao,a.suspensa_regua
                FROM empresa e JOIN lojistas l ON l.id=e.lojista_id JOIN assinaturas a
                ON a.id=e.assinatura_id AND a.lojista_id=l.id ORDER BY e.id LIMIT 1 FOR UPDATE")->fetch(PDO::FETCH_ASSOC);
            if (!$r || $r['status']==='cancelado' || $r['situacao']==='cancelada') {
                throw new DomainException('Contrato indisponível ou cancelado.');
            }
            if ($acao==='contrato') {
                $data=$d['vencimento'];
                if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$data,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) {
                    throw new DomainException('Vencimento inválido.');
                }
                $id=(int)$r['id'];
                if ($db->query("SELECT 1 FROM gateway_recorrencias WHERE ativo=$id
                    UNION ALL SELECT 1 FROM gateway_cobrancas WHERE lojista_id=$id AND finalidade='plano' AND reserva IS NOT NULL
                    UNION ALL SELECT 1 FROM saas_ciclos WHERE loja=$id AND acao IS NOT NULL")->fetchColumn()) {
                    throw new DomainException('Resolva a recorrência, cobrança ou alteração pendente antes de editar o contrato.');
                }
                $q=$db->prepare('SELECT * FROM planos WHERE id=? AND ativo=1 FOR UPDATE');
                $q->execute([$d['plano']]);
                $p=$q->fetch(PDO::FETCH_ASSOC);
                if (!$p) throw new DomainException('Plano indisponível.');
                $db->prepare('UPDATE lojistas SET plano_id=?,limite_usuarios=?,vencimento=? WHERE id=?')
                    ->execute([$p['id'],$p['limite_usuarios'],$data,$id]);
                $db->prepare('UPDATE assinaturas SET plano_id=?,plano=?,valor_mensal=? WHERE id=?')
                    ->execute([$p['id'],$p['nome'],$p['valor_mensal'],$r['contrato']]);
            } elseif (in_array($acao,['suspender','ativar'],true)) {
                $ativar=$acao==='ativar';
                if ($r['suspenso_regua'] || $r['suspensa_regua']) {
                    throw new DomainException('Suspensão automática em vigor. Regularize a inadimplência antes de continuar.');
                }
                $db->prepare('UPDATE lojistas SET status=? WHERE id=?')->execute([$ativar?'ativo':'suspenso',$r['id']]);
                $db->prepare('UPDATE assinaturas SET status=? WHERE id=?')->execute([$ativar?'ativa':'suspensa',$r['contrato']]);
            } else throw new DomainException('Operação inválida.');
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function administrar(array $d): void
    {
        $acao=$d['acao'];
        if (in_array($acao,['cadastrar','dominio'],true)) {
            $this->solicitar($d,$acao==='cadastrar');
            return;
        }
        $id=$d['empresa_id'] ?? '';
        if (!isset(Empresas::urls()[$id])) throw new DomainException('Empresa desconhecida.');
        if ($acao==='autorizar') {
            $uid=(int)$d['atendente'];
            $min=(int)$d['minutos'];
            $motivo=trim($d['motivo']);
            if (!$this->sql("SELECT id FROM usuarios WHERE perfil='suporte_gein' AND ativo=1 AND id=?",[$uid])->fetchColumn()
                || !in_array($min,[15,30,60],true) || mb_strlen($motivo)<5 || mb_strlen($motivo)>240) {
                throw new DomainException('Confira o atendente, o motivo e a duração.');
            }
            $this->sql("INSERT INTO painel_suporte(empresa,atendente,autor,motivo,expira)
                VALUES(?,?,?,?,NOW()+INTERVAL $min MINUTE)",[$id,$uid,$this->autor,$motivo]);
            $this->log($id,"Acesso #".$this->db->lastInsertId()." para usuário $uid por $min min · $motivo");
        } elseif ($acao==='revogar') {
            $q=$this->sql('UPDATE painel_suporte SET revogado=NOW() WHERE id=? AND empresa=? AND revogado IS NULL',[(int)$d['acesso'],$id]);
            if ($q->rowCount()) $this->log($id,'Revogação #'.(int)$d['acesso']);
        } else {
            self::contrato(CarteiraEmpresas::conectar($id),$acao,$d);
            $this->log($id,$acao==='contrato'?'Plano '.(int)$d['plano'].' · vencimento '.$d['vencimento']:$acao);
        }
    }

    public function acessos(bool $admin): array
    {
        return $this->sql("SELECT s.*,u.nome FROM painel_suporte s JOIN usuarios u ON u.id=s.atendente
            WHERE u.ativo=1 AND u.perfil='suporte_gein' AND s.revogado IS NULL AND s.expira>NOW()".
            ($admin?'':' AND s.atendente=?').' ORDER BY s.id DESC',$admin?[]:[$this->autor])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function diagnostico(int $acesso): array
    {
        foreach ($this->acessos(false) as $a) {
            if ((int)$a['id']!==$acesso) continue;
            $id=$a['empresa'];
            $this->log($id,"Consulta de diagnóstico #$acesso");
            $db=$id==='principal' ? $this->db : CarteiraEmpresas::conectar($id);
            return $db->query("SELECT e.nome_fantasia,a.plano,a.status,e.loja_pausada,e.pagamento_online_ativo,
                (SELECT COUNT(*) FROM filiais WHERE ativa=1) filiais,
                (SELECT COUNT(*) FROM rede_chamados WHERE respondido IS NULL) chamados
                FROM empresa e JOIN assinaturas a ON a.id=e.assinatura_id ORDER BY e.id LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
        }
        throw new DomainException('Autorização ausente, revogada ou expirada.');
    }
}
