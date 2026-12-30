<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

final class PessoalModel extends Model
{
    public const TIPOS=['admissao'=>'Admissão','contratos'=>'Contratos','ferias'=>'Férias',
        'afastamentos'=>'Afastamentos','beneficios'=>'Benefícios','documentos'=>'Documentos'];

    private function consulta(string $sql,array $args): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public function lista(int $id): array
    {
        return $this->consulta('SELECT id,tipo,descricao,inicio,fim,valor,arquivo IS NOT NULL AS pdf,cancelado
            FROM pessoal_eventos WHERE unidade_id=gein_unidade() AND pessoa=? ORDER BY inicio DESC,id DESC',[$id])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function arquivo(int $id,int $evento): string
    {
        return $this->consulta('SELECT arquivo FROM pessoal_eventos WHERE unidade_id=gein_unidade() AND pessoa=? AND id=? AND cancelado IS NULL',[$id,$evento])->fetchColumn()
            ?: throw new DomainException('Documento indisponível.');
    }

    public function ponto(int $id,string $mes): array
    {
        $dia=FolhaModel::mes($mes).'-01';
        return $this->consulta('SELECT inicio,fim FROM uo_registros_ponto WHERE colaborador_id=? AND inicio>=? AND inicio<DATE_ADD(?,INTERVAL 1 MONTH) ORDER BY inicio DESC',[$id,$dia,$dia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recibo(int $id,string $mes): array
    {
        $row=$this->consulta('SELECT id,resumo FROM folha_fechamentos WHERE unidade_id=gein_unidade() AND mes=? AND reaberto_em IS NULL', [FolhaModel::mes($mes)])->fetch(PDO::FETCH_ASSOC);
        if (!$row) return [];
        $dados=json_decode($row['resumo'],true,512,JSON_THROW_ON_ERROR);
        if (!isset($dados['itens'][$id]['liquido'])) return [];
        return ['fechado'=>$row['id'],'empresa'=>$dados['empresa'] ?? null,'itens'=>[$id=>$dados['itens'][$id]]];
    }

    public function salvar(int $id,string $tipo,array $d,int $autor,?string $pdf=null): void
    {
        if (!isset(self::TIPOS[$tipo])) throw new DomainException('Escolha uma aba.');
        $this->db->beginTransaction();
        try {
            $this->db->query('SELECT id FROM empresa ORDER BY id LIMIT 1 FOR UPDATE')->fetchColumn();
            if (!isset(array_column((new UserModel($this->db))->ativos(),'nome','id')[$id])) throw new DomainException('Escolha uma pessoa ativa da filial.');
            $ativos=array_filter($this->lista($id),fn($r)=>!$r['cancelado']);
            if (!empty($d['cancelar'])) {
                if ($tipo==='admissao' && count($ativos)>1) throw new DomainException('Cancele primeiro os registros vinculados.');
                $q=$this->consulta('UPDATE pessoal_eventos SET cancelado=NOW(),cancelador=? WHERE unidade_id=gein_unidade() AND pessoa=? AND tipo=? AND id=? AND cancelado IS NULL',
                    [$autor,$id,$tipo,(int)$d['cancelar']]);
                if (!$q->rowCount()) throw new DomainException('Registro indisponível.');
            } else {
                $texto=trim($d['descricao'] ?? '');
                $de=$d['inicio'] ?? '';
                $ate=($d['fim'] ?? '') ?: null;
                foreach ([$de,$ate] as $data) {
                    if ($data!==null && (!preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D',$data) || date('Y-m-d',strtotime($data) ?: 0)!==$data)) throw new DomainException('Confira as datas.');
                }
                $licencas=['ferias','afastamentos'];
                if (!$texto || mb_strlen($texto)>180 || ($ate && $ate<$de) || (in_array($tipo,$licencas,true) && !$ate)) throw new DomainException('Confira a descrição e o período.');
                $admissao=array_column($ativos,'inicio','tipo')['admissao'] ?? null;
                if ($tipo==='admissao' && $admissao) throw new DomainException('Já existe admissão nesta unidade.');
                if ($tipo!=='admissao' && (!$admissao || $de<$admissao)) throw new DomainException('Registre a admissão antes deste lançamento.');
                foreach ($ativos as $r) {
                    if (in_array($tipo,$licencas,true) && in_array($r['tipo'],$licencas,true) && $de<=$r['fim'] && $ate>=$r['inicio']) throw new DomainException('Já há férias ou afastamento nesse período.');
                    if ($tipo==='contratos' && $r['tipo']===$tipo && $de<=($r['fim'] ?: '9999-12-31') && ($ate ?: '9999-12-31')>=$r['inicio']) throw new DomainException('Já há contrato nesse período.');
                }
                $valor=null;
                if (in_array($tipo,['beneficios','contratos'],true)) {
                    $valor=str_replace(',','.',$d['valor'] ?? '');
                    if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/D',$valor)) throw new DomainException('Use um valor como 1500,00.');
                }
                if ($tipo==='documentos' && !$pdf) throw new DomainException('Escolha um arquivo PDF.');
                if ($pdf!==null) {
                    if (strlen($pdf)>2000000 || !str_starts_with($pdf,'%PDF-')) throw new DomainException('Use um PDF de até 2 MB.');
                    $rec=new RecursosModel($this->db);
                    $limite=$rec::limite($rec->plano(true),'armazenamento');
                    if ($limite!==null && $rec->uso('armazenamento')+strlen($pdf)>$limite) throw new DomainException('Limite de armazenamento atingido.');
                }
                $this->consulta('INSERT INTO pessoal_eventos(unidade_id,pessoa,tipo,descricao,inicio,fim,valor,arquivo,autor) VALUES(gein_unidade(),?,?,?,?,?,?,?,?)',
                    [$id,$tipo,$texto,$de,$ate,$valor,$pdf,$autor]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
