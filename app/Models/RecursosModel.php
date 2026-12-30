<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\LimitePlano;
use DomainException;
use PDO;

final class RecursosModel extends Model
{
    public const NOMES=['usuarios'=>'Usuários ativos','produtos'=>'Produtos ativos','pedidos'=>'Pedidos no mês',
        'filiais'=>'Filiais','armazenamento'=>'Arquivos em MiB'];
    public const MODULOS=[
        'pessoal'=>'Departamento pessoal',
        'dp_admissao'=>'Admissão',
        'dp_contratos'=>'Contratos',
        'dp_ferias'=>'Férias',
        'dp_afastamentos'=>'Afastamentos',
        'dp_beneficios'=>'Benefícios',
        'dp_documentos'=>'Documentos',
        'avisos_cursos'=>'Avisos de renovação',
        'dp_cursos'=>'Cursos e certificados',
        'meus_cursos'=>'Meus certificados',
        'portal'=>'Meu portal e ponto',
        'meu_holerite'=>'Meu holerite',
        'folha'=>'Folha de pagamento',
        'mapas'=>'Mapas de entrega',
        'rastreamento'=>'GPS de entrega',
        'mesa'=>'Pedidos por mesa',
        'comanda'=>'Pedidos por comanda',
        'fiscal'=>'NF-e e NFC-e',
        'emitir_fiscal'=>'Transmissão à SEFAZ',
        'estoque'=>'Estoque e produtos','pos'=>'PDV','caixa'=>'Caixa','delivery'=>'Delivery',
        'loja'=>'Loja online','kds'=>'Cozinha','clientes'=>'Clientes','financeiro'=>'Financeiro',
        'fornecedores'=>'Fornecedores','integracoes'=>'Integrações','relatorios'=>'Relatórios','ponto'=>'Ponto',
        'motoboys'=>'Motoboys','minhas_entregas'=>'Entregas','mensagens'=>'Mensagens','logs'=>'Auditoria'];

