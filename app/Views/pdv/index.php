<?php
use App\Core\Icon;

$categorias = [];
foreach (($produtos ?? []) as $p) {
    $cat = trim((string) ($p['categoria'] ?? 'Geral')) ?: 'Geral';
    $categorias[$cat] = true;
}
$categoriasLista = array_keys($categorias);
?>

<div class="pos-shell" id="pos-shell">
    <!-- Barra superior do POS -->
    <div class="pos-topbar">
        <div class="pos-search-wrap">
            <span class="pos-search-ico"><?= Icon::svg('search'); ?></span>
            <input type="text" id="pos-search" placeholder="Buscar produto por nome, SKU ou categoria..." autocomplete="off">
            <span class="pos-kbd">Ctrl K</span>
        </div>

        <div class="pos-top-actions">
            <button type="button" class="pos-pill-btn" id="pos-btn-hold" title="Pausar ou retomar venda atual">
                <?= Icon::svg('pause'); ?> <span id="pos-hold-label">Pausar Venda</span>
            </button>
            <button type="button" class="pos-pill-btn" id="pos-btn-mode" title="Alternar entre Balcão e Delivery">
                <?= Icon::svg('truck'); ?> <span id="pos-mode-label">Balcão</span>
            </button>
            <a href="#pos-pedidos-abertos" class="pos-pill-btn" title="Ver pedidos em andamento">
                <?= Icon::svg('bell'); ?>
                <?php if (!empty($abertas)): ?>
                    <span class="pos-pill-badge"><?= count($abertas); ?></span>
                <?php endif; ?>
            </a>
            <button type="button" class="pos-pill-btn" id="pos-btn-fullscreen" title="Modo tela cheia">
                <?= Icon::svg('fullscreen'); ?>
            </button>
        </div>
    </div>

    <!-- Resumo rápido do dia -->
    <div class="gein-metrics" style="margin-bottom: 1rem;">
        <div class="gein-metric">
            <h4>Vendas Hoje</h4>
            <strong><?= (int) ($totais['quantidade'] ?? 0); ?></strong>
            <span class="gein-badge info"><?= (int) ($totais['balcao'] ?? 0); ?> balcão &middot; <?= (int) ($totais['delivery'] ?? 0); ?> delivery</span>
        </div>
        <div class="gein-metric">
            <h4>Faturamento Hoje</h4>
            <strong>R$ <?= number_format((float) ($totais['faturamento'] ?? 0), 2, ',', '.'); ?></strong>
            <span class="gein-badge success">Pedidos válidos</span>
        </div>
        <div class="gein-metric">
            <h4>Pedidos em Andamento</h4>
            <strong><?= count($abertas ?? []); ?></strong>
            <span class="gein-badge warning">Aguardando conclusão</span>
        </div>
    </div>

    <!-- Workspace principal: Catálogo (esquerda) + Venda Atual (direita) -->
    <div class="pos-workspace">
        <div>
            <!-- Abas de categorias -->
            <div class="pos-categories" id="pos-categories">
                <button type="button" class="pos-cat-btn active" data-cat="todos">Todos</button>
                <?php foreach ($categoriasLista as $cat): ?>
                    <button type="button" class="pos-cat-btn" data-cat="<?= htmlspecialchars(strtolower($cat), ENT_QUOTES, 'UTF-8'); ?>">
                        <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Grid de cards de produtos -->
            <?php if (empty($produtos)): ?>
                <div class="pos-cart-empty">
                    Nenhum produto disponível com saldo em estoque. <a href="/estoque">Cadastre produtos no Estoque</a>.
                </div>
            <?php else: ?>
                <div class="pos-product-grid" id="pos-product-grid">
                    <?php foreach ($produtos as $produto): ?>
                        <?php
                            $catName = trim((string) ($produto['categoria'] ?? 'Geral')) ?: 'Geral';
                            $qtdDisp = (int) $produto['quantidade'];
                            $baixo = $qtdDisp <= 5;
                        ?>
                        <button
                            type="button"
                            class="pos-product-card"
                            data-id="<?= (int) $produto['id']; ?>"
                            data-sku="<?= htmlspecialchars((string) $produto['sku'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-name="<?= htmlspecialchars((string) $produto['descricao'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-cat="<?= htmlspecialchars(strtolower($catName), ENT_QUOTES, 'UTF-8'); ?>"
                            data-price="<?= number_format((float) $produto['preco_venda'], 2, '.', ''); ?>"
                            data-stock="<?= $qtdDisp; ?>"
                        >
                            <div class="pos-product-thumb">
                                <?= Icon::svg('boxes'); ?>
                                <span class="pos-product-sku"><?= htmlspecialchars((string) $produto['sku'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="pos-product-name"><?= htmlspecialchars((string) $produto['descricao'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="pos-product-price">R$ <?= number_format((float) $produto['preco_venda'], 2, ',', '.'); ?></div>
                            <div class="pos-product-stock <?= $baixo ? 'low' : ''; ?>">Estoque: <?= $qtdDisp; ?></div>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- 3 ações rápidas na base (padrão do POS) -->
            <div class="pos-quick-actions">
                <button type="button" class="pos-quick-btn highlight" id="pos-quick-sku">
                    <?= Icon::svg('barcode'); ?> Ler Código / SKU
                </button>
                <button type="button" class="pos-quick-btn" id="pos-quick-discount">
                    <?= Icon::svg('tags'); ?> Aplicar Desconto
                </button>
                <button type="button" class="pos-quick-btn" id="pos-quick-note">
                    <?= Icon::svg('note'); ?> Adicionar Observação
                </button>
            </div>
        </div>

        <!-- Carrinho: Venda Atual -->
        <aside class="pos-cart">
            <div class="pos-cart-header">
                <h3>Venda Atual (<span id="pos-cart-count">0</span>)</h3>
                <button type="button" class="gein-icon-btn delete" id="pos-clear-cart" title="Limpar carrinho" aria-label="Limpar carrinho">
                    <?= Icon::svg('trash'); ?>
                </button>
            </div>

            <div class="pos-cart-items" id="pos-cart-items">
                <div class="pos-cart-empty">Clique nos produtos ao lado para adicionar à venda.</div>
            </div>

            <form method="post" action="/pos" id="pos-checkout-form" style="display:flex; flex-direction:column; gap:0.75rem;">
                <input type="hidden" name="tipo" id="pos-tipo" value="balcao">
                <input type="hidden" name="forma_pagamento" id="pos-pagamento" value="pix">
                <div id="pos-hidden-items"></div>

                <div class="pos-cart-meta">
                    <select name="cliente_id" id="pos-cliente-id">
                        <option value="">Cliente: Consumidor Final</option>
                        <?php foreach (($clientes ?? []) as $cliente): ?>
                            <option value="<?= (int) $cliente['id']; ?>" data-endereco="<?= htmlspecialchars((string) ($cliente['endereco'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars((string) $cliente['razao_social'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div id="pos-delivery-box" style="display:none; gap:0.45rem;">
                        <input type="text" name="endereco_entrega" id="pos-endereco" placeholder="Endereço completo para entrega">
                        <input type="number" name="taxa_entrega" id="pos-taxa" step="0.01" min="0" value="8.00" placeholder="Taxa de entrega (R$)">
                    </div>

                    <div id="pos-discount-box" style="display:none;">
                        <input type="number" name="desconto" id="pos-desconto" step="0.01" min="0" value="0.00" placeholder="Desconto em R$">
                    </div>

                    <div id="pos-note-box" style="display:none;">
                        <input type="text" name="observacao" id="pos-observacao" placeholder="Observação do pedido (ex.: sem cebola, troco)">
                    </div>

                    <label style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.8rem; color:#475569; margin:0; cursor:pointer;">
                        <input type="checkbox" name="finalizar_imediato" id="pos-finalizar" value="1" checked style="width:auto;">
                        Concluir venda imediatamente (Balcão)
                    </label>
                </div>

                <div class="pos-summary">
                    <div class="pos-summary-row">
                        <span>Subtotal</span>
                        <span id="pos-subtotal">R$ 0,00</span>
                    </div>
                    <div class="pos-summary-row discount">
                        <span>Desconto</span>
                        <span id="pos-desconto-view">- R$ 0,00</span>
                    </div>
                    <div class="pos-summary-row" id="pos-taxa-row" style="display:none;">
                        <span>Taxa de entrega</span>
                        <span id="pos-taxa-view">R$ 0,00</span>
                    </div>
                    <div class="pos-summary-row total">
                        <span>Total</span>
                        <span id="pos-total">R$ 0,00</span>
                    </div>
                </div>

                <button type="submit" class="pos-checkout-btn" id="pos-submit-btn" disabled>
                    <span>Finalizar Venda</span>
                    <span id="pos-btn-total">R$ 0,00</span>
                </button>

                <div class="pos-pay-grid" id="pos-pay-grid">
                    <button type="button" class="pos-pay-btn" data-pay="dinheiro">
                        <?= Icon::svg('cash'); ?>
                        <span>Dinheiro</span>
                    </button>
                    <button type="button" class="pos-pay-btn" data-pay="cartao_debito">
                        <?= Icon::svg('card'); ?>
                        <span>Débito</span>
                    </button>
                    <button type="button" class="pos-pay-btn" data-pay="cartao_credito">
                        <?= Icon::svg('card'); ?>
                        <span>Crédito</span>
                    </button>
                    <button type="button" class="pos-pay-btn active" data-pay="pix">
                        <?= Icon::svg('pix'); ?>
                        <span>PIX</span>
                    </button>
                </div>
            </form>
        </aside>
    </div>
</div>

<!-- Pedidos em Andamento -->
<section class="gein-card" id="pos-pedidos-abertos" style="margin-top: 1.25rem;">
    <h3>Pedidos em Andamento (<?= count($abertas ?? []); ?>)</h3>
    <?php if (empty($abertas)): ?>
        <p class="gein-muted">Nenhuma venda em aberto no momento.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente / Endereço</th>
                        <th>Itens</th>
                        <th>Pagamento</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Atualizar Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($abertas as $venda): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($venda['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <span class="gein-badge info"><?= htmlspecialchars($venda['tipo'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </td>
                        <td>
                            <?= htmlspecialchars($venda['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($venda['endereco_entrega'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars($venda['endereco_entrega'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php foreach (($venda['itens'] ?? []) as $it): ?>
                                <div><?= (int) $it['quantidade']; ?>x <?= htmlspecialchars($it['descricao'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endforeach; ?>
                        </td>
                        <td><?= htmlspecialchars(str_replace('_', ' ', (string) $venda['forma_pagamento']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><strong>R$ <?= number_format((float) $venda['total'], 2, ',', '.'); ?></strong></td>
                        <td><span class="gein-badge warning"><?= htmlspecialchars($venda['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <form method="post" action="/pos/<?= (int) $venda['id']; ?>/status" class="gein-inline">
                                <select name="status">
                                    <option value="em_andamento" <?= $venda['status'] === 'em_andamento' ? 'selected' : ''; ?>>Em andamento</option>
                                    <option value="saiu_entrega" <?= $venda['status'] === 'saiu_entrega' ? 'selected' : ''; ?>>Saiu p/ entrega</option>
                                    <option value="concluido">Concluído</option>
                                    <option value="cancelado">Cancelar (estornar)</option>
                                </select>
                                <button type="submit" class="gein-btn sm">Salvar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Histórico -->
<section class="gein-card">
    <h3>Histórico de Pedidos Concluídos e Cancelados</h3>
    <?php if (empty($historico)): ?>
        <p class="gein-muted">Nenhum pedido finalizado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Modalidade</th>
                        <th>Pagamento</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Atualizado em</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historico as $venda): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($venda['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars($venda['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($venda['tipo'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars(str_replace('_', ' ', (string) $venda['forma_pagamento']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>R$ <?= number_format((float) $venda['total'], 2, ',', '.'); ?></td>
                        <td>
                            <span class="gein-badge <?= $venda['status'] === 'concluido' ? 'success' : 'danger'; ?>">
                                <?= htmlspecialchars($venda['status'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td><small><?= htmlspecialchars($venda['updated_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const cart = new Map();
    const formatBRL = (val) => 'R$ ' + Number(val || 0).toFixed(2).replace('.', ',');

    const searchInput = document.getElementById('pos-search');
    const productCards = Array.from(document.querySelectorAll('.pos-product-card'));
    const catButtons = Array.from(document.querySelectorAll('.pos-cat-btn'));
    const cartItemsEl = document.getElementById('pos-cart-items');
    const cartCountEl = document.getElementById('pos-cart-count');
    const hiddenItemsEl = document.getElementById('pos-hidden-items');
    const submitBtn = document.getElementById('pos-submit-btn');

    const tipoInput = document.getElementById('pos-tipo');
    const modeBtn = document.getElementById('pos-btn-mode');
    const modeLabel = document.getElementById('pos-mode-label');
    const deliveryBox = document.getElementById('pos-delivery-box');
    const enderecoInput = document.getElementById('pos-endereco');
    const taxaInput = document.getElementById('pos-taxa');
    const taxaRow = document.getElementById('pos-taxa-row');
    const finalizarCheck = document.getElementById('pos-finalizar');

    const descontoInput = document.getElementById('pos-desconto');
    const discountBox = document.getElementById('pos-discount-box');
    const noteBox = document.getElementById('pos-note-box');
    const obsInput = document.getElementById('pos-observacao');
    const clienteSelect = document.getElementById('pos-cliente-id');

    const pagamentoInput = document.getElementById('pos-pagamento');
    const payButtons = Array.from(document.querySelectorAll('.pos-pay-btn'));

    const holdBtn = document.getElementById('pos-btn-hold');
    const holdLabel = document.getElementById('pos-hold-label');
    const HOLD_KEY = 'gein_pos_held_cart';

    let activeCategory = 'todos';

    function filterProducts() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        productCards.forEach((card) => {
            const matchCat = activeCategory === 'todos' || card.dataset.cat === activeCategory;
            const matchText = q === ''
                || card.dataset.name.toLowerCase().includes(q)
                || card.dataset.sku.toLowerCase().includes(q)
                || card.dataset.cat.includes(q);
            card.style.display = (matchCat && matchText) ? 'flex' : 'none';
        });
    }

    function renderCart() {
        let totalQty = 0;
        let subtotal = 0;
        cartItemsEl.innerHTML = '';
        hiddenItemsEl.innerHTML = '';

        if (cart.size === 0) {
            cartItemsEl.innerHTML = '<div class="pos-cart-empty">Clique nos produtos ao lado para adicionar à venda.</div>';
        } else {
            cart.forEach((item) => {
                totalQty += item.qty;
                const lineTotal = item.price * item.qty;
                subtotal += lineTotal;

                const row = document.createElement('div');
                row.className = 'pos-cart-item';
                row.innerHTML = `
                    <div class="pos-cart-item-icon">
                        <svg class="gein-ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </div>
                    <div>
                        <div class="pos-cart-item-name"></div>
                        <div class="pos-cart-item-sku"></div>
                        <div class="pos-qty-ctrl">
                            <button type="button" class="pos-qty-btn" data-act="dec">-</button>
                            <span style="font-size:0.8rem; font-weight:700; min-width:18px; text-align:center;">${item.qty}</span>
                            <button type="button" class="pos-qty-btn" data-act="inc">+</button>
                        </div>
                    </div>
                    <div class="pos-cart-item-right">
                        <button type="button" class="gein-icon-btn delete" style="width:26px; height:26px;" data-act="del" title="Remover item">
                            <svg class="gein-ico" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                        </button>
                        <span class="pos-cart-item-price">${formatBRL(lineTotal)}</span>
                    </div>
                `;
                row.querySelector('.pos-cart-item-name').textContent = item.name;
                row.querySelector('.pos-cart-item-sku').textContent = `${item.sku} · ${formatBRL(item.price)}`;
                row.querySelector('[data-act="dec"]').addEventListener('click', () => updateQty(item.id, -1));
                row.querySelector('[data-act="inc"]').addEventListener('click', () => updateQty(item.id, 1));
                row.querySelector('[data-act="del"]').addEventListener('click', () => { cart.delete(item.id); renderCart(); });
                cartItemsEl.appendChild(row);

                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'produto_id[]';
                inputId.value = String(item.id);

                const inputQty = document.createElement('input');
                inputQty.type = 'hidden';
                inputQty.name = 'quantidade[]';
                inputQty.value = String(item.qty);

                hiddenItemsEl.appendChild(inputId);
                hiddenItemsEl.appendChild(inputQty);
            });
        }

        const isDelivery = tipoInput.value === 'delivery';
        const taxa = isDelivery ? Math.max(0, parseFloat(taxaInput.value || '0')) : 0;
        const desconto = Math.max(0, parseFloat(descontoInput.value || '0'));
        const total = Math.max(0, subtotal + taxa - desconto);

        cartCountEl.textContent = String(totalQty);
        document.getElementById('pos-subtotal').textContent = formatBRL(subtotal);
        document.getElementById('pos-desconto-view').textContent = '- ' + formatBRL(desconto);
        document.getElementById('pos-taxa-view').textContent = formatBRL(taxa);
        document.getElementById('pos-total').textContent = formatBRL(total);
        document.getElementById('pos-btn-total').textContent = formatBRL(total);
        submitBtn.disabled = cart.size === 0;
    }

    function addProduct(card) {
        const id = Number(card.dataset.id);
        const stock = Number(card.dataset.stock);
        const existing = cart.get(id);
        if (existing) {
            if (existing.qty >= stock) {
                alert(`Estoque máximo atingido para ${existing.name} (${stock} disponíveis).`);
                return;
            }
            existing.qty += 1;
        } else {
            cart.set(id, {
                id,
                sku: card.dataset.sku,
                name: card.dataset.name,
                price: parseFloat(card.dataset.price),
                stock,
                qty: 1,
            });
        }
        renderCart();
    }

    function updateQty(id, delta) {
        const item = cart.get(id);
        if (!item) return;
        const next = item.qty + delta;
        if (next <= 0) {
            cart.delete(id);
        } else if (next > item.stock) {
            alert(`Limite de estoque disponível: ${item.stock}.`);
            return;
        } else {
            item.qty = next;
        }
        renderCart();
    }

    productCards.forEach((card) => card.addEventListener('click', () => addProduct(card)));

    catButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            catButtons.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            activeCategory = btn.dataset.cat;
            filterProducts();
        });
    });

    searchInput?.addEventListener('input', filterProducts);
    searchInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            const q = searchInput.value.trim().toLowerCase();
            if (!q) return;
            const exact = productCards.find((c) => c.dataset.sku.toLowerCase() === q)
                || productCards.find((c) => c.style.display !== 'none');
            if (exact) {
                addProduct(exact);
                searchInput.value = '';
                filterProducts();
            }
        }
    });

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            searchInput?.focus();
        }
    });

    // Alternar Balcão / Delivery
    modeBtn?.addEventListener('click', () => {
        const nextDelivery = tipoInput.value !== 'delivery';
        tipoInput.value = nextDelivery ? 'delivery' : 'balcao';
        modeLabel.textContent = nextDelivery ? 'Delivery' : 'Balcão';
        modeBtn.classList.toggle('active', nextDelivery);
        deliveryBox.style.display = nextDelivery ? 'grid' : 'none';
        taxaRow.style.display = nextDelivery ? 'flex' : 'none';
        enderecoInput.required = nextDelivery;
        finalizarCheck.checked = !nextDelivery;
        renderCart();
    });

    clienteSelect?.addEventListener('change', () => {
        const opt = clienteSelect.options[clienteSelect.selectedIndex];
        if (opt?.dataset.endereco && !enderecoInput.value) {
            enderecoInput.value = opt.dataset.endereco;
        }
    });

    taxaInput?.addEventListener('input', renderCart);
    descontoInput?.addEventListener('input', renderCart);

    // Ações rápidas
    document.getElementById('pos-quick-sku')?.addEventListener('click', () => searchInput?.focus());
    document.getElementById('pos-quick-discount')?.addEventListener('click', () => {
        discountBox.style.display = discountBox.style.display === 'none' ? 'block' : 'none';
        if (discountBox.style.display === 'block') descontoInput?.focus();
    });
    document.getElementById('pos-quick-note')?.addEventListener('click', () => {
        noteBox.style.display = noteBox.style.display === 'none' ? 'block' : 'none';
        if (noteBox.style.display === 'block') obsInput?.focus();
    });

    // Formas de pagamento
    payButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            payButtons.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            pagamentoInput.value = btn.dataset.pay;
        });
    });

    // Limpar carrinho
    document.getElementById('pos-clear-cart')?.addEventListener('click', () => {
        if (cart.size > 0 && confirm('Limpar todos os itens da venda atual?')) {
            cart.clear();
            renderCart();
        }
    });

    // Pausar / Retomar venda (localStorage)
    const refreshHoldLabel = () => {
        const hasHeld = Boolean(localStorage.getItem(HOLD_KEY));
        holdLabel.textContent = hasHeld ? 'Retomar Venda' : 'Pausar Venda';
        holdBtn.classList.toggle('active', hasHeld);
    };
    refreshHoldLabel();

    holdBtn?.addEventListener('click', () => {
        const saved = localStorage.getItem(HOLD_KEY);
        if (saved && cart.size === 0) {
            try {
                const items = JSON.parse(saved);
                items.forEach((it) => cart.set(it.id, it));
                localStorage.removeItem(HOLD_KEY);
                renderCart();
                refreshHoldLabel();
            } catch (_) {}
            return;
        }
        if (cart.size > 0) {
            localStorage.setItem(HOLD_KEY, JSON.stringify(Array.from(cart.values())));
            cart.clear();
            renderCart();
            refreshHoldLabel();
        }
    });

    // Tela cheia nativa
    document.getElementById('pos-btn-fullscreen')?.addEventListener('click', () => {
        const shell = document.getElementById('pos-shell');
        if (!document.fullscreenElement) {
            shell?.requestFullscreen?.();
        } else {
            document.exitFullscreen?.();
        }
    });

    // Se veio com ?modo=delivery, ja ativa o modo Delivery automaticamente
    if (new URLSearchParams(window.location.search).get('modo') === 'delivery') {
        modeBtn?.click();
    }

    renderCart();
})();
</script>
