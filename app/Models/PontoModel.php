<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

class PontoModel extends Model
{
    public function abrir(array $dados): int
    {
        $colaboradorId = (int) $dados['colaborador_id'];

        $this->db->beginTransaction();
        try {
            (new FolhaModel($this->db))->exigirAberto($dados['inicio']);
            // Serializa duas tentativas simultâneas de entrada para a mesma pessoa.
            $lock=$this->db->prepare('SELECT id FROM uo_usuarios WHERE id=? AND ativo=1 FOR UPDATE');
            $lock->execute([$colaboradorId]);
            if (!$lock->fetchColumn()) throw new DomainException('Escolha uma pessoa ativa nesta unidade.');
            $id=$this->registrarEntrada($dados,$colaboradorId);
            $this->db->commit();
            return $id;
        } catch (\Throwable $erro) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $erro;
        }
    }

    private function registrarEntrada(array $dados, int $colaboradorId): int
    {
        $check = $this->db->prepare(
            "SELECT status FROM uo_registros_ponto WHERE colaborador_id = :colaborador_id AND (status = 'aberto' OR fim > :inicio) LIMIT 1 FOR UPDATE"
        );
        $check->bindValue(':colaborador_id', $colaboradorId, PDO::PARAM_INT);
        $check->bindValue(':inicio',$dados['inicio']);
        $check->execute();
        if ($status=$check->fetchColumn()) {
            throw new DomainException($status==='aberto' ? 'Esta pessoa já registrou a entrada.' : 'A entrada deve ser posterior ao último turno.');
        }

        $sql = 'INSERT INTO uo_registros_ponto (colaborador_id, inicio, observacao, status, created_at, updated_at)
                VALUES (:colaborador_id, :inicio, :observacao, :status, NOW(), NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':colaborador_id', $colaboradorId, PDO::PARAM_INT);
        $stmt->bindValue(':inicio', $dados['inicio']);
        $stmt->bindValue(':observacao', trim((string) ($dados['observacao'] ?? '')) ?: null);
        $stmt->bindValue(':status', 'aberto');
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }


    public function encerrar(int $registroId, string $fim): void
    {
        $this->marcar($registroId,'saida',$fim,0);
    }

    public function marcar(int $id,string $acao,string $hora,int $autor): void
    {
        $this->db->beginTransaction();
        try {
            $ultimo=(new FolhaModel($this->db))->travar();
            $q=$this->db->prepare("SELECT inicio FROM uo_registros_ponto WHERE id=? AND status='aberto' FOR UPDATE");
            $q->execute([$id]);
            $inicio=$q->fetchColumn();
            if ($inicio && substr($inicio,0,7)<=$ultimo) throw new DomainException('Este turno pertence a um período fechado.');
            if (!$inicio) throw new DomainException('Turno indisponível ou já encerrado.');
            $q=$this->db->prepare('SELECT id,inicio,fim FROM ponto_pausas WHERE turno=? ORDER BY id DESC LIMIT 1 FOR UPDATE');
            $q->execute([$id]);
            $ultima=$q->fetch(PDO::FETCH_ASSOC);
            $parado=$ultima && $ultima['fim']===null;
            if ($hora<($ultima['fim'] ?? $ultima['inicio'] ?? $inicio)) {
                throw new DomainException('O horário não pode ser anterior à última marcação.');
            }
            if ($acao==='voltar') {
                if (!$parado) throw new DomainException('Não há pausa para encerrar.');
                $this->db->prepare('UPDATE ponto_pausas SET fim=?,fechado_por=? WHERE id=? AND fim IS NULL')
                    ->execute([$hora,$autor,$ultima['id']]);
            } elseif ($parado) {
                throw new DomainException('Registre a volta da pausa antes de continuar.');
            } elseif ($acao==='saida') {
                $this->db->prepare("UPDATE uo_registros_ponto SET fim=?,status='encerrado',updated_at=NOW() WHERE id=?")->execute([$hora,$id]);
            } elseif (in_array($acao,['pausa','intervalo'],true)) {
                $this->db->prepare('INSERT INTO ponto_pausas(turno,tipo,inicio,aberto_por) VALUES(?,?,?,?)')->execute([$id,$acao,$hora,$autor]);
            } else throw new DomainException('Escolha uma marcação válida.');
            $this->db->commit();
        } catch (\Throwable $erro) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $erro;
        }
    }

    public function abertos(): array
    {
        return $this->listar(true);
    }

    public function todos(): array
    {
        return $this->listar(false);
    }

    private function listar(bool $abertos): array
    {
        $sql="SELECT p.id,p.colaborador_id,u.nome colaborador_nome,p.inicio,p.fim,p.observacao,p.status,
                     TIMESTAMPDIFF(SECOND,p.inicio,COALESCE(p.fim,NOW())) bruto
              FROM uo_registros_ponto p LEFT JOIN uo_usuarios u ON u.id=p.colaborador_id";
        $where=$abertos ? " WHERE p.status='aberto'" : '';
        $registros=$this->db->query($sql.$where.' ORDER BY p.inicio DESC,p.id DESC')->fetchAll(PDO::FETCH_ASSOC);
        $pausas=[];
        foreach ($this->db->query("SELECT i.turno,i.tipo,i.inicio,i.fim,TIMESTAMPDIFF(SECOND,i.inicio,COALESCE(i.fim,NOW())) segundos
            FROM ponto_pausas i JOIN uo_registros_ponto p ON p.id=i.turno".$where.' ORDER BY i.id', PDO::FETCH_ASSOC) as $i) {
            $pausas[$i['turno']][]=$i;
        }
        foreach ($registros as &$r) {
            $lista=$pausas[$r['id']] ?? [];
            $ultima=end($lista);
            $r['pausas']=$lista;
            $r['em_pausa']=$ultima && !$ultima['fim'] ? $ultima['tipo'] : null;
            $r['desconto']=array_sum(array_column($lista,'segundos'));
            $r['liquido']=max(0,$r['bruto']-$r['desconto']);
            $r['minutos_decorridos']=$r['duracao_minutos']=intdiv($r['liquido'],60);
        }
        return $registros;
    }
}