    public function plano(bool $bloquear=false): array
    {
        $p=$this->db->query('SELECT p.*,e.lojista_id FROM empresa e JOIN assinaturas a ON a.id=e.assinatura_id
            JOIN planos p ON p.id=a.plano_id ORDER BY e.id LIMIT 1'.($bloquear?' FOR UPDATE':''))->fetch(PDO::FETCH_ASSOC);
        if (!$p) throw new DomainException('Confira o plano da instalação.');
        return $p;
    }

    public function planos(): array
    {
        return $this->db->query('SELECT * FROM planos WHERE ativo=1 ORDER BY valor_mensal,id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function permite(array $p,string $modulo): bool
    {
        return !isset(self::MODULOS[$modulo]) || $p['modulos']===null
            || in_array($modulo,json_decode($p['modulos'],true,512,JSON_THROW_ON_ERROR),true);
    }

    public static function limite(array $p,string $tipo): ?int
    {
        $n=$p['limite_'.$tipo];
        if ($n===null || ($tipo==='usuarios' && $n>=999)) return null;
        return (int)$n*($tipo==='armazenamento'?1048576:1);
    }

    public function configurar(int $id,array $d): void
    {
        $valores=[];
        foreach (self::NOMES as $tipo=>$nome) {
            $n=$d[$tipo] ?? null;
            if ($n==='' && $tipo!=='usuarios') {
                $valores[]=null;
                continue;
            }
            if (filter_var($n,FILTER_VALIDATE_INT,['options'=>['min_range'=>$tipo==='usuarios'?1:0,
                'max_range'=>$tipo==='usuarios'?999:100000000]])===false) throw new DomainException("Confira o limite de $nome.");
            $valores[]=(int)$n;
        }
        $modulos=array_values(array_intersect(array_keys(self::MODULOS),$d['modulos'] ?? []));
        $this->db->prepare('UPDATE planos SET limite_usuarios=?,limite_produtos=?,limite_pedidos=?,limite_filiais=?,
            limite_armazenamento=?,modulos=? WHERE id=? AND ativo=1')->execute([...$valores,json_encode($modulos),$id]);
    }

    public function uso(string $tipo,bool $lock=false): int
    {
        if ($tipo==='armazenamento') {
            $dir=\App\Core\Empresas::uploads();
            $total=(int)$this->db->query('SELECT SUM(OCTET_LENGTH(arquivo)) FROM pessoal_eventos')->fetchColumn();
            if (is_dir($dir)) {
                foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir,\FilesystemIterator::SKIP_DOTS)) as $f) {
                    if (!$f->isLink() && $f->isFile()) $total+=$f->getSize();
                }
            }
            return $total;
        }
        $sql=match($tipo) {
            'usuarios'=>"usuarios WHERE ativo=1 AND perfil<>'admin' AND lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)",
            'produtos'=>'produtos WHERE ativo=1',
            'pedidos'=>"pedidoloja WHERE created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')
                AND created_at<DATE_ADD(DATE_FORMAT(CURDATE(),'%Y-%m-01'),INTERVAL 1 MONTH)",
            'filiais'=>'filiais WHERE ativa=1 AND lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)',
        };
        return (int)$this->db->query('SELECT COUNT(*) FROM '.$sql.($lock?' FOR UPDATE':''))->fetchColumn();
    }

    public function sugestao(array $atual,string $tipo,int $necessario=1): ?string
    {
        foreach ($this->planos() as $p) {
            if ($p['valor_mensal']<=$atual['valor_mensal']) continue;
            if (isset(self::MODULOS[$tipo])) {
                if (self::permite($p,$tipo)) return $p['nome'];
            } else {
                $max=self::limite($p,$tipo);
                if ($max===null || $max>=$necessario) return $p['nome'];
            }
        }
        return null;
    }

    public function exigirModulo(string $tipo): void
    {
        if (!isset(self::MODULOS[$tipo])) return;
        $p=$this->plano();
        if (!self::permite($p,$tipo)) $this->bloquear($p,$tipo,1);
    }

    private function bloquear(array $p,string $tipo,int $necessario): never
    {
        $s=$this->sugestao($p,$tipo,$necessario);
        $msg=isset(self::MODULOS[$tipo]) ? 'Módulo indisponível neste plano. '.self::MODULOS[$tipo]
            : 'Limite do plano atingido para '.mb_strtolower(self::NOMES[$tipo]);
        throw new LimitePlano($msg.'. '.($s?"Considere o plano $s.":'Confira as opções em Meu Plano.'));
    }

    public function exigirCapacidade(string $tipo,int $quantidade=1): void
    {
        if (!$this->db->inTransaction()) throw new \LogicException('A reserva exige transação.');
        $p=$this->plano(true);
        $max=self::limite($p,$tipo);
        if ($max!==null && ($necessario=$this->uso($tipo,true)+$quantidade)>$max) {
            $this->bloquear($p,$tipo,$necessario);
        }
    }

    public function reservar(string $tipo,callable $gravar,int $quantidade=1): mixed
    {
        $propria=!$this->db->inTransaction();
        if ($propria) $this->db->beginTransaction();
        try {
            $this->exigirCapacidade($tipo,$quantidade);
            $resultado=$gravar();
            if ($propria) $this->db->commit();
            return $resultado;
        } catch (\Throwable $erro) {
            if ($propria && $this->db->inTransaction()) $this->db->rollBack();
            throw $erro;
        }
    }

    public function upload(string $tmp,string $destino): bool
    {
        return $this->reservar('armazenamento',fn()=>move_uploaded_file($tmp,$destino),(int)filesize($tmp));
    }

    public function filial(string $nome,string $endereco): void
    {
        if (trim($nome)==='' || trim($endereco)==='' || mb_strlen($nome)>120 || mb_strlen($endereco)>240) {
            throw new DomainException('Confira o nome e o endereço da filial.');
        }
        $this->reservar('filiais',function () use ($nome,$endereco) {
            $s=$this->db->prepare('INSERT IGNORE INTO filiais(lojista_id,nome,endereco) VALUES (?,?,?)');
            $s->execute([$this->plano()['lojista_id'],trim($nome),trim($endereco)]);
            if (!$s->rowCount()) throw new DomainException('Filial já cadastrada.');
        });
    }

    public function remover(int $id): void
    {
        if ($id<=0 || $id===(int)$this->db->query('SELECT gein_unidade()')->fetchColumn()) throw new DomainException('Selecione outra unidade antes de arquivar.');
        $q=$this->db->prepare("UPDATE filiais SET ativa=0 WHERE id=? AND lojista_id=?
            AND NOT EXISTS(SELECT 1 FROM estoque WHERE unidade_id=? AND quantidade<>0)
            AND NOT EXISTS(SELECT 1 FROM caixa_sessoes WHERE unidade_id=? AND status='aberto')
            AND NOT EXISTS(SELECT 1 FROM usuarios WHERE unidade_id=? AND ativo=1)
            AND NOT EXISTS(SELECT 1 FROM pedidoloja WHERE unidade_id=? AND status NOT IN ('concluido','cancelado'))");
        $q->execute([$id,$this->plano()['lojista_id'],$id,$id,$id,$id]);
        if (!$q->rowCount()) throw new DomainException('Confira estoque, caixas, equipe e pedidos em aberto antes de arquivar.');
    }

    public function resumo(): array
    {
        $p=$this->plano();
        $itens=[];
        foreach (self::NOMES as $tipo=>$nome) {
            $uso=$this->uso($tipo);
            $max=self::limite($p,$tipo);
            $sugestao=$max!==null && $uso>=$max ? $this->sugestao($p,$tipo,$uso+1) : null;
            $itens[$tipo]=compact('nome','uso','max','sugestao');
        }
        $q=$this->db->prepare('SELECT id,nome,endereco FROM filiais WHERE ativa=1 AND lojista_id=? ORDER BY nome');
        $q->execute([$p['lojista_id']]);
        return ['plano'=>$p,'itens'=>$itens,'filiais'=>$q->fetchAll(PDO::FETCH_ASSOC)];
    }
}
