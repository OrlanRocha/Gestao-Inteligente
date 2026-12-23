<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class FornecedorModel extends Model
{
    public function all(?string $search = null): array
    {
        try {
            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $stmt = $this->db->prepare(
                    'SELECT id, razao_social, nome_fantasia, cnpj, categoria, telefone, email, endereco, observacoes, ativo, created_at, updated_at
                     FROM uo_fornecedores
                     WHERE razao_social LIKE :t1 OR nome_fantasia LIKE :t2 OR cnpj LIKE :t3 OR categoria LIKE :t4
                     ORDER BY razao_social ASC'
                );
                $stmt->bindValue(':t1', $term);
                $stmt->bindValue(':t2', $term);
                $stmt->bindValue(':t3', $term);
                $stmt->bindValue(':t4', $term);
                $stmt->execute();
                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            return $this->db->query(
                'SELECT id, razao_social, nome_fantasia, cnpj, categoria, telefone, email, endereco, observacoes, ativo, created_at, updated_at
                 FROM uo_fornecedores
                 ORDER BY razao_social ASC'
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function ativos(): array
    {
        try {
            return $this->db->query(
                'SELECT id, razao_social, nome_fantasia, cnpj, categoria
                 FROM uo_fornecedores
                 WHERE ativo = 1
                 ORDER BY razao_social ASC'
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM uo_fornecedores WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $razao = trim((string) ($data['razao_social'] ?? ''));
        $cnpj = preg_replace('/\D+/', '', (string) ($data['cnpj'] ?? '')) ?? '';
        if ($razao === '' || $cnpj === '') {
            throw new DomainException('Informe a razão social e o CNPJ do fornecedor.');
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO uo_fornecedores (razao_social, nome_fantasia, cnpj, categoria, telefone, email, endereco, observacoes, ativo, created_at, updated_at)
                 VALUES (:razao, :fantasia, :cnpj, :categoria, :telefone, :email, :endereco, :obs, 1, NOW(), NOW())'
            );
            $stmt->bindValue(':razao', $razao);
            $stmt->bindValue(':fantasia', trim((string) ($data['nome_fantasia'] ?? '')) ?: null);
            $stmt->bindValue(':cnpj', $cnpj);
            $stmt->bindValue(':categoria', trim((string) ($data['categoria'] ?? 'Geral')) ?: 'Geral');
            $stmt->bindValue(':telefone', (preg_replace('/\D+/', '', (string) ($data['telefone'] ?? '')) ?: null));
            $stmt->bindValue(':email', trim((string) ($data['email'] ?? '')) ?: null);
            $stmt->bindValue(':endereco', trim((string) ($data['endereco'] ?? '')) ?: null);
            $stmt->bindValue(':obs', trim((string) ($data['observacoes'] ?? '')) ?: null);
            $stmt->execute();

            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Já existe um fornecedor cadastrado com este CNPJ.', 422, $e);
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new DomainException('Fornecedor não encontrado.');
        }

        $razao = trim((string) ($data['razao_social'] ?? $existing['razao_social']));
        $cnpj = preg_replace('/\D+/', '', (string) ($data['cnpj'] ?? $existing['cnpj'])) ?? '';
        if ($razao === '' || $cnpj === '') {
            throw new DomainException('Razão social e CNPJ são obrigatórios.');
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE uo_fornecedores
                 SET razao_social = :razao,
                     nome_fantasia = :fantasia,
                     cnpj = :cnpj,
                     categoria = :categoria,
                     telefone = :telefone,
                     email = :email,
                     endereco = :endereco,
                     observacoes = :obs,
                     ativo = :ativo,
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $stmt->bindValue(':razao', $razao);
            $stmt->bindValue(':fantasia', trim((string) ($data['nome_fantasia'] ?? '')) ?: null);
            $stmt->bindValue(':cnpj', $cnpj);
            $stmt->bindValue(':categoria', trim((string) ($data['categoria'] ?? 'Geral')) ?: 'Geral');
            $stmt->bindValue(':telefone', (preg_replace('/\D+/', '', (string) ($data['telefone'] ?? '')) ?: null));
            $stmt->bindValue(':email', trim((string) ($data['email'] ?? '')) ?: null);
            $stmt->bindValue(':endereco', trim((string) ($data['endereco'] ?? '')) ?: null);
            $stmt->bindValue(':obs', trim((string) ($data['observacoes'] ?? '')) ?: null);
            $stmt->bindValue(':ativo', isset($data['ativo']) ? (int) (bool) $data['ativo'] : (int) $existing['ativo'], PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Este CNPJ já está vinculado a outro fornecedor.', 422, $e);
            }
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM uo_fornecedores WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
