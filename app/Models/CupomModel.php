<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class CupomModel extends Model
{
    public function all(): array
    {
        try {
            return $this->db->query(
                'SELECT * FROM uo_cupons_desconto ORDER BY ativo DESC, id DESC'
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM uo_cupons_desconto WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByCodigo(string $codigo): ?array
    {
        $cod = strtoupper(trim($codigo));
        if ($cod === '') {
            return null;
        }
        try {
            $stmt = $this->db->prepare('SELECT * FROM uo_cupons_desconto WHERE codigo = :cod LIMIT 1' . ($this->db->inTransaction() ? ' FOR UPDATE' : ''));
            $stmt->bindValue(':cod', $cod);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    public function create(array $dados): int
    {
        $codigo = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($dados['codigo'] ?? '')));
        if ($codigo === '') {
            throw new DomainException('Informe um código válido para o cupom (apenas letras e números).');
        }
        $tipo = in_array($dados['tipo'] ?? 'percentual', ['percentual', 'fixo', 'frete_gratis'], true)
            ? (string) $dados['tipo']
            : 'percentual';
        $valor = max(0.0, (float) str_replace(',', '.', (string) ($dados['valor'] ?? 0)));
        if ($tipo === 'percentual' && $valor > 100) {
            $valor = 100.0;
        }
        $pedidoMinimo = max(0.0, (float) str_replace(',', '.', (string) ($dados['pedido_minimo'] ?? 0)));
        $limiteUsos = max(0, (int) ($dados['limite_usos'] ?? 0));
        $validade = trim((string) ($dados['validade'] ?? '')) ?: null;
        $ativo = !empty($dados['ativo']) ? 1 : 0;

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO uo_cupons_desconto (codigo, descricao, tipo, valor, pedido_minimo, limite_usos, validade, ativo, created_at, updated_at)
                 VALUES (:codigo, :descricao, :tipo, :valor, :pedido_minimo, :limite_usos, :validade, :ativo, NOW(), NOW())'
            );
            $stmt->bindValue(':codigo', $codigo);
            $stmt->bindValue(':descricao', trim((string) ($dados['descricao'] ?? $codigo)));
            $stmt->bindValue(':tipo', $tipo);
            $stmt->bindValue(':valor', $valor);
            $stmt->bindValue(':pedido_minimo', $pedidoMinimo);
            $stmt->bindValue(':limite_usos', $limiteUsos, PDO::PARAM_INT);
            $stmt->bindValue(':validade', $validade, $validade === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Já existe um cupom cadastrado com este código.', 422, $e);
            }
            throw $e;
        }

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new DomainException('Cupom não encontrado.');
        }

        $codigo = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($dados['codigo'] ?? $existing['codigo'])));
        if ($codigo === '') {
            throw new DomainException('Informe um código válido para o cupom.');
        }
        $tipo = in_array($dados['tipo'] ?? $existing['tipo'], ['percentual', 'fixo', 'frete_gratis'], true)
            ? (string) ($dados['tipo'] ?? $existing['tipo'])
            : (string) $existing['tipo'];
        $valor = max(0.0, (float) str_replace(',', '.', (string) ($dados['valor'] ?? $existing['valor'])));
        if ($tipo === 'percentual' && $valor > 100) {
            $valor = 100.0;
        }
        $pedidoMinimo = max(0.0, (float) str_replace(',', '.', (string) ($dados['pedido_minimo'] ?? $existing['pedido_minimo'])));
        $limiteUsos = max(0, (int) ($dados['limite_usos'] ?? $existing['limite_usos']));
        $validade = array_key_exists('validade', $dados)
            ? (trim((string) $dados['validade']) ?: null)
            : ($existing['validade'] ?: null);
        $ativo = array_key_exists('ativo', $dados) ? (!empty($dados['ativo']) ? 1 : 0) : (int) $existing['ativo'];

        try {
            $stmt = $this->db->prepare(
                'UPDATE uo_cupons_desconto
                 SET codigo = :codigo,
                     descricao = :descricao,
                     tipo = :tipo,
                     valor = :valor,
                     pedido_minimo = :pedido_minimo,
                     limite_usos = :limite_usos,
                     validade = :validade,
                     ativo = :ativo,
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $stmt->bindValue(':codigo', $codigo);
            $stmt->bindValue(':descricao', trim((string) ($dados['descricao'] ?? $existing['descricao'])));
            $stmt->bindValue(':tipo', $tipo);
            $stmt->bindValue(':valor', $valor);
            $stmt->bindValue(':pedido_minimo', $pedidoMinimo);
            $stmt->bindValue(':limite_usos', $limiteUsos, PDO::PARAM_INT);
            $stmt->bindValue(':validade', $validade, $validade === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Este código já pertence a outro cupom.', 422, $e);
            }
            throw $e;
        }
    }

    public function toggleAtivo(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE uo_cupons_desconto SET ativo = IF(ativo = 1, 0, 1), updated_at = NOW() WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM uo_cupons_desconto WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function registrarUso(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE uo_cupons_desconto SET usos_atuais = usos_atuais + 1
             WHERE id = ? AND ativo = 1 AND (limite_usos = 0 OR usos_atuais < limite_usos)'
        );
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Cupom indisponível.');
        }
    }

    /** Valida cupom e calcula desconto / frete grátis para a /loja */
    public function validarParaPedido(string $codigo, float $subtotal, float $frete): array
    {
        $cupom = $this->findByCodigo($codigo);
        if ($cupom === null || !(bool) $cupom['ativo']) {
            return ['ok' => false, 'erro' => 'Cupom inválido ou desativado.'];
        }
        if (!empty($cupom['validade']) && strtotime((string) $cupom['validade'] . ' 23:59:59') < time()) {
            return ['ok' => false, 'erro' => 'Este cupom já expirou.'];
        }
        $limite = (int) ($cupom['limite_usos'] ?? 0);
        if ($limite > 0 && (int) ($cupom['usos_atuais'] ?? 0) >= $limite) {
            return ['ok' => false, 'erro' => 'Este cupom atingiu o limite máximo de usos.'];
        }
        $minimo = (float) ($cupom['pedido_minimo'] ?? 0);
        if ($minimo > 0 && $subtotal < $minimo) {
            return [
                'ok' => false,
                'erro' => sprintf('Este cupom exige pedido mínimo de R$ %s.', number_format($minimo, 2, ',', '.')),
            ];
        }

        $desconto = 0.0;
        $freteGratis = false;
        $tipo = (string) $cupom['tipo'];
        $valor = (float) $cupom['valor'];

        if ($tipo === 'percentual') {
            $desconto = round($subtotal * ($valor / 100), 2);
        } elseif ($tipo === 'fixo') {
            $desconto = round(min($subtotal, $valor), 2);
        } elseif ($tipo === 'frete_gratis') {
            $freteGratis = true;
            $desconto = 0.0;
        }

        return [
            'ok' => true,
            'id' => (int) $cupom['id'],
            'codigo' => (string) $cupom['codigo'],
            'descricao' => (string) $cupom['descricao'],
            'tipo' => $tipo,
            'valor' => $valor,
            'desconto' => $desconto,
            'frete_gratis' => $freteGratis,
            'mensagem' => $freteGratis
                ? sprintf('Cupom %s aplicado! Você ganhou Frete Grátis.', $cupom['codigo'])
                : sprintf('Cupom %s aplicado! Desconto de R$ %s.', $cupom['codigo'], number_format($desconto, 2, ',', '.')),
        ];
    }
}
