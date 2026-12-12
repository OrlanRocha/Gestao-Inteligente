<?php
use App\Core\Icon;

$emp = $empresa ?? [];
$nomeLoja = (string) ($emp['nome_fantasia'] ?: ($emp['razao_social'] ?? 'Loja GEIN'));
$logoLoja = (string) ($emp['logo'] ?: '/assets/images/defaultLoja.png');
$enderecoLoja = (string) ($emp['endereco'] ?: 'Rua Principal, 100 — Centro');
$telefoneLoja = (string) ($emp['telefone'] ?: '(11) 3000-1010');
$taxa = (float) ($taxaEntrega ?? 6.00);
$pedidoConfirmado = isset($_GET['pedido']) ? trim((string) $_GET['pedido']) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($nomeLoja, ENT_QUOTES, 'UTF-8'); ?> — Cardápio Online</title>
    <link rel="shortcut icon" href="/assets/images/logo-icone.png" type="image/x-icon">
    <link rel="stylesheet" href="/assets/css/estilo.css">
    <script>if(localStorage.getItem('gein_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');</script>
    <style>
        .loja-page { min-height: 100vh; display: flex; flex-direction: column; }
        .loja-hero {
            background: linear-gradient(135deg, #2ca992 0%, #3DBFA7 100%);
            color: #fff;
            padding: 2rem 1.25rem;
        }
        html[data-theme="dark"] .loja-hero {
            background: linear-gradient(135deg, #0d2b26 0%, #143d35 100%);
            border-bottom: 1px solid rgba(61, 191, 167, 0.25);
        }
        .loja-wrap { max-width: 1220px; width: 100%; margin: 0 auto; }
        .loja-hero-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .loja-brand { display: flex; align-items: center; gap: 1.15rem; }
        .loja-logo {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
            border: 3px solid rgba(255,255,255,0.65);
            box-shadow: 0 6px 18px rgba(0,0,0,0.18);
        }
        .loja-meta { display: flex; flex-wrap: wrap; gap: 0.9rem; margin-top: 0.45rem; font-size: 0.88rem; opacity: 0.95; }
        .loja-meta span { display: inline-flex; align-items: center; gap: 0.35rem; }
        .loja-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 370px;
            gap: 1.5rem;
            padding: 1.5rem 1.25rem 2.5rem;
            align-items: start;
        }
        @media (max-width: 960px) {
            .loja-grid { grid-template-columns: 1fr; }
        }
        .loja-cats { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 1rem 0 1.25rem; }
        .loja-cat-btn {
            border: 1px solid var(--gein-border);
            background: var(--gein-surface);
            color: var(--gein-text);
            padding: 0.45rem 0.95rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .loja-cat-btn.active, .loja-cat-btn:hover {
            background: #3DBFA7;
            color: #fff;
            border-color: #3DBFA7;
        }
        .loja-products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 1rem;
        }
        .loja-product-card {
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 14px;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.75rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            transition: transform 0.15s, border-color 0.2s;
        }
        .loja-product-card:hover { transform: translateY(-2px); border-color: #3DBFA7; }
        .loja-prod-price { font-size: 1.2rem; font-weight: 700; color: #3DBFA7; }
        .loja-cart {
            position: sticky;
            top: 1.25rem;
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 16px;
            padding: 1.25rem;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }
        .loja-cart-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.55rem 0;
            border-bottom: 1px solid var(--gein-border);
        }
        .loja-qty-ctrl { display: inline-flex; align-items: center; gap: 0.35rem; }
        .loja-qty-btn {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            border: 1px solid var(--gein-border);
            background: var(--gein-surface-2);
            color: var(--gein-text);
            cursor: pointer;
            font-weight: 700;
        }
        .loja-banner-ok {
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid #10b981;
            color: var(--gein-text);
            border-radius: 12px;
            padding: 1rem 1.25rem;
            margin: 1rem 1.25rem 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
    </style>
</head>
<body class="loja-page">
    <header class="loja-hero">
        <div class="loja-wrap loja-hero-inner">
            <div class="loja-brand">
                <img src="<?= htmlspecialchars($logoLoja, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($nomeLoja, ENT_QUOTES, 'UTF-8'); ?>" class="loja-logo">
                <div>
                    <span class="gein-badge" style="background:rgba(255,255,255,0.2); color:#fff; margin-bottom:0.3rem;">Aberto agora • Delivery &amp; Retirada</span>
                    <h1 style="margin:0; font-size:1.75rem; color:#fff;"><?= htmlspecialchars($nomeLoja, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <div class="loja-meta">
                        <span><?= Icon::svg('pin'); ?> <?= htmlspecialchars($enderecoLoja, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span><?= Icon::svg('mobile'); ?> <?= htmlspecialchars($telefoneLoja, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span><?= Icon::svg('clock'); ?> Seg–Dom: 10h às 23h</span>
                    </div>
                </div>
            </div>
            <div class="gein-inline">
                <button type="button" class="gein-btn sm secondary theme-toggle-btn" title="Alternar tema Claro / Escuro">
                    <?= Icon::svg('moon', 'gein-ico ico-moon'); ?>
                    <?= Icon::svg('sun', 'gein-ico ico-sun'); ?>
                </button>
                <a href="/" class="gein-btn sm secondary">Início</a>
                <a href="/login" class="gein-btn sm secondary">Área do Lojista</a>
            </div>
        </div>
    </header>

    <?php if ($pedidoConfirmado !== ''): ?>
        <div class="loja-wrap">
            <div class="loja-banner-ok">
                <div>
                    <strong>Pedido <?= htmlspecialchars($pedidoConfirmado, ENT_QUOTES, 'UTF-8'); ?> recebido com sucesso!</strong><br>
                    <small>Seu pedido já entrou na fila de preparo da cozinha (KDS) e no painel de Delivery.</small>
                </div>
                <a href="/loja" class="gein-btn sm">Fazer novo pedido</a>
            </div>
        </div>
    <?php endif; ?>

    <main class="loja-wrap loja-grid">
        <section>
            <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
                <h2 style="margin:0;">Cardápio / Catálogo Disponível</h2>
                <input type="search" id="loja-search" placeholder="Buscar produto..." style="max-width:280px;">
            </div>

            <div class="loja-cats">
                <button type="button" class="loja-cat-btn active" data-cat="todos">Todos (<?= count($produtos ?? []); ?>)</button>
                <?php foreach (($categorias ?? []) as $cat): ?>
                    <button type="button" class="loja-cat-btn" data-cat="<?= htmlspecialchars(mb_strtolower($cat), ENT_QUOTES, 'UTF-8'); ?>">
                        <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <?php if (empty($produtos)): ?>
                <div class="gein-card">
                    <p class="gein-muted">Nenhum produto disponível em estoque no momento.</p>
                </div>
            <?php else: ?>
                <div class="loja-products" id="loja-products">
                    <?php foreach ($produtos as $p): ?>
                        <?php $catNorm = mb_strtolower(trim((string) ($p['categoria'] ?? 'Geral')) ?: 'Geral'); ?>
                        <article
                            class="loja-product-card"
                            data-cat="<?= htmlspecialchars($catNorm, ENT_QUOTES, 'UTF-8'); ?>"
                            data-name="<?= htmlspecialchars(mb_strtolower((string) $p['descricao'] . ' ' . (string) $p['sku']), ENT_QUOTES, 'UTF-8'); ?>"
                        >
                            <div>
                                <div class="gein-inline" style="justify-content:space-between; margin-bottom:0.4rem;">
                                    <span class="gein-badge info"><?= htmlspecialchars((string) ($p['categoria'] ?? 'Geral'), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <small class="gein-muted">Disp: <?= (int) $p['quantidade']; ?></small>
                                </div>
                                <h4 style="margin:0.25rem 0 0.25rem;"><?= htmlspecialchars((string) $p['descricao'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <small class="gein-muted">SKU: <?= htmlspecialchars((string) $p['sku'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </div>
                            <div class="gein-inline" style="justify-content:space-between; margin-top:0.5rem;">
                                <span class="loja-prod-price">R$ <?= number_format((float) $p['preco_venda'], 2, ',', '.'); ?></span>
                                <button
                                    type="button"
                                    class="gein-btn sm btn-add-cart"
                                    data-id="<?= (int) $p['id']; ?>"
                                    data-nome="<?= htmlspecialchars((string) $p['descricao'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-preco="<?= number_format((float) $p['preco_venda'], 2, '.', ''); ?>"
                                    data-max="<?= (int) $p['quantidade']; ?>"
                                >
                                    <?= Icon::svg('plus'); ?> Adicionar
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <aside class="loja-cart">
            <h3 style="margin-top:0; display:flex; align-items:center; justify-content:space-between;">
                <span>Seu Pedido</span>
                <span class="gein-badge info" id="loja-cart-count">0 itens</span>
            </h3>

            <div id="loja-cart-list" style="margin-bottom:1rem;">
                <p class="gein-muted" style="font-size:0.9rem;">Seu carrinho está vazio. Clique em "Adicionar" nos itens do catálogo.</p>
            </div>

            <div style="border-top:1px dashed var(--gein-border); padding-top:0.75rem; margin-bottom:1rem; font-size:0.92rem;">
                <div class="gein-inline" style="justify-content:space-between; margin-bottom:0.25rem;">
                    <span>Subtotal</span>
                    <strong id="loja-subtotal">R$ 0,00</strong>
                </div>
                <div class="gein-inline" style="justify-content:space-between; margin-bottom:0.35rem;">
                    <span>Taxa de entrega</span>
                    <strong id="loja-taxa">R$ <?= number_format($taxa, 2, ',', '.'); ?></strong>
                </div>
                <div class="gein-inline" style="justify-content:space-between; font-size:1.1rem; color:#3DBFA7;">
                    <strong>Total</strong>
                    <strong id="loja-total">R$ 0,00</strong>
                </div>
            </div>

            <form method="post" action="/loja/pedido" id="loja-checkout-form" class="gein-form-stack">
                <div id="loja-hidden-items"></div>
                <div>
                    <label for="loja-nome">Seu Nome *</label>
                    <input id="loja-nome" type="text" name="cliente_nome" required placeholder="Ex: João Silva">
                </div>
                <div>
                    <label for="loja-tel">WhatsApp / Telefone *</label>
                    <input id="loja-tel" type="text" name="cliente_telefone" required placeholder="(11) 99999-9999">
                </div>
                <div>
                    <label for="loja-end">Endereço de Entrega *</label>
                    <input id="loja-end" type="text" name="endereco_entrega" required placeholder="Rua, nº, bairro, complemento">
                </div>
                <div>
                    <label for="loja-pag">Forma de Pagamento</label>
                    <select id="loja-pag" name="forma_pagamento">
                        <option value="pix">PIX</option>
                        <option value="cartao_credito">Cartão de Crédito (na entrega)</option>
                        <option value="cartao_debito">Cartão de Débito (na entrega)</option>
                        <option value="dinheiro">Dinheiro (na entrega)</option>
                    </select>
                </div>
                <div>
                    <label for="loja-obs">Observação (troco, ponto de referência)</label>
                    <input id="loja-obs" type="text" name="observacao" placeholder="Ex: Troco para R$ 50 • Portão azul">
                </div>
                <button type="submit" id="loja-submit-btn" class="gein-btn" style="width:100%; justify-content:center;" disabled>
                    <?= Icon::svg('truck'); ?> Finalizar Pedido Delivery
                </button>
            </form>
        </aside>
    </main>

    <script>
    (() => {
        const TAXA = <?= json_encode($taxa); ?>;
        const cart = new Map();
        const fmt = (v) => 'R$ ' + Number(v || 0).toFixed(2).replace('.', ',');
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        // Theme toggle
        document.querySelectorAll('.theme-toggle-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                if (isDark) {
                    document.documentElement.removeAttribute('data-theme');
                    localStorage.setItem('gein_theme', 'light');
                } else {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    localStorage.setItem('gein_theme', 'dark');
                }
            });
        });

        // Filter by category and search
        let activeCat = 'todos';
        const cards = Array.from(document.querySelectorAll('.loja-product-card'));
        const searchEl = document.getElementById('loja-search');

        const filterCards = () => {
            const q = (searchEl?.value || '').trim().toLowerCase();
            cards.forEach((c) => {
                const matchCat = activeCat === 'todos' || c.dataset.cat === activeCat;
                const matchQ = !q || (c.dataset.name || '').includes(q);
                c.style.display = (matchCat && matchQ) ? '' : 'none';
            });
        };

        document.querySelectorAll('.loja-cat-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.loja-cat-btn').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                activeCat = btn.dataset.cat || 'todos';
                filterCards();
            });
        });
        if (searchEl) searchEl.addEventListener('input', filterCards);

        // Cart logic
        const listEl = document.getElementById('loja-cart-list');
        const countEl = document.getElementById('loja-cart-count');
        const subEl = document.getElementById('loja-subtotal');
        const totalEl = document.getElementById('loja-total');
        const hiddenEl = document.getElementById('loja-hidden-items');
        const submitBtn = document.getElementById('loja-submit-btn');

        const renderCart = () => {
            let subtotal = 0;
            let totalQtd = 0;
            hiddenEl.innerHTML = '';

            if (cart.size === 0) {
                listEl.innerHTML = '<p class="gein-muted" style="font-size:0.9rem;">Seu carrinho está vazio. Clique em "Adicionar" nos itens do catálogo.</p>';
                countEl.textContent = '0 itens';
                subEl.textContent = fmt(0);
                totalEl.textContent = fmt(0);
                submitBtn.disabled = true;
                return;
            }

            let html = '';
            cart.forEach((item) => {
                const line = item.preco * item.qtd;
                subtotal += line;
                totalQtd += item.qtd;
                html += `
                    <div class="loja-cart-item">
                        <div>
                            <strong style="font-size:0.9rem;">${esc(item.nome)}</strong><br>
                            <small class="gein-muted">${fmt(item.preco)} cada</small>
                        </div>
                        <div class="loja-qty-ctrl">
                            <button type="button" class="loja-qty-btn" data-dec="${item.id}">−</button>
                            <strong>${item.qtd}</strong>
                            <button type="button" class="loja-qty-btn" data-inc="${item.id}">+</button>
                        </div>
                    </div>
                `;
                hiddenEl.innerHTML += `<input type="hidden" name="produto_id[]" value="${item.id}"><input type="hidden" name="quantidade[]" value="${item.qtd}">`;
            });

            listEl.innerHTML = html;
            countEl.textContent = `${totalQtd} ${totalQtd === 1 ? 'item' : 'itens'}`;
            subEl.textContent = fmt(subtotal);
            totalEl.textContent = fmt(subtotal + TAXA);
            submitBtn.disabled = false;

            listEl.querySelectorAll('[data-dec]').forEach((b) => {
                b.addEventListener('click', () => {
                    const id = Number(b.dataset.dec);
                    const it = cart.get(id);
                    if (!it) return;
                    if (it.qtd <= 1) cart.delete(id); else it.qtd--;
                    renderCart();
                });
            });
            listEl.querySelectorAll('[data-inc]').forEach((b) => {
                b.addEventListener('click', () => {
                    const id = Number(b.dataset.inc);
                    const it = cart.get(id);
                    if (!it || it.qtd >= it.max) return;
                    it.qtd++;
                    renderCart();
                });
            });
        };

        document.querySelectorAll('.btn-add-cart').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = Number(btn.dataset.id);
                const max = Number(btn.dataset.max || 99);
                const existing = cart.get(id);
                if (existing) {
                    if (existing.qtd < max) existing.qtd++;
                } else {
                    cart.set(id, {
                        id,
                        nome: btn.dataset.nome || 'Produto',
                        preco: parseFloat(btn.dataset.preco || '0'),
                        qtd: 1,
                        max
                    });
                }
                renderCart();
            });
        });

        renderCart();
    })();
    </script>
</body>
</html>
