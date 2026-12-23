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

        $check = $this->db->prepare(
            "SELECT id FROM uo_registros_ponto WHERE colaborador_id = :colaborador_id AND status = 'aberto' LIMIT 1"
        );
        $check->bindValue(':colaborador_id', $colaboradorId, PDO::PARAM_INT);
        $check->execute();
        if ($check->fetch()) {
            throw new DomainException('Este colaborador já possui um turno em aberto.');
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
        $check = $this->db->prepare('SELECT id, inicio, status FROM uo_registros_ponto WHERE id = :id LIMIT 1');
        $check->bindValue(':id', $registroId, PDO::PARAM_INT);
        $check->execute();
        $registro = $check->fetch();

        if (!$registro) {
            throw new DomainException('Registro de ponto não encontrado.');
        }

        if ($registro['status'] === 'encerrado') {
            throw new DomainException('Este registro de ponto já foi encerrado.');
        }

        $sql = 'UPDATE uo_registros_ponto
                SET fim = :fim, status = :status, updated_at = NOW()
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':fim', $fim);
        $stmt->bindValue(':status', 'encerrado');
        $stmt->bindValue(':id', $registroId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function abertos(): array
    {
        $sql = "SELECT p.id, p.colaborador_id, u.nome AS colaborador_nome, p.inicio, p.observacao,
                       TIMESTAMPDIFF(MINUTE, p.inicio, NOW()) AS minutos_decorridos
                FROM uo_registros_ponto p
                LEFT JOIN uo_usuarios u ON u.id = p.colaborador_id
                WHERE p.status = 'aberto'
                ORDER BY p.inicio DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function todos(): array
    {
        $sql = 'SELECT p.id, p.colaborador_id, u.nome AS colaborador_nome, p.inicio, p.fim,
                       p.observacao, p.status,
                       TIMESTAMPDIFF(MINUTE, p.inicio, COALESCE(p.fim, NOW())) AS duracao_minutos
                FROM uo_registros_ponto p
                LEFT JOIN uo_usuarios u ON u.id = p.colaborador_id
                ORDER BY p.created_at DESC, p.id DESC';
        return $this->db->query($sql)->fetchAll();
    }
}
