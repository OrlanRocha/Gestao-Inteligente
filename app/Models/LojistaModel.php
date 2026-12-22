<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class LojistaModel extends Model
{
    public function all(?string $search = null): array
    {
        try {
            $base = 'SELECT l.*, p.nome AS plano_nome, p.valor_mensal, u.nome AS usuario_nome, u.email AS usuario_email
                     FROM lojistas l
                     LEFT JOIN planos p ON p.id = l.plano_id
                     LEFT JOIN usuarios u ON u.id = l.usuario_id';

            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $stmt = $this->db->prepare(
                    $base . ' WHERE l.nome_fantasia LIKE :t1 OR l.razao_social LIKE :t2 OR l.documento LIKE :t3 OR l.responsavel_nome LIKE :t4 OR l.email LIKE :t5
                              ORDER BY l.id DESC'
                );
                for ($i = 1; $i <= 5; $i++) {
                    $stmt->bindValue(':t' . $i, $term);
                }
                $stmt->execute();
                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            return $this->db->query($base . ' ORDER BY l.id DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM lojistas WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $fantasia = trim((string) ($data['nome_fantasia'] ?? ''));
        $razao = trim((string) ($data['razao_social'] ?? '')) ?: $fantasia;
        $doc = preg_replace('/\D+/', '', (string) ($data['documento'] ?? '')) ?? '';
        $resp = trim((string) ($data['responsavel_nome'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));

        if ($fantasia === '' || $doc === '' || $resp === '' || $email === '') {
            throw new DomainException('Preencha nome fantasia, CNPJ/CPF, responsável e e-mail.');
        }

        $status = in_array($data['status'] ?? 'ativo', ['ativo', 'trial', 'suspenso', 'cancelado'], true)
            ? (string) $data['status']
            : 'ativo';

        $usuarioId = !empty($data['usuario_id']) ? (int) $data['usuario_id'] : null;

        // Opcionalmente cria o usuário 'dono' para o lojista se senha foi informada
        if ($usuarioId === null && !empty($data['criar_usuario']) && !empty($data['senha_inicial'])) {
            $userModel = new UserModel($this->db);
            $usuarioId = $userModel->create([
                'nome' => $resp,
                'email' => $email,
                'cpf' => preg_replace('/\D+/', '', $doc),
                'perfil' => 'dono',
                'senha' => (string) $data['senha_inicial'],
            ]);
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO lojistas
                    (usuario_id, plano_id, nome_fantasia, razao_social, documento, responsavel_nome, email, telefone, endereco, limite_usuarios, status, vencimento, created_at, updated_at)
                 VALUES
                    (:uid, :plano_id, :fantasia, :razao, :doc, :resp, :email, :tel, :end, :lim, :status, :venc, NOW(), NOW())'
            );
            $stmt->bindValue(':uid', $usuarioId, $usuarioId ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':plano_id', !empty($data['plano_id']) ? (int) $data['plano_id'] : null, !empty($data['plano_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':fantasia', $fantasia);
            $stmt->bindValue(':razao', $razao);
            $stmt->bindValue(':doc', $doc);
            $stmt->bindValue(':resp', $resp);
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':tel', (preg_replace('/\D+/', '', (string) ($data['telefone'] ?? '')) ?: null));
            $stmt->bindValue(':end', trim((string) ($data['endereco'] ?? '')) ?: null);
            $stmt->bindValue(':lim', max(1, (int) ($data['limite_usuarios'] ?? 10)), PDO::PARAM_INT);
            $stmt->bindValue(':status', $status);
            $stmt->bindValue(':venc', trim((string) ($data['vencimento'] ?? '')) ?: null);
            $stmt->execute();

            $lojaId = (int) $this->db->lastInsertId();
            if ($usuarioId) {
                $this->db->prepare("UPDATE usuarios SET lojista_id = ? WHERE id = ? AND perfil = 'dono' AND lojista_id IS NULL")
                    ->execute([$lojaId, $usuarioId]);
            }
            return $lojaId;
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Já existe um lojista cadastrado com este CNPJ/CPF.', 422, $e);
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new DomainException('Lojista não encontrado.');
        }

        $fantasia = trim((string) ($data['nome_fantasia'] ?? $existing['nome_fantasia']));
        $razao = trim((string) ($data['razao_social'] ?? $existing['razao_social'])) ?: $fantasia;
        $doc = preg_replace('/\D+/', '', (string) ($data['documento'] ?? $existing['documento'])) ?? '';
        $resp = trim((string) ($data['responsavel_nome'] ?? $existing['responsavel_nome']));
        $email = strtolower(trim((string) ($data['email'] ?? $existing['email'])));
        $status = in_array($data['status'] ?? $existing['status'], ['ativo', 'trial', 'suspenso', 'cancelado'], true)
            ? (string) ($data['status'] ?? $existing['status'])
            : (string) $existing['status'];

        try {
            $stmt = $this->db->prepare(
                'UPDATE lojistas
                 SET plano_id = :plano_id,
                     nome_fantasia = :fantasia,
                     razao_social = :razao,
                     documento = :doc,
                     responsavel_nome = :resp,
                     email = :email,
                     telefone = :tel,
                     endereco = :end,
                     limite_usuarios = :lim,
                     suspenso_regua = IF(status = :novo_status, suspenso_regua, 0), status = :status,
                     vencimento = :venc,
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $stmt->bindValue(':plano_id', !empty($data['plano_id']) ? (int) $data['plano_id'] : null, !empty($data['plano_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':fantasia', $fantasia);
            $stmt->bindValue(':razao', $razao);
            $stmt->bindValue(':doc', $doc);
            $stmt->bindValue(':resp', $resp);
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':tel', (preg_replace('/\D+/', '', (string) ($data['telefone'] ?? '')) ?: null));
            $stmt->bindValue(':end', trim((string) ($data['endereco'] ?? '')) ?: null);
            $stmt->bindValue(':lim', max(1, (int) ($data['limite_usuarios'] ?? $existing['limite_usuarios'])), PDO::PARAM_INT);
            $stmt->bindValue(':status', $status);
            $stmt->bindValue(':venc', trim((string) ($data['vencimento'] ?? '')) ?: null);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':novo_status', $status);
            $stmt->execute();
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Este CNPJ/CPF já está vinculado a outro lojista.', 422, $e);
            }
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM lojistas WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function resumoPorStatus(): array
    {
        try {
            $rows = $this->db->query(
                'SELECT status, COUNT(*) AS total FROM lojistas GROUP BY status'
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $res = ['ativo' => 0, 'trial' => 0, 'suspenso' => 0, 'cancelado' => 0];
            foreach ($rows as $r) {
                $k = (string) ($r['status'] ?? '');
                if (isset($res[$k])) {
                    $res[$k] = (int) $r['total'];
                }
            }
            return $res;
        } catch (PDOException) {
            return ['ativo' => 0, 'trial' => 0, 'suspenso' => 0, 'cancelado' => 0];
        }
    }
}
