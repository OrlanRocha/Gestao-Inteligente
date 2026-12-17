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
        <h4 class="color-ft-1">Vendas quitadas hoje</h4>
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

<div class="gein-inline" style="margin-bottom: 1.25rem; flex-wrap:wrap;">
    <a class="gein-btn" href="/pos"><?= Icon::svg('cash-register'); ?> Abrir POS</a>
    <a class="gein-btn" href="/caixa"><?= Icon::svg('wallet'); ?> Caixa</a>
    <a class="gein-btn" href="/delivery"><?= Icon::svg('truck'); ?> Delivery Kanban</a>
    <a class="gein-btn secondary" href="/kds"><?= Icon::svg('utensils'); ?> KDS (Cozinha)</a>
    <a class="gein-btn secondary" href="/estoque"><?= Icon::svg('boxes'); ?> Estoque</a>
    <a class="gein-btn secondary" href="/fornecedores"><?= Icon::svg('building'); ?> Fornecedores</a>
    <a class="gein-btn secondary" href="/loja" target="_blank"><?= Icon::svg('store'); ?> Cardápio Online</a>
</div>

<?php
    $dias = $chart7Days ?? [];
    $maxDia = 1.0;
    $soma7 = 0.0;
    foreach ($dias as $d) {
        $soma7 += (float) ($d['total'] ?? 0);
        if ((float) ($d['total'] ?? 0) > $maxDia) {
            $maxDia = (float) $d['total'];
        }
    }
    $canaisInfo = $chartCanais ?? ['total_geral' => 0, 'itens' => []];
    $canaisItens = $canaisInfo['itens'] ?? [];
    $totalCanais = (float) ($canaisInfo['total_geral'] ?? 0);
?>

