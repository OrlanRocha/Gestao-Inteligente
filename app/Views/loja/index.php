<?php
use App\Core\Icon;

$emp = $empresa ?? [];
$nomeLoja = (string) ($emp['nome_fantasia'] ?: ($emp['razao_social'] ?? 'Loja GEIN'));
$logoLoja = (string) ($emp['logo'] ?? '');
$temLogoCustom = $logoLoja !== '' && !str_contains($logoLoja, 'defaultLoja');
$siglaLoja = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $nomeLoja) ?: 'GE', 0, 2));
$enderecoLoja = (string) ($emp['endereco'] ?: 'Rua Principal, 100 — Centro');
$telefoneLoja = (string) ($emp['telefone'] ?: '(11) 3000-1010');
$horarioLoja = (string) ($emp['loja_horario'] ?: 'Seg–Dom: 10h às 23h');

$pagOnlineAtivo = !array_key_exists('pagamento_online_ativo', $emp) || !empty($emp['pagamento_online_ativo']);
$pagEntregaAtivo = !array_key_exists('pagamento_entrega_ativo', $emp) || !empty($emp['pagamento_entrega_ativo']);
$aceitaRetirada = !array_key_exists('aceita_retirada', $emp) || !empty($emp['aceita_retirada']);
$pixChave = (string) ($emp['pix_chave_online'] ?? '');
$taxaBase = (float) ($emp['frete_taxa_fixa'] ?? 5.00);
$distMaxKm = (float) ($emp['frete_distancia_max_km'] ?? 12.0);
$gratisAcima = (float) ($emp['frete_gratis_acima'] ?? 0.0);
$lojaCor1 = (string) ($emp['loja_cor_primaria'] ?? '#3DBFA7');
$lojaCor2 = (string) ($emp['loja_cor_secundaria'] ?? '#2ca992');
$lojaHeroBg = trim((string) ($emp['loja_hero_bg'] ?? ''));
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
        .loja-page {
            --loja-primary: <?= htmlspecialchars($lojaCor1, ENT_QUOTES, 'UTF-8'); ?>;
            --loja-secondary: <?= htmlspecialchars($lojaCor2, ENT_QUOTES, 'UTF-8'); ?>;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--gein-bg);
        }
        .loja-page .gein-btn:not(.secondary):not(.danger) {
            background: var(--loja-primary);
            border-color: var(--loja-primary);
        }
        .loja-page .gein-btn:not(.secondary):not(.danger):hover {
            background: var(--loja-secondary);
            border-color: var(--loja-secondary);
        }
        .loja-hero {
            background: <?= $lojaHeroBg !== ''
                ? "linear-gradient(rgba(15, 23, 42, 0.52), rgba(15, 23, 42, 0.65)), url('" . htmlspecialchars($lojaHeroBg, ENT_QUOTES, 'UTF-8') . "') center/cover no-repeat"
                : 'linear-gradient(135deg, var(--loja-secondary) 0%, var(--loja-primary) 100%)'; ?>;
            color: #fff;
            padding: 1.75rem 1.25rem;
        }
        html[data-theme="dark"] .loja-hero {
            background: <?= $lojaHeroBg !== ''
                ? "linear-gradient(rgba(10, 16, 22, 0.64), rgba(10, 16, 22, 0.78)), url('" . htmlspecialchars($lojaHeroBg, ENT_QUOTES, 'UTF-8') . "') center/cover no-repeat"
                : 'linear-gradient(135deg, color-mix(in srgb, var(--loja-secondary) 48%, #0b1318) 0%, color-mix(in srgb, var(--loja-primary) 55%, #0b1318) 100%)'; ?>;
            border-bottom: 1px solid rgba(255, 255, 255, 0.14);
        }
        .loja-wrap { max-width: 1240px; width: 100%; margin: 0 auto; }
        .loja-hero-inner { display: flex; align-items: center; justify-content: space-between; gap: 1.25rem; flex-wrap: wrap; }
        .loja-brand { display: flex; align-items: center; gap: 1rem; }
        .loja-logo-img, .loja-logo-initials {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.65);
            box-shadow: 0 6px 18px rgba(0,0,0,0.18);
            flex-shrink: 0;
        }
        .loja-logo-img { object-fit: cover; background: #fff; }
        .loja-logo-initials {
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0f3d35, #1e6d5f);
            color: #fff;
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: 0.04em;
        }
        .loja-meta { display: flex; flex-wrap: wrap; gap: 0.85rem; margin-top: 0.4rem; font-size: 0.86rem; opacity: 0.95; }
        .loja-meta span { display: inline-flex; align-items: center; gap: 0.35rem; }

        .loja-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 380px;
            gap: 1.5rem;
            padding: 1.5rem 1.25rem 3rem;
            align-items: start;
        }
        @media (max-width: 960px) { .loja-grid { grid-template-columns: 1fr; } }

        .loja-search {
            width: 100%;
            max-width: 300px;
            padding: 0.58rem 0.95rem;
            border: 1px solid var(--gein-border);
            border-radius: 10px;
            background: var(--gein-surface);
            color: var(--gein-text-dark);
            font-size: 0.9rem;
        }
        .loja-cats { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 1rem 0 1.25rem; }
        .loja-cat-btn {
            border: 1px solid var(--gein-border);
            background: var(--gein-surface);
            color: var(--gein-text);
            padding: 0.45rem 0.95rem;
            border-radius: 999px;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.18s;
        }
        .loja-cat-btn.active, .loja-cat-btn:hover { background: var(--loja-primary); color: #fff; border-color: var(--loja-primary); }

        .loja-products { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 1rem; }
        .loja-product-card {
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            transition: transform 0.15s, border-color 0.2s;
        }
        .loja-product-card:hover { transform: translateY(-2px); border-color: var(--loja-primary); }
        .loja-prod-thumb {
            width: 100%;
            height: 148px;
            background: linear-gradient(135deg, color-mix(in srgb, var(--loja-primary) 16%, var(--gein-bg)), color-mix(in srgb, var(--loja-secondary) 24%, var(--gein-bg)));
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }
        .loja-prod-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .loja-prod-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
            color: var(--loja-primary);
            opacity: 0.85;
        }
        .loja-prod-placeholder svg { width: 38px; height: 38px; }
        .loja-prod-body {
            padding: 0.9rem 1rem 1rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.65rem;
            flex: 1;
        }
        .loja-prod-price { font-size: 1.18rem; font-weight: 800; color: var(--loja-primary); }

        /* Carrinho Moderno */
        .loja-cart {
            position: sticky;
            top: 1.25rem;
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 16px;
            padding: 1.25rem;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .loja-cart-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--gein-border);
        }
        .loja-cart-items {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
            max-height: 320px;
            overflow-y: auto;
        }
        .loja-cart-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            padding: 0.65rem 0.75rem;
            border-radius: 10px;
            background: rgba(148, 163, 184, 0.08);
            border: 1px solid var(--gein-border);
        }
        .loja-qty-ctrl { display: inline-flex; align-items: center; gap: 0.4rem; }
        .loja-qty-btn {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: 1px solid var(--gein-border);
            background: var(--gein-surface);
            color: var(--gein-text-dark);
            cursor: pointer;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .loja-qty-btn:hover { border-color: #3DBFA7; color: #3DBFA7; }
        .loja-totals {
            border-top: 1px dashed var(--gein-border);
            padding-top: 0.85rem;
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            font-size: 0.92rem;
        }
        .loja-tot-row { display: flex; justify-content: space-between; align-items: center; }
        .loja-tot-row.grand {
            font-size: 1.18rem;
            font-weight: 800;
            color: var(--loja-primary);
            padding-top: 0.45rem;
            border-top: 1px solid var(--gein-border);
            margin-top: 0.25rem;
        }

        /* Wizard de Checkout Guiado (Modal) */
        .wiz-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(3px);
            z-index: 200;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .wiz-backdrop.open { display: flex; }
        .wiz-dialog {
            width: 100%;
            max-width: 540px;
            max-height: 92dvh;
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .wiz-head {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--gein-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .wiz-steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.35rem;
            padding: 0.75rem 1.25rem;
            background: rgba(148, 163, 184, 0.08);
            border-bottom: 1px solid var(--gein-border);
        }
        .wiz-step-pill {
            text-align: center;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.35rem 0.25rem;
            border-radius: 8px;
            color: var(--gein-muted);
            background: transparent;
        }
        .wiz-step-pill.active { background: var(--loja-primary); color: #fff; }
        .wiz-step-pill.done { background: color-mix(in srgb, var(--loja-primary) 18%, transparent); color: var(--loja-primary); }
        .wiz-body {
            padding: 1.25rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .wiz-pane { display: none; flex-direction: column; gap: 0.85rem; }
        .wiz-pane.active { display: flex; }
        .wiz-field label { display: block; font-size: 0.82rem; font-weight: 600; margin-bottom: 0.3rem; color: var(--gein-text-dark); }
        .wiz-field input, .wiz-field select, .wiz-field textarea {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border: 1px solid var(--gein-border);
            border-radius: 10px;
            background: var(--gein-bg);
            color: var(--gein-text-dark);
            font-size: 0.92rem;
        }
        .wiz-radio-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem; }
        .wiz-radio-card {
            border: 1.5px solid var(--gein-border);
            border-radius: 12px;
            padding: 0.85rem;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            transition: all 0.16s;
        }
        .wiz-radio-card.selected { border-color: var(--loja-primary); background: color-mix(in srgb, var(--loja-primary) 12%, transparent); }
        .wiz-msg { padding: 0.7rem 0.9rem; border-radius: 10px; font-size: 0.84rem; display: none; }
        .wiz-msg.show { display: block; }
        .wiz-msg.ok { background: rgba(16, 185, 129, 0.14); border: 1px solid #10b981; color: var(--gein-text-dark); }
        .wiz-msg.err { background: rgba(239, 68, 68, 0.14); border: 1px solid #ef4444; color: var(--gein-text-dark); }
        .loja-banner-ok {
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid #10b981;
            color: var(--gein-text-dark);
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
                <?php if ($temLogoCustom): ?>
                    <img src="<?= htmlspecialchars($logoLoja, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($nomeLoja, ENT_QUOTES, 'UTF-8'); ?>" class="loja-logo-img">
                <?php else: ?>
                    <div class="loja-logo-initials"><?= htmlspecialchars($siglaLoja, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <div>
                    <span class="gein-badge" style="background:rgba(255,255,255,0.2); color:#fff; margin-bottom:0.3rem;">
                        Aberto agora • Delivery (até <?= number_format($distMaxKm, 1, ',', '.'); ?> km)<?= $aceitaRetirada ? ' &amp; Retirada' : ''; ?>
                    </span>
                    <h1 style="margin:0; font-size:1.7rem; color:#fff;"><?= htmlspecialchars($nomeLoja, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <div class="loja-meta">
                        <span><?= Icon::svg('pin'); ?> <?= htmlspecialchars($enderecoLoja, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span><?= Icon::svg('mobile'); ?> <?= htmlspecialchars($telefoneLoja, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span><?= Icon::svg('clock'); ?> <?= htmlspecialchars($horarioLoja, ENT_QUOTES, 'UTF-8'); ?></span>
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
                    <small>Seu pedido já foi enviado para a cozinha (KDS) e para o Delivery. Você receberá as atualizações no WhatsApp!</small>
                </div>
                <a href="/loja" class="gein-btn sm">Fazer novo pedido</a>
            </div>
        </div>
    <?php endif; ?>

    <main class="loja-wrap loja-grid">
        <section>
            <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
                <h2 style="margin:0;">Cardápio / Catálogo Disponível</h2>
                <input type="search" id="loja-search" class="loja-search" placeholder="Buscar produto...">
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
                <div class="gein-card"><p class="gein-muted">Nenhum produto disponível no momento.</p></div>
            <?php else: ?>
                <div class="loja-products" id="loja-products">
                    <?php foreach ($produtos as $p): ?>
                        <?php
                            $nomePrd = (string) ($p['nome'] ?? ($p['descricao'] ?? 'Produto'));
                            $descPrd = (string) (!empty($p['nome']) ? ($p['descricao'] ?? '') : '');
                            $imgPrd = trim((string) ($p['imagem'] ?? ''));
                            $catNorm = mb_strtolower(trim((string) ($p['categoria'] ?? 'Geral')) ?: 'Geral');
                            $comps = is_array($p['componentes'] ?? null) ? $p['componentes'] : [];
                            $temPersonalizacao = !empty($permitePersonalizar) && !empty($p['permite_personalizar']) && !empty($comps);
                            $placeholderIcon = str_contains($catNorm, 'lanche') || str_contains($catNorm, 'combo') || str_contains($catNorm, 'pizza') ? 'utensils' : 'boxes';
                        ?>
                        <article
                            class="loja-product-card"
                            data-cat="<?= htmlspecialchars($catNorm, ENT_QUOTES, 'UTF-8'); ?>"
                            data-name="<?= htmlspecialchars(mb_strtolower($nomePrd . ' ' . (string) $p['sku']), ENT_QUOTES, 'UTF-8'); ?>"
                        >
                            <div class="loja-prod-thumb">
                                <?php if ($imgPrd !== ''): ?>
                                    <img src="<?= htmlspecialchars($imgPrd, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($nomePrd, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="loja-prod-placeholder">
                                        <?= Icon::svg($placeholderIcon); ?>
                                        <span style="font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em;"><?= htmlspecialchars((string) ($p['categoria'] ?? 'Cardápio'), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="loja-prod-body">
                                <div>
                                    <div class="gein-inline" style="justify-content:space-between; margin-bottom:0.35rem;">
                                        <span class="gein-badge info"><?= htmlspecialchars((string) ($p['categoria'] ?? 'Geral'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if ($temPersonalizacao): ?>
                                            <span class="gein-badge success" style="font-size:0.68rem;">Personalizável</span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 style="margin:0.2rem 0 0.25rem;"><?= htmlspecialchars($nomePrd, ENT_QUOTES, 'UTF-8'); ?></h4>
                                    <?php if ($descPrd !== ''): ?>
                                        <small class="gein-muted" style="display:block; line-height:1.35;"><?= htmlspecialchars($descPrd, ENT_QUOTES, 'UTF-8'); ?></small>
                                    <?php endif; ?>
                                </div>
                                <div class="gein-inline" style="justify-content:space-between; margin-top:0.35rem;">
                                    <span class="loja-prod-price">R$ <?= number_format((float) $p['preco_venda'], 2, ',', '.'); ?></span>
                                    <button
                                        type="button"
                                        class="gein-btn sm btn-add-cart"
                                        title="Adicionar ao carrinho"
                                        data-id="<?= (int) $p['id']; ?>"
                                        data-cardapio-id="<?= empty($p['origem_estoque']) ? (int) $p['id'] : 0; ?>"
                                        data-estoque-id="<?= (int) ($p['estoque_id'] ?? $p['id']); ?>"
                                        data-nome="<?= htmlspecialchars($nomePrd, ENT_QUOTES, 'UTF-8'); ?>"
                                        data-preco="<?= number_format((float) $p['preco_venda'], 2, '.', ''); ?>"
                                        data-personalizar="<?= $temPersonalizacao ? '1' : '0'; ?>"
                                        data-componentes="<?= htmlspecialchars(json_encode($comps, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <?= Icon::svg('cart'); ?> <?= Icon::svg('plus'); ?>
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Carrinho Moderno (ícone de carrinho no lugar do texto) -->
        <aside class="loja-cart">
            <div class="loja-cart-head">
                <div class="gein-inline" style="gap:0.5rem;" title="Carrinho de Compras" aria-label="Carrinho de Compras">
                    <span style="display:inline-flex; align-items:center; justify-content:center; width:38px; height:38px; border-radius:10px; background:rgba(61,191,167,0.16); color:#3DBFA7;">
                        <?= Icon::svg('cart'); ?>
                    </span>
                </div>
                <span class="gein-badge info" id="loja-cart-count">0 itens</span>
            </div>

            <div class="loja-cart-items" id="loja-cart-list">
                <p class="gein-muted" style="font-size:0.88rem; margin:0.5rem 0;">Seu carrinho está vazio. Clique em <strong>+ Adicionar</strong> nos produtos ao lado.</p>
            </div>

            <?php if ($gratisAcima > 0): ?>
                <div class="gein-hint" style="font-size:0.78rem; padding:0.5rem 0.7rem;">
                    Frete grátis para pedidos acima de <strong>R$ <?= number_format($gratisAcima, 2, ',', '.'); ?></strong>!
                </div>
            <?php endif; ?>

            <div class="loja-totals">
                <div class="loja-tot-row">
                    <span>Subtotal</span>
                    <strong id="loja-subtotal">R$ 0,00</strong>
                </div>
                <div class="loja-tot-row">
                    <span>Frete (a calcular no endereço)</span>
                    <strong id="loja-taxa">R$ <?= number_format($taxaBase, 2, ',', '.'); ?></strong>
                </div>
                <div class="loja-tot-row grand">
                    <span>Total Estimado</span>
                    <span id="loja-total">R$ 0,00</span>
                </div>
            </div>

            <button type="button" id="btn-abrir-checkout" class="gein-btn" style="width:100%; justify-content:center; padding:0.8rem;" disabled>
                <?= Icon::svg('truck'); ?> Continuar para Finalizar Pedido →
            </button>
        </aside>
    </main>

    <!-- Modal de Personalização de Componentes do Lanche -->
    <div class="wiz-backdrop" id="cust-backdrop" aria-hidden="true">
        <div class="wiz-dialog" role="dialog" aria-modal="true" style="max-width:480px;">
            <div class="wiz-head">
                <div>
                    <strong id="cust-title" style="font-size:1.02rem; display:block;">Personalizar Produto</strong>
                    <small class="gein-muted" id="cust-subtitle"></small>
                </div>
                <button type="button" class="gein-btn sm secondary" id="cust-close">Fechar</button>
            </div>
            <div class="wiz-body" id="cust-body"></div>
            <div style="padding:0.9rem 1.25rem; border-top:1px solid var(--gein-border); display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
                <div>
                    <small class="gein-muted" style="display:block;">Preço unitário</small>
                    <strong id="cust-price-view" style="font-size:1.15rem; color:#3DBFA7;">R$ 0,00</strong>
                </div>
                <button type="button" class="gein-btn" id="cust-confirm-btn">
                    <?= Icon::svg('cart'); ?> Adicionar
                </button>
            </div>
        </div>
    </div>

    <!-- Checkout Guiado em 4 Etapas -->
    <div class="wiz-backdrop" id="wiz-backdrop" aria-hidden="true">
        <div class="wiz-dialog" role="dialog" aria-modal="true" aria-labelledby="wiz-title">
            <div class="wiz-head">
                <strong id="wiz-title" style="font-size:1.05rem;">Finalizar Pedido (Modo Guiado)</strong>
                <button type="button" class="gein-btn sm secondary" id="wiz-close">Fechar</button>
            </div>

            <div class="wiz-steps">
                <div class="wiz-step-pill active" data-step-ind="1">1. WhatsApp</div>
                <div class="wiz-step-pill" data-step-ind="2">2. Código</div>
                <div class="wiz-step-pill" data-step-ind="3">3. Entrega</div>
                <div class="wiz-step-pill" data-step-ind="4">4. Pagamento</div>
            </div>

            <form method="post" action="/loja/pedido" id="loja-checkout-form" class="wiz-body">
                <div id="loja-hidden-items"></div>
                <input type="hidden" name="taxa_entrega" id="wiz-taxa-input" value="<?= number_format($taxaBase, 2, '.', ''); ?>">
                <input type="hidden" name="modalidade_entrega" id="wiz-mod-entrega" value="delivery">
                <input type="hidden" name="pagamento_modalidade" id="wiz-pag-mod" value="<?= $pagOnlineAtivo ? 'online' : 'recebimento'; ?>">

                <div class="wiz-msg" id="wiz-msg"></div>

                <!-- ETAPA 1: Telefone / WhatsApp -->
                <div class="wiz-pane active" data-step-pane="1">
                    <div>
                        <h3 style="margin:0 0 0.25rem;">Qual é o seu WhatsApp?</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.86rem;">
                            Vamos verificar se você já comprou aqui para puxar seu nome e endereço automaticamente!
                        </p>
                    </div>
                    <div class="wiz-field">
                        <label for="wiz-tel">Número do WhatsApp (com DDD) *</label>
                        <input id="wiz-tel" type="tel" name="cliente_telefone" required placeholder="(11) 99999-9999" autocomplete="tel">
                    </div>
                    <button type="button" class="gein-btn" id="wiz-btn-step1" style="width:100%; justify-content:center;">
                        Continuar →
                    </button>
                </div>

                <!-- ETAPA 2: Código de Verificação WhatsApp -->
                <div class="wiz-pane" data-step-pane="2">
                    <div>
                        <h3 style="margin:0 0 0.25rem;">Digite o código enviado no WhatsApp</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.86rem;" id="wiz-otp-desc">
                            Enviamos um código de 6 dígitos para o seu WhatsApp.
                        </p>
                    </div>
                    <div class="wiz-field">
                        <label for="wiz-otp">Código de 6 dígitos *</label>
                        <input id="wiz-otp" type="text" maxlength="6" inputmode="numeric" placeholder="000000" style="font-size:1.35rem; letter-spacing:0.35em; text-align:center; font-weight:800;">
                    </div>
                    <div class="gein-inline" style="justify-content:space-between;">
                        <button type="button" class="gein-btn secondary" data-go-step="1">← Alterar telefone</button>
                        <button type="button" class="gein-btn" id="wiz-btn-step2">Verificar código →</button>
                    </div>
                </div>

                <!-- ETAPA 3: Dados do Cliente + Endereço + Cálculo de Frete KM -->
                <div class="wiz-pane" data-step-pane="3">
                    <div>
                        <h3 style="margin:0 0 0.25rem;">Seus Dados &amp; Entrega</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.84rem;" id="wiz-client-badge">Confirme seus dados e o endereço para calcularmos o frete.</p>
                    </div>

                    <div class="wiz-radio-grid">
                        <div class="wiz-radio-card selected" data-entrega-opt="delivery">
                            <strong>🛵 Delivery</strong>
                            <small class="gein-muted">Raio até <?= number_format($distMaxKm, 1, ',', '.'); ?> km</small>
                        </div>
                        <?php if ($aceitaRetirada): ?>
                            <div class="wiz-radio-card" data-entrega-opt="retirada">
                                <strong>🏪 Retirada na Loja</strong>
                                <small class="gein-muted">Sem taxa de frete</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="wiz-field">
                        <label for="wiz-nome">Seu Nome Completo *</label>
                        <input id="wiz-nome" type="text" name="cliente_nome" required placeholder="Ex: Maria Souza">
                    </div>
                    <div class="wiz-field">
                        <label for="wiz-email">E-mail (opcional — para receber resumo)</label>
                        <input id="wiz-email" type="email" name="cliente_email" placeholder="cliente@email.com">
                    </div>
                    <div id="wiz-delivery-fields" style="display:flex; flex-direction:column; gap:0.65rem;">
                        <div class="wiz-field">
                            <label for="wiz-end">Endereço Completo de Entrega *</label>
                            <input id="wiz-end" type="text" name="endereco_entrega" placeholder="Rua, número, bairro, cidade">
                        </div>
                        <button type="button" class="gein-btn sm secondary" id="wiz-btn-frete" style="align-self:flex-start;">
                            <?= Icon::svg('pin'); ?> Calcular Distância (KM) e Frete
                        </button>
                        <div id="wiz-frete-info" class="gein-hint" style="display:none; font-size:0.82rem;"></div>
                    </div>

                    <div class="gein-inline" style="justify-content:space-between; margin-top:0.25rem;">
                        <button type="button" class="gein-btn secondary" data-go-step="1">← Voltar</button>
                        <button type="button" class="gein-btn" id="wiz-btn-step3">Ir para Pagamento →</button>
                    </div>
                </div>

                <!-- ETAPA 4: Pagamento (Online ou no Recebimento) + Confirmação -->
                <div class="wiz-pane" data-step-pane="4">
                    <div>
                        <h3 style="margin:0 0 0.25rem;">Forma de Pagamento</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.84rem;">Escolha como prefere pagar seu pedido.</p>
                    </div>

                    <div class="wiz-radio-grid">
                        <?php if ($pagOnlineAtivo): ?>
                            <div class="wiz-radio-card selected" data-pag-mod="online">
                                <strong>⚡ Pagamento Online</strong>
                                <small class="gein-muted">PIX Online ou Cartão</small>
                            </div>
                        <?php endif; ?>
                        <?php if ($pagEntregaAtivo): ?>
                            <div class="wiz-radio-card <?= !$pagOnlineAtivo ? 'selected' : ''; ?>" data-pag-mod="recebimento">
                                <strong>🤝 No Recebimento</strong>
                                <small class="gein-muted">Pague ao entregador/balcão</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="wiz-field">
                        <label for="wiz-forma">Meio de Pagamento</label>
                        <select id="wiz-forma" name="forma_pagamento">
                            <option value="pix">PIX</option>
                            <option value="cartao_credito">Cartão de Crédito</option>
                            <option value="cartao_debito">Cartão de Débito</option>
                            <option value="dinheiro">Dinheiro</option>
                        </select>
                    </div>

                    <?php if ($pagOnlineAtivo && $pixChave !== ''): ?>
                        <div id="wiz-pix-box" class="gein-hint" style="font-size:0.82rem;">
                            <strong>Chave PIX Online da Loja:</strong> <code><?= htmlspecialchars($pixChave, ENT_QUOTES, 'UTF-8'); ?></code>
                        </div>
                    <?php endif; ?>

                    <div class="wiz-field">
                        <label for="wiz-obs">Observação (troco, ponto de referência, sem cebola...)</label>
                        <input id="wiz-obs" type="text" name="observacao" placeholder="Ex: Troco para R$ 50 • Portão azul">
                    </div>

                    <div class="loja-totals" style="padding:0.75rem; border-radius:10px; background:rgba(148,163,184,0.08); border:1px solid var(--gein-border);">
                        <div class="loja-tot-row"><span>Subtotal</span><strong id="wiz-sum-sub">R$ 0,00</strong></div>
                        <div class="loja-tot-row"><span>Frete</span><strong id="wiz-sum-frete">R$ 0,00</strong></div>
                        <div class="loja-tot-row grand"><span>Total a Pagar</span><span id="wiz-sum-total">R$ 0,00</span></div>
                    </div>

                    <div class="gein-inline" style="justify-content:space-between; margin-top:0.25rem;">
                        <button type="button" class="gein-btn secondary" data-go-step="3">← Voltar</button>
                        <button type="submit" class="gein-btn" id="wiz-btn-finalizar">
                            <?= Icon::svg('check-square'); ?> Confirmar Pedido
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
    (() => {
        const TAXA_BASE = <?= json_encode($taxaBase); ?>;
        const cart = new Map();
        let currentFrete = TAXA_BASE;
        let freteBloqueadoForaArea = false;

        const fmt = (v) => 'R$ ' + Number(v || 0).toFixed(2).replace('.', ',');
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        // Tema claro/escuro
        document.querySelectorAll('.theme-toggle-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                if (isDark) { document.documentElement.removeAttribute('data-theme'); localStorage.setItem('gein_theme', 'light'); }
                else { document.documentElement.setAttribute('data-theme', 'dark'); localStorage.setItem('gein_theme', 'dark'); }
            });
        });

        // Filtro por categoria e busca
        let activeCat = 'todos';
        const cards = Array.from(document.querySelectorAll('.loja-product-card'));
        const searchEl = document.getElementById('loja-search');
        const filterCards = () => {
            const q = (searchEl?.value || '').trim().toLowerCase();
            cards.forEach((c) => {
                const okCat = activeCat === 'todos' || c.dataset.cat === activeCat;
                const okQ = !q || (c.dataset.name || '').includes(q);
                c.style.display = (okCat && okQ) ? '' : 'none';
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
        searchEl?.addEventListener('input', filterCards);

        // Carrinho
        const listEl = document.getElementById('loja-cart-list');
        const countEl = document.getElementById('loja-cart-count');
        const subEl = document.getElementById('loja-subtotal');
        const taxaEl = document.getElementById('loja-taxa');
        const totalEl = document.getElementById('loja-total');
        const hiddenEl = document.getElementById('loja-hidden-items');
        const openCheckoutBtn = document.getElementById('btn-abrir-checkout');

        const getSubtotal = () => {
            let s = 0;
            cart.forEach((it) => { s += (it.preco + (it.acrescimo || 0)) * it.qtd; });
            return Math.round(s * 100) / 100;
        };

        const renderCart = () => {
            const subtotal = getSubtotal();
            let totalQtd = 0;
            hiddenEl.innerHTML = '';

            if (cart.size === 0) {
                listEl.innerHTML = '<p class="gein-muted" style="font-size:0.88rem; margin:0.5rem 0;">Vazio. Clique no ícone do carrinho em qualquer produto para adicionar.</p>';
                countEl.textContent = '0 itens';
                subEl.textContent = fmt(0);
                taxaEl.textContent = fmt(currentFrete);
                totalEl.textContent = fmt(0);
                openCheckoutBtn.disabled = true;
                return;
            }

            let html = '';
            cart.forEach((item, key) => {
                totalQtd += item.qtd;
                const unitTotal = item.preco + (item.acrescimo || 0);
                html += `
                    <div class="loja-cart-item">
                        <div style="min-width:0;">
                            <strong style="font-size:0.88rem; display:block;">${esc(item.nome)}</strong>
                            ${item.obs ? `<small class="gein-muted" style="display:block; font-size:0.74rem; color:#3DBFA7;">${esc(item.obs)}</small>` : ''}
                            <small class="gein-muted">${fmt(unitTotal)} × ${item.qtd} = <strong>${fmt(unitTotal * item.qtd)}</strong></small>
                        </div>
                        <div class="loja-qty-ctrl">
                            <button type="button" class="loja-qty-btn" data-dec="${esc(key)}">−</button>
                            <strong>${item.qtd}</strong>
                            <button type="button" class="loja-qty-btn" data-inc="${esc(key)}">+</button>
                        </div>
                    </div>
                `;
                hiddenEl.innerHTML += `
                    <input type="hidden" name="produto_id[]" value="${item.estoqueId}">
                    <input type="hidden" name="cardapio_id[]" value="${item.cardapioId}">
                    <input type="hidden" name="quantidade[]" value="${item.qtd}">
                    <input type="hidden" name="acrescimo[]" value="${Number(item.acrescimo || 0).toFixed(2)}">
                    <input type="hidden" name="item_observacao[]" value="${esc(item.obs || '')}">
                    <input type="hidden" name="removidos[]" value="${esc((item.removidos || []).join(','))}">
                    <input type="hidden" name="adicionados[]" value="${esc((item.adicionados || []).join(','))}">
                `;
            });

            listEl.innerHTML = html;
            countEl.textContent = `${totalQtd} ${totalQtd === 1 ? 'item' : 'itens'}`;
            subEl.textContent = fmt(subtotal);
            taxaEl.textContent = currentFrete === 0 ? 'Grátis' : fmt(currentFrete);
            totalEl.textContent = fmt(subtotal + currentFrete);
            openCheckoutBtn.disabled = false;

            document.getElementById('wiz-sum-sub').textContent = fmt(subtotal);
            document.getElementById('wiz-sum-frete').textContent = currentFrete === 0 ? 'Grátis' : fmt(currentFrete);
            document.getElementById('wiz-sum-total').textContent = fmt(subtotal + currentFrete);
            document.getElementById('wiz-taxa-input').value = currentFrete.toFixed(2);

            listEl.querySelectorAll('[data-dec]').forEach((b) => b.addEventListener('click', () => {
                const k = b.dataset.dec; const it = cart.get(k);
                if (!it) return; if (it.qtd <= 1) cart.delete(k); else it.qtd--;
                renderCart();
            }));
            listEl.querySelectorAll('[data-inc]').forEach((b) => b.addEventListener('click', () => {
                const k = b.dataset.inc; const it = cart.get(k);
                if (!it) return; it.qtd++;
                renderCart();
            }));
        };

        // Modal de Personalização de Componentes
        const custBackdrop = document.getElementById('cust-backdrop');
        const custBody = document.getElementById('cust-body');
        const custTitle = document.getElementById('cust-title');
        const custSub = document.getElementById('cust-subtitle');
        const custPriceView = document.getElementById('cust-price-view');
        const custConfirm = document.getElementById('cust-confirm-btn');
        let custCurrent = null;

        document.getElementById('cust-close')?.addEventListener('click', () => {
            custBackdrop.classList.remove('open');
            custBackdrop.setAttribute('aria-hidden', 'true');
        });

        const addToCartDirect = (payload) => {
            const key = `${payload.cardapioId || payload.estoqueId}|${payload.obs || ''}`;
            const existing = cart.get(key);
            if (existing) existing.qtd++;
            else cart.set(key, { ...payload, qtd: 1 });
            renderCart();
        };

        const openCustomizeModal = (prod) => {
            custCurrent = prod;
            custTitle.textContent = prod.nome;
            custSub.textContent = `Preço base: ${fmt(prod.preco)}`;
            const removiveis = prod.componentes.filter((c) => Number(c.removivel) === 1);
            const adicionaveis = prod.componentes.filter((c) => Number(c.adicionavel) === 1);

            let html = '';
            if (removiveis.length > 0) {
                html += `<strong style="font-size:0.84rem;">Ingredientes inclusos (desmarque para remover):</strong>`;
                html += removiveis.map((c) => `
                    <label class="pos-switch-row" style="padding:0.5rem 0.7rem;">
                        <span>${esc(c.nome_exibicao)}</span>
                        <span class="gein-switch sm"><input type="checkbox" class="cust-keep" data-id="${Number(c.id)}" data-nome="${esc(c.nome_exibicao)}" checked><span class="gein-switch-slider"></span></span>
                    </label>
                `).join('');
            }
            if (adicionaveis.length > 0) {
                html += `<strong style="font-size:0.84rem; margin-top:0.35rem;">Adicionais Extras:</strong>`;
                html += adicionaveis.map((c) => `
                    <label class="pos-switch-row" style="padding:0.5rem 0.7rem;">
                        <span>+ ${esc(c.nome_exibicao)} <strong style="color:#3DBFA7;">(+${fmt(c.preco_adicional)})</strong></span>
                        <span class="gein-switch sm"><input type="checkbox" class="cust-extra" data-id="${Number(c.id)}" data-nome="${esc(c.nome_exibicao)}" data-preco="${Number(c.preco_adicional || 0)}"><span class="gein-switch-slider"></span></span>
                    </label>
                `).join('');
            }
            html += `<div class="wiz-field"><label>Observação do item (opcional)</label><input type="text" id="cust-note" placeholder="Ex: Carne ao ponto, bem passado..."></div>`;

            custBody.innerHTML = html;

            const recalc = () => {
                let extraSum = 0;
                custBody.querySelectorAll('.cust-extra:checked').forEach((el) => { extraSum += parseFloat(el.dataset.preco || '0'); });
                custPriceView.textContent = fmt(prod.preco + extraSum);
            };
            custBody.querySelectorAll('.cust-extra').forEach((el) => el.addEventListener('change', recalc));
            recalc();

            custBackdrop.classList.add('open');
            custBackdrop.setAttribute('aria-hidden', 'false');
        };

        custConfirm?.addEventListener('click', () => {
            if (!custCurrent) return;
            const removidos = [];
            const removidosNomes = [];
            custBody.querySelectorAll('.cust-keep').forEach((el) => {
                if (!el.checked) {
                    removidos.push(el.dataset.id);
                    removidosNomes.push('Sem ' + el.dataset.nome);
                }
            });
            const adicionados = [];
            const adicionadosNomes = [];
            let acrescimo = 0;
            custBody.querySelectorAll('.cust-extra:checked').forEach((el) => {
                adicionados.push(el.dataset.id);
                adicionadosNomes.push('+ ' + el.dataset.nome);
                acrescimo += parseFloat(el.dataset.preco || '0');
            });
            const nota = (document.getElementById('cust-note')?.value || '').trim();
            const obsPartes = [...removidosNomes, ...adicionadosNomes];
            if (nota) obsPartes.push(nota);

            addToCartDirect({
                cardapioId: custCurrent.cardapioId,
                estoqueId: custCurrent.estoqueId,
                nome: custCurrent.nome,
                preco: custCurrent.preco,
                acrescimo,
                obs: obsPartes.join(', '),
                removidos,
                adicionados
            });
            custBackdrop.classList.remove('open');
            custBackdrop.setAttribute('aria-hidden', 'true');
        });

        document.querySelectorAll('.btn-add-cart').forEach((btn) => {
            btn.addEventListener('click', () => {
                const prod = {
                    cardapioId: Number(btn.dataset.cardapioId || 0),
                    estoqueId: Number(btn.dataset.estoqueId || btn.dataset.id || 0),
                    nome: btn.dataset.nome || 'Produto',
                    preco: parseFloat(btn.dataset.preco || '0'),
                    componentes: JSON.parse(btn.dataset.componentes || '[]')
                };
                if (btn.dataset.personalizar === '1' && prod.componentes.length > 0) {
                    openCustomizeModal(prod);
                } else {
                    addToCartDirect({ ...prod, acrescimo: 0, obs: '', removidos: [], adicionados: [] });
                }
            });
        });

        // Wizard Checkout Guiado
        const backdrop = document.getElementById('wiz-backdrop');
        const msgBox = document.getElementById('wiz-msg');
        const showMsg = (text, type = 'ok') => {
            msgBox.textContent = text;
            msgBox.className = `wiz-msg show ${type}`;
        };
        const clearMsg = () => { msgBox.className = 'wiz-msg'; };

        const goStep = (step) => {
            clearMsg();
            document.querySelectorAll('[data-step-pane]').forEach((p) => p.classList.toggle('active', Number(p.dataset.stepPane) === step));
            document.querySelectorAll('[data-step-ind]').forEach((ind) => {
                const n = Number(ind.dataset.stepInd);
                ind.classList.toggle('active', n === step);
                ind.classList.toggle('done', n < step);
            });
            renderCart();
        };

        openCheckoutBtn.addEventListener('click', () => {
            if (cart.size === 0) return;
            backdrop.classList.add('open');
            backdrop.setAttribute('aria-hidden', 'false');
            goStep(1);
            setTimeout(() => document.getElementById('wiz-tel')?.focus(), 80);
        });
        document.getElementById('wiz-close')?.addEventListener('click', () => {
            backdrop.classList.remove('open');
            backdrop.setAttribute('aria-hidden', 'true');
        });
        document.querySelectorAll('[data-go-step]').forEach((b) => b.addEventListener('click', () => goStep(Number(b.dataset.goStep))));

        const preencherCliente = (cliente) => {
            const badge = document.getElementById('wiz-client-badge');
            if (cliente) {
                document.getElementById('wiz-nome').value = cliente.nome || '';
                document.getElementById('wiz-email').value = cliente.email || '';
                document.getElementById('wiz-end').value = cliente.endereco || '';
                if (badge) badge.innerHTML = '<strong>Que bom te ver de volta!</strong> Puxamos seus dados e endereço salvos.';
            } else {
                if (badge) badge.textContent = 'Primeira compra! Preencha seu nome e endereço — vamos salvar para a próxima.';
            }
        };

        // Passo 1 -> Verificar telefone
        document.getElementById('wiz-btn-step1')?.addEventListener('click', async () => {
            const tel = (document.getElementById('wiz-tel')?.value || '').trim();
            if (tel.replace(/\D+/g, '').length < 10) {
                showMsg('Informe um WhatsApp válido com DDD.', 'err');
                return;
            }
            const btn = document.getElementById('wiz-btn-step1');
            btn.disabled = true; btn.textContent = 'Verificando...';
            try {
                const resp = await fetch('/loja/cliente/verificar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ telefone: tel })
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    showMsg(data.erro || 'Não foi possível verificar o telefone.', 'err');
                    return;
                }
                if (!data.exige_otp) {
                    preencherCliente(data.cliente);
                    goStep(3);
                    return;
                }
                const desc = document.getElementById('wiz-otp-desc');
                if (desc) {
                    desc.innerHTML = data.codigo_demo
                        ? `${esc(data.mensagem)}<br><strong style="color:#3DBFA7;">Código de verificação: ${esc(data.codigo_demo)}</strong>`
                        : esc(data.mensagem);
                }
                goStep(2);
                setTimeout(() => document.getElementById('wiz-otp')?.focus(), 80);
            } catch (_) {
                showMsg('Erro de comunicação ao verificar WhatsApp.', 'err');
            } finally {
                btn.disabled = false; btn.textContent = 'Continuar →';
            }
        });

        // Passo 2 -> Confirmar código OTP
        document.getElementById('wiz-btn-step2')?.addEventListener('click', async () => {
            const codigo = (document.getElementById('wiz-otp')?.value || '').trim();
            if (codigo.length < 6) {
                showMsg('Digite os 6 dígitos do código.', 'err');
                return;
            }
            try {
                const resp = await fetch('/loja/cliente/confirmar-codigo', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ codigo })
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    showMsg(data.erro || 'Código incorreto.', 'err');
                    return;
                }
                preencherCliente(data.cliente);
                goStep(3);
            } catch (_) {
                showMsg('Erro ao validar código.', 'err');
            }
        });

        // Entrega: Delivery vs Retirada
        const modInput = document.getElementById('wiz-mod-entrega');
        const delivFields = document.getElementById('wiz-delivery-fields');
        document.querySelectorAll('[data-entrega-opt]').forEach((card) => {
            card.addEventListener('click', () => {
                document.querySelectorAll('[data-entrega-opt]').forEach((c) => c.classList.remove('selected'));
                card.classList.add('selected');
                const opt = card.dataset.entregaOpt;
                modInput.value = opt;
                if (opt === 'retirada') {
                    delivFields.style.display = 'none';
                    currentFrete = 0;
                    freteBloqueadoForaArea = false;
                } else {
                    delivFields.style.display = 'flex';
                    currentFrete = TAXA_BASE;
                }
                renderCart();
            });
        });

        // Calcular frete & distância KM
        const calcularFrete = async () => {
            if (modInput.value !== 'delivery') return true;
            const end = (document.getElementById('wiz-end')?.value || '').trim();
            if (!end) { showMsg('Informe o endereço completo de entrega.', 'err'); return false; }

            const infoEl = document.getElementById('wiz-frete-info');
            const btn = document.getElementById('wiz-btn-frete');
            btn.disabled = true; btn.textContent = 'Calculando...';
            try {
                const resp = await fetch('/loja/calcular-frete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ endereco: end, subtotal: getSubtotal() })
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    freteBloqueadoForaArea = Boolean(data.fora_area);
                    showMsg(data.erro || 'Endereço fora da área de entrega.', 'err');
                    infoEl.style.display = 'none';
                    return false;
                }
                freteBloqueadoForaArea = false;
                currentFrete = Number(data.frete || 0);
                renderCart();
                infoEl.style.display = 'block';
                const distTxt = data.distancia_km !== null ? `Distância: <strong>${data.distancia_km} km</strong> (máx ${data.distancia_max_km} km)` : 'Taxa base aplicada';
                infoEl.innerHTML = `${distTxt} • Frete: <strong>${data.frete_gratis ? 'GRÁTIS' : fmt(currentFrete)}</strong>`;
                clearMsg();
                return true;
            } catch (_) {
                showMsg('Não foi possível calcular a distância agora. Aplicando taxa base.', 'ok');
                return true;
            } finally {
                btn.disabled = false; btn.textContent = 'Calcular Distância (KM) e Frete';
            }
        };

        document.getElementById('wiz-btn-frete')?.addEventListener('click', calcularFrete);

        document.getElementById('wiz-btn-step3')?.addEventListener('click', async () => {
            const nome = (document.getElementById('wiz-nome')?.value || '').trim();
            if (!nome) { showMsg('Informe seu nome completo.', 'err'); return; }
            if (modInput.value === 'delivery') {
                const ok = await calcularFrete();
                if (!ok || freteBloqueadoForaArea) return;
            }
            goStep(4);
        });

        // Pagamento: Online vs Recebimento
        const pagModInput = document.getElementById('wiz-pag-mod');
        const pixBox = document.getElementById('wiz-pix-box');
        document.querySelectorAll('[data-pag-mod]').forEach((card) => {
            card.addEventListener('click', () => {
                document.querySelectorAll('[data-pag-mod]').forEach((c) => c.classList.remove('selected'));
                card.classList.add('selected');
                pagModInput.value = card.dataset.pagMod;
                if (pixBox) pixBox.style.display = pagModInput.value === 'online' ? 'block' : 'none';
            });
        });

        renderCart();
    })();
    </script>
</body>
</html>
