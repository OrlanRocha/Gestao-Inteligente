<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

final class JornadaModel extends Model
{
    private function consulta(string $sql, array $args): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public static function data(string $dia): string
    {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$dia);
        if (!$d || $d->format('Y-m-d')!==$dia) throw new DomainException('Informe uma data válida.');
        return $dia;
    }

    private static function minutos(string $valor): int
    {
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/D',$valor,$m)) {
            throw new DomainException('Use horas e minutos, por exemplo 08:00.');
        }
        return 60*(int)$m[1]+(int)$m[2];
    }

    public function configurar(array $d,int $autor): void
    {
        $this->db->beginTransaction();
        try {
            (new FolhaModel($this->db))->exigirAberto(self::data($d['dia'] ?? ''));
            $this->registrar($d,$autor);
            $this->db->commit();
        } catch (\Throwable $erro) {
            $this->db->rollBack();
            throw $erro;
        }
    }

    private function registrar(array $d,int $autor): void
    {
        $id=(int)($d['pessoa'] ?? 0);
        if (!in_array($id,array_map('intval',array_column((new UserModel($this->db))->ativos(),'id')),true)) {
            throw new DomainException('Escolha uma pessoa ativa nesta filial.');
        }
        $dia=self::data($d['dia'] ?? '');
        if (($d['acao'] ?? '')==='jornada' && in_array($d['destino'] ?? '',['banco','separado'],true)) {
            $semana=[];
            for ($i=1;$i<=7;$i++) $semana[$i]=self::minutos($d['semana'][$i] ?? '');
            $this->consulta('INSERT INTO ponto_jornadas(unidade_id,colaborador_id,desde,semana,destino,autor)
                VALUES (gein_unidade(),?,?,?,?,?)',[$id,$dia,json_encode($semana),$d['destino'],$autor]);
            return;
        }
        $motivo=trim($d['motivo'] ?? '');
        $op=$d['operacao'] ?? '';
        $min=self::minutos($d['tempo'] ?? '');
        if (!in_array($d['acao'] ?? '',['credito','debito'],true) || !$min || !$motivo || mb_strlen($motivo)>255
            || !preg_match('/^[a-f0-9]{32}$/D',$op) || $dia>date('Y-m-d')) {
            throw new DomainException('Confira o dia, a duração e o motivo do ajuste.');
        }
        try {
            $this->consulta('INSERT INTO ponto_ajustes(unidade_id,colaborador_id,dia,minutos,motivo,autor,operacao)
                VALUES(gein_unidade(),?,?,?,?,?,?)',[$id,$dia,$d['acao']==='credito'?$min:-$min,$motivo,$autor,$op]);
        } catch (\PDOException $erro) {
            if (($erro->errorInfo[1] ?? null)===1062) throw new DomainException('Este ajuste já foi registrado.');
            throw $erro;
        }
    }

    public function escalas(): array
    {
        return $this->db->query('SELECT j.*,u.nome FROM ponto_jornadas j LEFT JOIN uo_usuarios u ON u.id=j.colaborador_id
            WHERE j.unidade_id=gein_unidade() ORDER BY j.desde DESC,j.id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    // O controlador restringe as filiais antes de consultar os registros históricos da rede.
    public function relatorio(array $unidades,string $inicio,string $fim,int $pessoa=0): array
    {
        if (!$unidades || self::data($inicio)>self::data($fim)) throw new DomainException('Confira as datas e a filial.');
        $ids=implode(',',array_map('intval',array_keys($unidades)));
        $filtro="unidade_id IN ($ids)".($pessoa ? " AND colaborador_id=$pessoa" : '');
        $regras=$dias=$nomes=[];
        $chave=static fn($r)=>$r['unidade_id'].'/'.$r['colaborador_id'];
        foreach ($this->consulta("SELECT * FROM ponto_jornadas WHERE $filtro AND desde<=? ORDER BY desde,id",[$fim]) as $r) {
            $regras[$chave($r)][$r['desde']]=[json_decode($r['semana'],true),$r['destino']];
        }
        $sql="SELECT unidade_id,colaborador_id,DATE(inicio) dia,COUNT(*) turnos,SUM(fim IS NULL) abertos,
            SUM(IFNULL(TIMESTAMPDIFF(SECOND,inicio,fim),0)) bruto,
            SUM(IF(fim IS NULL,0,COALESCE((SELECT SUM(TIMESTAMPDIFF(SECOND,i.inicio,i.fim))
                FROM ponto_pausas i WHERE i.turno=p.id),0))) pausas
            FROM registros_ponto p WHERE $filtro AND inicio<DATE_ADD(?,INTERVAL 1 DAY)
            GROUP BY unidade_id,colaborador_id,DATE(inicio)";
        foreach ($this->consulta($sql,[$fim]) as $r) {
            $dias[$chave($r)][$r['dia']]=$r;
        }
        foreach ($this->consulta("SELECT * FROM ponto_ajustes WHERE $filtro AND dia<=? ORDER BY id",[$fim]) as $r) {
            $dias[$chave($r)][$r['dia']]['ajustes'][]=array_intersect_key($r,array_flip(['motivo','minutos','autor','criado']));
        }
        $usuarios=array_unique(array_map(static fn($k)=>(int)explode('/',$k)[1],array_keys($dias)));
        if ($usuarios) {
            $nomes=$this->db->query('SELECT id,nome FROM usuarios WHERE id IN ('.implode(',',$usuarios).')
                AND lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)')->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        $resultado=[];
        foreach ($dias as $k=>$lista) {
            [$uo,$id]=explode('/',$k);
            $res=['filial'=>$unidades[$uo],'nome'=>$nomes[$id] ?? 'Pessoa #'.$id,'id'=>(int)$id,'unidade'=>(int)$uo,
                'anterior'=>0,'saldo'=>0,'liquido'=>0,'pausas'=>0,'extras'=>0,'separado'=>0,'ajustes'=>0,'dias'=>[]];
            ksort($lista);
            $escalas=$regras[$k] ?? [];
            $regra=null;
            foreach ($lista as $dia=>$r) {
                while (key($escalas)!==null && key($escalas)<=$dia) {
                    $regra=current($escalas);
                    next($escalas);
                }
                $pausas=(int)($r['pausas'] ?? 0);
                $liquido=max(0,(int)($r['bruto'] ?? 0)-$pausas);
                $abertos=(int)($r['abertos'] ?? 0);
                $previsto=$regra && !empty($r['turnos']) ? $regra[0][date('N',strtotime($dia))]*60 : null;
                $diferenca=$abertos || $previsto===null ? 0 : $liquido-$previsto;
                $extras=max(0,$diferenca);
                $separado=($regra[1] ?? '')==='separado' ? $extras : 0;
                $ajustes=60*array_sum(array_column($r['ajustes'] ?? [],'minutos'));
                $movimento=$diferenca-$separado+$ajustes;
                $res['saldo']+=$movimento;
                if ($dia<$inicio) {
                    $res['anterior']=$res['saldo'];
                    continue;
                }
                foreach (compact('liquido','pausas','extras','separado','ajustes') as $campo=>$valor) $res[$campo]+=$valor;
                $res['dias'][$dia]=compact('liquido','pausas','extras','separado','previsto','movimento','abertos')
                    +['ajustes'=>$r['ajustes'] ?? [],'turnos'=>(int)($r['turnos'] ?? 0),'saldo'=>$res['saldo']];
            }
            if ($res['dias'] || $res['saldo']) $resultado[]=$res;
        }
        return $resultado;
    }
}
