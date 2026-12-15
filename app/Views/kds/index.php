<?php use App\Core\Icon; ?>

<div class="kds-shell" id="kds-shell">
    <div class="kanban-header kds-topbar">
        <div>
            <h2 style="margin:0;">KDS — Monitor de Cozinha</h2>
            <p class="gein-muted" style="margin:0.15rem 0 0 0; font-size:0.84rem;">
                Acompanhe e avance os pedidos em tempo real com 1 clique ou pelo teclado.
            </p>
        </div>
        <div class="gein-inline" style="flex-wrap:wrap;">
            <span class="gein-badge info" id="kds-total-badge"><?= (int) ($totalFila ?? 0); ?> na cozinha</span>
            <button type="button" class="pos-pill-btn" id="kds-btn-refresh" title="Atualizar fila (R)">
                <?= Icon::svg('clock'); ?> <span>Atualizar (R)</span>
            </button>
            <button type="button" class="pos-pill-btn" id="kds-btn-shortcuts" title="Atalhos de teclado (?)">
                <?= Icon::svg('keyboard'); ?> <span>Atalhos</span>
            </button>
            <button type="button" class="pos-pill-btn" id="kds-btn-fullscreen" title="Modo Tela Cheia (F)">
                <?= Icon::svg('fullscreen'); ?> <span id="kds-fs-label">Tela Cheia (F)</span>
            </button>
            <a href="/pos" class="gein-btn sm"><?= Icon::svg('cash-register'); ?> POS</a>
        </div>
    </div>

    <?php
    $colunasKds = [
        'pendente'   => ['titulo' => 'Na Fila', 'cor' => 'yellow', 'prox' => 'em_preparo', 'prev' => null, 'btn' => 'Iniciar Preparo (Enter)'],
        'em_preparo' => ['titulo' => 'Em Preparo', 'cor' => 'blue', 'prox' => 'pronto', 'prev' => 'pendente', 'btn' => 'Marcar Pronto (Enter)'],
        'pronto'     => ['titulo' => 'Pronto p/ Retirada', 'cor' => 'green', 'prox' => 'entregue', 'prev' => 'em_preparo', 'btn' => 'Entregue / Limpar (Enter)'],
    ];
    $cardIdx = 0;
    ?>

    <div class="kds-board" id="kds-board">
        <?php foreach ($colunasKds as $key => $meta): ?>
            <?php $lista = $grupos[$key] ?? []; ?>
            <section class="kds-col" data-kds-col="<?= $key; ?>">
                <header class="kanban-col-head <?= $meta['cor']; ?>">
                    <span><?= htmlspecialchars($meta['titulo'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="kanban-col-count"><?= count($lista); ?></span>
                </header>

                <div class="kds-col-body">
                    <?php if (empty($lista)): ?>
                        <div class="pos-cart-empty">Nenhum pedido nesta etapa.</div>
                    <?php else: ?>
                        <?php foreach ($lista as $pedido): ?>
                            <?php $cardIdx++; ?>
                            <article
                                class="kds-card <?= $key; ?> <?= $cardIdx === 1 ? 'is-selected' : ''; ?>"
                                tabindex="0"
                                data-kds-card="<?= (int) $pedido['id']; ?>"
                                data-kds-num="<?= htmlspecialchars((string) $pedido['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-kds-status="<?= $key; ?>"
                                data-kds-next="<?= $meta['prox']; ?>"
                                data-kds-prev="<?= (string) ($meta['prev'] ?? ''); ?>"
                                data-kds-index="<?= $cardIdx; ?>"
                            >
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                                    <div class="gein-inline" style="gap:0.4rem;">
                                        <?php if ($cardIdx <= 9): ?>
                                            <span class="pos-kbd" title="Tecla <?= $cardIdx; ?> para selecionar"><?= $cardIdx; ?></span>
                                        <?php endif; ?>
                                        <strong>#<?= htmlspecialchars((string) $pedido['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    </div>
                                    <span class="gein-badge warning"><?= max(0, (int) ($pedido['minutos_espera'] ?? 0)); ?> min</span>
                                </div>

                                <div style="font-size:0.86rem;">
                                    <strong><?= htmlspecialchars((string) ($pedido['mesa_comanda'] ?: $pedido['cliente_nome']), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span class="gein-badge info" style="margin-left:0.35rem;"><?= htmlspecialchars((string) $pedido['tipo'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>

                                <div class="kds-card-items">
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
                                    <div class="gein-hint" style="padding:0.4rem 0.6rem; font-size:0.78rem;">
                                        Obs.: <?= htmlspecialchars((string) $pedido['observacao'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>

                                <div class="gein-inline" style="gap:0.4rem;">
                                    <?php if (!empty($meta['prev'])): ?>
                                        <form method="post" action="/kds/<?= (int) $pedido['id']; ?>/status" style="margin:0;">
                                            <input type="hidden" name="kds_status" value="<?= $meta['prev']; ?>">
                                            <button type="submit" class="gein-btn sm secondary" title="Voltar etapa (B)">←</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="/kds/<?= (int) $pedido['id']; ?>/status" style="margin:0; flex:1;">
                                        <input type="hidden" name="kds_status" value="<?= $meta['prox']; ?>">
                                        <button type="submit" class="gein-btn sm" style="width:100%; justify-content:center;"><?= htmlspecialchars($meta['btn'], ENT_QUOTES, 'UTF-8'); ?></button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <div class="kds-shortcut-bar">
        <span><kbd>1-9</kbd> Selecionar</span>
        <span><kbd>←</kbd><kbd>→</kbd><kbd>↑</kbd><kbd>↓</kbd> Navegar</span>
        <span><kbd>Enter</kbd> / <kbd>Espaço</kbd> Avançar status</span>
        <span><kbd>B</kbd> Voltar</span>
        <span><kbd>E</kbd> Em Preparo</span>
        <span><kbd>P</kbd> Pronto</span>
        <span><kbd>D</kbd> Entregue</span>
        <span><kbd>F</kbd> Tela Cheia</span>
        <span><kbd>R</kbd> Atualizar</span>
    </div>
</div>

<script>
(() => {
    const shell = document.getElementById('kds-shell');
    const fsBtn = document.getElementById('kds-btn-fullscreen');
    const fsLabel = document.getElementById('kds-fs-label');
    const refreshBtn = document.getElementById('kds-btn-refresh');
    const shortcutsBtn = document.getElementById('kds-btn-shortcuts');

    const cards = Array.from(document.querySelectorAll('.kds-card[data-kds-card]'));
    let selectedIndex = cards.length > 0 ? 0 : -1;

    const selectCard = (idx) => {
        if (cards.length === 0) return;
        selectedIndex = ((idx % cards.length) + cards.length) % cards.length;
        cards.forEach((c, i) => c.classList.toggle('is-selected', i === selectedIndex));
        cards[selectedIndex]?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    };

    cards.forEach((card, i) => {
        card.addEventListener('click', () => selectCard(i));
    });

    const toggleFullscreen = () => {
        if (!document.fullscreenElement) {
            shell?.requestFullscreen?.().catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    };

    document.addEventListener('fullscreenchange', () => {
        const isFs = Boolean(document.fullscreenElement);
        if (fsLabel) fsLabel.textContent = isFs ? 'Sair Tela Cheia (Esc)' : 'Tela Cheia (F)';
        fsBtn?.classList.toggle('active', isFs);
    });

    fsBtn?.addEventListener('click', toggleFullscreen);
    refreshBtn?.addEventListener('click', () => window.location.reload());

    const mudarStatus = async (card, novoStatus) => {
        if (!card || !novoStatus) return;
        const id = card.dataset.kdsCard;
        const num = card.dataset.kdsNum || ('#' + id);
        card.style.opacity = '0.5';
        try {
            const fd = new FormData();
            fd.append('kds_status', novoStatus);
            const resp = await fetch(`/kds/${id}/status`, {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (resp.ok) {
                window.GeinToast?.show(`Pedido #${num} movido para: ${novoStatus.replace('_', ' ')}`);
                setTimeout(() => window.location.reload(), 220);
            } else {
                card.style.opacity = '1';
                window.GeinToast?.show('Não foi possível atualizar o status.');
            }
        } catch (_) {
            card.style.opacity = '1';
        }
    };

    const kdsCommands = [
        { key: '1 a 9', name: 'Selecionar Pedido', desc: 'Seleciona diretamente o pedido numerado na fila', run: () => selectCard(0) },
        { key: '← → ↑ ↓', name: 'Navegar entre Pedidos', desc: 'Move a seleção entre os cards da cozinha', run: () => selectCard(selectedIndex + 1) },
        { key: 'Enter / Espaço', name: 'Avançar Status', desc: 'Na Fila → Em Preparo → Pronto → Entregue', run: () => { const c = cards[selectedIndex]; if (c) mudarStatus(c, c.dataset.kdsNext); } },
        { key: 'B / Backspace', name: 'Voltar Status', desc: 'Retorna o pedido selecionado para a etapa anterior', run: () => { const c = cards[selectedIndex]; if (c && c.dataset.kdsPrev) mudarStatus(c, c.dataset.kdsPrev); } },
        { key: 'E', name: 'Mover para Em Preparo', desc: 'Coloca o pedido selecionado diretamente em preparo', run: () => { const c = cards[selectedIndex]; if (c) mudarStatus(c, 'em_preparo'); } },
        { key: 'P', name: 'Marcar como Pronto', desc: 'Marca o pedido como PRONTO e notifica o cliente/balcão', run: () => { const c = cards[selectedIndex]; if (c) mudarStatus(c, 'pronto'); } },
        { key: 'D', name: 'Marcar como Entregue', desc: 'Finaliza e limpa o pedido do monitor KDS', run: () => { const c = cards[selectedIndex]; if (c) mudarStatus(c, 'entregue'); } },
        { key: 'F', name: 'Modo Tela Cheia', desc: 'Expande o KDS para tela cheia sem scroll', run: toggleFullscreen },
        { key: 'R', name: 'Atualizar Fila', desc: 'Recarrega os pedidos da cozinha agora', run: () => window.location.reload() },
    ];

    window.openPosShortcuts = () => window.GeinAccessibility?.open(kdsCommands);
    shortcutsBtn?.addEventListener('click', () => window.GeinAccessibility?.open(kdsCommands));

    document.addEventListener('keydown', (e) => {
        const tag = (e.target?.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.ctrlKey || e.metaKey || e.altKey) {
            return;
        }
        const k = e.key.toLowerCase();

        if (k >= '1' && k <= '9') {
            const idx = Number(k) - 1;
            if (idx < cards.length) {
                e.preventDefault();
                selectCard(idx);
            }
        } else if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
            e.preventDefault();
            selectCard(selectedIndex + 1);
        } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
            e.preventDefault();
            selectCard(selectedIndex - 1);
        } else if (e.key === 'Enter' || e.key === ' ') {
            if (selectedIndex >= 0 && cards[selectedIndex]) {
                e.preventDefault();
                mudarStatus(cards[selectedIndex], cards[selectedIndex].dataset.kdsNext);
            }
        } else if (k === 'b' || e.key === 'Backspace') {
            if (selectedIndex >= 0 && cards[selectedIndex]?.dataset.kdsPrev) {
                e.preventDefault();
                mudarStatus(cards[selectedIndex], cards[selectedIndex].dataset.kdsPrev);
            }
        } else if (k === 'e') {
            if (selectedIndex >= 0 && cards[selectedIndex]) {
                e.preventDefault();
                mudarStatus(cards[selectedIndex], 'em_preparo');
            }
        } else if (k === 'p') {
            if (selectedIndex >= 0 && cards[selectedIndex]) {
                e.preventDefault();
                mudarStatus(cards[selectedIndex], 'pronto');
            }
        } else if (k === 'd') {
            if (selectedIndex >= 0 && cards[selectedIndex]) {
                e.preventDefault();
                mudarStatus(cards[selectedIndex], 'entregue');
            }
        } else if (k === 'f') {
            e.preventDefault();
            toggleFullscreen();
        } else if (k === 'r') {
            e.preventDefault();
            window.location.reload();
        } else if (e.key === '?') {
            e.preventDefault();
            window.GeinAccessibility?.open(kdsCommands);
        }
    });
})();
</script>