<section class="gein-grid-two" style="margin-bottom: 1.25rem;">
    <div class="gein-card">
        <div class="gein-inline" style="justify-content:space-between; margin-bottom:0.75rem;">
            <div>
                <h3 style="margin:0;">Faturamento — Últimos 7 dias</h3>
                <small class="gein-muted">Total acumulado: <strong>R$ <?= number_format($soma7, 2, ',', '.'); ?></strong></small>
            </div>
            <span class="gein-badge success">SVG Nativo</span>
        </div>

        <svg viewBox="0 0 560 220" width="100%" height="220" role="img" aria-label="Gráfico de faturamento dos últimos 7 dias" style="display:block; overflow:visible;">
            <defs>
                <linearGradient id="geinBarGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#3DBFA7" stop-opacity="1"/>
                    <stop offset="100%" stop-color="#2ca992" stop-opacity="0.72"/>
                </linearGradient>
            </defs>
            <!-- Linhas horizontais de grade -->
            <line x1="20" y1="30" x2="540" y2="30" stroke="currentColor" stroke-opacity="0.1" stroke-dasharray="4 4"/>
            <line x1="20" y1="80" x2="540" y2="80" stroke="currentColor" stroke-opacity="0.1" stroke-dasharray="4 4"/>
            <line x1="20" y1="130" x2="540" y2="130" stroke="currentColor" stroke-opacity="0.1" stroke-dasharray="4 4"/>
            <line x1="20" y1="180" x2="540" y2="180" stroke="currentColor" stroke-opacity="0.22"/>

            <?php
                $colWidth = 520 / max(1, count($dias));
                $barW = 42;
                foreach ($dias as $idx => $d):
                    $val = (float) ($d['total'] ?? 0);
                    $barH = $val > 0 ? max(8, ($val / $maxDia) * 140) : 3;
                    $x = 20 + ($idx * $colWidth) + (($colWidth - $barW) / 2);
                    $y = 180 - $barH;
                    $cx = $x + ($barW / 2);
                    $valFmt = 'R$ ' . number_format($val, 0, ',', '.');
            ?>
                <g>
                    <title><?= htmlspecialchars((string) $d['label'], ENT_QUOTES, 'UTF-8'); ?>: R$ <?= number_format($val, 2, ',', '.'); ?> (<?= (int) ($d['pedidos'] ?? 0); ?> pedido(s))</title>
                    <rect
                        x="<?= number_format($x, 1, '.', ''); ?>"
                        y="<?= number_format($y, 1, '.', ''); ?>"
                        width="<?= $barW; ?>"
                        height="<?= number_format($barH, 1, '.', ''); ?>"
                        rx="6"
                        fill="<?= $val > 0 ? 'url(#geinBarGrad)' : 'currentColor'; ?>"
                        fill-opacity="<?= $val > 0 ? '1' : '0.12'; ?>"
                    />
                    <?php if ($val > 0): ?>
                        <text x="<?= number_format($cx, 1, '.', ''); ?>" y="<?= number_format(max(16, $y - 6), 1, '.', ''); ?>" text-anchor="middle" font-size="11" font-weight="700" fill="currentColor"><?= htmlspecialchars($valFmt, ENT_QUOTES, 'UTF-8'); ?></text>
                    <?php endif; ?>
                    <text x="<?= number_format($cx, 1, '.', ''); ?>" y="200" text-anchor="middle" font-size="11.5" fill="currentColor" opacity="0.78"><?= htmlspecialchars((string) $d['label'], ENT_QUOTES, 'UTF-8'); ?></text>
                </g>
            <?php endforeach; ?>
        </svg>
    </div>

    <div class="gein-card">
        <div class="gein-inline" style="justify-content:space-between; margin-bottom:0.75rem;">
            <div>
                <h3 style="margin:0;">Balcão vs Mesa/Comanda vs Delivery</h3>
                <small class="gein-muted">Comparativo dos últimos 30 dias</small>
            </div>
            <span class="gein-badge info">30 dias</span>
        </div>

        <div style="display:flex; align-items:center; gap:1.5rem; flex-wrap:wrap;">
            <?php
                $radius = 64;
                $circ = 2 * M_PI * $radius;
                $offset = 0.0;
            ?>
            <svg viewBox="0 0 180 180" width="175" height="175" role="img" aria-label="Comparativo por canal de venda" style="flex-shrink:0;">
                <circle cx="90" cy="90" r="<?= $radius; ?>" fill="none" stroke="currentColor" stroke-opacity="0.1" stroke-width="22"/>
                <?php if ($totalCanais > 0): ?>
                    <?php foreach ($canaisItens as $c): ?>
                        <?php
                            $frac = ((float) $c['total']) / $totalCanais;
                            $seg = $frac * $circ;
                            if ($seg <= 0) continue;
                        ?>
                        <circle
                            cx="90"
                            cy="90"
                            r="<?= $radius; ?>"
                            fill="none"
                            stroke="<?= htmlspecialchars((string) $c['cor'], ENT_QUOTES, 'UTF-8'); ?>"
                            stroke-width="22"
                            stroke-dasharray="<?= number_format($seg, 2, '.', ''); ?> <?= number_format($circ - $seg, 2, '.', ''); ?>"
                            stroke-dashoffset="<?= number_format(-$offset, 2, '.', ''); ?>"
                            transform="rotate(-90 90 90)"
                        >
                            <title><?= htmlspecialchars((string) $c['label'], ENT_QUOTES, 'UTF-8'); ?>: R$ <?= number_format((float) $c['total'], 2, ',', '.'); ?> (<?= number_format((float) $c['pct'], 1, ',', '.'); ?>%)</title>
                        </circle>
                        <?php $offset += $seg; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <text x="90" y="84" text-anchor="middle" font-size="11" fill="currentColor" opacity="0.65">TOTAL 30D</text>
                <text x="90" y="103" text-anchor="middle" font-size="14" font-weight="700" fill="currentColor">R$ <?= number_format($totalCanais, 0, ',', '.'); ?></text>
            </svg>

            <div style="flex:1; min-width:210px; display:flex; flex-direction:column; gap:0.75rem;">
                <?php foreach ($canaisItens as $c): ?>
                    <div>
                        <div class="gein-inline" style="justify-content:space-between; font-size:0.9rem; margin-bottom:0.25rem;">
                            <span style="display:inline-flex; align-items:center; gap:0.45rem;">
                                <span style="width:10px; height:10px; border-radius:50%; background:<?= htmlspecialchars((string) $c['cor'], ENT_QUOTES, 'UTF-8'); ?>; display:inline-block;"></span>
                                <strong><?= htmlspecialchars((string) $c['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <small class="gein-muted">(<?= (int) $c['pedidos']; ?>)</small>
                            </span>
                            <span>
                                <strong>R$ <?= number_format((float) $c['total'], 2, ',', '.'); ?></strong>
                                <small class="gein-muted"><?= number_format((float) $c['pct'], 1, ',', '.'); ?>%</small>
                            </span>
                        </div>
                        <div style="height:7px; border-radius:999px; background:rgba(148,163,184,0.2); overflow:hidden;">
                            <div style="height:100%; width:<?= min(100, max(0, (float) $c['pct'])); ?>%; background:<?= htmlspecialchars((string) $c['cor'], ENT_QUOTES, 'UTF-8'); ?>; border-radius:999px;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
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
                            <td><span class="gein-badge danger"><?= (float) $item['quantidade'] . ' ' . htmlspecialchars($item['unidade']); ?></span></td>
                            <td><?= (float) $item['estoque_minimo']; ?></td>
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
                            <td><?= (float) $mov['quantidade'] . ' ' . htmlspecialchars($mov['unidade'] ?? ''); ?></td>
                            <td><small><?= htmlspecialchars($mov['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
