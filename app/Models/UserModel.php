<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class UserModel extends Model
{
    private function validarPerfil(string $perfil): string
    {
        if (!in_array($perfil, (new PerfilModel($this->db))->codigosValidos(), true)) {
            throw new DomainException('Perfil inválido.');
        }
        return $perfil;
    }

    public function lojaAtual(): ?array
    {
        return $this->db->query(
            'SELECT l.id, l.usuario_id, l.status, l.suspenso_regua FROM lojistas l
             WHERE l.id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)'
        )->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Uma instalação opera uma única loja. Nunca escolhe entre lojistas por ordem de cadastro. */
    public function contaDaInstalacao(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.nome, u.email, u.perfil, u.lojista_id, u.unidade_id, u.senha, DATABASE() AS base
             FROM usuarios u JOIN perfis_permissoes p ON p.codigo = u.perfil
             WHERE u.id = ? AND u.ativo = 1'
        );
        $stmt->execute([$id]);
        $conta = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$conta) {
            return null;
        }
        $lojaId = 0;
        if ($conta['perfil']==='suporte_gein' && $conta['lojista_id']!==null) return null;
        if (!in_array($conta['perfil'],['admin','suporte_gein'],true)) {
            $loja = $this->lojaAtual();
            $conta['somente_plano'] = $conta['perfil']==='dono' && !empty($loja['suspenso_regua']) && $loja['status']==='suspenso';
            if (!$loja || (!$conta['somente_plano'] && !in_array($loja['status'], ['ativo', 'trial'], true))) {
                return null;
            }
            $lojaId = (int) $loja['id'];
            if ((int) $conta['lojista_id'] !== $lojaId
                || ($conta['perfil'] === 'dono' && (int) $loja['usuario_id'] !== $id)) {
                return null;
            }
            $conflito = $this->db->prepare(
                'SELECT 1 FROM lojistas WHERE usuario_id = ? AND id <> ?
                 UNION ALL SELECT 1 FROM motoboys WHERE usuario_id = ? AND (lojista_id IS NULL OR lojista_id <> ? OR (ativo = 0 AND ? = 1)) LIMIT 1'
            );
            $conflito->execute([$id, $lojaId, $id, $lojaId, (int)($conta['perfil']==='entregador')]);
            if ($conflito->fetchColumn()) {
                return null;
            }
        }
        $conta['assinatura'] = hash('sha256', serialize([
            $conta['base'], $lojaId, $id, $conta['perfil'], $conta['senha'], $conta['email'],
        ]));
        unset($conta['senha'], $conta['base']);
        return $conta;
    }

    public function all(): array
    {
        $sql = 'SELECT id, nome, cpf, email, perfil, ativo, lojista_id, created_at, updated_at
                FROM uo_usuarios
                ORDER BY nome ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function ativos(): array
    {
        $sql = 'SELECT id, nome, email, perfil
                FROM uo_usuarios
                WHERE ativo = 1 AND lojista_id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)
                ORDER BY nome ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nome, cpf, email, perfil, ativo, lojista_id, created_at, updated_at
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

        $perfil = $this->validarPerfil((string) ($data['perfil'] ?? 'operador'));

        $ativo = isset($data['ativo']) ? (int) ((bool) $data['ativo']) : 1;

        $lojaId = in_array($perfil, ['admin', 'dono'], true) ? null : ($this->lojaAtual()['id'] ?? null);
        if (!$lojaId && !in_array($perfil, ['admin', 'dono'], true)) {
            throw new DomainException('Defina a loja desta instalação antes de cadastrar a equipe.');
        }
        $this->invalidarLinks($email);
        $sql = 'INSERT INTO usuarios (unidade_id, lojista_id, nome, cpf, email, senha, perfil, ativo, created_at, updated_at)
                VALUES (gein_unidade(), :loja, :nome, :cpf, :email, :senha, :perfil, :ativo, NOW(), NOW())';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':loja', $lojaId, $lojaId ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':nome', trim((string) $data['nome']));
            $stmt->bindValue(':cpf', $cpf, $cpf === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':senha', password_hash((string) $data['senha'], PASSWORD_DEFAULT));
            $stmt->bindValue(':perfil', $perfil);
            $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
            $criar=function () use ($stmt) {
                $stmt->execute();
                return (int)$this->db->lastInsertId();
            };
            return $lojaId && $ativo ? (new RecursosModel($this->db))->reservar('usuarios',$criar) : $criar();
        } catch (PDOException $exception) {
            if ((int) $exception->getCode() === 23000) {
                throw new DomainException('E-mail ou CPF já cadastrado no sistema.', 422, $exception);
            }
            throw $exception;
        }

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

        $perfil = $this->validarPerfil((string) ($data['perfil'] ?? $existing['perfil']));

        $ativo = array_key_exists('ativo', $data) ? (int) ((bool) $data['ativo']) : (int) $existing['ativo'];

        if ($existing['email'] !== $email || !$ativo) {
            $this->invalidarLinks($existing['email']);
        }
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
        if ($ativo && !$existing['ativo'] && $perfil!=='admin') {
            (new RecursosModel($this->db))->reservar('usuarios',fn()=>$stmt->execute());
        } else {
            $stmt->execute();
        }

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

    private function invalidarLinks(string $email): void
    {
        $this->db->prepare('UPDATE password_resets SET used_at = NOW() WHERE email = ? AND used_at IS NULL')
            ->execute([$email]);
    }

    public function updatePassword(int $id, string $plainPassword): void
    {
        $conta = $this->find($id);
        if ($conta) {
            $this->invalidarLinks($conta['email']);
        }
        $stmt = $this->db->prepare('UPDATE usuarios SET senha = :senha, updated_at = NOW() WHERE id = :id');
        $stmt->bindValue(':senha', password_hash($plainPassword, PASSWORD_DEFAULT));
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function createPasswordReset(string $email): ?string
    {
        $user = $this->findByEmail($email);
        if (!$user || !$user['ativo']) {
            return null;
        }

        $token = bin2hex(random_bytes(24));
        $stmt = $this->db->prepare(
            'INSERT INTO password_resets (email, token, expires_at, created_at)
             VALUES (:email, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())'
        );
        $stmt->bindValue(':email', $user['email']);
        $stmt->bindValue(':token', hash('sha256', $token));
        $stmt->execute();

        return $token;
    }

    public function resetPasswordByToken(string $token, string $newPassword): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT u.id, u.email FROM usuarios u JOIN password_resets r ON r.email = u.email
                 WHERE r.token = ? AND r.used_at IS NULL AND r.expires_at >= NOW() AND u.ativo = 1
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([hash('sha256', trim($token))]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                $this->db->rollBack();
                return false;
            }
            $this->updatePassword((int) $user['id'], $newPassword);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
