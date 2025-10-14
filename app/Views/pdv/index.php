<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Frente de caixa', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Visualize as vendas em andamento e acompanhe o desempenho do PDV ao longo do dia.</p>
</section>

<section class="grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
    <div class="card">
        <h3>Totais do dia</h3>
        <p><strong><?= (int) ($totais['quantidade'] ?? 0); ?></strong> vendas registradas</p>
        <p><strong>R$ <?= number_format((float) ($totais['faturamento'] ?? 0), 2, ',', '.'); ?></strong> de faturamento</p>
    </div>
    <div class="card">
        <h3>Vendas em andamento</h3>
        <?php if (empty($abertas)): ?>
            <p>Nenhuma venda aberta.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($abertas as $venda): ?>
                    <li>#<?= (int) ($venda['numero_pedido'] ?? $venda['id']); ?> — <?= htmlspecialchars($venda['cliente_nome'] ?? 'Cliente', ENT_QUOTES, 'UTF-8'); ?>
                        <br><small>Status: <?= htmlspecialchars($venda['status'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="card">
        <h3>Últimas vendas concluídas</h3>
        <?php if (empty($historico)): ?>
            <p>Nenhuma venda finalizada recentemente.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($historico as $venda): ?>
                    <li>#<?= (int) ($venda['numero_pedido'] ?? $venda['id']); ?> — R$ <?= number_format((float) ($venda['total'] ?? 0), 2, ',', '.'); ?>
                        <br><small><?= htmlspecialchars($venda['updated_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
