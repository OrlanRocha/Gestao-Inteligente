<?php use App\Core\Icon; ?>

<div class="kds-shell" id="kds-shell">
    <div class="kds-topbar">
        <div class="kds-topbar-left">
            <div>
                <h2 style="margin:0; font-size:1.15rem;">KDS — Monitor de Cozinha</h2>
                <p class="gein-muted" style="margin:0.1rem 0 0 0; font-size:0.78rem;">
                    Arraste cards, clique nos itens para riscar ou use os atalhos — sem sair da tela cheia.
                </p>
            </div>
            <span class="kds-clock" id="kds-clock">--:--:--</span>
            <span class="gein-badge info" id="kds-total-badge"><?= (int) ($totalFila ?? 0); ?> na cozinha</span>

            <div class="kds-filters" role="group" aria-label="Filtrar por canal">
                <button type="button" class="kds-filter-btn active" data-kds-filter="todos">Todos</button>
                <button type="button" class="kds-filter-btn" data-kds-filter="delivery">Delivery</button>
                <button type="button" class="kds-filter-btn" data-kds-filter="mesa">Mesas</button>
                <button type="button" class="kds-filter-btn" data-kds-filter="comanda">Comandas</button>
                <input type="search" id="buscar-fila" placeholder="Pedido, mesa ou cliente" aria-label="Buscar na cozinha" style="min-width:0;max-width:100%;border-radius:8px;padding:8px">
                <button type="button" class="kds-filter-btn" data-kds-filter="balcao">Balcão</button>
            </div>
        </div>

        <div class="gein-inline" style="flex-wrap:wrap; gap:0.45rem;">
            <button type="button" class="pos-pill-btn" id="kds-impressao" aria-pressed="false" title="Imprimir novos itens enquanto esta tela estiver aberta">Impressão automática desligada</button>
            <button type="button" class="pos-pill-btn active" id="kds-btn-sound" title="Ativar/Desativar alerta sonoro de novos pedidos (M)">
                <?= Icon::svg('bell'); ?> <span id="kds-sound-label">Som: ON</span>
            </button>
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
            <div class="kds-col-body" id="kds-body-pendente" data-drop-status="pendente"></div>
        </section>

        <section class="kds-col" data-kds-col="em_preparo">
            <header class="kanban-col-head blue">
                <span>Em Preparo</span>
                <span class="kanban-col-count" id="kds-count-em_preparo">0</span>
            </header>
            <div class="kds-col-body" id="kds-body-em_preparo" data-drop-status="em_preparo"></div>
        </section>

        <section class="kds-col" data-kds-col="pronto">
            <header class="kanban-col-head green">
                <span>Pronto p/ Retirada</span>
                <span class="kanban-col-count" id="kds-count-pronto">0</span>
            </header>
            <div class="kds-col-body" id="kds-body-pronto" data-drop-status="pronto"></div>
        </section>
    </div>

    <div class="kds-shortcut-bar">
        <span><kbd>1-9</kbd> Selecionar</span>
        <span><kbd>←</kbd><kbd>→</kbd><kbd>↑</kbd><kbd>↓</kbd> Navegar</span>
        <span><kbd>Enter</kbd> / <kbd>Espaço</kbd> Avançar</span>
        <span><kbd>B</kbd> Voltar</span>
        <span><kbd>E</kbd> Em Preparo</span>
        <span><kbd>P</kbd> Pronto</span>
        <span><kbd>D</kbd> Entregue</span>
        <span><kbd>M</kbd> Som</span>
        <span><kbd>F</kbd> Tela Cheia</span>
        <span><kbd>R</kbd> Atualizar</span>
    </div>
</div>

