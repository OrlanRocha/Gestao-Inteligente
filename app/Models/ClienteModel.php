<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class ClienteModel extends Model
{
    public function all(?string $search = null): array
    {
        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $stmt = $this->db->prepare(
                'SELECT id, razao_social, documento, email, telefone, endereco, ativo, created_at
                 FROM uo_clientes
                 WHERE razao_social LIKE :t1 OR documento LIKE :t2 OR email LIKE :t3
                 ORDER BY razao_social ASC'
            );
            $stmt->bindValue(':t1', $term);
            $stmt->bindValue(':t2', $term);
            $stmt->bindValue(':t3', $term);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $sql = 'SELECT id, razao_social, documento, email, telefone, endereco, ativo, created_at
                FROM uo_clientes
                ORDER BY razao_social ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, razao_social, documento, email, telefone, endereco, ativo, created_at
             FROM uo_clientes
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByTelefone(string $telefone): ?array
    {
        $digits = preg_replace('/\D+/', '', $telefone) ?? '';
        if (strlen($digits) < 8) {
            return null;
        }
        $ultimos8 = substr($digits, -8);

        $rows = $this->db->query(
            'SELECT id, razao_social, documento, email, telefone, endereco, ativo
             FROM uo_clientes
             WHERE telefone IS NOT NULL AND telefone <> ""
             ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as $row) {
            $rowDigits = preg_replace('/\D+/', '', (string) ($row['telefone'] ?? '')) ?? '';
            if ($rowDigits !== '' && (str_ends_with($rowDigits, $ultimos8) || $rowDigits === $digits)) {
                return $row;
            }
        }

        return null;
    }

    public function upsertFromLoja(string $nome, string $telefone, ?string $email, ?string $endereco): ?int
    {
        $existente = $this->findByTelefone($telefone);
        if ($existente !== null) {
            $stmt = $this->db->prepare(
                'UPDATE uo_clientes
                 SET razao_social = :nome,
                     email = COALESCE(NULLIF(:email, ""), email),
                     endereco = COALESCE(NULLIF(:endereco, ""), endereco),
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $stmt->bindValue(':nome', trim($nome));
            $stmt->bindValue(':email', trim((string) ($email ?? '')));
            $stmt->bindValue(':endereco', trim((string) ($endereco ?? '')));
            $stmt->bindValue(':id', (int) $existente['id'], PDO::PARAM_INT);
            $stmt->execute();
            return (int) $existente['id'];
        }

        $digits = preg_replace('/\D+/', '', $telefone) ?? '';
        $docPseudo = 'W' . ($digits ?: (string) time());
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO uo_clientes (razao_social, documento, email, telefone, endereco, ativo, created_at, updated_at)
                 VALUES (:nome, :doc, :email, :tel, :end, 1, NOW(), NOW())'
            );
            $stmt->bindValue(':nome', trim($nome));
            $stmt->bindValue(':doc', substr($docPseudo, 0, 20));
            $stmt->bindValue(':email', trim((string) ($email ?? '')) ?: null);
            $stmt->bindValue(':tel', $digits ?: null);
            $stmt->bindValue(':end', trim((string) ($endereco ?? '')) ?: null);
            $stmt->execute();
            return (int) $this->db->lastInsertId();
        } catch (PDOException) {
            return null;
        }
    }

    public function create(array $dados): int
    {
        $sql = 'INSERT INTO uo_clientes (razao_social, documento, email, telefone, endereco, ativo, created_at, updated_at)
                VALUES (:razao_social, :documento, :email, :telefone, :endereco, 1, NOW(), NOW())';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':razao_social', trim((string) $dados['razao_social']));
            $stmt->bindValue(':documento', preg_replace('/\D+/', '', (string) $dados['documento']));
            $stmt->bindValue(':email', trim((string) ($dados['email'] ?? '')) ?: null);
            $stmt->bindValue(':telefone', (preg_replace('/\D+/', '', (string) ($dados['telefone'] ?? '')) ?: null));
            $stmt->bindValue(':endereco', trim((string) ($dados['endereco'] ?? '')) ?: null);
            $stmt->execute();
        } catch (PDOException $exception) {
            if ((int) $exception->getCode() === 23000) {
                throw new DomainException('Já existe um cliente cadastrado com este CPF/CNPJ.', 422, $exception);
            }
            throw $exception;
        }

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new DomainException('Cliente não encontrado.');
        }

        $sql = 'UPDATE uo_clientes
                SET razao_social = :razao_social,
                    documento = :documento,
                    email = :email,
                    telefone = :telefone,
                    endereco = :endereco,
                    updated_at = NOW()
                WHERE id = :id';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':razao_social', trim((string) ($dados['razao_social'] ?? $existing['razao_social'])));
            $stmt->bindValue(':documento', preg_replace('/\D+/', '', (string) ($dados['documento'] ?? $existing['documento'])));
            $stmt->bindValue(':email', trim((string) ($dados['email'] ?? $existing['email'])) ?: null);
            $stmt->bindValue(':telefone', (preg_replace('/\D+/', '', (string) ($dados['telefone'] ?? $existing['telefone'])) ?: null));
            $stmt->bindValue(':endereco', trim((string) ($dados['endereco'] ?? $existing['endereco'])) ?: null);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $exception) {
            if ((int) $exception->getCode() === 23000) {
                throw new DomainException('CPF/CNPJ já cadastrado para outro cliente.', 422, $exception);
            }
            throw $exception;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM uo_clientes WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
