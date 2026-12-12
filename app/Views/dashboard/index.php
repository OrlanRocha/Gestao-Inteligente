<?php use App\Core\Icon; ?>
<section class="grid-5" style="margin-bottom: 1.25rem;">
    <div class="card-s card-status cor-azul">
        <h4 class="color-ft-1">Clientes cadastrados</h4>
        <div class="status-row">
            <?= Icon::svg('user-friends'); ?>
            <h1><?= (int) ($metrics['clientes'] ?? 0); ?></h1>
        </div>
    </div>
    <div class="card-s card-status cor-vermelho">
        <h4 class="color-ft-1">Faturamento hoje</h4>
        <div class="status-row">
            <?= Icon::svg('cash-register'); ?>
            <h1>R$ <?= number_format((float) ($metrics['faturamentoDia'] ?? 0), 2, ',', '.'); ?></h1>
        </div>
    </div>
    <div class="card-s card-status cor-verde">
        <h4 class="color-ft-1">Produtos no estoque</h4>
        <div class="status-row">
            <?= Icon::svg('boxes'); ?>
            <h1><?= (int) ($metrics['produtos'] ?? 0); ?></h1>
        </div>
    </div>
    <div class="card-s card-status cor-amarelo">
        <h4 class="color-ft-1">Estoque baixo</h4>
        <div class="status-row">
            <?= Icon::svg('tags'); ?>
            <h1><?= (int) ($metrics['estoqueBaixo'] ?? 0); ?></h1>
        </div>
    </div>
    <div class="card-s card-status cor-laranja">
        <h4 class="color-ft-1">Pedidos em aberto</h4>
        <div class="status-row">
            <?= Icon::svg('chart-line'); ?>
            <h1><?= (int) ($metrics['pedidosAbertos'] ?? 0); ?></h1>
        </div>
    </div>
    <div class="card-s card-status cor-verde">
        <h4 class="color-ft-1">Assinaturas ativas</h4>
        <div class="status-row">
            <?= Icon::svg('file-signature'); ?>
            <h1><?= (int) ($metrics['assinaturasAtivas'] ?? 0); ?></h1>
        </div>
    </div>
    <div class="card-s card-status cor-azul">
        <h4 class="color-ft-1">Equipe ativa</h4>
        <div class="status-row">
            <?= Icon::svg('users'); ?>
            <h1><?= (int) ($metrics['usuarios'] ?? 0); ?></h1>
        </div>
    </div>
    <div class="card-s card-status cor-amarelo">
        <h4 class="color-ft-1">Turnos abertos</h4>
        <div class="status-row">
            <?= Icon::svg('clock'); ?>
            <h1><?= count($openShifts ?? []); ?></h1>
        </div>
    </div>
    <div class="card-s card-status cor-laranja">
        <h4 class="color-ft-1">Mensagens não lidas</h4>
        <div class="status-row">
            <?= Icon::svg('chat'); ?>
            <h1><?= (int) ($metrics['mensagensNaoLidas'] ?? 0); ?></h1>
        </div>
    </div>
</section>

<div class="gein-inline" style="margin-bottom: 1.25rem;">
    <a class="gein-btn" href="/pos"><?= Icon::svg('cash-register'); ?> Abrir POS</a>
    <a class="gein-btn" href="/delivery"><?= Icon::svg('truck'); ?> Delivery Kanban</a>
    <a class="gein-btn secondary" href="/kds"><?= Icon::svg('utensils'); ?> KDS (Cozinha)</a>
    <a class="gein-btn secondary" href="/estoque"><?= Icon::svg('boxes'); ?> Gerenciar Estoque</a>
    <a class="gein-btn secondary" href="/ponto"><?= Icon::svg('clock'); ?> Bater Ponto</a>
    <a class="gein-btn secondary" href="/clientes"><?= Icon::svg('user-friends'); ?> Clientes</a>
</div>

<section class="gein-grid-two">
    <div class="gein-card">
        <h3>Pedidos em andamento</h3>
        <?php if (empty($openOrders)): ?>
            <p class="gein-muted">Nenhum pedido em aberto no momento.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead>
                        <tr><th>Pedido</th><th>Cliente</th><th>Tipo</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($openOrders as $order): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($order['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td><?= htmlspecialchars($order['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="gein-badge info"><?= htmlspecialchars($order['tipo'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td>R$ <?= number_format((float) $order['total'], 2, ',', '.'); ?></td>
                            <td><span class="gein-badge warning"><?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="gein-card">
        <h3>Alertas de estoque baixo</h3>
        <?php if (empty($lowStock)): ?>
            <p class="gein-muted">Todos os produtos estão acima do estoque mínimo.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead>
                        <tr><th>SKU</th><th>Produto</th><th>Saldo</th><th>Mínimo</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lowStock as $item): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td><?= htmlspecialchars($item['descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="gein-badge danger"><?= (int) $item['quantidade']; ?></span></td>
                            <td><?= (int) $item['estoque_minimo']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="gein-card">
        <h3>Turnos em aberto</h3>
        <?php if (empty($openShifts)): ?>
            <p class="gein-muted">Nenhum colaborador com ponto aberto.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead>
                        <tr><th>Colaborador</th><th>Início</th><th>Decorrido</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($openShifts as $shift): ?>
                        <tr>
                            <td><?= htmlspecialchars($shift['colaborador_nome'] ?? ('#' . $shift['colaborador_id']), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= htmlspecialchars($shift['inicio'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="gein-badge warning"><?= (int) ($shift['minutos_decorridos'] ?? 0); ?> min</span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="gein-card">
        <h3>Últimas movimentações de estoque</h3>
        <?php if (empty($recentStock)): ?>
            <p class="gein-muted">Nenhuma movimentação registrada.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead>
                        <tr><th>Produto</th><th>Tipo</th><th>Qtd</th><th>Data</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentStock as $mov): ?>
                        <tr>
                            <td><?= htmlspecialchars($mov['produto_descricao'] ?? ('#' . $mov['produto_id']), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <span class="gein-badge <?= ($mov['tipo'] ?? '') === 'entrada' ? 'success' : (($mov['tipo'] ?? '') === 'saida' ? 'danger' : 'info'); ?>">
                                    <?= htmlspecialchars($mov['tipo'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td><?= (int) $mov['quantidade']; ?></td>
                            <td><small><?= htmlspecialchars($mov['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
