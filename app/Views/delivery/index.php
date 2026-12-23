<?php use App\Core\Icon; ?>

<div class="kanban-header">
    <div class="kanban-view-tabs">
        <button type="button" class="kanban-tab-btn active" data-view="board">
            <?= Icon::svg('board'); ?> Por etapa
        </button>
        <button type="button" class="kanban-tab-btn" data-view="list">
            <?= Icon::svg('list'); ?> Lista
        </button>
    </div>

    <?php if (\App\Core\Auth::can('pos')): ?><a href="/pos?modo=delivery" class="gein-btn">
        <?= Icon::svg('truck'); ?> Nova entrega
    </a><?php endif ?>
</div>

<div class="kanban-toolbar">
    <div class="pos-search-wrap" style="max-width: 380px;">
        <span class="pos-search-ico"><?= Icon::svg('search'); ?></span>
        <input type="text" id="kanban-search" placeholder="Cliente, pedido ou endereço" aria-label="Buscar entrega" autocomplete="off">
    </div>

    <div class="gein-inline">
        <select id="kanban-filter-status" aria-label="Filtrar por etapa">
            <option value="todos">Todas as etapas</option>
            <?php foreach (($colunas ?? []) as $stKey => $col): ?>
                <option value="<?= htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8'); ?>">
                    <?= htmlspecialchars($col['label'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<!-- Visualização em Quadro (Kanban Drag & Drop) -->
<p class="op-empty" id="op-no-delivery" role="status" hidden>Nenhuma entrega corresponde à busca. <button type="button">Limpar filtros</button></p>
<?php if (!$pedidos): ?><p class="op-empty">Nenhuma entrega por enquanto. Os pedidos para entrega aparecem aqui assim que são registrados.</p>
<?php else: ?><p class="op-help">Abra um pedido para escolher o entregador ou atualizar a etapa. Na visão por etapa, você também pode arrastar o pedido.</p><?php endif ?>
<div id="kanban-board-view" <?= !$pedidos?'hidden':'' ?> class="kanban-board">
    <?php foreach (($colunas ?? []) as $stKey => $col): ?>
        <?php $lista = $porStatus[$stKey] ?? []; ?>
        <section class="kanban-col" data-status="<?= htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8'); ?>">
            <header class="kanban-col-head <?= htmlspecialchars($col['cor'], ENT_QUOTES, 'UTF-8'); ?>">
                <span><?= htmlspecialchars($col['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="kanban-col-count" data-count-for="<?= htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8'); ?>"><?= count($lista); ?></span>
            </header>

            <div class="kanban-list">
                <?php foreach ($lista as $pedido): ?>
                    <article
                        class="kanban-card"
                        draggable="true"
                        data-id="<?= (int) $pedido['id']; ?>"
                        data-status="<?= htmlspecialchars((string) $pedido['status'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-search="<?= htmlspecialchars(strtolower(($pedido['cliente_nome'] ?? '') . ' ' . ($pedido['numero_pedido'] ?? '') . ' ' . ($pedido['endereco_entrega'] ?? '') . ' ' . ($pedido['motoboy_nome'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                    >
                        <div class="kanban-card-title">
                            <?= htmlspecialchars((string) $pedido['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?>
                            <span class="kanban-card-num">#<?= htmlspecialchars((string) $pedido['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>

                        <?php if (!empty($pedido['motoboy_nome'])): ?>
                            <div class="kanban-card-motoboy" data-card-motoboy="<?= (int) $pedido['id']; ?>">
                                Entregador: <?= htmlspecialchars((string) $pedido['motoboy_nome'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php else: ?>
                            <div class="kanban-card-motoboy" data-card-motoboy="<?= (int) $pedido['id']; ?>" style="color:#b45309;">
                                Sem entregador atribuído
                            </div>
                        <?php endif; ?>

                        <div class="kanban-card-addr">
                            <?= htmlspecialchars((string) ($pedido['endereco_entrega'] ?? 'Endereço não informado'), ENT_QUOTES, 'UTF-8'); ?>
                        </div>

                        <div class="kanban-card-date">
                            <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $pedido['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                        </div>

                        <div class="kanban-card-foot">
                            <span class="kanban-bar-pill <?= htmlspecialchars($col['cor'], ENT_QUOTES, 'UTF-8'); ?>"></span>
                            <span class="kanban-eye">
                                R$ <?= number_format((float) $pedido['total'], 2, ',', '.'); ?>
                                <?= Icon::svg('eye'); ?>
                            </span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>

<!-- Visualização em Lista -->
<div id="kanban-list-view" <?= !$pedidos?'hidden':'' ?> style="display:none;">
    <div class="gein-table-wrap">
        <table class="gein-table">
            <thead>
                <tr>
                    <th>Pedido</th>
                    <th>Cliente</th>
                    <th>Endereço</th>
                    <th>Entregador</th>
                    <th>Status Motoboy</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Detalhes</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($pedidos)): ?>
                <tr><td colspan="8" class="gein-muted">Nenhum pedido para entrega.</td></tr>
            <?php else: ?>
                <?php foreach ($pedidos as $pedido): ?>
                    <?php
                        $stKey = (string) $pedido['status'];
                        $stLabel = $colunas[$stKey]['label'] ?? $stKey;
                        $mbKey = (string) ($pedido['status_motoboy'] ?? 'aguardando');
                        $mbLabel = $statusMotoboy[$mbKey] ?? $mbKey;
                    ?>
                    <tr class="kanban-list-row" data-id="<?= (int) $pedido['id']; ?>" data-status="<?= htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8'); ?>" style="cursor:pointer;">
                        <td><strong>#<?= htmlspecialchars((string) $pedido['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td>
                            <?= htmlspecialchars((string) $pedido['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($pedido['cliente_telefone'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars((string) $pedido['cliente_telefone'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><small><?= htmlspecialchars((string) ($pedido['endereco_entrega'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></small></td>
                        <td><?= htmlspecialchars((string) ($pedido['motoboy_nome'] ?? 'Não atribuído'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="gein-badge info"><?= htmlspecialchars($mbLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><strong>R$ <?= number_format((float) $pedido['total'], 2, ',', '.'); ?></strong></td>
                        <td><span class="gein-badge warning"><?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <button type="button" class="gein-icon-btn edit open-detail-btn" data-id="<?= (int) $pedido['id']; ?>" title="Ver detalhes">
                                <?= Icon::svg('eye'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Side Modal (Detalhes do Pedido, Motoboy, Status e Chat do Cliente) -->
<div class="side-modal-backdrop" id="side-modal-backdrop"></div>
<aside class="side-modal" id="side-modal" aria-hidden="true">
    <div class="side-modal-header">
        <div>
            <h3 id="sm-title">Pedido #...</h3>
            <small class="gein-muted" id="sm-date"></small>
        </div>
        <button type="button" class="side-modal-close" id="sm-close" aria-label="Fechar"><?= Icon::svg('close'); ?></button>
    </div>

    <div class="side-modal-body">
        <!-- Cliente + Botão Chat -->
        <div class="side-section">
            <h4>Informações do Cliente</h4>
            <div><strong id="sm-cliente-nome">-</strong></div>
            <div class="gein-muted" id="sm-cliente-tel">Telefone: não informado</div>
            <div class="gein-muted" id="sm-cliente-end">Endereço: -</div>
            <div style="margin-top: 0.35rem;">
                <a href="#" target="_blank" rel="noopener" id="sm-chat-btn" class="btn-chat-cliente">
                    <?= Icon::svg('chat'); ?> Chat com o Cliente (WhatsApp)
                </a>
            </div>
        </div>

        <!-- Motoboy e Status do Motoboy -->
        <div class="side-section">
            <h4>Entregador / Motoboy</h4>
            <form id="sm-motoboy-form" class="gein-form" style="gap:0.65rem;">
                <div>
                    <label for="sm-motoboy-id">Atribuir Motoboy</label>
                    <select id="sm-motoboy-id" name="motoboy_id">
                        <option value="">Sem entregador atribuído</option>
                        <?php foreach (($motoboys ?? []) as $mb): ?>
                            <option value="<?= (int) $mb['id']; ?>">
                                <?= htmlspecialchars((string) $mb['nome'] . ' (' . ucfirst((string) $mb['perfil']) . ')', ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="sm-status-motoboy">Status do Motoboy</label>
                    <select id="sm-status-motoboy" name="status_motoboy">
                        <?php foreach (($statusMotoboy ?? []) as $k => $v): ?>
                            <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="gein-btn">Salvar Motoboy e Status</button>
            </form>
        </div>

        <!-- Status do Pedido no Kanban -->
        <div class="side-section">
            <h4>Etapa do Pedido (Kanban)</h4>
            <form id="sm-status-form" class="gein-form" style="gap:0.65rem;">
                <select id="sm-status-pedido" name="status">
                    <?php foreach (($colunas ?? []) as $k => $col): ?>
                        <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8'); ?>">
                            <?= htmlspecialchars($col['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="cancelado">Cancelar pedido (estornar estoque)</option>
                </select>
                <button type="submit" class="gein-btn secondary">Atualizar Etapa do Pedido</button>
            </form>
        </div>

        <!-- Itens e Valores -->
        <div class="side-section">
            <h4>Itens e Resumo Financeiro</h4>
            <div id="sm-itens" style="display:flex; flex-direction:column; gap:0.35rem; font-size:0.88rem;"></div>
            <div class="pos-summary" style="margin-top: 0.4rem;">
                <div class="pos-summary-row"><span>Forma de pagamento</span><strong id="sm-pagamento">-</strong></div>
                <div class="pos-summary-row"><span>Subtotal</span><span id="sm-subtotal">R$ 0,00</span></div>
                <div class="pos-summary-row"><span>Taxa de entrega</span><span id="sm-taxa">R$ 0,00</span></div>
                <div class="pos-summary-row discount"><span>Desconto</span><span id="sm-desconto">- R$ 0,00</span></div>
                <div class="pos-summary-row total"><span>Total</span><span id="sm-total">R$ 0,00</span></div>
            </div>
            <div id="sm-obs" class="gein-hint" style="display:none; margin-top:0.4rem;"></div>
        </div>
    </div>
</aside>

<div class="kanban-toast" id="kanban-toast"></div>

<script>
(() => {
    const colColors = {
        aberto: 'blue',
        em_andamento: 'yellow',
        em_retirada: 'cyan',
        saiu_entrega: 'purple',
        concluido: 'green',
    };

    const formatBRL = (v) => 'R$ ' + Number(v || 0).toFixed(2).replace('.', ',');
    const toastEl = document.getElementById('kanban-toast');
    let toastTimer = null;

    function showToast(msg) {
        toastEl.textContent = msg;
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2600);
    }

    function updateCounts() {
        document.querySelectorAll('.kanban-col').forEach((col) => {
            const st = col.dataset.status;
            const visible = Array.from(col.querySelectorAll('.kanban-card')).filter((c) => c.style.display !== 'none').length;
            const badge = document.querySelector(`[data-count-for="${st}"]`);
            if (badge) badge.textContent = String(visible);
        });
    }

    // Alternar Visualização em Quadro / Lista
    const boardView = document.getElementById('kanban-board-view');
    const listView = document.getElementById('kanban-list-view');
    document.querySelectorAll('.kanban-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.kanban-tab-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            const isBoard = btn.dataset.view === 'board';
            boardView.style.display = isBoard ? 'grid' : 'none';
            listView.style.display = isBoard ? 'none' : 'block';
        });
    });

    // Busca e filtro por status
    const searchInput = document.getElementById('kanban-search');
    const statusFilter = document.getElementById('kanban-filter-status');

    function applyFilters() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const st = statusFilter?.value || 'todos';

        document.querySelectorAll('.kanban-card').forEach((card) => {
            const matchQ = q === '' || (card.dataset.search || '').includes(q);
            const matchSt = st === 'todos' || card.dataset.status === st;
            card.style.display = (matchQ && matchSt) ? 'flex' : 'none';
        });

        document.querySelectorAll('.kanban-list-row').forEach((row) => {
            const matchQ = q === '' || row.textContent.toLowerCase().includes(q);
            const matchSt = st === 'todos' || row.dataset.status === st;
            row.style.display = (matchQ && matchSt) ? '' : 'none';
        });

        const vazio = document.getElementById('op-no-delivery');
        const cards = [...document.querySelectorAll('.kanban-card')];
        vazio.hidden = !cards.length || cards.some(item => item.style.display !== 'none');
        updateCounts();
    }

    document.querySelector('#op-no-delivery button').addEventListener('click', () => {
        searchInput.value = '';
        statusFilter.value = 'todos';
        applyFilters();
        searchInput.focus();
    });
    if (matchMedia('(max-width: 760px)').matches) document.querySelector('.kanban-tab-btn[data-view="list"]')?.click();
    searchInput?.addEventListener('input', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);

    // Drag & Drop nativo HTML5
    let draggedCard = null;

    document.querySelectorAll('.kanban-card').forEach((card) => {
        card.addEventListener('dragstart', (event) => {
            draggedCard = card;
            card.classList.add('dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.dataset.id);
        });
        card.addEventListener('dragend', () => {
            card.classList.remove('dragging');
            draggedCard = null;
            document.querySelectorAll('.kanban-col.drag-over').forEach((c) => c.classList.remove('drag-over'));
        });
        card.addEventListener('click', () => openSideModal(Number(card.dataset.id)));
    });

    document.querySelectorAll('.kanban-col').forEach((col) => {
        col.addEventListener('dragover', (event) => {
            event.preventDefault();
            col.classList.add('drag-over');
        });
        col.addEventListener('dragleave', () => col.classList.remove('drag-over'));
        col.addEventListener('drop', async (event) => {
            event.preventDefault();
            col.classList.remove('drag-over');
            if (!draggedCard) return;

            const newStatus = col.dataset.status;
            const oldStatus = draggedCard.dataset.status;
            if (newStatus === oldStatus) return;

            const id = draggedCard.dataset.id;
            const list = col.querySelector('.kanban-list');
            list.prepend(draggedCard);
            draggedCard.dataset.status = newStatus;

            const pill = draggedCard.querySelector('.kanban-bar-pill');
            if (pill) {
                pill.className = 'kanban-bar-pill ' + (colColors[newStatus] || 'blue');
            }
            updateCounts();

            try {
                const res = await fetch(`/delivery/${id}/status`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ status: newStatus }),
                });
                if (!res.ok) throw new Error('Falha ao atualizar status.');
                showToast('Pedido movido com sucesso!');
            } catch (err) {
                showToast('Erro ao mover pedido. Recarregue a página.');
            }
        });
    });

    // Abrir modal também pela lista
    document.querySelectorAll('.kanban-list-row').forEach((row) => {
        row.addEventListener('click', () => openSideModal(Number(row.dataset.id)));
    });

    // Side Modal
    const backdrop = document.getElementById('side-modal-backdrop');
    const modal = document.getElementById('side-modal');
    let currentOrderId = null;

    function closeSideModal() {
        modal.classList.remove('open');
        backdrop.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        currentOrderId = null;
    }

    document.getElementById('sm-close')?.addEventListener('click', closeSideModal);
    backdrop?.addEventListener('click', closeSideModal);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSideModal(); });

    async function openSideModal(id) {
        if (!id) return;
        currentOrderId = id;
        try {
            const res = await fetch(`/delivery/${id}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Pedido não encontrado.');
            const json = await res.json();
            const p = json.data;

            document.getElementById('sm-title').textContent = `Pedido #${p.numero_pedido}`;
            document.getElementById('sm-date').textContent = `Criado em ${p.created_at}`;
            document.getElementById('sm-cliente-nome').textContent = p.cliente_nome || 'Consumidor Final';
            document.getElementById('sm-cliente-tel').textContent = p.cliente_telefone
                ? `Telefone: ${p.cliente_telefone}`
                : 'Telefone: não informado';
            document.getElementById('sm-cliente-end').textContent = `Endereço: ${p.endereco_entrega || 'Não informado'}`;

            // Botão Chat com Cliente (WhatsApp)
            const chatBtn = document.getElementById('sm-chat-btn');
            const digits = String(p.cliente_telefone || '').replace(/\D+/g, '');
            const msg = encodeURIComponent(`Olá ${p.cliente_nome || ''}! Sobre o seu pedido #${p.numero_pedido} no Gestão Inteligente:`);
            if (digits.length >= 10) {
                const fullPhone = digits.startsWith('55') ? digits : '55' + digits;
                chatBtn.href = `https://wa.me/${fullPhone}?text=${msg}`;
                chatBtn.style.opacity = '1';
                chatBtn.onclick = null;
            } else {
                chatBtn.href = '#';
                chatBtn.style.opacity = '0.65';
                chatBtn.onclick = (ev) => {
                    ev.preventDefault();
                    window.GeinModal?.alert('Telefone não cadastrado', 'Este cliente ainda não possui telefone cadastrado para abrir o WhatsApp.');
                };
            }

            document.getElementById('sm-motoboy-id').value = p.motoboy_id ? String(p.motoboy_id) : '';
            document.getElementById('sm-status-motoboy').value = p.status_motoboy || 'aguardando';
            document.getElementById('sm-status-pedido').value = p.status || 'aberto';

            const itensEl = document.getElementById('sm-itens');
            itensEl.innerHTML = '';
            (p.itens || []).forEach((it) => {
                const d = document.createElement('div');
                d.style.display = 'flex';
                d.style.justifyContent = 'space-between';
                d.innerHTML = `<span>${it.quantidade}x ${it.descricao}</span><strong>${formatBRL(it.subtotal)}</strong>`;
                itensEl.appendChild(d);
            });

            document.getElementById('sm-pagamento').textContent = String(p.forma_pagamento || '').replace('_', ' ').toUpperCase();
            document.getElementById('sm-subtotal').textContent = formatBRL(p.subtotal);
            document.getElementById('sm-taxa').textContent = formatBRL(p.taxa_entrega);
            document.getElementById('sm-desconto').textContent = '- ' + formatBRL(p.desconto);
            document.getElementById('sm-total').textContent = formatBRL(p.total);

            const obsEl = document.getElementById('sm-obs');
            if (p.observacao) {
                obsEl.textContent = 'Observação: ' + p.observacao;
                obsEl.style.display = 'block';
            } else {
                obsEl.style.display = 'none';
            }

            modal.classList.add('open');
            backdrop.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
        } catch (err) {
            showToast('Não foi possível carregar os detalhes do pedido.');
        }
    }

    // Salvar Motoboy e Status do Motoboy
    document.getElementById('sm-motoboy-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!currentOrderId) return;

        const motoboyId = document.getElementById('sm-motoboy-id').value;
        const statusMotoboy = document.getElementById('sm-status-motoboy').value;

        try {
            const res = await fetch(`/delivery/${currentOrderId}/motoboy`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ motoboy_id: motoboyId, status_motoboy: statusMotoboy }),
            });
            if (!res.ok) throw new Error();
            const json = await res.json();
            const updated = json.data;

            const mbLabel = document.querySelector(`[data-card-motoboy="${currentOrderId}"]`);
            if (mbLabel) {
                if (updated?.motoboy_nome) {
                    mbLabel.textContent = `Entregador: ${updated.motoboy_nome}`;
                    mbLabel.style.color = '#334155';
                } else {
                    mbLabel.textContent = 'Sem entregador atribuído';
                    mbLabel.style.color = '#b45309';
                }
            }
            showToast('Motoboy atualizado com sucesso!');
        } catch (_) {
            showToast('Erro ao salvar motoboy.');
        }
    });

    // Atualizar Etapa do Pedido pelo Side Modal
    document.getElementById('sm-status-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!currentOrderId) return;

        const newStatus = document.getElementById('sm-status-pedido').value;
        if (newStatus === 'cancelado') {
            const ok = await window.GeinModal.confirm(
                'Cancelar pedido?',
                'Deseja cancelar este pedido e estornar os produtos para o estoque?',
                'Cancelar pedido',
                true
            );
            if (!ok) return;
        }

        try {
            const res = await fetch(`/delivery/${currentOrderId}/status`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ status: newStatus }),
            });
            if (!res.ok) throw new Error();

            const card = document.querySelector(`.kanban-card[data-id="${currentOrderId}"]`);
            if (card) {
                if (newStatus === 'cancelado') {
                    card.remove();
                } else {
                    const targetCol = document.querySelector(`.kanban-col[data-status="${newStatus}"] .kanban-list`);
                    if (targetCol) {
                        targetCol.prepend(card);
                        card.dataset.status = newStatus;
                        const pill = card.querySelector('.kanban-bar-pill');
                        if (pill) pill.className = 'kanban-bar-pill ' + (colColors[newStatus] || 'blue');
                    }
                }
                updateCounts();
            }
            showToast('Etapa do pedido atualizada!');
            if (newStatus === 'cancelado') closeSideModal();
        } catch (_) {
            showToast('Erro ao atualizar etapa do pedido.');
        }
    });
})();
</script>
