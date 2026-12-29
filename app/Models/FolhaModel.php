<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\CalculoFolha;
use DomainException;
use PDO;

final class FolhaModel extends Model
{
    public static function mes(string $mes): string
    {
        if (!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D',$mes)) throw new DomainException('Escolha um mês válido.');
        return $mes;
    }

    private function sql(string $sql,array $args=[]): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    // A mesma trava serializa alterações do ponto e o fechamento. Sempre dentro da transação.
    public function travar(): string
    {
        $this->db->query('SELECT id FROM empresa ORDER BY id LIMIT 1 FOR UPDATE')->fetchColumn();
        return (string)$this->db->query('SELECT mes FROM folha_fechamentos WHERE unidade_id=gein_unidade()
            AND reaberto_em IS NULL ORDER BY mes DESC LIMIT 1 FOR UPDATE')->fetchColumn();
    }

    public function exigirAberto(string $dia): void
    {
        if ($this->travar()>=substr($dia,0,7)) throw new DomainException('Período fechado. O dono precisa reabrir a folha antes de alterar o ponto.');
    }

    public function historico(): array
    {
        return $this->sql('SELECT id,mes,autor,fechado_em,reaberto_em,reaberto_por,motivo FROM folha_fechamentos
            WHERE unidade_id=gein_unidade() ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function resumo(string $mes): array
    {
        self::mes($mes);
        $fechado=$this->sql('SELECT id,resumo FROM folha_fechamentos WHERE unidade_id=gein_unidade()
            AND mes=? AND reaberto_em IS NULL',[$mes])->fetch(PDO::FETCH_ASSOC);
        if ($fechado) return ['fechado'=>(int)$fechado['id']]+json_decode($fechado['resumo'],true,512,JSON_THROW_ON_ERROR);
        $de=$mes.'-01';
        $ate=date('Y-m-t',strtotime($de));
        $equipe=array_column((new UserModel($this->db))->ativos(),'nome','id');
        $config=$regras=$turnos=$itens=$pendencias=[];
        foreach ($this->sql('SELECT * FROM folha_parametros WHERE unidade_id=gein_unidade() AND mes=?',[$mes]) as $r) {
            $config[$r['pessoa']]=json_decode($r['dados'],true,512,JSON_THROW_ON_ERROR);
            $equipe[$r['pessoa']] ??= 'Pessoa #'.$r['pessoa'];
        }
        foreach ($this->sql('SELECT * FROM ponto_jornadas WHERE unidade_id=gein_unidade() AND desde<=? ORDER BY desde,id',[$ate]) as $r) {
            $regras[$r['colaborador_id']][$r['desde']]=['semana'=>json_decode($r['semana'],true),'destino'=>$r['destino']];
        }
        $abertos=$this->sql("SELECT COUNT(*) FROM uo_registros_ponto WHERE status='aberto' AND inicio<DATE_ADD(?,INTERVAL 1 DAY)",[$ate])->fetchColumn();
        if ($abertos) $pendencias[]='Encerre os turnos em aberto até o fim do mês.';
        $pausas=[];
        foreach ($this->sql('SELECT i.* FROM ponto_pausas i JOIN uo_registros_ponto p ON p.id=i.turno
            WHERE p.inicio>=? AND p.inicio<DATE_ADD(?,INTERVAL 1 DAY) ORDER BY i.id',[$de,$ate])->fetchAll(PDO::FETCH_ASSOC) as $i) {
            $pausas[$i['turno']][]=$i;
        }
        foreach ($this->sql('SELECT id,colaborador_id,inicio,fim FROM uo_registros_ponto
            WHERE inicio>=? AND inicio<DATE_ADD(?,INTERVAL 1 DAY) ORDER BY inicio,id',[$de,$ate])->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id=$r['colaborador_id'];
            $equipe[$id] ??= 'Pessoa #'.$id;
            $r['pausas']=$pausas[$r['id']] ?? [];
            $turnos[$id][substr($r['inicio'],0,10)][]=$r;
        }
        $totais=['fgts'=>0,'multa'=>0,'bruto'=>0,'descontos'=>0,'liquido'=>0];
        ksort($equipe);
        foreach ($equipe as $id=>$nome) {
            $cfg=$config[$id] ?? [];
            $item=['nome'=>$nome,'cfg'=>$cfg,'turnos'=>$turnos[$id] ?? []];
            if (!$cfg) $pendencias[]=$nome.' · defina a remuneração ou escolha somente ponto.';
            elseif ($cfg['modo']==='folha') {
                $item+=CalculoFolha::calcular($mes,$cfg,$regras[$id] ?? [],$item['turnos']);
                $item['fgts']=$item['verbas']['fgts'];
                $item['multa']=$item['verbas']['multa'];
                if ($item['pendencias']) $pendencias[]=$nome.' · '.$item['pendencias'][0];
                foreach ($totais as $k=>$v) $totais[$k]+=$item[$k];
            }
            $itens[$id]=$item;
        }
        if (!$itens) $pendencias[]='Nenhuma pessoa para fechar.';
        $empresa=$this->db->query('SELECT razao_social,documento FROM empresa ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $empresa['filial']=(new RedeModel($this->db))->unidades(true)[(int)$this->db->query('SELECT gein_unidade()')->fetchColumn()] ?? 'Unidade';
        $versao=hash('sha256',json_encode([$mes,$itens,$pendencias,$empresa],JSON_THROW_ON_ERROR));
        return compact('empresa','itens','pendencias','totais','versao');
    }

    public function gravar(array $d,int $autor): void
    {
        $mes=self::mes($d['mes'] ?? '');
        $acao=$d['acao'] ?? '';
        $this->db->beginTransaction();
        try {
            $ultimo=$this->travar();
            if ($acao==='reabrir') {
                $motivo=trim($d['motivo'] ?? '');
                if ($ultimo!==$mes || !$motivo || mb_strlen($motivo)>255) throw new DomainException('Reabra primeiro o último mês fechado e informe o motivo.');
                $q=$this->sql('UPDATE folha_fechamentos SET reaberto_em=NOW(),reaberto_por=?,motivo=?
                    WHERE unidade_id=gein_unidade() AND mes=? AND reaberto_em IS NULL AND id=?',[$autor,$motivo,$mes,(int)($d['id'] ?? 0)]);
                if (!$q->rowCount()) throw new DomainException('Atualize o fechamento antes de continuar.');
            } else {
                if ($ultimo>=$mes) throw new DomainException('Este mês ou um mês posterior já está fechado.');
                $resumo=$this->resumo($mes);
                if (($d['versao'] ?? '')!==$resumo['versao']) throw new DomainException('O ponto ou a folha mudou. Atualize a tela e confira novamente.');
                if ($acao==='salvar') {
                    $id=(int)($d['pessoa'] ?? 0);
                    if (!isset($resumo['itens'][$id])) throw new DomainException('Pessoa indisponível nesta filial.');
                    $anterior=$resumo['itens'][$id]['cfg'];
                    if (($d['aba'] ?? '')==='verbas') {
                        if (($anterior['modo'] ?? '')!=='folha') throw new DomainException('Configure primeiro o salário.');
                        $cfg=$anterior;
                        $cfg['verbas']=\App\Services\VerbasFolha::validar($mes,$d);
                    } elseif (($d['aba'] ?? '')==='ponto') {
                        if (($anterior['modo'] ?? '')!=='folha') throw new DomainException('Configure primeiro o salário.');
                        $cfg=$anterior;
                        $cfg['ausencias']=[];
                        foreach ($resumo['itens'][$id]['dias'] as $dia=>$v) {
                            if (!in_array($v['situacao'],['revisar','abono','folga','falta'],true)) continue;
                            $opcao=$d['ausencias'][$dia] ?? '';
                            if (in_array($opcao,['abono','folga','falta'],true)) $cfg['ausencias'][$dia]=$opcao;
                        }
                    } else {
                        $d['ausencias']=$anterior['ausencias'] ?? [];
                        $cfg=CalculoFolha::parametros($d,$mes);
                        if ($cfg['modo']==='folha') $cfg['verbas']=$anterior['verbas'] ?? [];
                    }
                    $this->sql('INSERT INTO folha_parametros(unidade_id,mes,pessoa,dados,autor) VALUES(gein_unidade(),?,?,?,?)
                        ON DUPLICATE KEY UPDATE dados=VALUES(dados),autor=VALUES(autor)',[$mes,$id,json_encode($cfg,JSON_THROW_ON_ERROR),$autor]);
                } elseif ($acao==='fechar') {
                    if ($mes>=date('Y-m') || $resumo['pendencias'] || empty($d['conferido'])) throw new DomainException('Confira todas as pendências e aguarde o término do mês.');
                    $this->sql('INSERT INTO folha_fechamentos(unidade_id,mes,resumo,autor) VALUES(gein_unidade(),?,?,?)',
                        [$mes,json_encode($resumo,JSON_THROW_ON_ERROR),$autor]);
                } else throw new DomainException('Ação inválida.');
            }
            $this->db->commit();
        } catch (\Throwable $erro) {
            $this->db->rollBack();
            throw $erro;
        }
    }
}
