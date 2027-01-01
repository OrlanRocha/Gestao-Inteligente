<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

final class PessoalModel extends Model
{
    public const TIPOS=['admissao'=>'Admissão','contratos'=>'Contratos','ferias'=>'Férias',
        'afastamentos'=>'Afastamentos','beneficios'=>'Benefícios','documentos'=>'Documentos','cursos'=>'Cursos e certificados'];

    private function consulta(string $sql,array $args): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public function lista(int $id): array
    {
        return $this->consulta('SELECT id,tipo,descricao,inicio,fim,valor,arquivo IS NOT NULL AS pdf,cancelado,
            instituicao,minutos,competencias,codigo_certificado,renovado_de
            FROM pessoal_eventos WHERE unidade_id=gein_unidade() AND pessoa=? ORDER BY inicio DESC,id DESC',[$id])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function arquivo(int $id,int $evento,string $tipo='documentos'): string
    {
        return $this->consulta('SELECT arquivo FROM pessoal_eventos WHERE unidade_id=gein_unidade() AND pessoa=? AND id=? AND tipo=? AND cancelado IS NULL',[$id,$evento,$tipo])->fetchColumn()
            ?: throw new DomainException('Documento indisponível.');
    }

    public static function validade(?string $fim,?string $hoje=null): array
    {
        if (!$fim) return ['neutro','Sem vencimento'];
        $dias=(int)(new \DateTimeImmutable($hoje ?? 'today'))->diff(new \DateTimeImmutable($fim))->format('%r%a');
        return match(true) {
            $dias<0=>['vencido','Vencido'],
            $dias===0=>['aviso','Vence hoje'],
            $dias===1=>['aviso','Vence amanhã'],
            $dias<=30=>['aviso',"Vence em $dias dias"],
            default=>['valido','Válido']
        };
    }

    public function alertasCursos(int $prazo=30): array
    {
        return $this->consulta("SELECT e.id,e.pessoa,u.nome,e.descricao,e.fim FROM pessoal_eventos e
            JOIN uo_usuarios u ON u.id=e.pessoa AND u.ativo=1
            WHERE e.unidade_id=gein_unidade() AND e.tipo='cursos' AND e.cancelado IS NULL AND e.fim<=?
            AND NOT EXISTS (SELECT 1 FROM pessoal_eventos n WHERE n.renovado_de=e.id AND n.cancelado IS NULL
                AND n.unidade_id=e.unidade_id AND n.pessoa=e.pessoa)
            ORDER BY e.fim,u.nome",[date('Y-m-d',strtotime('+'.$prazo.' days'))])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cursos(int $id): array
    {
        $cursos=array_filter($this->lista($id),fn($r)=>$r['tipo']==='cursos' && !$r['cancelado']);
        $anteriores=array_flip(array_filter(array_column($cursos,'renovado_de')));
        foreach ($cursos as &$r) {
            $r['situacao']=isset($anteriores[$r['id']])?['neutro','Renovado']:self::validade($r['fim']);
        }
        return array_column($cursos,null,'id');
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
                if ($tipo==='cursos' && in_array((int)$d['cancelar'],array_map('intval',array_column($ativos,'renovado_de')),true)) throw new DomainException('Cancele a renovação mais recente primeiro.');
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
                if ($tipo!=='admissao' && (!$admissao || ($tipo!=='cursos' && $de<$admissao))) throw new DomainException('Registre a admissão antes deste lançamento.');
                foreach ($ativos as $r) {
                    if (in_array($tipo,$licencas,true) && in_array($r['tipo'],$licencas,true) && $de<=$r['fim'] && $ate>=$r['inicio']) throw new DomainException('Já há férias ou afastamento nesse período.');
                    if ($tipo==='contratos' && $r['tipo']===$tipo && $de<=($r['fim'] ?: '9999-12-31') && ($ate ?: '9999-12-31')>=$r['inicio']) throw new DomainException('Já há contrato nesse período.');
                }
                $instituicao=$minutos=$competencias=$codigo=$anterior=null;
                if ($tipo==='cursos') {
                    $instituicao=trim($d['instituicao'] ?? '');
                    $competencias=trim($d['competencias'] ?? '');
                    $codigo=trim($d['codigo'] ?? '') ?: null;
                    $horas=filter_var($d['horas'] ?? 0,FILTER_VALIDATE_INT);
                    $min=filter_var($d['minutos'] ?? 0,FILTER_VALIDATE_INT);
                    if ($de>date('Y-m-d') || !$instituicao || mb_strlen($instituicao)>150 || mb_strlen($competencias)>500 || mb_strlen($codigo ?? '')>180)
                        throw new DomainException('Confira a instituição e a data de conclusão do curso.');
                    if ($horas===false || $min===false || $horas<0 || $horas>9999 || $min<0 || $min>59 || !($horas+$min))
                        throw new DomainException('Informe a duração em horas e minutos.');
                    $minutos=$horas*60+$min;
                    $cursos=$this->cursos($id);
                    if ($codigo && in_array($codigo,array_column($cursos,'codigo_certificado'),true)) throw new DomainException('Este código já está cadastrado para a pessoa.');
                    if (!empty($d['renovar'])) {
                        $anterior=(int)$d['renovar'];
                        $ant=$cursos[$anterior] ?? null;
                        if (!$ant || $ant['situacao'][1]==='Renovado' || $de<$ant['inicio'] || $texto!==$ant['descricao'] || ($ate && $ate<=$ant['fim']))
                            throw new DomainException('Confira o curso original e as novas datas da renovação.');
                    }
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
                $this->consulta('INSERT INTO pessoal_eventos(unidade_id,pessoa,tipo,descricao,inicio,fim,valor,arquivo,autor,instituicao,minutos,competencias,codigo_certificado,renovado_de) VALUES(gein_unidade(),?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$id,$tipo,$texto,$de,$ate,$valor,$pdf,$autor,$instituicao,$minutos,$competencias,$codigo,$anterior]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
