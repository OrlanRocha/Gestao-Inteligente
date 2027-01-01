<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class PdvModel extends Model
{
    public const array STATUS_PERMITIDOS = [
        'aberto',
        'em_andamento',
        'em_retirada',
        'saiu_entrega',
        'concluido',
        'cancelado',
    ];

    public const array KDS_STATUS_PERMITIDOS = [
        'nao_enviado',
        'pendente',
        'em_preparo',
        'pronto',
        'entregue',
    ];

    public function vendasAbertas(int $limit = 30): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, mesa_comanda, endereco_entrega, forma_pagamento, pagamento_status, valor_pago,
                           (SELECT r.cobranca FROM uo_pedido_pagamentos r WHERE r.pedido_id=uo_pedidoloja.id AND r.cobranca IS NOT NULL
                            AND r.valor > (SELECT COALESCE(-SUM(e.valor),0) FROM uo_pedido_pagamentos e WHERE e.estorno_de=r.id) LIMIT 1) AS online,
                           subtotal, taxa_entrega, desconto, total, observacao, status, kds_status, created_at
                    FROM uo_pedidoloja
                    WHERE aguarda_gateway=0 AND status IN ('aberto', 'em_andamento', 'em_retirada', 'saiu_entrega')
                    ORDER BY created_at DESC
                    LIMIT :limit";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $this->anexarItens($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (PDOException) {
            return [];
        }
    }

    public function comandasAbertas(): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, mesa_comanda, forma_pagamento,
                           subtotal, desconto, total, observacao, status, kds_status, created_at
                    FROM uo_pedidoloja
                    WHERE tipo IN ('mesa', 'comanda')
                      AND status IN ('aberto', 'em_andamento')
                    ORDER BY created_at DESC";
            $pedidos = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return $this->anexarItens($pedidos);
        } catch (PDOException) {
            return [];
        }
    }

    public function pedidosKds(): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, mesa_comanda, endereco_entrega,
                           observacao, status, kds_status, created_at, updated_at,
                           TIMESTAMPDIFF(MINUTE, created_at, NOW()) AS minutos_espera
                    FROM uo_pedidoloja
                    WHERE kds_status IN ('pendente', 'em_preparo', 'pronto')
                      AND status <> 'cancelado'
                    ORDER BY created_at ASC";
            $pedidos = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return $this->anexarItens($pedidos);
        } catch (PDOException) {
            return [];
        }
    }

    public function historico(int $limit = 20): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, mesa_comanda, endereco_entrega, forma_pagamento, pagamento_status, valor_pago,
                           (SELECT r.cobranca FROM uo_pedido_pagamentos r WHERE r.pedido_id=uo_pedidoloja.id AND r.cobranca IS NOT NULL
                            AND r.valor > (SELECT COALESCE(-SUM(e.valor),0) FROM uo_pedido_pagamentos e WHERE e.estorno_de=r.id) LIMIT 1) AS online,
                           subtotal, taxa_entrega, desconto, total, observacao, status, kds_status, created_at, updated_at
                    FROM uo_pedidoloja
                    WHERE status IN ('concluido', 'cancelado')
                    ORDER BY updated_at DESC
                    LIMIT :limit";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $this->anexarItens($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (PDOException) {
            return [];
        }
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM uo_pedidoloja WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pedido) {
            return null;
        }

        $itensStmt = $this->db->prepare(
            'SELECT id, produto_id, descricao, quantidade, preco_unitario, acrescimo, observacao, subtotal
             FROM uo_pedido_itens
             WHERE pedido_id = :pedido_id'
        );
        $itensStmt->bindValue(':pedido_id', $id, PDO::PARAM_INT);
        $itensStmt->execute();
        $pedido['itens'] = $itensStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $pedido;
    }

    public function findByCodigoWithItems(string $codigo): ?array
    {
        $cod = trim($codigo);
        if ($cod === '') {
            return null;
        }

        if (ctype_digit($cod)) {
            return $this->findWithItems((int) $cod);
        }

        $stmt = $this->db->prepare('SELECT id FROM uo_pedidoloja WHERE numero_pedido = :num LIMIT 1');
        $stmt->bindValue(':num', $cod);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->findWithItems((int) $row['id']);
    }

    /** Busca pedidos recentes por número do pedido ou telefone do cliente (para acompanhamento público na /loja) */
    public function buscarPedidosPublicos(string $termo): array
    {
        $raw = trim($termo);
        if ($raw === '') {
            return [];
        }

        $digits = preg_replace('/\D+/', '', $raw) ?: '';
        try {
            $sql = 'SELECT id, numero_pedido, cliente_nome, tipo, total, status, kds_status, delivery_status, created_at, updated_at
                    FROM uo_pedidoloja
                    WHERE UPPER(numero_pedido) = UPPER(:cod)
                       OR (:digits1 <> "" AND (
                            REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(cliente_telefone, ""), "(", ""), ")", ""), "-", ""), " ", "") LIKE :tel1
                            OR COALESCE(observacao, "") LIKE :tel2
                       ))
                    ORDER BY id DESC
                    LIMIT 8';
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':cod', ltrim($raw, '#'));
            $stmt->bindValue(':digits1', $digits);
            $stmt->bindValue(':tel1', '%' . $digits . '%');
            $stmt->bindValue(':tel2', '%' . $digits . '%');
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    private function exigirCanal(string $tipo): void
    {
        if (!in_array($tipo,['mesa','comanda'],true)) return;
        (new RecursosModel($this->db))->exigirModulo($tipo);
        if (\App\Core\Auth::check() && !\App\Core\Auth::canEdit($tipo)) throw new DomainException('Seu perfil não permite lançar neste canal.');
    }

    public function criarVenda(array $dados, array $itens, ?int $usuarioId = null): int
    {
        if (empty($itens)) {
            throw new DomainException('Adicione pelo menos um item para registrar a venda.');
        }

        $tipoRaw = (string) ($dados['tipo'] ?? 'balcao');
        $tipo = in_array($tipoRaw, ['balcao', 'delivery', 'mesa', 'comanda'], true) ? $tipoRaw : 'balcao';

        $this->exigirCanal($tipo);
        $mesaComanda = in_array($tipo, ['mesa', 'comanda'], true)
            ? trim((string) ($dados['mesa_comanda'] ?? ''))
            : null;

        if (in_array($tipo, ['mesa', 'comanda'], true) && ($mesaComanda === null || $mesaComanda === '')) {
            throw new DomainException('Informe o número ou identificação da Mesa / Comanda.');
        }

        $endereco = $tipo === 'delivery' ? trim((string) ($dados['endereco_entrega'] ?? '')) : null;
        if ($tipo === 'delivery' && ($endereco === null || $endereco === '')) {
            throw new DomainException('Informe o endereço de entrega para pedidos de delivery.');
        }

        $formaPagamento = (string) ($dados['forma_pagamento'] ?? 'pix');
        if (!isset(RecebimentoModel::FORMAS[$formaPagamento])) {
            throw new DomainException('Forma de pagamento inválida.');
        }

        $taxaEntrega = $tipo === 'delivery' ? max(0.0, (float) ($dados['taxa_entrega'] ?? 0)) : 0.0;
        $desconto = max(0.0, (float) ($dados['desconto'] ?? 0));
        $enviarKds = !empty($dados['enviar_kds']);
        $kdsStatus = $enviarKds ? 'pendente' : 'nao_enviado';

        $this->db->beginTransaction();
        try {
            $recursos=new RecursosModel($this->db);
            $recursos->exigirCapacidade('pedidos');
            if ($tipo==='delivery') $recursos->exigirModulo('delivery');
            if ($enviarKds && !RecursosModel::permite($recursos->plano(),'kds')) $kdsStatus='nao_enviado';
            $recebimentos = new RecebimentoModel($this->db);
            if (isset($dados['operacao'])) {
                $recebimentos->reservarOperacao((string) $dados['operacao']);
            }
            $caixa = $usuarioId ? (new CaixaModel($this->db))->bloquearAberta($usuarioId) : null;
            $subtotal = 0.0;
            $itensResolvidos = $this->resolverEValidarItens($itens, $subtotal, $usuarioId !== null);

            if ($tipo === 'delivery' && $subtotal < ($dados['pedido_minimo'] ?? 0)) {
                throw new DomainException(sprintf('Pedido mínimo de R$ %s.', number_format($dados['pedido_minimo'], 2, ',', '.')));
            }
            if ($usuarioId===null && ($dados['frete_gratis_acima'] ?? 0)>0 && $subtotal >= $dados['frete_gratis_acima']) {
                $taxaEntrega = 0.0;
            }
            $cupomId = null;
            if (!empty($dados['cupom_codigo'])) {
                $cupons = new CupomModel($this->db);
                $cupom = $cupons->validarParaPedido($dados['cupom_codigo'], $subtotal, $taxaEntrega);
                if (!$cupom['ok']) {
                    throw new DomainException($cupom['erro']);
                }
                $cupomId = $cupom['id'];
                $cupons->registrarUso($cupomId);
                $desconto = $cupom['desconto'];
                if ($cupom['frete_gratis']) {
                    $taxaEntrega = 0.0;
                }
            }

            $total = max(0.0, round($subtotal + $taxaEntrega - $desconto, 2));
            if ($total <= 0) {
                throw new DomainException('O valor final da venda deve ser positivo.');
            }
            // Reserva o ID sem disputar MAX(id) com outras vendas.
            $numeroPedido = 'TMP-' . bin2hex(random_bytes(12));

            $clienteId = !empty($dados['cliente_id']) ? (int) $dados['cliente_id'] : null;
            $clienteNome = trim((string) ($dados['cliente_nome'] ?? ''));
            $clienteTelefone = null;

            if ($clienteId !== null) {
                $cStmt = $this->db->prepare('SELECT razao_social, telefone FROM uo_clientes WHERE id = :id LIMIT 1');
                $cStmt->bindValue(':id', $clienteId, PDO::PARAM_INT);
                $cStmt->execute();
                $cli = $cStmt->fetch(PDO::FETCH_ASSOC);
                if (!$cli) throw new DomainException('Cliente indisponível nesta unidade.');
                if ($cli) {
                    if ($clienteNome === '') {
                        $clienteNome = (string) $cli['razao_social'];
                    }
                    $clienteTelefone = $cli['telefone'] ? (string) $cli['telefone'] : null;
                }
            }

            if ($clienteNome === '') {
                $clienteNome = $mesaComanda ?: 'Consumidor Final';
            }

            $statusInicial = ($tipo === 'balcao' && !empty($dados['finalizar_imediato']))
                ? 'concluido'
                : 'aberto';

            $insertPedido = $this->db->prepare(
                'INSERT INTO uo_pedidoloja
                 (numero_pedido, cliente_id, usuario_id, cliente_nome, cliente_telefone, tipo, mesa_comanda,
                  endereco_entrega, forma_pagamento, subtotal, taxa_entrega, desconto, total, observacao,
                  status, kds_status, created_at, updated_at)
                 VALUES
                 (:numero_pedido, :cliente_id, :usuario_id, :cliente_nome, :cliente_telefone, :tipo, :mesa_comanda,
                  :endereco_entrega, :forma_pagamento, :subtotal, :taxa_entrega, :desconto, :total, :observacao,
                  :status, :kds_status, NOW(), NOW())'
            );
            $insertPedido->bindValue(':numero_pedido', $numeroPedido);
            $insertPedido->bindValue(':cliente_id', $clienteId, $clienteId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $insertPedido->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $insertPedido->bindValue(':cliente_nome', $clienteNome);
            $insertPedido->bindValue(':cliente_telefone', $clienteTelefone, $clienteTelefone === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insertPedido->bindValue(':tipo', $tipo);
            $insertPedido->bindValue(':mesa_comanda', $mesaComanda, $mesaComanda === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insertPedido->bindValue(':endereco_entrega', $endereco, $endereco === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insertPedido->bindValue(':forma_pagamento', $formaPagamento);
            $insertPedido->bindValue(':subtotal', $subtotal);
            $insertPedido->bindValue(':taxa_entrega', $taxaEntrega);
            $insertPedido->bindValue(':desconto', $desconto);
            $insertPedido->bindValue(':total', $total);
            $insertPedido->bindValue(':observacao', trim((string) ($dados['observacao'] ?? '')) ?: null);
            $insertPedido->bindValue(':status', $statusInicial);
            $insertPedido->bindValue(':kds_status', $kdsStatus);
            $insertPedido->execute();

            $pedidoId = (int) $this->db->lastInsertId();
            $numeroPedido = sprintf('PDV-%04d', $pedidoId);
            $this->db->prepare('UPDATE uo_pedidoloja SET numero_pedido = ?, cupom_id = ?, caixa_id = ? WHERE id = ?')
                ->execute([$numeroPedido, $cupomId, $caixa['id'] ?? null, $pedidoId]);
            $this->inserirItensEBaixarEstoque($pedidoId, $numeroPedido, $itensResolvidos, $usuarioId);

            if ($usuarioId === null && !empty($dados['gateway'])) {
                $this->db->prepare("UPDATE uo_pedidoloja SET aguarda_gateway=1,kds_status='nao_enviado' WHERE id=?")->execute([$pedidoId]);
                (new \App\Pagamentos\Cobrancas($this->db))->reservar('venda',$pedidoId,$dados['gateway']);
            }
            if ($statusInicial === 'concluido') {
                if (!$usuarioId) {
                    throw new DomainException('A venda imediata exige um operador.');
                }
                $recebimentos->lancar($pedidoId, $usuarioId, [$formaPagamento => number_format($total, 2, '.', '')], true);
            }
            $this->db->commit();
            return $pedidoId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function adicionarItens(int $pedidoId, array $itens, bool $enviarKds = true, ?int $usuarioId = null, ?string $operacao = null): void
    {
        if (empty($itens)) {
            throw new DomainException('Adicione pelo menos um item para lançar na comanda/mesa.');
        }

        $this->db->beginTransaction();
        try {
            if ($operacao !== null) {
                (new RecebimentoModel($this->db))->reservarOperacao($operacao);
            }
            $pedido = $this->bloquearPedido($pedidoId);
            if ($pedido) $this->exigirCanal($pedido['tipo']);
            (new PixModel($this->db))->verificarLivre($pedidoId);
            if ($usuarioId) {
                (new CaixaModel($this->db))->bloquearAberta($usuarioId);
            }
            if ($pedido === null) {
                throw new DomainException('Comanda/Mesa não encontrada.');
            }

            if ($pedido['pagamento_status'] === 'pago' || in_array((string) $pedido['status'], ['concluido', 'cancelado'], true)) {
                throw new DomainException('Esta comanda/mesa já foi encerrada.');
            }

            $adicionalSubtotal = 0.0;
            $itensResolvidos = $this->resolverEValidarItens($itens, $adicionalSubtotal);

            $this->inserirItensEBaixarEstoque($pedidoId, (string) $pedido['numero_pedido'], $itensResolvidos, $usuarioId);

            $novoSubtotal = round((float) $pedido['subtotal'] + $adicionalSubtotal, 2);
            $novoTotal = max(0.0, round($novoSubtotal + (float) $pedido['taxa_entrega'] - (float) $pedido['desconto'], 2));
            $enviarKds=$enviarKds && RecursosModel::permite((new RecursosModel($this->db))->plano(),'kds');
            $novoKds = $enviarKds ? 'pendente' : (string) ($pedido['kds_status'] ?? 'nao_enviado');

            $upd = $this->db->prepare(
                'UPDATE uo_pedidoloja
                 SET subtotal = :subtotal,
                     total = :total,
                     kds_status = :kds_status,
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $upd->bindValue(':subtotal', $novoSubtotal);
            $upd->bindValue(':total', $novoTotal);
            $upd->bindValue(':kds_status', $novoKds);
            $upd->bindValue(':id', $pedidoId, PDO::PARAM_INT);
            $upd->execute();

            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function atualizarStatus(int $id, string $novoStatus, ?int $usuarioId = null, bool $confirmarEstorno = false): void
    {
        if (!in_array($novoStatus, self::STATUS_PERMITIDOS, true)) {
            throw new DomainException('Status de pedido inválido.');
        }

        $this->db->beginTransaction();
        try {
            $pedido = $this->bloquearPedido($id);
            if ($pedido === null) {
                throw new DomainException('Pedido não encontrado.');
            }

            if ($pedido['aguarda_gateway']) {
                throw new DomainException('Pedido aguardando confirmação online.');
            }
            $statusAnterior = (string) $pedido['status'];
            if ($statusAnterior === $novoStatus) {
                $this->db->commit();
                return;
            }

            if ($statusAnterior === 'concluido' && $novoStatus !== 'cancelado') {
                throw new DomainException('Pedido concluído não pode ser reaberto.');
            }
            if ($novoStatus === 'cancelado') {
                (new PixModel($this->db))->verificarLivre($id);
            }
            if ($novoStatus === 'cancelado' && (float) $pedido['valor_pago'] > 0) {
                if (!$confirmarEstorno || !$usuarioId) {
                    throw new DomainException('Confirme a devolução no PDV antes de cancelar um pedido com recebimentos.');
                }
                (new RecebimentoModel($this->db))->estornar($id, $usuarioId);
            }
            if ($statusAnterior === 'cancelado') {
                throw new DomainException('Pedido cancelado não pode ser reaberto.');
            }

            $stmt = $this->db->prepare('UPDATE uo_pedidoloja SET status = :status, updated_at = NOW() WHERE id = :id');
            $stmt->bindValue(':status', $novoStatus);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            if ($novoStatus === 'cancelado') {
                $this->devolverEstoque($pedido, $usuarioId);
            }

            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function devolverEstoque(array $pedido, ?int $usuarioId): void
    {
        $id = $pedido['id'];
        if ($pedido['cupom_id'] !== null) {
            $this->db->prepare('UPDATE uo_cupons_desconto SET usos_atuais = GREATEST(usos_atuais - 1, 0) WHERE id = ?')
                ->execute([$pedido['cupom_id']]);
        }
        $itens = $this->db->prepare('SELECT id, produto_id, quantidade, preco_unitario, consumo_json FROM uo_pedido_itens WHERE pedido_id = ?');
        $itens->execute([$id]);
        foreach ($itens->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $consumo = $item['consumo_json'] !== null
                ? json_decode($item['consumo_json'], true, 512, JSON_THROW_ON_ERROR)
                : ($item['produto_id'] ? [$item['produto_id'] => $item['quantidade']] : []);
            $this->movimentarConsumo($consumo, $pedido['numero_pedido'], $usuarioId, true, $item);
        }
    }

    public function reembolsarOnline(array $c, ?int $usuario, float $valor, string $op, bool $integral): void
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('Reembolso exige transação.');
        }
        $p = $this->bloquearPedido((int)$c['alvo']);
        if (!$p || $p['status']==='cancelado' || $p['valor_pago']<$valor) {
            throw new DomainException('Confira os recebimentos do pedido.');
        }
        $s = $this->db->prepare('INSERT INTO uo_pedido_pagamentos(pedido_id,usuario_id,forma_pagamento,valor,estorno_de,reembolso)
            SELECT pedido_id,?,forma_pagamento,-?,id,? FROM uo_pedido_pagamentos WHERE pedido_id=? AND cobranca=? AND valor=?');
        $s->execute([$usuario,$valor,$op,$p['id'],$c['chave'],$c['valor']]);
        if (!$s->rowCount()) throw new DomainException('Pagamento original não encontrado.');
        $saldo = round($p['valor_pago']-$valor,2);
        $this->db->prepare('UPDATE uo_pedidoloja SET valor_pago=?,reembolsado=reembolsado+? WHERE id=?')
            ->execute([$saldo,$valor,$p['id']]);
        if (!$integral) return;
        $this->db->prepare("UPDATE uo_pedidoloja SET valor_pago=?,pagamento_status=?,pago_em=NULL,status=? WHERE id=?")
            ->execute([$saldo,$saldo>0?'parcial':'estornado',$saldo>0?$p['status']:'cancelado',$p['id']]);
        if ($saldo===0.0) $this->devolverEstoque($p,$usuario);
    }

    public function cancelarReservaOnline(int $id): void
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('A liberação exige transação.');
        }
        $p = $this->bloquearPedido($id);
        if ($p && $p['aguarda_gateway'] && $p['status']!=='cancelado' && (float)$p['valor_pago']===0.0) {
            $this->db->prepare("UPDATE uo_pedidoloja SET status='cancelado',aguarda_gateway=0 WHERE id=?")->execute([$id]);
            $this->devolverEstoque($p,null);
        }
    }

    public function atualizarKdsStatus(int $id, string $kdsStatus): bool
    {
        if (!in_array($kdsStatus, self::KDS_STATUS_PERMITIDOS, true)) {
            throw new DomainException('Status KDS inválido.');
        }

        $stmt = $this->db->prepare('UPDATE uo_pedidoloja SET kds_status = :kds_status, updated_at = NOW() WHERE id = :id AND aguarda_gateway=0 AND kds_status <> :novo AND status <> \'cancelado\'');
        $stmt->bindValue(':novo', $kdsStatus);
        $stmt->bindValue(':kds_status', $kdsStatus);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    public function totaisDoDia(): array
    {
        try {
            $sql = "SELECT
                        COUNT(*) AS quantidade,
                        COALESCE(SUM(total-reembolsado), 0) AS faturamento,
                        SUM(CASE WHEN tipo = 'delivery' THEN 1 ELSE 0 END) AS delivery,
                        SUM(CASE WHEN tipo IN ('mesa', 'comanda') THEN 1 ELSE 0 END) AS mesa_comanda,
                        SUM(CASE WHEN tipo = 'balcao' THEN 1 ELSE 0 END) AS balcao
                    FROM uo_pedidoloja
                    WHERE DATE(pago_em) = CURDATE() AND pagamento_status = 'pago'";
            $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'quantidade' => (int) ($row['quantidade'] ?? 0),
                'faturamento' => (float) ($row['faturamento'] ?? 0),
                'delivery' => (int) ($row['delivery'] ?? 0),
                'mesa_comanda' => (int) ($row['mesa_comanda'] ?? 0),
                'balcao' => (int) ($row['balcao'] ?? 0),
            ];
        } catch (PDOException) {
            return [
                'quantidade' => 0,
                'faturamento' => 0.0,
                'delivery' => 0,
                'mesa_comanda' => 0,
                'balcao' => 0,
            ];
        }
    }

    private function bloquearPedido(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM uo_pedidoloja WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function resolverEValidarItens(array $itens, float &$subtotal, bool $pdv = true): array
    {
        $itensResolvidos = [];
        $produtos = new ProdutoModel($this->db);
        $estoque = new EstoqueModel($this->db);
        foreach ($itens as $item) {
            $quantidade = (int) ($item['quantidade'] ?? 0);
            if ($quantidade <= 0) {
                throw new DomainException('Quantidade inválida.');
            }
            $obsItem = trim((string) ($item['observacao'] ?? '')) ?: null;
            $consumo = [];
            if (!empty($item['cardapio_id'])) {
                $produto = $produtos->find((int) $item['cardapio_id']);
                if (!$produto || !$produto['ativo']) {
                    throw new DomainException('Produto indisponível no cardápio.');
                }
                $descFinal = $produto['nome'];
                $produtoId = null;
                $acrescimo = 0.0;
                if ($produto['componentes']) {
                    [$consumo, $acrescimo] = $this->calcularFicha($produto, $item, $quantidade);
                } elseif ($produto['estoque_id']) {
                    $produtoId = (int) $produto['estoque_id'];
                    $consumo[$produtoId] = $quantidade;
                }
            } else {
                $produtoId = (int) ($item['produto_id'] ?? 0);
                $produto = $estoque->find($produtoId);
                if (!$produto || !$produto['ativo']) {
                    throw new DomainException('Produto indisponível no estoque.');
                }
                if (!$produto['venda_direta'] || in_array(strtolower(trim($produto['categoria'])), ['insumo', 'insumos'], true)) {
                    throw new DomainException('Insumo não disponível para venda direta.');
                }
                $descFinal = $produto['descricao'];
                $acrescimo = max(0.0, (float) str_replace(',', '.', (string) ($item['acrescimo'] ?? 0)));
                $consumo[$produtoId] = $quantidade;
            }
            $precoUnitario = (float) $produto['preco_venda'];
            if ($precoUnitario <= 0) {
                throw new DomainException('Produto sem preço de venda válido.');
            }
            if ($pdv && !empty($item['cardapio_id'])) {
                $acrescimo += max(0.0, (float) ($item['acrescimo'] ?? 0));
            }
            $itemSubtotal = round(($precoUnitario + $acrescimo) * $quantidade, 2);
            $subtotal += $itemSubtotal;

            $itensResolvidos[] = [
                'consumo' => $consumo,
                'produto_id' => $produtoId,
                'descricao' => $descFinal,
                'quantidade' => $quantidade,
                'preco_unitario' => $precoUnitario,
                'acrescimo' => $acrescimo,
                'observacao' => $obsItem,
                'subtotal' => $itemSubtotal,
            ];
        }

        if (empty($itensResolvidos)) {
            throw new DomainException('Nenhum item válido foi informado para o pedido.');
        }

        return $itensResolvidos;
    }

    private function calcularFicha(array $produto, array $item, int $quantidade): array
    {
        $consumo = [];
        $acrescimo = 0.0;
        $removidos = array_map('intval', (array) ($item['removidos'] ?? []));
        $adicionados = array_map('intval', (array) ($item['adicionados'] ?? []));
        foreach ($produto['componentes'] as $c) {
            $id = (int) $c['id'];
            $remover = $produto['permite_personalizar'] && $c['removivel'] && in_array($id, $removidos, true);
            $extra = $produto['permite_personalizar'] && $c['adicionavel'] && in_array($id, $adicionados, true);
            $unidades = 1 - (int) $remover + (int) $extra;
            $qtd = round($unidades * $c['consumo_base'] * $quantidade, 6);
            if ($qtd > 0) {
                $insumo = (int) $c['insumo_id'];
                $consumo[$insumo] = ($consumo[$insumo] ?? 0) + $qtd;
            }
            if ($extra) {
                $acrescimo += (float) $c['preco_adicional'];
            }
        }
        return [$consumo, $acrescimo];
    }

    private function inserirItensEBaixarEstoque(int $pedidoId, string $numeroPedido, array $itensResolvidos, ?int $usuarioId): void
    {
        // Bloqueie antes das FKs de pedido_itens adquirirem locks compartilhados.
        // Toda venda reserva os produtos na mesma ordem, inclusive fichas distintas.
        $necessario = [];
        foreach ($itensResolvidos as $item) {
            foreach ($item['consumo'] as $id => $qtd) {
                $necessario[$id] = ($necessario[$id] ?? 0) + $qtd;
            }
        }
        ksort($necessario);
        $reservar = $this->db->prepare('SELECT quantidade FROM uo_estoque WHERE id = ? AND ativo = 1 FOR UPDATE');
        foreach ($necessario as $id => $qtd) {
            $reservar->execute([$id]);
            if ((float) $reservar->fetchColumn() < round($qtd, 6)) {
                throw new DomainException("Estoque insuficiente ou indisponível para o produto #{$id}.");
            }
        }

        $insert = $this->db->prepare(
            'INSERT INTO uo_pedido_itens (pedido_id, produto_id, descricao, quantidade, preco_unitario, acrescimo, observacao, subtotal, consumo_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($itensResolvidos as $item) {
            $insert->execute([
                $pedidoId, $item['produto_id'], $item['descricao'], $item['quantidade'],
                $item['preco_unitario'], $item['acrescimo'], $item['observacao'], $item['subtotal'],
                json_encode($item['consumo'], JSON_THROW_ON_ERROR),
            ]);
            $item['id'] = (int) $this->db->lastInsertId();
            $this->movimentarConsumo($item['consumo'], $numeroPedido, $usuarioId, false, $item);
        }
    }

    private function movimentarConsumo(array $consumo, string $numero, ?int $usuarioId, bool $estorno, array $item): void
    {
        $lotes = new LoteModel($this->db);
        ksort($consumo);
        foreach ($consumo as $id => $qtd) {
            if ($estorno) {
                $lotes->devolver((int) $id, (int) $item['id'], (float) $qtd, 'Estorno cancelamento ' . $numero, $usuarioId);
            } else {
                $lotes->movimentar((int) $id, 'saida', round((float) $qtd, 6), 0, 'Venda ' . $numero,
                    $usuarioId, pedidoItem: (int) $item['id']);
            }
        }
    }

    private function anexarItens(array $pedidos): array
    {
        if (empty($pedidos)) {
            return [];
        }

        $ids = array_map(static fn(array $p): int => (int) $p['id'], $pedidos);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT id, pedido_id, produto_id, descricao, quantidade, preco_unitario, acrescimo, observacao, subtotal
             FROM uo_pedido_itens
             WHERE pedido_id IN ({$placeholders})"
        );
        $stmt->execute($ids);

        $porPedido = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $porPedido[(int) $item['pedido_id']][] = $item;
        }

        foreach ($pedidos as &$pedido) {
            $pedido['itens'] = $porPedido[(int) $pedido['id']] ?? [];
        }
        unset($pedido);

        return $pedidos;
    }
}
