<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class UserModel extends Model
{
    public function all(): array
    {
        $sql = 'SELECT id, nome, cpf, email, perfil, ativo, created_at, updated_at
                FROM usuarios
                ORDER BY nome ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function ativos(): array
    {
        $sql = 'SELECT id, nome, email, perfil
                FROM usuarios
                WHERE ativo = 1
                ORDER BY nome ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nome, cpf, email, perfil, ativo, created_at, updated_at
             FROM usuarios
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nome, cpf, email, senha, perfil, ativo, created_at
             FROM usuarios
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->bindValue(':email', strtolower(trim($email)));
        $stmt->execute();
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function authenticate(string $email, string $plainPassword): ?array
    {
        $user = $this->findByEmail($email);
        if (!$user || !(bool) $user['ativo']) {
            return null;
        }

        $storedHash = (string) $user['senha'];
        $valid = false;
        $needsRehash = false;

        if (password_verify($plainPassword, $storedHash)) {
            $valid = true;
            $needsRehash = password_needs_rehash($storedHash, PASSWORD_DEFAULT);
        } elseif (strlen($storedHash) === 40 && ctype_xdigit($storedHash) && hash_equals(strtolower($storedHash), sha1($plainPassword))) {
            // Compatibilidade com senhas legadas em SHA-1, atualizando automaticamente para password_hash
            $valid = true;
            $needsRehash = true;
        }

        if (!$valid) {
            return null;
        }

        if ($needsRehash) {
            $this->updatePassword((int) $user['id'], $plainPassword);
        }

        unset($user['senha']);
        return $user;
    }

    public function create(array $data): int
    {
        $email = strtolower(trim((string) $data['email']));
        if ($this->findByEmail($email) !== null) {
            throw new DomainException('Já existe um usuário cadastrado com este e-mail.');
        }

        $cpf = isset($data['cpf']) && trim((string) $data['cpf']) !== ''
            ? preg_replace('/\D+/', '', (string) $data['cpf'])
            : null;

        $perfil = in_array($data['perfil'] ?? 'operador', ['admin', 'dono', 'gerente', 'operador', 'cozinha', 'entregador'], true)
            ? (string) $data['perfil']
            : 'operador';

        $ativo = isset($data['ativo']) ? (int) ((bool) $data['ativo']) : 1;

        $sql = 'INSERT INTO usuarios (nome, cpf, email, senha, perfil, ativo, created_at, updated_at)
                VALUES (:nome, :cpf, :email, :senha, :perfil, :ativo, NOW(), NOW())';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':nome', trim((string) $data['nome']));
            $stmt->bindValue(':cpf', $cpf, $cpf === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':senha', password_hash((string) $data['senha'], PASSWORD_DEFAULT));
            $stmt->bindValue(':perfil', $perfil);
            $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $exception) {
            if ((int) $exception->getCode() === 23000) {
                throw new DomainException('E-mail ou CPF já cadastrado no sistema.', 422, $exception);
            }
            throw $exception;
        }

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new DomainException('Usuário não encontrado.');
        }

        $email = strtolower(trim((string) ($data['email'] ?? $existing['email'])));
        $owner = $this->findByEmail($email);
        if ($owner !== null && (int) $owner['id'] !== $id) {
            throw new DomainException('Este e-mail já está em uso por outro usuário.');
        }

        $cpf = array_key_exists('cpf', $data)
            ? (trim((string) $data['cpf']) !== '' ? preg_replace('/\D+/', '', (string) $data['cpf']) : null)
            : $existing['cpf'];

        $perfil = in_array($data['perfil'] ?? $existing['perfil'], ['admin', 'dono', 'gerente', 'operador', 'cozinha', 'entregador'], true)
            ? (string) ($data['perfil'] ?? $existing['perfil'])
            : (string) $existing['perfil'];

        $ativo = array_key_exists('ativo', $data) ? (int) ((bool) $data['ativo']) : (int) $existing['ativo'];

        $sql = 'UPDATE usuarios
                SET nome = :nome,
                    cpf = :cpf,
                    email = :email,
                    perfil = :perfil,
                    ativo = :ativo,
                    updated_at = NOW()
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':nome', trim((string) ($data['nome'] ?? $existing['nome'])));
        $stmt->bindValue(':cpf', $cpf, $cpf === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':perfil', $perfil);
        $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        if (!empty($data['senha'])) {
            $this->updatePassword($id, (string) $data['senha']);
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM usuarios WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function updatePassword(int $id, string $plainPassword): void
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET senha = :senha, updated_at = NOW() WHERE id = :id');
        $stmt->bindValue(':senha', password_hash($plainPassword, PASSWORD_DEFAULT));
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function createPasswordReset(string $email): ?string
    {
        $user = $this->findByEmail($email);
        if ($user === null) {
            return null;
        }

        $token = bin2hex(random_bytes(24));
        $stmt = $this->db->prepare(
            'INSERT INTO password_resets (email, token, expires_at, created_at)
             VALUES (:email, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())'
        );
        $stmt->bindValue(':email', $user['email']);
        $stmt->bindValue(':token', $token);
        $stmt->execute();

        return $token;
    }

    public function resetPasswordByToken(string $token, string $newPassword): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id, email FROM password_resets
             WHERE token = :token AND used_at IS NULL AND expires_at >= NOW()
             LIMIT 1'
        );
        $stmt->bindValue(':token', trim($token));
        $stmt->execute();
        $reset = $stmt->fetch();

        if (!$reset) {
            return false;
        }

        $user = $this->findByEmail((string) $reset['email']);
        if (!$user) {
            return false;
        }

        $this->updatePassword((int) $user['id'], $newPassword);

        $mark = $this->db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id');
        $mark->bindValue(':id', (int) $reset['id'], PDO::PARAM_INT);
        $mark->execute();

        return true;
    }
}
