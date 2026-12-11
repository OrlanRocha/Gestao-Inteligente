<?php use App\Core\Icon; ?>

<div class="kanban-header">
    <div>
        <h2 style="margin:0;">KDS — Monitor de Cozinha</h2>
        <p class="gein-muted" style="margin:0.2rem 0 0 0;">Acompanhe os pedidos enviados do POS, mesas/comandas e delivery em tempo real.</p>
    </div>
    <div class="gein-inline">
        <span class="gein-badge info"><?= (int) ($totalFila ?? 0); ?> na cozinha</span>
        <a href="/pos" class="gein-btn sm"><?= Icon::svg('cash-register'); ?> Voltar ao POS</a>
    </div>
</div>

<?php
$colunasKds = [
    'pendente'   => ['titulo' => 'Na Fila', 'cor' => 'yellow', 'prox' => 'em_preparo', 'btn' => 'Iniciar Preparo'],
    'em_preparo' => ['titulo' => 'Em Preparo', 'cor' => 'blue', 'prox' => 'pronto', 'btn' => 'Marcar Pronto'],
    'pronto'     => ['titulo' => 'Pronto p/ Retirada', 'cor' => 'green', 'prox' => 'entregue', 'btn' => 'Entregue / Limpar'],
];
?>

<div class="kds-board">
    <?php foreach ($colunasKds as $key => $meta): ?>
        <?php $lista = $grupos[$key] ?? []; ?>
        <section class="kds-col">
            <header class="kanban-col-head <?= $meta['cor']; ?>">
                <span><?= htmlspecialchars($meta['titulo'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="kanban-col-count"><?= count($lista); ?></span>
            </header>

            <?php if (empty($lista)): ?>
                <div class="pos-cart-empty">Nenhum pedido nesta etapa.</div>
            <?php else: ?>
                <?php foreach ($lista as $pedido): ?>
                    <article class="kds-card <?= $key; ?>" data-kds-card="<?= (int) $pedido['id']; ?>">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                            <strong>#<?= htmlspecialchars((string) $pedido['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span class="gein-badge warning"><?= max(0, (int) ($pedido['minutos_espera'] ?? 0)); ?> min</span>
                        </div>

                        <div style="font-size:0.86rem; color:#334155;">
                            <strong><?= htmlspecialchars((string) ($pedido['mesa_comanda'] ?: $pedido['cliente_nome']), ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span class="gein-badge info" style="margin-left:0.35rem;"><?= htmlspecialchars((string) $pedido['tipo'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>

                        <div style="display:flex; flex-direction:column; gap:0.35rem; border-top:1px solid #f1f5f9; padding-top:0.5rem; font-size:0.88rem;">
                            <?php foreach (($pedido['itens'] ?? []) as $it): ?>
                                <div>
                                    <strong><?= (int) $it['quantidade']; ?>x</strong> <?= htmlspecialchars((string) $it['descricao'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (!empty($it['observacao'])): ?>
                                        <br><span class="kds-item-obs"><?= htmlspecialchars((string) $it['observacao'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!empty($pedido['observacao'])): ?>
                            <div class="gein-hint" style="padding:0.45rem 0.65rem; font-size:0.8rem;">
                                Obs.: <?= htmlspecialchars((string) $pedido['observacao'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="/kds/<?= (int) $pedido['id']; ?>/status" style="margin:0;">
                            <input type="hidden" name="kds_status" value="<?= $meta['prox']; ?>">
                            <button type="submit" class="gein-btn" style="width:100%;"><?= htmlspecialchars($meta['btn'], ENT_QUOTES, 'UTF-8'); ?></button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
