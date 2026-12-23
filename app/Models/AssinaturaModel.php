<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

class AssinaturaModel extends Model
{
    public function all(): array
    {
        $sql = 'SELECT a.id, a.lojista_id AS cliente_id, c.nome_fantasia AS cliente_nome,
                       a.plano_id, a.plano, a.valor_mensal, a.status,
                       a.inicio_vigencia, a.fim_vigencia, a.created_at
                FROM assinaturas a
                LEFT JOIN lojistas c ON c.id = a.lojista_id
                ORDER BY a.inicio_vigencia DESC, a.id DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function create(array $dados): int
    {
        $status = in_array($dados['status'] ?? 'ativa', ['ativa', 'suspensa', 'cancelada'], true)
            ? (string) $dados['status']
            : 'ativa';

        $planoId = !empty($dados['plano_id']) ? (int) $dados['plano_id'] : null;
        $planoNome = trim((string) ($dados['plano'] ?? ''));
        $valorMensal = (float) ($dados['valor_mensal'] ?? 0);

        if ($planoId !== null) {
            $pStmt = $this->db->prepare('SELECT nome, valor_mensal FROM planos WHERE id = :id LIMIT 1');
            $pStmt->bindValue(':id', $planoId, PDO::PARAM_INT);
            $pStmt->execute();
            $plano = $pStmt->fetch();
            if ($plano) {
                if ($planoNome === '') {
                    $planoNome = (string) $plano['nome'];
                }
                if ($valorMensal <= 0) {
                    $valorMensal = (float) $plano['valor_mensal'];
                }
            }
        }

        if ($planoNome === '') {
            throw new DomainException('Selecione um plano válido.');
        }

        $cliente=$this->db->prepare('SELECT id FROM lojistas WHERE id=?');
        $cliente->execute([(int)$dados['cliente_id']]);
        if (!$cliente->fetchColumn()) throw new DomainException('Selecione um lojista existente.');
        $sql = 'INSERT INTO assinaturas
                (lojista_id, plano_id, plano, valor_mensal, status, inicio_vigencia, fim_vigencia, created_at, updated_at)
                VALUES
                (:cliente_id, :plano_id, :plano, :valor_mensal, :status, :inicio_vigencia, :fim_vigencia, NOW(), NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':cliente_id', (int) $dados['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':plano_id', $planoId, $planoId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':plano', $planoNome);
        $stmt->bindValue(':valor_mensal', $valorMensal);
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':inicio_vigencia', $dados['inicio_vigencia']);
        $fim = !empty($dados['fim_vigencia']) ? (string) $dados['fim_vigencia'] : null;
        $stmt->bindValue(':fim_vigencia', $fim, $fim === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    public function atualizarStatus(int $id, string $status): void
    {
        if (!in_array($status, ['ativa', 'suspensa', 'cancelada'], true)) {
            throw new DomainException('Status de assinatura inválido.');
        }

        $stmt = $this->db->prepare('UPDATE assinaturas SET suspensa_regua = 0, status = :status, updated_at = NOW() WHERE id = :id');
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM assinaturas WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
