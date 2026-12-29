<?php use App\Core\Icon; ?>

<section class="gein-card" style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin:0;">Relatórios Gerenciais</h2>
        <p class="gein-muted" style="margin:0.2rem 0 0 0;">O faturamento considera vendas quitadas no período e exclui as estornadas. Consulte recebimentos parciais no caixa.</p>
    </div>

    <form method="get" action="/relatorios" class="gein-inline">
        <div>
            <label style="font-size:0.75rem; display:block; margin-bottom:0.2rem;">Início</label>
            <input type="date" name="inicio" value="<?= htmlspecialchars((string) ($inicio ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div>
            <label style="font-size:0.75rem; display:block; margin-bottom:0.2rem;">Fim</label>
            <input type="date" name="fim" value="<?= htmlspecialchars((string) ($fim ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <button type="submit" class="gein-btn sm" style="align-self:flex-end;">Filtrar</button>
        <a href="/relatorios/exportar?tipo=vendas&inicio=<?= urlencode((string) $inicio); ?>&fim=<?= urlencode((string) $fim); ?>" class="gein-btn sm secondary" style="align-self:flex-end;">
            Exportar Vendas CSV
        </a>
        <a href="/relatorios/exportar?tipo=estoque" class="gein-btn sm secondary" style="align-self:flex-end;">
            Exportar Estoque CSV
        </a>
    </form>
</section>

<section class="gein-metrics">
    <div class="gein-metric">
        <h4>Total de Pedidos</h4>
        <strong><?= (int) ($resumo['total_pedidos'] ?? 0); ?></strong>
        <span class="gein-badge info">No período</span>
    </div>
    <div class="gein-metric">
        <h4>Faturamento Total</h4>
        <strong>R$ <?= number_format((float) ($resumo['faturamento_total'] ?? 0), 2, ',', '.'); ?></strong>
        <span class="gein-badge success">Pedidos válidos</span>
    </div>
    <div class="gein-metric">
        <h4>Ticket Médio</h4>
        <strong>R$ <?= number_format((float) ($resumo['ticket_medio'] ?? 0), 2, ',', '.'); ?></strong>
        <span class="gein-badge info">Por pedido</span>
    </div>
    <div class="gein-metric">
        <h4>Taxas de Entrega</h4>
        <strong>R$ <?= number_format((float) ($resumo['taxas_entrega'] ?? 0), 2, ',', '.'); ?></strong>
        <span class="gein-badge warning">Delivery</span>
    </div>
    <div class="gein-metric">
        <h4>Descontos Concedidos</h4>
        <strong>R$ <?= number_format((float) ($resumo['descontos'] ?? 0), 2, ',', '.'); ?></strong>
        <span class="gein-badge danger">No período</span>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="rel-tab-vendas">
        <?= Icon::svg('chart-line'); ?> Vendas &amp; Pagamentos
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="rel-tab-prod-deliv">
        <?= Icon::svg('truck'); ?> Top Produtos &amp; Delivery
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="rel-tab-ponto">
        <?= Icon::svg('clock'); ?> Horas Trabalhadas (Ponto)
    </button>
</div>

<div class="gein-tab-panel active" id="rel-tab-vendas">
<section class="gein-grid-two">
    <div class="gein-card">
        <h3>Vendas por Forma de Pagamento</h3>
        <?php if (empty($porPagamento)): ?>
            <p class="gein-muted">Nenhuma venda registrada no período.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead><tr><th>Pagamento</th><th>Pedidos</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($porPagamento as $row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars(strtoupper(str_replace('_', ' ', (string) $row['forma_pagamento'])), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td><?= (int) $row['quantidade']; ?></td>
                            <td><strong>R$ <?= number_format((float) $row['total'], 2, ',', '.'); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="gein-card">
        <h3>Vendas por Modalidade</h3>
        <?php if (empty($porModalidade)): ?>
            <p class="gein-muted">Nenhuma venda registrada no período.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead><tr><th>Canal</th><th>Pedidos</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($porModalidade as $row): ?>
                        <tr>
                            <td><span class="gein-badge info"><?= htmlspecialchars(ucfirst((string) $row['tipo']), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><?= (int) $row['quantidade']; ?></td>
                            <td><strong>R$ <?= number_format((float) $row['total'], 2, ',', '.'); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
</div>

<div class="gein-tab-panel" id="rel-tab-prod-deliv">
<section class="gein-grid-two">
    <div class="gein-card">
        <h3>Top 10 Produtos Mais Vendidos</h3>
        <?php if (empty($topProdutos)): ?>
            <p class="gein-muted">Nenhum item vendido no período.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead><tr><th>Produto</th><th>Qtd</th><th>Receita</th></tr></thead>
                    <tbody>
                    <?php foreach ($topProdutos as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $row['descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="gein-badge success"><?= (int) $row['qtd_vendida']; ?></span></td>
                            <td><strong>R$ <?= number_format((float) $row['receita'], 2, ',', '.'); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="gein-card">
        <h3>Entregas por Motoboy</h3>
        <?php if (empty($motoboys)): ?>
            <p class="gein-muted">Nenhuma entrega registrada no período.</p>
        <?php else: ?>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead><tr><th>Entregador</th><th>Entregas</th><th>Taxas</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($motoboys as $row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) $row['motoboy'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td><?= (int) $row['total_entregas']; ?></td>
                            <td>R$ <?= number_format((float) $row['total_taxas'], 2, ',', '.'); ?></td>
                            <td><strong>R$ <?= number_format((float) $row['valor_entregue'], 2, ',', '.'); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
</div>

<section class="gein-card gein-tab-panel" id="rel-tab-ponto">
    <h3>Horas trabalhadas por pessoa</h3>
    <p>Somente turnos encerrados, com as pausas já descontadas.</p>
    <?php if (\App\Core\Auth::can('ponto')): ?><a class="gein-btn secondary" href="/ponto/horas?<?= htmlspecialchars(http_build_query(compact('inicio','fim'))) ?>">Ver extras e banco de horas</a><?php endif ?>
    <?php if (empty($horasPonto)): ?>
        <p class="gein-muted">Nenhum turno encerrado no período.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead><tr><th>Colaborador</th><th>Turnos</th><th>Total de Horas</th></tr></thead>
                <tbody>
                <?php foreach ($horasPonto as $row): ?>
                    <?php
                        $mins = max(0, (int) ($row['minutos_totais'] ?? 0));
                        $fmt = sprintf('%dh %02dmin', intdiv($mins, 60), $mins % 60);
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string) $row['colaborador'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= (int) $row['turnos']; ?></td>
                        <td><span class="gein-badge info"><?= $fmt; ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
