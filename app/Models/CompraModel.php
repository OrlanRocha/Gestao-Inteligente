<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

final class CompraModel extends Model
{
    public function listar(): array
    {
        return $this->db->query(
            "SELECT c.id, c.status, c.criado_em, f.razao_social, i.id AS item_id, e.descricao, e.unidade,
                    i.quantidade, i.recebido, i.custo, i.quantidade - i.recebido AS restante
             FROM uo_compras c JOIN uo_compra_itens i ON i.compra_id=c.id
             JOIN uo_fornecedores f ON f.id=c.fornecedor_id JOIN uo_estoque e ON e.id=i.produto_id
             ORDER BY c.status IN ('aberta','parcial') DESC, c.id DESC, i.id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function transacao(callable $acao): mixed
    {
        $this->db->beginTransaction();
        try {
            $resultado = $acao();
            $this->db->commit();
            return $resultado;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function criar(int $fornecedor, array $itens, int $usuario, string $chave): int
    {
        return $this->transacao(function () use ($fornecedor, $itens, $usuario, $chave): int {
            (new RecebimentoModel($this->db))->reservarOperacao($chave);
            $ativo = $this->db->prepare('SELECT id FROM uo_fornecedores WHERE id=? AND ativo=1');
            $ativo->execute([$fornecedor]);
            if (!$itens || !$ativo->fetchColumn()) {
                throw new DomainException('Selecione o fornecedor e pelo menos um item.');
            }
            $this->db->prepare('INSERT INTO uo_compras (fornecedor_id,usuario_id) VALUES (?,?)')->execute([$fornecedor,$usuario]);
            $id = (int) $this->db->lastInsertId();
            $stmt = $this->db->prepare(
                'INSERT INTO uo_compra_itens (compra_id,produto_id,quantidade,custo) SELECT ?,id,?,? FROM uo_estoque WHERE id=? AND ativo=1'
            );
            foreach ($itens as $item) {
                $qtd = LoteModel::decimal($item['quantidade'] ?? '');
                $custo = LoteModel::decimal($item['custo'] ?? '');
                if ($qtd <= 0 || $custo <= 0) {
                    throw new DomainException('Quantidade e custo de compra devem ser positivos.');
                }
                $stmt->execute([$id, $qtd, $custo, (int) ($item['produto_id'] ?? 0)]);
                if (!$stmt->rowCount()) {
                    throw new DomainException('Produto indisponível para compra.');
                }
            }
            return $id;
        });
    }

    public function receber(int $compra, int $item, float $qtd, string $codigo, ?string $validade, int $usuario, string $chave): void
    {
        $this->transacao(function () use ($compra, $item, $qtd, $codigo, $validade, $usuario, $chave): void {
            (new RecebimentoModel($this->db))->reservarOperacao($chave);
            $stmt = $this->db->prepare(
                "SELECT fornecedor_id FROM uo_compras WHERE id=? AND status IN ('aberta','parcial') FOR UPDATE"
            );
            $stmt->execute([$compra]);
            $fornecedor = (int) $stmt->fetchColumn();
            $stmt = $this->db->prepare('SELECT *, quantidade-recebido AS restante FROM uo_compra_itens WHERE id=? AND compra_id=? FOR UPDATE');
            $stmt->execute([$item, $compra]);
            $linha = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$fornecedor || !$linha || $qtd <= 0 || $qtd > (float) $linha['restante']) {
                throw new DomainException('Confira o pedido de compra e a quantidade pendente.');
            }
            (new LoteModel($this->db))->movimentar((int) $linha['produto_id'], 'entrada', $qtd, (float) $linha['custo'],
                "Compra #{$compra}", $usuario, $fornecedor, $codigo, $validade, $item);
            (new FinanceiroModel($this->db))->registrarCompra($item);
            $this->db->prepare('UPDATE uo_compra_itens SET recebido=recebido+? WHERE id=?')->execute([$qtd,$item]);
            $this->db->prepare(
                "UPDATE uo_compras SET status=IF(EXISTS(SELECT 1 FROM uo_compra_itens WHERE compra_id=? AND recebido<quantidade),
                 'parcial','recebida'), atualizado_em=NOW() WHERE id=?"
            )->execute([$compra,$compra]);
        });
    }

    public function cancelar(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE uo_compras SET status='cancelada' WHERE id=? AND status='aberta'");
        $stmt->execute([$id]);
        if (!$stmt->rowCount()) {
            throw new DomainException('Só é possível cancelar compras sem recebimentos.');
        }
    }
}
