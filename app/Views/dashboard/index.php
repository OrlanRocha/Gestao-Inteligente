<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;"><?= htmlspecialchars($title ?? 'Dashboard Operacional', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="gein-muted" style="margin:0;">VisÃ£o consolidada do negÃ³cio em tempo real.</p>
    </div>
    <div class="gein-inline">
        <a class="gein-btn" href="/pdv">Novo Pedido PDV</a>
        <a class="gein-btn secondary" href="/estoque">Gerenciar Estoque</a>
        <a class="gein-btn secondary" href="/ponto">Bater Ponto</a>
    </div>
</section>

<section class="gein-metrics">
    <div class="gein-metric">
        <h3>Faturamento Hoje</h3>
        <strong>R$ <?= number_format((float) ($metrics['faturamentoDia'] ?? 0), 2, ',', '.'); ?></strong>
        <span class="gein-badge success">PDV + Delivery</span>
    </div>
    <div class="gein-metric">
        <h3>Pedidos Abertos</h3>
        <strong><?= (int) ($metrics['pedidosAbertos'] ?? 0); ?></strong>
        <span class="gein-badge warning">Em atendimento</span>
    </div>
    <div class="gein-metric">
        <h3>Produtos no Estoque</h3>
        <strong><?= (int) ($metrics['produtos'] ?? 0); ?></strong>
        <span class="gein-badge <?= ((int) ($metrics['estoqueBaixo'] ?? 0)) > 0 ? 'danger' : 'info'; ?>">
            <?= (int) ($metrics['estoqueBaixo'] ?? 0); ?> abaixo do mÃ­nimo
        </span>
    </div>
    <div class="gein-metric">
        <h3>Clientes Ativos</h3>
        <strong><?= (int) ($metrics['clientes'] ?? 0); ?></strong>
        <span class="gein-badge info">Carteira ativa</span>
    </div>
    <div class="gein-metric">
        <h3>Assinaturas Ativas</h3>
        <strong><?= (int) ($metrics['assinaturasAtivas'] ?? 0); ?></strong>
        <span class="gein-badge success">Planos vigentes</span>
    </div>
    <div class="gein-metric">
        <h3>Equipe Ativa</h3>
        <strong><?= (int) ($metrics['usuarios'] ?? 0); ?></strong>
        <span class="gein-badge info"><?= count($openShifts ?? []); ?> em turno</span>
    </div>
</section>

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
            <p class="gein-muted">Todos os produtos estÃ£o acima do estoque mÃ­nimo.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead>
                        <tr><th>SKU</th><th>Produto</th><th>Saldo</th><th>MÃ­nimo</th></tr>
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
                        <tr><th>Colaborador</th><th>InÃ­cio</th><th>Decorrido</th></tr>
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
        <h3>Ãšltimas movimentaÃ§Ãµes de estoque</h3>
        <?php if (empty($recentStock)): ?>
            <p class="gein-muted">Nenhuma movimentaÃ§Ã£o registrada.</p>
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

