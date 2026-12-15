<?php use App\Core\Icon; ?>

<div class="kds-shell" id="kds-shell">
    <div class="kanban-header kds-topbar">
        <div>
            <h2 style="margin:0;">KDS — Monitor de Cozinha</h2>
            <p class="gein-muted" style="margin:0.15rem 0 0 0; font-size:0.84rem;">
                Acompanhe e avance os pedidos em tempo real com 1 clique ou pelo teclado — sem sair da tela cheia.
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

    <div class="kds-board" id="kds-board">
        <section class="kds-col" data-kds-col="pendente">
            <header class="kanban-col-head yellow">
                <span>Na Fila</span>
                <span class="kanban-col-count" id="kds-count-pendente">0</span>
            </header>
            <div class="kds-col-body" id="kds-body-pendente"></div>
        </section>

        <section class="kds-col" data-kds-col="em_preparo">
            <header class="kanban-col-head blue">
                <span>Em Preparo</span>
                <span class="kanban-col-count" id="kds-count-em_preparo">0</span>
            </header>
            <div class="kds-col-body" id="kds-body-em_preparo"></div>
        </section>

        <section class="kds-col" data-kds-col="pronto">
            <header class="kanban-col-head green">
                <span>Pronto p/ Retirada</span>
                <span class="kanban-col-count" id="kds-count-pronto">0</span>
            </header>
            <div class="kds-col-body" id="kds-body-pronto"></div>
        </section>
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
    const totalBadge = document.getElementById('kds-total-badge');

    const COLS = {
        pendente:   { prox: 'em_preparo', prev: '',           btn: 'Iniciar Preparo (Enter)' },
        em_preparo: { prox: 'pronto',     prev: 'pendente',   btn: 'Marcar Pronto (Enter)' },
        pronto:     { prox: 'entregue',   prev: 'em_preparo', btn: 'Entregue / Limpar (Enter)' }
    };

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    let pedidosState = <?= json_encode(array_merge(
        $grupos['pendente'] ?? [],
        $grupos['em_preparo'] ?? [],
        $grupos['pronto'] ?? []
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    let selectedId = pedidosState.length > 0 ? Number(pedidosState[0].id) : 0;
    let cardsDom = [];

    const getOrderedCards = () => Array.from(document.querySelectorAll('.kds-card[data-kds-card]'));

    const applySelection = () => {
        cardsDom = getOrderedCards();
        if (cardsDom.length === 0) {
            selectedId = 0;
            return;
        }
        let found = cardsDom.find((c) => Number(c.dataset.kdsCard) === selectedId);
        if (!found) {
            found = cardsDom[0];
            selectedId = Number(found.dataset.kdsCard);
        }
        cardsDom.forEach((c) => c.classList.toggle('is-selected', Number(c.dataset.kdsCard) === selectedId));
        found.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    };

    const selectByIndex = (idx) => {
        cardsDom = getOrderedCards();
        if (cardsDom.length === 0) return;
        const safe = ((idx % cardsDom.length) + cardsDom.length) % cardsDom.length;
        selectedId = Number(cardsDom[safe].dataset.kdsCard);
        applySelection();
    };

    const getSelectedCard = () => {
        cardsDom = getOrderedCards();
        return cardsDom.find((c) => Number(c.dataset.kdsCard) === selectedId) || cardsDom[0] || null;
    };

    const renderBoard = (lista) => {
        const grupos = { pendente: [], em_preparo: [], pronto: [] };
        (lista || []).forEach((p) => {
            const st = String(p.kds_status || 'pendente');
            if (grupos[st]) grupos[st].push(p);
        });

        const total = grupos.pendente.length + grupos.em_preparo.length + grupos.pronto.length;
        if (totalBadge) totalBadge.textContent = `${total} na cozinha`;

        let seq = 0;
        Object.keys(COLS).forEach((key) => {
            const meta = COLS[key];
            const arr = grupos[key];
            const countEl = document.getElementById(`kds-count-${key}`);
            const bodyEl = document.getElementById(`kds-body-${key}`);
            if (countEl) countEl.textContent = String(arr.length);
            if (!bodyEl) return;

            if (arr.length === 0) {
                bodyEl.innerHTML = '<div class="pos-cart-empty">Nenhum pedido nesta etapa.</div>';
                return;
            }

            bodyEl.innerHTML = arr.map((p) => {
                seq++;
                const itensHtml = (p.itens || []).map((it) => `
                    <div>
                        <strong>${Number(it.quantidade || 1)}x</strong> ${esc(it.descricao)}
                        ${it.observacao ? `<br><span class="kds-item-obs">${esc(it.observacao)}</span>` : ''}
                    </div>
                `).join('');
                const tituloCli = p.mesa_comanda || p.cliente_nome || 'Cliente';
                const mins = Math.max(0, Number(p.minutos_espera || 0));

                return `
                    <article
                        class="kds-card ${key}"
                        tabindex="0"
                        data-kds-card="${Number(p.id)}"
                        data-kds-num="${esc(p.numero_pedido)}"
                        data-kds-status="${key}"
                        data-kds-next="${meta.prox}"
                        data-kds-prev="${meta.prev}"
                    >
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                            <div class="gein-inline" style="gap:0.4rem;">
                                ${seq <= 9 ? `<span class="pos-kbd" title="Tecla ${seq} para selecionar">${seq}</span>` : ''}
                                <strong>#${esc(p.numero_pedido)}</strong>
                            </div>
                            <span class="gein-badge warning">${mins} min</span>
                        </div>

                        <div style="font-size:0.86rem;">
                            <strong>${esc(tituloCli)}</strong>
                            <span class="gein-badge info" style="margin-left:0.35rem;">${esc(p.tipo)}</span>
                        </div>

                        <div class="kds-card-items">${itensHtml}</div>

                        ${p.observacao ? `<div class="gein-hint" style="padding:0.4rem 0.6rem; font-size:0.78rem;">Obs.: ${esc(p.observacao)}</div>` : ''}

                        <div class="gein-inline" style="gap:0.4rem;">
                            ${meta.prev ? `<button type="button" class="gein-btn sm secondary kds-act-btn" data-id="${Number(p.id)}" data-num="${esc(p.numero_pedido)}" data-to="${meta.prev}" title="Voltar etapa (B)">←</button>` : ''}
                            <button type="button" class="gein-btn sm kds-act-btn" data-id="${Number(p.id)}" data-num="${esc(p.numero_pedido)}" data-to="${meta.prox}" style="flex:1; justify-content:center;">${esc(meta.btn)}</button>
                        </div>
                    </article>
                `;
            }).join('');
        });

        // Rebind clicks sem reload
        getOrderedCards().forEach((card) => {
            card.addEventListener('click', () => {
                selectedId = Number(card.dataset.kdsCard);
                applySelection();
            });
        });

        document.querySelectorAll('.kds-act-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                mudarStatus(Number(btn.dataset.id), btn.dataset.num, btn.dataset.to);
            });
        });

        applySelection();
    };

    const recarregarFilaAjax = async (silent = true) => {
        try {
            const resp = await fetch('/kds', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!resp.ok) return;
            const json = await resp.json();
            if (Array.isArray(json.data)) {
                pedidosState = json.data;
                renderBoard(pedidosState);
                if (!silent) window.GeinToast?.show('Fila da cozinha atualizada!');
            }
        } catch (_) {
            // mantém estado atual em caso de falha momentânea
        }
    };

    const mudarStatus = async (id, num, novoStatus) => {
        if (!id || !novoStatus) return;
        const cardEl = document.querySelector(`.kds-card[data-kds-card="${id}"]`);
        if (cardEl) cardEl.style.opacity = '0.5';

        try {
            const fd = new FormData();
            fd.append('kds_status', novoStatus);
            const resp = await fetch(`/kds/${id}/status`, {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (resp.ok) {
                window.GeinToast?.show(`Pedido #${num || id} → ${novoStatus.replace('_', ' ')}`);
                // Atualiza em tempo real SEM recarregar a página (mantém o Fullscreen intacto!)
                await recarregarFilaAjax(true);
            } else {
                if (cardEl) cardEl.style.opacity = '1';
                window.GeinToast?.show('Não foi possível atualizar o status.');
            }
        } catch (_) {
            if (cardEl) cardEl.style.opacity = '1';
        }
    };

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
    refreshBtn?.addEventListener('click', () => recarregarFilaAjax(false));

    const kdsCommands = [
        { key: '1 a 9', name: 'Selecionar Pedido', desc: 'Seleciona diretamente o pedido numerado na fila', run: () => selectByIndex(0) },
        { key: '← → ↑ ↓', name: 'Navegar entre Pedidos', desc: 'Move a seleção entre os cards da cozinha', run: () => { const i = cardsDom.findIndex((c) => Number(c.dataset.kdsCard) === selectedId); selectByIndex(i + 1); } },
        { key: 'Enter / Espaço', name: 'Avançar Status', desc: 'Na Fila → Em Preparo → Pronto → Entregue (sem sair da tela cheia)', run: () => { const c = getSelectedCard(); if (c) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, c.dataset.kdsNext); } },
        { key: 'B / Backspace', name: 'Voltar Status', desc: 'Retorna o pedido selecionado para a etapa anterior', run: () => { const c = getSelectedCard(); if (c && c.dataset.kdsPrev) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, c.dataset.kdsPrev); } },
        { key: 'E', name: 'Mover para Em Preparo', desc: 'Coloca o pedido selecionado diretamente em preparo', run: () => { const c = getSelectedCard(); if (c) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, 'em_preparo'); } },
        { key: 'P', name: 'Marcar como Pronto', desc: 'Marca o pedido como PRONTO e notifica o cliente/balcão', run: () => { const c = getSelectedCard(); if (c) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, 'pronto'); } },
        { key: 'D', name: 'Marcar como Entregue', desc: 'Finaliza e limpa o pedido do monitor KDS', run: () => { const c = getSelectedCard(); if (c) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, 'entregue'); } },
        { key: 'F', name: 'Modo Tela Cheia', desc: 'Expande o KDS para tela cheia sem scroll', run: toggleFullscreen },
        { key: 'R', name: 'Atualizar Fila', desc: 'Recarrega os pedidos da cozinha via AJAX sem sair da tela cheia', run: () => recarregarFilaAjax(false) },
    ];

    window.openPosShortcuts = () => window.GeinAccessibility?.open(kdsCommands);
    shortcutsBtn?.addEventListener('click', () => window.GeinAccessibility?.open(kdsCommands));

    document.addEventListener('keydown', (e) => {
        const tag = (e.target?.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.ctrlKey || e.metaKey || e.altKey) {
            return;
        }
        const k = e.key.toLowerCase();
        const curIdx = cardsDom.findIndex((c) => Number(c.dataset.kdsCard) === selectedId);
        const cur = getSelectedCard();

        if (k >= '1' && k <= '9') {
            const idx = Number(k) - 1;
            if (idx < cardsDom.length) {
                e.preventDefault();
                selectByIndex(idx);
            }
        } else if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
            e.preventDefault();
            selectByIndex(curIdx + 1);
        } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
            e.preventDefault();
            selectByIndex(curIdx - 1);
        } else if (e.key === 'Enter' || e.key === ' ') {
            if (cur) {
                e.preventDefault();
                mudarStatus(Number(cur.dataset.kdsCard), cur.dataset.kdsNum, cur.dataset.kdsNext);
            }
        } else if (k === 'b' || e.key === 'Backspace') {
            if (cur && cur.dataset.kdsPrev) {
                e.preventDefault();
                mudarStatus(Number(cur.dataset.kdsCard), cur.dataset.kdsNum, cur.dataset.kdsPrev);
            }
        } else if (k === 'e') {
            if (cur) {
                e.preventDefault();
                mudarStatus(Number(cur.dataset.kdsCard), cur.dataset.kdsNum, 'em_preparo');
            }
        } else if (k === 'p') {
            if (cur) {
                e.preventDefault();
                mudarStatus(Number(cur.dataset.kdsCard), cur.dataset.kdsNum, 'pronto');
            }
        } else if (k === 'd') {
            if (cur) {
                e.preventDefault();
                mudarStatus(Number(cur.dataset.kdsCard), cur.dataset.kdsNum, 'entregue');
            }
        } else if (k === 'f') {
            e.preventDefault();
            toggleFullscreen();
        } else if (k === 'r') {
            e.preventDefault();
            recarregarFilaAjax(false);
        } else if (e.key === '?') {
            e.preventDefault();
            window.GeinAccessibility?.open(kdsCommands);
        }
    });

    // Render inicial + auto-refresh em segundo plano a cada 15s (mantém Fullscreen)
    renderBoard(pedidosState);
    setInterval(() => recarregarFilaAjax(true), 15000);
})();
</script>
