<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

final class RecebimentoModel extends Model
{
    public const array FORMAS = [
        'dinheiro' => 'Dinheiro', 'pix' => 'PIX',
        'cartao_debito' => 'Débito', 'cartao_credito' => 'Crédito', 'vale_refeicao' => 'Vale-refeição',
    ];

    public function movimentos(int $pedido): array
    {
        $stmt = $this->db->prepare(
            'SELECT forma_pagamento, valor, criado_em, caixa_id, usuario_id
             FROM uo_pedido_pagamentos WHERE pedido_id = ? ORDER BY id'
        );
        $stmt->execute([$pedido]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function extratoCaixa(int $caixa): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.numero_pedido, r.pedido_id, r.criado_em, r.forma_pagamento, r.valor
             FROM uo_pedido_pagamentos r JOIN uo_pedidoloja p ON p.id = r.pedido_id
             WHERE r.caixa_id = ? ORDER BY r.id DESC'
        );
        $stmt->execute([$caixa]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function pendentes(): array
    {
        return $this->db->query(
            "SELECT id, numero_pedido, tipo, cliente_nome, mesa_comanda, total, valor_pago, status, forma_pagamento,
                    (SELECT chave FROM gateway_cobrancas WHERE reserva=CONCAT('venda-',uo_pedidoloja.id)) gateway,
                    (SELECT estado FROM uo_pix_cobrancas WHERE ativo=uo_pedidoloja.id) pix_estado
             FROM uo_pedidoloja WHERE pagamento_status IN ('pendente','parcial')
             AND status <> 'cancelado' AND total > 0 ORDER BY id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // A chave é consumida na mesma transação do pedido, lançamento ou recebimento.
    public function reservarOperacao(string $chave): void
    {
        if (!$this->db->inTransaction() || !preg_match('/^[a-zA-Z0-9_-]{16,128}$/D', $chave)) {
            throw new DomainException('Identificador da operação inválido. Atualize a página.');
        }
        try {
            $this->db->prepare('INSERT INTO operacoes_pdv (chave) VALUES (?)')->execute([hash('sha256', $chave)]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Operação já registrada. Confira o pedido antes de repetir.');
            }
            throw $e;
        }
    }

    public function receber(int $pedido, int $operador, array $valores, string $chave, bool $concluir = false): void
    {
        $this->db->beginTransaction();
        try {
            $this->reservarOperacao($chave);
            $this->lancar($pedido, $operador, $valores, $concluir);
            $this->db->commit();
        } catch (\Throwable $erro) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $erro;
        }
    }

    private static function centavos(string $texto): int
    {
        $texto = trim($texto);
        if ($texto === '') {
            return 0;
        }
        if (!preg_match('/^([0-9]{1,10})(?:[.,]([0-9]{1,2}))?$/D', $texto, $partes)) {
            throw new DomainException('Informe valores positivos com até duas casas decimais.');
        }
        return (int) $partes[1] * 100 + (int) str_pad($partes[2] ?? '', 2, '0');
    }

    public function lancar(int $pedido, int $operador, array $valores, bool $concluir): void
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('Recebimento exige transação.');
        }
        $stmt = $this->db->prepare('SELECT * FROM uo_pedidoloja WHERE id = ? FOR UPDATE');
        $stmt->execute([$pedido]);
        $venda = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$venda || $venda['status'] === 'cancelado' || !in_array($venda['pagamento_status'], ['pendente', 'parcial'], true)) {
            throw new DomainException('Pedido indisponível para recebimento.');
        }
        $caixa = (new CaixaModel($this->db))->bloquearAberta($operador);
        (new PixModel($this->db))->verificarLivre($pedido);
        $parcelas = [];
        foreach ($valores as $forma => $valor) {
            if (!isset(self::FORMAS[$forma]) || !is_scalar($valor)) {
                throw new DomainException('Forma ou valor de pagamento inválido.');
            }
            $quantia = self::centavos((string) $valor);
            if ($quantia > 0) {
                $parcelas[$forma] = $quantia;
            }
        }
        $total = self::centavos($venda['total']);
        $pago = self::centavos($venda['valor_pago']) + array_sum($parcelas);
        if (!$parcelas || $pago > $total) {
            throw new DomainException('Informe um recebimento positivo sem ultrapassar o saldo do pedido.');
        }
        $quitado = $pago === $total;
        if ($concluir && !$quitado) {
            throw new DomainException('Para concluir, receba o saldo integral ou desmarque a conclusão.');
        }
        $inserir = $this->db->prepare(
            'INSERT INTO uo_pedido_pagamentos (pedido_id, caixa_id, usuario_id, forma_pagamento, valor) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($parcelas as $forma => $centavos) {
            $inserir->execute([$pedido, $caixa['id'], $operador, $forma, $centavos / 100]);
        }
        $this->db->prepare(
            "UPDATE uo_pedidoloja SET valor_pago = ?, pagamento_status = ?, pago_em = IF(?, NOW(), NULL),
             forma_pagamento = ?, caixa_id = COALESCE(caixa_id, ?), status = IF(?, 'concluido', status), updated_at = NOW()
             WHERE id = ?"
        )->execute([$pago / 100, $quitado ? 'pago' : 'parcial', (int) $quitado,
            array_key_first($parcelas), $caixa['id'], (int) $concluir, $pedido]);
    }

    // Pedido bloqueado pelo cancelamento. A devolução é registrada no turno atual.
    public function estornar(int $pedido, int $operador): void
    {
        $caixa = (new CaixaModel($this->db))->bloquearAberta($operador);
        $online = $this->db->prepare('SELECT r.id FROM uo_pedido_pagamentos r WHERE pedido_id=? AND cobranca IS NOT NULL AND r.valor > (SELECT COALESCE(-SUM(e.valor),0) FROM uo_pedido_pagamentos e WHERE e.estorno_de=r.id)');
        $online->execute([$pedido]);
        if ($online->fetchColumn()) {
            throw new DomainException('Venda online. Confira a devolução no provedor e concilie o pagamento.');
        }
        $stmt = $this->db->prepare(
            'INSERT INTO uo_pedido_pagamentos (pedido_id, caixa_id, usuario_id, forma_pagamento, valor, estorno_de)
             SELECT pedido_id, ?, ?, forma_pagamento, -valor, id FROM uo_pedido_pagamentos
             WHERE pedido_id = ? AND valor > 0 AND cobranca IS NULL'
        );
        $stmt->execute([$caixa['id'], $operador, $pedido]);
        if (!$stmt->rowCount()) {
            throw new DomainException('Recebimento de origem não encontrado.');
        }
        $this->db->prepare("UPDATE uo_pedidoloja SET pagamento_status = 'estornado', valor_pago = 0 WHERE id = ?")
            ->execute([$pedido]);
    }
}