<script src="/assets/js/cozinha-impressao.js"></script>
<script>
(() => {
    const fsBtn = document.getElementById('kds-btn-fullscreen');
    const fsLabel = document.getElementById('kds-fs-label');
    const soundBtn = document.getElementById('kds-btn-sound');
    const soundLabel = document.getElementById('kds-sound-label');
    const refreshBtn = document.getElementById('kds-btn-refresh');
    const shortcutsBtn = document.getElementById('kds-btn-shortcuts');
    const totalBadge = document.getElementById('kds-total-badge');
    const clockEl = document.getElementById('kds-clock');
    const filterBtns = Array.from(document.querySelectorAll('[data-kds-filter]'));

    const COLS = {
        pendente:   { prox: 'em_preparo', prev: '',           btn: 'Iniciar Preparo (Enter)' },
        em_preparo: { prox: 'pronto',     prev: 'pendente',   btn: 'Marcar Pronto (Enter)' },
        pronto:     { prox: 'entregue',   prev: 'em_preparo', btn: 'Entregue / Limpar (Enter)' }
    };

    const STATUS_LABEL = {
        pendente: 'Na Fila',
        em_preparo: 'Em Preparo',
        pronto: 'Pronto',
        entregue: 'Entregue'
    };

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const formatWait = (mins) => {
        const m = Math.max(0, Math.floor(Number(mins) || 0));
        if (m < 60) return `${m} min`;
        const h = Math.floor(m / 60);
        const remM = m % 60;
        if (h < 24) return remM > 0 ? `${h}h ${remM}m` : `${h}h`;
        const d = Math.floor(h / 24);
        const remH = h % 24;
        return remH > 0 ? `${d}d ${remH}h` : `${d}d`;
    };

    const KDS_WARN_MIN = <?= (int) ($kdsAlertaAmarelo ?? 15); ?>;
    const KDS_URGENT_MIN = <?= (int) ($kdsAlertaVermelho ?? 30); ?>;
    const KDS_REFRESH_MS = <?= max(5, (int) ($kdsAutoRefreshSeg ?? 15)) * 1000; ?>;

    const waitClass = (mins) => {
        const m = Number(mins) || 0;
        if (m >= KDS_URGENT_MIN) return 'urgent';
        if (m >= KDS_WARN_MIN) return 'warn';
        return 'ok';
    };

    let pedidosState = <?= json_encode(array_merge(
        $grupos['pendente'] ?? [],
        $grupos['em_preparo'] ?? [],
        $grupos['pronto'] ?? []
    ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;

    const imprimirNovos = window.iniciarImpressaoCozinha?.(pedidosState);
    let knownIds = new Set(pedidosState.map((p) => Number(p.id)));
    let activeFilter = 'todos';
    let selectedId = pedidosState.length > 0 ? Number(pedidosState[0].id) : 0;
    let cardsDom = [];
    let isFullscreen = false;
    let soundOn = localStorage.getItem('gein_kds_sound') !== 'off';
    const inFlight = new Set();

    // Checklist local de itens riscados na cozinha
    const loadChecks = () => {
        try { return JSON.parse(sessionStorage.getItem('gein_kds_checks') || '{}') || {}; }
        catch (_) { return {}; }
    };
    const saveChecks = (obj) => {
        try { sessionStorage.setItem('gein_kds_checks', JSON.stringify(obj)); } catch (_) {}
    };
    let itemChecks = loadChecks();

    // Relógio ao vivo
    const tickClock = () => {
        if (!clockEl) return;
        const d = new Date();
        clockEl.textContent = d.toLocaleTimeString('pt-BR', { hour12: false });
    };
    tickClock();
    setInterval(tickClock, 1000);

    // Som suave via Web Audio API para novos pedidos
    const playBeep = () => {
        if (!soundOn) return;
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.setValueAtTime(1174.66, ctx.currentTime + 0.12);
            gain.gain.setValueAtTime(0.08, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.32);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.34);
        } catch (_) {}
    };

    const syncSoundUi = () => {
        if (soundLabel) soundLabel.textContent = soundOn ? 'Som: ON' : 'Som: OFF';
        soundBtn?.classList.toggle('active', soundOn);
    };
    syncSoundUi();

    const toggleSound = () => {
        soundOn = !soundOn;
        localStorage.setItem('gein_kds_sound', soundOn ? 'on' : 'off');
        syncSoundUi();
        if (soundOn) playBeep();
        window.GeinToast?.show(soundOn ? 'Alerta sonoro ativado!' : 'Alerta sonoro silenciado.');
    };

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

    const busca=document.getElementById('buscar-fila');
    busca.oninput=()=>renderBoard(pedidosState);
    const matchesFilter = (p) => {
        if (![p.numero_pedido,p.mesa_comanda,p.cliente_nome].join(' ').toLowerCase().includes(busca.value.trim().toLowerCase())) return false;
        if (activeFilter === 'todos') return true;
        const tipo = String(p.tipo || '').toLowerCase();

        return tipo === activeFilter;
    };

    const renderBoard = (lista) => {
        const filtrados = (lista || []).filter(matchesFilter);
        const grupos = { pendente: [], em_preparo: [], pronto: [] };
        filtrados.forEach((p) => {
            const st = String(p.kds_status || 'pendente');
            if (grupos[st]) grupos[st].push(p);
        });

        const totalGeral = (lista || []).filter((p) => ['pendente', 'em_preparo', 'pronto'].includes(String(p.kds_status || ''))).length;
        if (totalBadge) {
            totalBadge.textContent = activeFilter === 'todos'
                ? `${totalGeral} na cozinha`
                : `${filtrados.length} de ${totalGeral} na cozinha`;
        }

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
                const pid = Number(p.id);
                const itensHtml = (p.itens || []).map((it, idx) => {
                    const checkKey = `${pid}_${idx}`;
                    const done = Boolean(itemChecks[checkKey]);
                    return `
                        <div class="kds-item-row ${done ? 'is-done' : ''}" data-check-key="${checkKey}" title="Clique para marcar/desmarcar item">
                            <span class="kds-item-check">✓</span>
                            <div>
                                <strong>${Number(it.quantidade || 1)}x</strong> ${esc(it.descricao)}
                                ${it.observacao ? `<br><span class="kds-item-obs">${esc(it.observacao)}</span>` : ''}
                            </div>
                        </div>
                    `;
                }).join('');

                const tituloCli = p.mesa_comanda || p.cliente_nome || 'Cliente';
                const mins = Math.max(0, Number(p.minutos_espera || 0));
                const tipoLabel = p.tipo === 'delivery' ? 'Delivery' : (p.tipo === 'mesa' ? 'Mesa' : p.tipo === 'comanda' ? 'Comanda' : 'Balcão');

                return `
                    <article
                        class="kds-card ${key}"
                        draggable="true"
                        tabindex="0"
                        data-kds-card="${pid}"
                        data-kds-num="${esc(p.numero_pedido)}"
                        data-kds-status="${key}"
                        data-kds-next="${meta.prox}"
                        data-kds-prev="${meta.prev}"
                    >
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                            <div class="gein-inline" style="gap:0.45rem;">
                                ${seq <= 9 ? `<span class="kds-seq-badge" title="Tecla ${seq} para selecionar">${seq}</span>` : ''}
                                <strong style="font-size:0.96rem;">#${esc(p.numero_pedido)}</strong>
                            </div>
                            <span class="kds-time-badge ${waitClass(mins)}" title="${mins} minutos de espera">⏱ ${formatWait(mins)}</span>
                        </div>

                        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.4rem; flex-wrap:wrap; font-size:0.85rem;">
                            <strong>${esc(tituloCli)}</strong>
                            <span class="gein-badge info">${esc(tipoLabel)}</span>
                        </div>

                        <div class="kds-card-items">${itensHtml || '<span class="gein-muted">Sem itens detalhados.</span>'}</div>

                        ${p.observacao ? `<div class="gein-hint" style="padding:0.4rem 0.6rem; font-size:0.78rem;">Obs.: ${esc(p.observacao)}</div>` : ''}

                        <div class="gein-inline" style="gap:0.4rem; margin-top:0.1rem;">
                            ${meta.prev ? `<button type="button" class="gein-btn sm secondary kds-act-btn" data-id="${pid}" data-num="${esc(p.numero_pedido)}" data-to="${meta.prev}" title="Voltar etapa (B)">←</button>` : ''}
                            <button type="button" class="gein-btn sm kds-act-btn" data-id="${pid}" data-num="${esc(p.numero_pedido)}" data-to="${meta.prox}" style="flex:1; justify-content:center;">${esc(meta.btn)}</button>
                        </div>
                    </article>
                `;
            }).join('');
        });

        // Seleção + Drag & Drop nos cards
        getOrderedCards().forEach((card) => {
            card.addEventListener('click', () => {
                selectedId = Number(card.dataset.kdsCard);
                applySelection();
            });
            card.addEventListener('dragstart', (e) => {
                card.classList.add('is-dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', JSON.stringify({
                    id: Number(card.dataset.kdsCard),
                    num: card.dataset.kdsNum,
                    from: card.dataset.kdsStatus
                }));
            });
            card.addEventListener('dragend', () => {
                card.classList.remove('is-dragging');
                document.querySelectorAll('.kds-col.is-drag-over').forEach((c) => c.classList.remove('is-drag-over'));
            });
        });

        // Checklist de itens
        document.querySelectorAll('.kds-item-row[data-check-key]').forEach((row) => {
            row.addEventListener('click', (e) => {
                e.stopPropagation();
                const key = row.dataset.checkKey;
                itemChecks[key] = !itemChecks[key];
                saveChecks(itemChecks);
                row.classList.toggle('is-done', itemChecks[key]);
            });
        });

        // Botões de avançar/voltar
        document.querySelectorAll('.kds-act-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                btn.blur();
                mudarStatus(Number(btn.dataset.id), btn.dataset.num, btn.dataset.to);
            });
        });

        applySelection();
    };

    // Drop zones nas 3 colunas
    document.querySelectorAll('.kds-col[data-kds-col]').forEach((col) => {
        const targetStatus = col.dataset.kdsCol;
        col.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            col.classList.add('is-drag-over');
        });
        col.addEventListener('dragleave', (e) => {
            if (!col.contains(e.relatedTarget)) {
                col.classList.remove('is-drag-over');
            }
        });
        col.addEventListener('drop', (e) => {
            e.preventDefault();
            col.classList.remove('is-drag-over');
            try {
                const payload = JSON.parse(e.dataTransfer.getData('text/plain') || '{}');
                if (payload.id && targetStatus && payload.from !== targetStatus) {
                    mudarStatus(Number(payload.id), payload.num || '', targetStatus);
                }
            } catch (_) {}
        });
    });

    const recarregarFilaAjax = async (silent = true) => {
        try {
            const resp = await fetch('/kds', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!resp.ok) return;
            const json = await resp.json();
            if (Array.isArray(json.data)) {
                // Detecta pedidos novos para tocar alerta sonoro
                let temNovo = false;
                json.data.forEach((p) => {
                    const id = Number(p.id);
                    if (!knownIds.has(id)) {
                        temNovo = true;
                        knownIds.add(id);
                    }
                });
                pedidosState = json.data;
                renderBoard(pedidosState);
                imprimirNovos?.(pedidosState);
                if (temNovo && silent) {
                    playBeep();
                    window.GeinToast?.show('Novo pedido recebido na cozinha!');
                } else if (!silent) {
                    window.GeinToast?.show('Fila da cozinha atualizada!');
                }
            }
        } catch (_) {}
    };

    const mudarStatus = async (id, num, novoStatus) => {
        if (!id || !novoStatus || inFlight.has(id)) return;
        inFlight.add(id);

        // Atualização otimista instantânea (mantém fullscreen intacto e zero atraso visual)
        const snapshot = pedidosState.map((p) => ({ ...p }));
        if (novoStatus === 'entregue') {
            pedidosState = pedidosState.filter((p) => Number(p.id) !== id);
        } else {
            pedidosState = pedidosState.map((p) => Number(p.id) === id ? { ...p, kds_status: novoStatus } : p);
        }
        renderBoard(pedidosState);

        try {
            const fd = new FormData();
            fd.append('csrf', <?= json_encode($csrfToken) ?>);
            fd.append('kds_status', novoStatus);
            const resp = await fetch(`/kds/${id}/status`, {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (resp.ok) {
                window.GeinToast?.show(`Pedido #${num || id} → ${STATUS_LABEL[novoStatus] || novoStatus}`);
                await recarregarFilaAjax(true);
            } else {
                pedidosState = snapshot;
                renderBoard(pedidosState);
                window.GeinToast?.show('Não foi possível atualizar o status.');
            }
        } catch (_) {
            pedidosState = snapshot;
            renderBoard(pedidosState);
            window.GeinToast?.show('Erro de conexão ao atualizar status.');
        } finally {
            inFlight.delete(id);
        }
    };

    // Tela Cheia robusta (mantém Toasts e Modal de Atalhos visíveis por cima!)
    const syncFullscreenUi = (active) => {
        isFullscreen = active;
        document.body.classList.toggle('kds-fullscreen-mode', active);
        if (fsLabel) fsLabel.textContent = active ? 'Sair Tela Cheia (Esc)' : 'Tela Cheia (F)';
        fsBtn?.classList.toggle('active', active);
    };

    const toggleFullscreen = () => {
        if (!isFullscreen) {
            syncFullscreenUi(true);
            if (!document.fullscreenElement && document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => {});
            }
        } else {
            syncFullscreenUi(false);
            if (document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        }
    };

    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement && isFullscreen) {
            syncFullscreenUi(false);
        }
    });

    // Filtros
    filterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeFilter = btn.dataset.kdsFilter || 'todos';
            filterBtns.forEach((b) => b.classList.toggle('active', b === btn));
            renderBoard(pedidosState);
        });
    });

    fsBtn?.addEventListener('click', toggleFullscreen);
    soundBtn?.addEventListener('click', toggleSound);
    refreshBtn?.addEventListener('click', () => recarregarFilaAjax(false));

    const kdsCommands = [
        { key: '1 a 9', name: 'Selecionar Pedido', desc: 'Seleciona diretamente o pedido numerado na fila', run: () => selectByIndex(0) },
        { key: '← → ↑ ↓', name: 'Navegar entre Pedidos', desc: 'Move a seleção entre os cards da cozinha', run: () => { const i = cardsDom.findIndex((c) => Number(c.dataset.kdsCard) === selectedId); selectByIndex(i + 1); } },
        { key: 'Enter / Espaço', name: 'Avançar Status', desc: 'Na Fila → Em Preparo → Pronto → Entregue (sem sair da tela cheia)', run: () => { const c = getSelectedCard(); if (c) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, c.dataset.kdsNext); } },
        { key: 'B / Backspace', name: 'Voltar Status', desc: 'Retorna o pedido selecionado para a etapa anterior', run: () => { const c = getSelectedCard(); if (c && c.dataset.kdsPrev) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, c.dataset.kdsPrev); } },
        { key: 'E', name: 'Mover para Em Preparo', desc: 'Coloca o pedido selecionado diretamente em preparo', run: () => { const c = getSelectedCard(); if (c) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, 'em_preparo'); } },
        { key: 'P', name: 'Marcar como Pronto', desc: 'Marca o pedido como PRONTO e notifica o cliente/balcão', run: () => { const c = getSelectedCard(); if (c) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, 'pronto'); } },
        { key: 'D', name: 'Marcar como Entregue', desc: 'Finaliza e limpa o pedido do monitor KDS', run: () => { const c = getSelectedCard(); if (c) mudarStatus(Number(c.dataset.kdsCard), c.dataset.kdsNum, 'entregue'); } },
        { key: 'M', name: 'Ativar / Silenciar Som', desc: 'Liga ou desliga o alerta sonoro de novos pedidos', run: toggleSound },
        { key: 'F', name: 'Modo Tela Cheia', desc: 'Expande o KDS para tela cheia mantendo toasts e atalhos visíveis', run: toggleFullscreen },
        { key: 'R', name: 'Atualizar Fila', desc: 'Recarrega os pedidos da cozinha via AJAX sem sair da tela cheia', run: () => recarregarFilaAjax(false) },
    ];

    window.openPosShortcuts = () => window.GeinAccessibility?.open(kdsCommands);
    shortcutsBtn?.addEventListener('click', () => window.GeinAccessibility?.open(kdsCommands));

    document.addEventListener('keydown', (e) => {
        const tag = (e.target?.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.ctrlKey || e.metaKey || e.altKey) {
            return;
        }
        // Não intercepta teclas quando algum modal de acessibilidade/diálogo está aberto
        if (document.querySelector('.gein-modal-backdrop.open, .side-modal-backdrop.open')) {
            return;
        }

        const k = e.key.toLowerCase();
        const curIdx = cardsDom.findIndex((c) => Number(c.dataset.kdsCard) === selectedId);
        const cur = getSelectedCard();

        if (e.key === 'Escape' && isFullscreen && !document.fullscreenElement) {
            e.preventDefault();
            syncFullscreenUi(false);
        } else if (k >= '1' && k <= '9') {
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
        } else if (k === 'm') {
            e.preventDefault();
            toggleSound();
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

    // Render inicial + auto-refresh configurável em segundo plano (mantém Fullscreen)
    renderBoard(pedidosState);
    setInterval(() => recarregarFilaAjax(true), KDS_REFRESH_MS);
})();
</script>
