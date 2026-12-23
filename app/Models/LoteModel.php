<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

final class LoteModel extends Model
{
    public const UNIDADES = ['un', 'kg', 'g', 'l', 'ml'];

    public static function decimal(mixed $valor): float
    {
        $numero = str_replace(',', '.', trim((string) $valor));
        if (!preg_match('/^\d{1,10}(?:\.\d{1,6})?$/D', $numero)) {
            throw new DomainException('Informe um valor não negativo com até seis casas decimais.');
        }
        return (float) $numero;
    }

    public static function converter(float $qtd, string $de, string $para): float
    {
        if ($de === $para) {
            return $qtd;
        }
        return match ($de . '/' . $para) {
            'g/kg', 'ml/l' => round($qtd / 1000, 6),
            'kg/g', 'l/ml' => $qtd * 1000,
            default => throw new DomainException("Unidades incompatíveis entre ficha ($de) e estoque ($para)."),
        };
    }

    public function listar(): array
    {
        return $this->db->query(
            'SELECT l.*, e.descricao, e.unidade, DATEDIFF(l.validade,CURDATE()) AS dias
             FROM uo_estoque_lotes l JOIN uo_estoque e ON e.id = l.produto_id
             WHERE l.quantidade > 0 ORDER BY l.validade IS NULL, l.validade, l.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function bloquear(int $id): array
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('A movimentação deve ocorrer em uma transação.');
        }
        $stmt = $this->db->prepare('SELECT quantidade, custo_medio FROM uo_estoque WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: throw new DomainException('Produto inexistente.');
    }

    private function lotes(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT *, validade < CURDATE() AS vencido FROM uo_estoque_lotes WHERE produto_id=?
             ORDER BY validade IS NULL, validade, id FOR UPDATE'
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function localizar(int $id, string $codigo, ?string $validade, bool $criar): ?int
    {
        if ($codigo === '') {
            if ($validade) {
                throw new DomainException('Informe o código do lote para registrar a validade.');
            }
            return null;
        }
        if (mb_strlen($codigo) > 64 || ($validade && (!preg_match('/^\d{4}-\d\d-\d\d$/D', $validade)
            || !checkdate((int) substr($validade,5,2), (int) substr($validade,8,2), (int) substr($validade,0,4))))) {
            throw new DomainException('Código de lote ou validade inválida.');
        }
        $stmt = $this->db->prepare('SELECT id, validade FROM uo_estoque_lotes WHERE produto_id=? AND codigo=? FOR UPDATE');
        $stmt->execute([$id, $codigo]);
        $lote = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($lote) {
            if ($validade && $lote['validade'] !== $validade) {
                throw new DomainException('A validade não confere com a do lote cadastrado.');
            }
            return (int) $lote['id'];
        }
        if (!$criar) {
            throw new DomainException('Lote não encontrado para este produto.');
        }
        $this->db->prepare('INSERT INTO uo_estoque_lotes (produto_id,codigo,validade) VALUES (?,?,?)')
            ->execute([$id, $codigo, $validade]);
        return (int) $this->db->lastInsertId();
    }

    public function movimentar(int $id, string $tipo, float $qtd, float $custo, string $motivo, ?int $usuario,
        ?int $fornecedor = null, string $codigo = '', ?string $validade = null, ?int $compraItem = null,
        ?int $pedidoItem = null): void
    {
        if (!in_array($tipo, ['entrada','saida','perda','ajuste'], true) || $qtd < 0 || $custo < 0
            || ($qtd == 0 && $tipo !== 'ajuste')) {
            throw new DomainException('Confira a operação, a quantidade e o custo.');
        }
        if (in_array($tipo, ['perda','ajuste'], true) && trim($motivo) === '') {
            throw new DomainException('Informe o motivo da perda ou da contagem.');
        }
        $produto = $this->bloquear($id);
        $loteId = $this->localizar($id, trim($codigo), $validade ?: null, $tipo === 'entrada');
        if ($tipo === 'entrada') {
            $this->aplicar($id, $loteId, $qtd, $tipo, $custo, $motivo, $usuario, $fornecedor, $pedidoItem, $compraItem);
            return;
        }

        $lotes = $this->lotes($id);
        $semLote = round((float) $produto['quantidade'] - array_sum(array_column($lotes, 'quantidade')), 6);
        if ($semLote < 0) {
            throw new DomainException('O saldo dos lotes excede o saldo físico. Confira o inventário.');
        }
        $lotes[] = ['id'=>null, 'quantidade'=>$semLote, 'vencido'=>false];
        foreach ($lotes as $lote) {
            $atual = $lote['id'] === null ? null : (int) $lote['id'];
            if (($tipo !== 'saida' || $loteId !== null) && $atual !== $loteId) {
                continue;
            }
            $saldo = (float) $lote['quantidade'];
            if ($tipo === 'ajuste') {
                $this->aplicar($id, $atual, round($qtd - $saldo, 6), $tipo, (float) $produto['custo_medio'], $motivo, $usuario);
                return;
            }
            if ($saldo <= 0 || ($tipo === 'saida' && $lote['vencido'])) {
                continue;
            }
            $usar = min($qtd, $saldo);
            $this->aplicar($id, $atual, -$usar, $tipo, (float) $produto['custo_medio'], $motivo, $usuario, null, $pedidoItem);
            $qtd = round($qtd - $usar, 6);
            if ($qtd <= 0) {
                return;
            }
        }
        throw new DomainException("Saldo insuficiente para o produto #{$id}. Confira o lote e a validade.");
    }

    public function devolver(int $id, int $item, float $quantidade, string $motivo, ?int $usuario): void
    {
        $produto = $this->bloquear($id);
        $stmt = $this->db->prepare(
            "SELECT lote_id,quantidade,valor_unitario FROM uo_estoque_movimentacoes
             WHERE pedido_item_id=? AND produto_id=? AND tipo='saida' FOR UPDATE"
        );
        $stmt->execute([$item, $id]);
        $origens = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$origens) {
            // Pedidos anteriores à migração não têm lotes identificados.
            $this->aplicar($id, null, $quantidade, 'entrada', (float) $produto['custo_medio'], $motivo, $usuario, null, $item);
            return;
        }
        foreach ($origens as $origem) {
            $this->aplicar($id, $origem['lote_id'] === null ? null : (int) $origem['lote_id'],
                (float) $origem['quantidade'], 'entrada', (float) $origem['valor_unitario'], $motivo, $usuario, null, $item);
        }
    }

    private function aplicar(int $id, ?int $lote, float $delta, string $tipo, float $valor, string $motivo,
        ?int $usuario, ?int $fornecedor = null, ?int $pedidoItem = null, ?int $compraItem = null): void
    {
        $produto = $this->bloquear($id);
        $antes = (float) $produto['quantidade'];
        $depois = round($antes + $delta, 6);
        if ($depois < 0) {
            throw new DomainException('Saldo insuficiente.');
        }
        $medio = (float) $produto['custo_medio'];
        if ($tipo === 'entrada' && $delta > 0) {
            $medio = round(($antes * $medio + $delta * $valor) / $depois, 6);
        }
        if ($lote !== null && $delta != 0) {
            $stmt = $this->db->prepare('UPDATE uo_estoque_lotes SET quantidade=quantidade+? WHERE id=? AND produto_id=?');
            $stmt->execute([$delta, $lote, $id]);
            if (!$stmt->rowCount()) {
                throw new DomainException('Não foi possível movimentar o lote.');
            }
        }
        $this->db->prepare('UPDATE uo_estoque SET quantidade=?, custo_medio=?, updated_at=NOW() WHERE id=?')
            ->execute([$depois, $medio, $id]);
        $this->db->prepare(
            'INSERT INTO uo_estoque_movimentacoes
             (produto_id,usuario_id,fornecedor_id,tipo,quantidade,valor_unitario,observacao,lote_id,pedido_item_id,compra_item_id,saldo_anterior,saldo_final,created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())'
        )->execute([$id,$usuario,$fornecedor,$tipo,abs($delta),$valor,$motivo,$lote,$pedidoItem,$compraItem,$antes,$depois]);
    }
}
