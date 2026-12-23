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
$pixChave = $canais ? '' : (string) ($emp['pix_chave_online'] ?? '');
$taxaBase = (float) ($emp['frete_taxa_fixa'] ?? 5.00);
$distMaxKm = (float) ($emp['frete_distancia_max_km'] ?? 12.0);
$gratisAcima = (float) ($emp['frete_gratis_acima'] ?? 0.0);
$lojaCor1 = (string) ($emp['loja_cor_primaria'] ?? '#3DBFA7');
$lojaCor2 = (string) ($emp['loja_cor_secundaria'] ?? '#2ca992');
$lojaHeroBg = trim((string) ($emp['loja_hero_bg'] ?? ''));
$pedidoConfirmado = isset($_GET['pedido']) ? trim((string) $_GET['pedido']) : '';
$tempoEstimado = trim((string) ($emp['loja_tempo_estimado'] ?? '30–45 min')) ?: '30–45 min';
$pedidoMinimo = max(0.0, (float) ($emp['loja_pedido_minimo'] ?? 0));
$statusAbertura = \App\Models\MeuPlanoModel::lojaEstaAberta($emp);
$lojaAberta = (bool) $statusAbertura['aberta'];
$lojaStatusTexto = (string) $statusAbertura['motivo'];
$meiosPag = json_decode((string) ($emp['pagamentos_habilitados_json'] ?? ''), true) ?: [
    'pix' => true, 'cartao_credito' => true, 'cartao_debito' => true, 'dinheiro' => true, 'vale_refeicao' => false,
];
$labelsMeios = [
    'pix' => 'PIX',
    'cartao_credito' => 'Cartão de Crédito',
    'cartao_debito' => 'Cartão de Débito',
    'dinheiro' => 'Dinheiro',
    'vale_refeicao' => 'Vale-Refeição',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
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
            padding-bottom: 84px;
        }
        @media (min-width: 961px) { .loja-page { padding-bottom: 0; } }

        .loja-page .gein-btn:not(.secondary):not(.danger) {
            background: var(--loja-primary);
            border-color: var(--loja-primary);
            color: #fff;
        }
        .loja-page .gein-btn:not(.secondary):not(.danger):hover {
            background: var(--loja-secondary);
            border-color: var(--loja-secondary);
        }

        .loja-wrap { max-width: 100%; width: 100%; margin: 0; }

        /* 1. Banner Capa estilo iFood */
        .if-banner {
            height: 168px;
            position: relative;
            background: <?= $lojaHeroBg !== ''
                ? "linear-gradient(rgba(15, 23, 42, 0.25), rgba(15, 23, 42, 0.55)), url('" . htmlspecialchars($lojaHeroBg, ENT_QUOTES, 'UTF-8') . "') center/cover no-repeat"
                : 'linear-gradient(135deg, var(--loja-secondary) 0%, var(--loja-primary) 100%)'; ?>;
        }
        html[data-theme="dark"] .if-banner {
            background: <?= $lojaHeroBg !== ''
                ? "linear-gradient(rgba(10, 16, 22, 0.42), rgba(10, 16, 22, 0.72)), url('" . htmlspecialchars($lojaHeroBg, ENT_QUOTES, 'UTF-8') . "') center/cover no-repeat"
                : 'linear-gradient(135deg, color-mix(in srgb, var(--loja-secondary) 55%, #0b1318) 0%, color-mix(in srgb, var(--loja-primary) 65%, #0b1318) 100%)'; ?>;
        }
        .if-banner-actions {
            position: absolute;
            top: 0.85rem;
            right: 1rem;
            display: flex;
            gap: 0.45rem;
        }
        .if-top-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            height: 36px;
            padding: 0 0.8rem;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.28);
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(6px);
            color: #fff;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .if-top-pill:hover { background: rgba(15, 23, 42, 0.68); color: #fff; }

        /* Cartão de informações da Loja sobrepondo o banner (iFood style) */
        .if-store-card {
            margin: -46px 1rem 0;
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 18px;
            padding: 1rem 1.2rem;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08);
            position: relative;
            z-index: 5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .if-store-left { display: flex; align-items: center; gap: 0.95rem; min-width: 0; }
        .if-logo, .if-logo-initials {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            border: 3px solid var(--gein-surface);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.14);
            flex-shrink: 0;
        }
        .if-logo { object-fit: cover; background: #fff; }
        .if-logo-initials {
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--loja-secondary), var(--loja-primary));
            color: #fff;
            font-size: 1.4rem;
            font-weight: 800;
        }
        .if-store-name { margin: 0; font-size: 1.3rem; font-weight: 800; color: var(--gein-text-dark); line-height: 1.2; }
        .if-store-sub {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem 0.75rem;
            margin-top: 0.3rem;
            font-size: 0.8rem;
            color: var(--gein-muted);
        }
        .if-open-dot {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-weight: 700;
            color: #16a34a;
        }
        .if-open-dot::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
        }
        .if-delivery-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.45rem 0.8rem;
            border-radius: 10px;
            background: color-mix(in srgb, var(--loja-primary) 12%, transparent);
            color: var(--loja-primary);
            font-size: 0.8rem;
            font-weight: 700;
        }

        /* 2. Barra Sticky de Busca + Categorias horizontais (swipe mobile) */
        .if-sticky-bar {
            position: sticky;
            top: 0;
            z-index: 40;
            background: var(--gein-bg);
            padding: 0.85rem 1rem 0.65rem;
            border-bottom: 1px solid var(--gein-border);
            margin-top: 0.75rem;
        }
        .if-sticky-inner {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .if-search-box {
            position: relative;
            flex: 1;
            min-width: 210px;
            max-width: 340px;
        }
        .if-search-box svg {
            position: absolute;
            left: 0.85rem;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: var(--gein-muted);
            pointer-events: none;
        }
        .if-search-input {
            width: 100%;
            padding: 0.56rem 0.9rem 0.56rem 2.35rem;
            border-radius: 999px;
            border: 1px solid var(--gein-border);
            background: var(--gein-surface);
            color: var(--gein-text-dark);
            font-size: 0.88rem;
        }
        .if-search-input:focus { outline: none; border-color: var(--loja-primary); }

        .if-cats {
            display: flex;
            gap: 0.45rem;
            overflow-x: auto;
            white-space: nowrap;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
            padding: 2px 0;
            flex: 1;
        }
        .if-cats::-webkit-scrollbar { display: none; }
        .loja-cat-btn {
            border: 1px solid var(--gein-border);
            background: var(--gein-surface);
            color: var(--gein-text);
            padding: 0.45rem 0.95rem;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            flex-shrink: 0;
            transition: all 0.16s;
        }
        .loja-cat-btn.active, .loja-cat-btn:hover {
            background: var(--loja-primary);
            color: #fff;
            border-color: var(--loja-primary);
        }

        /* 3. Layout Principal + Cards Horizontais estilo iFood */
        .loja-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 360px;
            gap: 1.5rem;
            padding: 1.15rem 1rem 2.5rem;
            align-items: start;
        }
        @media (max-width: 960px) {
            .loja-grid { grid-template-columns: 1fr; padding: 0.9rem 0.85rem 2rem; }
            .if-banner { height: 132px; }
            .if-store-card { margin: -38px 0.85rem 0; padding: 0.85rem 1rem; }
            .if-logo, .if-logo-initials { width: 56px; height: 56px; font-size: 1.15rem; }
            .if-store-name { font-size: 1.12rem; }
            .if-search-box { max-width: 100%; width: 100%; flex-basis: 100%; }
        }

        .loja-products {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.9rem;
        }
        @media (max-width: 680px) {
            .loja-products { grid-template-columns: 1fr; gap: 0.75rem; }
        }

        /* Card Horizontal iFood: Info à esquerda + Foto quadrada à direita */
        .if-prod-card {
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 14px;
            padding: 0.85rem;
            display: flex;
            align-items: stretch;
            justify-content: space-between;
            gap: 0.85rem;
            cursor: pointer;
            transition: transform 0.14s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .if-prod-card:hover {
            border-color: var(--loja-primary);
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.07);
            transform: translateY(-1px);
        }
        .if-prod-info {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.35rem;
        }
        .if-prod-title {
            margin: 0;
            font-size: 0.96rem;
            font-weight: 700;
            color: var(--gein-text-dark);
            line-height: 1.25;
        }
        .if-prod-desc {
            margin: 0;
            font-size: 0.8rem;
            color: var(--gein-muted);
            line-height: 1.35;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .if-prod-foot {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.3rem;
        }
        .loja-prod-price { font-size: 1.02rem; font-weight: 800; color: var(--loja-primary); }

        .if-prod-media {
            position: relative;
            width: 104px;
            height: 104px;
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
            background: linear-gradient(135deg, color-mix(in srgb, var(--loja-primary) 16%, var(--gein-bg)), color-mix(in srgb, var(--loja-secondary) 24%, var(--gein-bg)));
            display: flex;
            align-items: center;
            justify-content: center;
        }
        @media (max-width: 480px) {
            .if-prod-media { width: 92px; height: 92px; }
        }
        .if-prod-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .if-prod-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--loja-primary);
            opacity: 0.85;
        }
        .if-prod-placeholder svg { width: 32px; height: 32px; }
        .if-add-fab {
            position: absolute;
            right: 6px;
            bottom: 6px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background: var(--loja-primary);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
            cursor: pointer;
        }
        .if-add-fab:hover { background: var(--loja-secondary); transform: scale(1.06); }
        .if-add-fab svg { width: 16px; height: 16px; }

        /* 4. Carrinho Desktop + Bottom Bar Mobile estilo iFood */
        .loja-cart {
            position: sticky;
            top: 84px;
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 16px;
            padding: 1.15rem;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        @media (max-width: 960px) {
            .loja-cart {
                position: fixed;
                inset: auto 0 0 0;
                top: auto;
                z-index: 150;
                border-radius: 20px 20px 0 0;
                max-height: 82dvh;
                transform: translateY(110%);
                transition: transform 0.24s ease;
                box-shadow: 0 -14px 40px rgba(0, 0, 0, 0.3);
            }
            .loja-cart.mobile-open { transform: translateY(0); }
        }
        .if-cart-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            z-index: 140;
        }
        .if-cart-backdrop.open { display: block; }
        .if-cart-close-mob { display: none; }
        @media (max-width: 960px) { .if-cart-close-mob { display: inline-flex; } }

        /* Barra Inferior Fixa Mobile (iFood Sacola Bar) */
        .if-bottom-bar {
            display: none;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 120;
            padding: 0.65rem 0.9rem calc(0.65rem + env(safe-area-inset-bottom, 0px));
            background: var(--gein-surface);
            border-top: 1px solid var(--gein-border);
            box-shadow: 0 -6px 20px rgba(15, 23, 42, 0.12);
        }
        @media (max-width: 960px) {
            .if-bottom-bar.has-items { display: block; }
        }
        .if-bottom-btn {
            width: 100%;
            border: none;
            border-radius: 12px;
            background: var(--loja-primary);
            color: #fff;
            padding: 0.8rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 6px 18px color-mix(in srgb, var(--loja-primary) 35%, transparent);
        }
        .if-bottom-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: rgba(0, 0, 0, 0.2);
            padding: 0.2rem 0.55rem;
            border-radius: 8px;
            font-size: 0.82rem;
        }

        .loja-cart-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.65rem;
            border-bottom: 1px solid var(--gein-border);
        }
        .loja-cart-items { display: flex; flex-direction: column; gap: 0.55rem; max-height: 300px; overflow-y: auto; }
        .loja-cart-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            padding: 0.6rem 0.75rem;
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
        .loja-qty-btn:hover { border-color: var(--loja-primary); color: var(--loja-primary); }
        .loja-totals { border-top: 1px dashed var(--gein-border); padding-top: 0.75rem; display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.9rem; }
        .loja-tot-row { display: flex; justify-content: space-between; align-items: center; }
        .loja-tot-row.grand { font-size: 1.15rem; font-weight: 800; color: var(--loja-primary); padding-top: 0.4rem; border-top: 1px solid var(--gein-border); margin-top: 0.2rem; }

        /* Modais Animados (Personalização + Checkout Guiado) — Bottom Sheet no mobile! */
        .wiz-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.62);
            backdrop-filter: blur(6px);
            z-index: 200;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.26s ease, visibility 0.26s ease;
        }
        .wiz-backdrop.open {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }
        .wiz-dialog {
            width: 100%;
            max-width: 520px;
            max-height: 90dvh;
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 22px;
            box-shadow: 0 28px 70px rgba(15, 23, 42, 0.34);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transform: translateY(24px) scale(0.96);
            opacity: 0;
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease;
        }
        .wiz-backdrop.open .wiz-dialog {
            transform: translateY(0) scale(1);
            opacity: 1;
        }
        @media (max-width: 640px) {
            .wiz-backdrop { align-items: flex-end; padding: 0; }
            .wiz-dialog {
                border-radius: 24px 24px 0 0 !important;
                max-height: 92dvh !important;
                transform: translateY(100%);
            }
            .wiz-backdrop.open .wiz-dialog { transform: translateY(0); }
        }
        .wiz-handle {
            display: none;
            width: 42px;
            height: 4px;
            border-radius: 999px;
            background: var(--gein-border);
            margin: 0.6rem auto 0;
        }
        @media (max-width: 640px) { .wiz-handle { display: block; } }

        .wiz-head {
            padding: 1.05rem 1.3rem 0.9rem;
            border-bottom: 1px solid var(--gein-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .wiz-close-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 1px solid var(--gein-border);
            background: rgba(148, 163, 184, 0.12);
            color: var(--gein-text-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1rem;
            transition: background-color 0.18s ease, transform 0.18s ease;
        }
        .wiz-close-btn:hover {
            background: rgba(239, 68, 68, 0.14);
            color: #ef4444;
            transform: rotate(90deg);
        }

        /* Barra de progresso animada + Stepper */
        .wiz-progress-track {
            height: 3px;
            background: rgba(148, 163, 184, 0.2);
            width: 100%;
            overflow: hidden;
        }
        .wiz-progress-fill {
            height: 100%;
            width: 20%;
            background: linear-gradient(90deg, var(--loja-secondary), var(--loja-primary));
            transition: width 0.36s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .wiz-steps {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 0.3rem;
            padding: 0.7rem 1.15rem;
            background: rgba(148, 163, 184, 0.06);
            border-bottom: 1px solid var(--gein-border);
        }
        .wiz-step-pill {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 0.36rem 0.25rem;
            border-radius: 999px;
            color: var(--gein-muted);
            transition: all 0.24s ease;
        }
        .wiz-step-num {
            width: 19px;
            height: 19px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.68rem;
            background: rgba(148, 163, 184, 0.22);
            color: inherit;
            transition: all 0.24s ease;
        }
        .wiz-step-pill.active {
            background: color-mix(in srgb, var(--loja-primary) 16%, transparent);
            color: var(--loja-primary);
        }
        .wiz-step-pill.active .wiz-step-num {
            background: var(--loja-primary);
            color: #fff;
            transform: scale(1.08);
        }
        .wiz-step-pill.done { color: var(--loja-primary); }
        .wiz-step-pill.done .wiz-step-num { background: #10b981; color: #fff; }

        .wiz-body { padding: 1.25rem 1.3rem 1.35rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.9rem; }
        .wiz-pane { display: none; flex-direction: column; gap: 0.9rem; }
        .wiz-pane.active { display: flex; animation: wizSlideIn 0.28s cubic-bezier(0.22, 1, 0.36, 1); }
        .wiz-pane.active.from-left { animation: wizSlideBack 0.28s cubic-bezier(0.22, 1, 0.36, 1); }

        @keyframes wizSlideIn {
            from { opacity: 0; transform: translateX(22px); }
            to   { opacity: 1; transform: translateX(0); }
        }
        @keyframes wizSlideBack {
            from { opacity: 0; transform: translateX(-22px); }
            to   { opacity: 1; transform: translateX(0); }
        }
        @keyframes wizShake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            50% { transform: translateX(6px); }
            75% { transform: translateX(-4px); }
        }
        .wiz-shake { animation: wizShake 0.32s ease; }

        .wiz-hero-ico {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: color-mix(in srgb, var(--loja-primary) 15%, transparent);
            color: var(--loja-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.35rem;
        }
        .wiz-field label { display: block; font-size: 0.82rem; font-weight: 600; margin-bottom: 0.35rem; color: var(--gein-text-dark); }
        .wiz-field input, .wiz-field select, .wiz-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 0.72rem 0.95rem;
            border: 1.5px solid var(--gein-border);
            border-radius: 12px;
            background: var(--gein-bg);
            color: var(--gein-text-dark);
            font-size: 0.95rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }
        .wiz-field input:focus, .wiz-field select:focus, .wiz-field textarea:focus {
            outline: none;
            border-color: var(--loja-primary);
            box-shadow: 0 0 0 4px color-mix(in srgb, var(--loja-primary) 20%, transparent);
            background: var(--gein-surface);
        }

        /* 6 caixinhas interativas do código OTP */
        .wiz-otp-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.5rem;
        }
        .wiz-otp-digit {
            width: 100%;
            height: 52px;
            text-align: center;
            font-size: 1.35rem;
            font-weight: 800;
            border: 1.5px solid var(--gein-border);
            border-radius: 12px;
            background: var(--gein-bg);
            color: var(--gein-text-dark);
            transition: border-color 0.18s ease, transform 0.14s ease, box-shadow 0.18s ease;
        }
        .wiz-otp-digit:focus {
            outline: none;
            border-color: var(--loja-primary);
            box-shadow: 0 0 0 4px color-mix(in srgb, var(--loja-primary) 22%, transparent);
            transform: translateY(-2px);
        }

        .wiz-radio-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem; }
        .wiz-radio-card {
            border: 1.5px solid var(--gein-border);
            border-radius: 14px;
            padding: 0.85rem;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
            transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .wiz-radio-card:hover { border-color: var(--loja-primary); transform: translateY(-1px); }
        .wiz-radio-card.selected {
            border-color: var(--loja-primary);
            background: color-mix(in srgb, var(--loja-primary) 12%, transparent);
            box-shadow: 0 4px 14px color-mix(in srgb, var(--loja-primary) 18%, transparent);
        }
        .wiz-msg { padding: 0.72rem 0.95rem; border-radius: 12px; font-size: 0.84rem; display: none; }
        .wiz-msg.show { display: block; animation: wizSlideIn 0.22s ease; }
        .wiz-msg.ok { background: rgba(16, 185, 129, 0.14); border: 1px solid #10b981; color: var(--gein-text-dark); }
        .wiz-msg.err { background: rgba(239, 68, 68, 0.14); border: 1px solid #ef4444; color: var(--gein-text-dark); }
        .loja-banner-ok {
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid #10b981;
            color: var(--gein-text-dark);
            border-radius: 14px;
            padding: 0.95rem 1.15rem;
            margin: 0.85rem 1rem 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
    </style>
    <link rel="stylesheet" href="/assets/css/cardapio.css">
</head>
<body class="loja-page">
    <!-- Banner Capa estilo iFood -->
    <div class="if-banner">
        <div class="if-banner-actions">
            <button type="button" class="if-top-pill theme-toggle-btn" title="Alternar tema Claro / Escuro">
                <?= Icon::svg('moon', 'gein-ico ico-moon'); ?>
                <?= Icon::svg('sun', 'gein-ico ico-sun'); ?>
            </button>
            <a href="/" class="if-top-pill">Início</a>
            <a href="/login" class="if-top-pill">Lojista</a>
        </div>
    </div>

    <!-- Cartão da Loja sobreposto -->
    <div class="loja-wrap">
        <header class="if-store-card">
            <div class="if-store-left">
                <?php if ($temLogoCustom): ?>
                    <img src="<?= htmlspecialchars($logoLoja, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($nomeLoja, ENT_QUOTES, 'UTF-8'); ?>" class="if-logo">
                <?php else: ?>
                    <div class="if-logo-initials"><?= htmlspecialchars($siglaLoja, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <div style="min-width:0;">
                    <h1 class="if-store-name"><?= htmlspecialchars($nomeLoja, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <div class="if-store-sub">
                        <span class="if-open-dot" style="<?= $lojaAberta ? '' : 'color:#dc2626;'; ?>"><?= $lojaAberta ? 'Aberto agora' : 'Fechado agora'; ?></span>
                        <span>• <?= htmlspecialchars($horarioLoja, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span>• <?= htmlspecialchars($enderecoLoja, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:0.55rem; flex-wrap:wrap;">
                <div class="if-delivery-pill">
                    <?= Icon::svg('truck'); ?>
                    <span><?= htmlspecialchars($tempoEstimado, ENT_QUOTES, 'UTF-8'); ?> • até <?= number_format($distMaxKm, 1, ',', '.'); ?> km<?= $pedidoMinimo > 0 ? ' • Mín. R$ ' . number_format($pedidoMinimo, 2, ',', '.') : ''; ?><?= $gratisAcima > 0 ? ' • Grátis acima R$ ' . number_format($gratisAcima, 0, ',', '.') : ''; ?></span>
                </div>
                <button type="button" class="gein-btn sm" id="loja-btn-track-open" style="white-space:nowrap;">
                    📦 Acompanhar Pedido
                </button>
            </div>
        </header>

        <?php if (!$lojaAberta): ?>
            <div style="margin:0.75rem 1rem 0; padding:0.85rem 1rem; border-radius:14px; background:rgba(239,68,68,0.12); border:1.5px solid rgba(239,68,68,0.35); color:#991b1b; font-size:0.88rem; font-weight:600;">
                🔒 <?= htmlspecialchars($lojaStatusTexto, ENT_QUOTES, 'UTF-8'); ?> Você pode navegar pelo cardápio, mas novos pedidos estão temporariamente indisponíveis.
            </div>
        <?php endif; ?>

        <!-- Barra interativa de pedido em andamento (preenchida via localStorage + polling ao vivo) -->
        <div id="loja-active-order-bar" style="display:none; margin:0.75rem 1rem 0; padding:0.75rem 1rem; border-radius:14px; background:linear-gradient(135deg, var(--loja-secondary), var(--loja-primary)); color:#fff; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap; box-shadow:0 8px 22px rgba(15,23,42,0.16);">
            <div style="display:flex; align-items:center; gap:0.65rem;">
                <span style="font-size:1.35rem;" id="loja-ao-ico">🛵</span>
                <div>
                    <strong id="loja-ao-title" style="display:block; font-size:0.92rem;">Pedido em andamento</strong>
                    <small id="loja-ao-sub" style="opacity:0.92; font-size:0.8rem;">Atualizando em tempo real...</small>
                </div>
            </div>
            <a id="loja-ao-link" href="/loja" class="gein-btn sm" style="background:#fff !important; color:var(--loja-secondary) !important; border-color:#fff !important;">
                Acompanhar ao vivo →
            </a>
        </div>
    </div>

    <?php if ($pedidoConfirmado !== ''): ?>
        <div class="loja-wrap">
            <div class="loja-banner-ok">
                <div>
                    <strong>Pedido <?= htmlspecialchars($pedidoConfirmado, ENT_QUOTES, 'UTF-8'); ?> recebido!</strong><br>
                    <small>Use Acompanhar pedido para consultar o andamento.</small>
                </div>
                <a href="/loja?uo=<?= (int)\App\Core\Session::get('cardapio_uo',0) ?>" class="gein-btn sm">Fazer novo pedido</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Barra Sticky de Busca + Categorias horizontais (swipe) -->
    <div class="if-sticky-bar">
        <div class="loja-wrap if-sticky-inner">
            <div class="if-search-box">
                <?= Icon::svg('search'); ?>
                <input type="search" id="loja-search" class="if-search-input" aria-label="Buscar no cardápio" placeholder="O que você quer pedir?">
            </div>
            <div class="if-cats">
                <button type="button" class="loja-cat-btn active" data-cat="todos">Todos (<?= count($produtos ?? []); ?>)</button>
                <?php foreach (($categorias ?? []) as $cat): ?>
                    <button type="button" class="loja-cat-btn" data-cat="<?= htmlspecialchars(mb_strtolower($cat), ENT_QUOTES, 'UTF-8'); ?>">
                        <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <main class="loja-wrap loja-grid">
        <!-- Lista de Produtos estilo iFood -->
        <section>
            <?php if (empty($produtos)): ?>
                <div class="gein-card"><p class="gein-muted">Nenhum produto disponível no momento.</p></div>
            <?php else: ?>
                <div id="menu-empty" hidden role="status"><strong>Não encontramos esse item.</strong><p>Experimente outro nome ou veja todas as categorias.</p><button type="button" class="gein-btn">Ver todos os itens</button></div>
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
                            class="if-prod-card btn-add-cart"
                            role="button"
                            tabindex="0"
                            data-cat="<?= htmlspecialchars($catNorm, ENT_QUOTES, 'UTF-8'); ?>"
                            data-name="<?= htmlspecialchars(mb_strtolower($nomePrd . ' ' . $descPrd . ' ' . (string) $p['sku']), ENT_QUOTES, 'UTF-8'); ?>"
                            data-id="<?= (int) $p['id']; ?>"
                            data-cardapio-id="<?= empty($p['origem_estoque']) ? (int) $p['id'] : 0; ?>"
                            data-estoque-id="<?= (int) ($p['estoque_id'] ?? $p['id']); ?>"
                            data-nome="<?= htmlspecialchars($nomePrd, ENT_QUOTES, 'UTF-8'); ?>"
                            data-preco="<?= number_format((float) $p['preco_venda'], 2, '.', ''); ?>"
                            data-personalizar="<?= $temPersonalizacao ? '1' : '0'; ?>"
                            data-componentes="<?= htmlspecialchars(json_encode($comps, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                        >
                            <div class="if-prod-info">
                                <div>
                                    <h3 class="if-prod-title"><?= htmlspecialchars($nomePrd, ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <?php if ($descPrd !== ''): ?>
                                        <p class="if-prod-desc"><?= htmlspecialchars($descPrd, ENT_QUOTES, 'UTF-8'); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="if-prod-foot">
                                    <span class="loja-prod-price">R$ <?= number_format((float) $p['preco_venda'], 2, ',', '.'); ?></span>
                                    <?php if ($temPersonalizacao): ?>
                                        <span class="gein-badge success" style="font-size:0.66rem;">Personalizável</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="if-prod-media">
                                <?php if ($imgPrd !== ''): ?>
                                    <img src="<?= htmlspecialchars($imgPrd, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($nomePrd, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="if-prod-placeholder">
                                        <?= Icon::svg($placeholderIcon); ?>
                                    </div>
                                <?php endif; ?>
                                <span class="if-add-fab" aria-label="Adicionar"><?= Icon::svg('plus'); ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Backdrop mobile da Sacola -->
        <div class="if-cart-backdrop" id="if-cart-backdrop"></div>

        <!-- Carrinho Desktop / Bottom-Sheet Mobile (com ícone de carrinho) -->
        <aside class="loja-cart" id="loja-cart-drawer">
            <div class="loja-cart-head">
                <div class="gein-inline" style="gap:0.5rem;" title="Carrinho de Compras" aria-label="Carrinho de Compras">
                    <span style="display:inline-flex; align-items:center; justify-content:center; width:38px; height:38px; border-radius:10px; background:color-mix(in srgb, var(--loja-primary) 16%, transparent); color:var(--loja-primary);">
                        <?= Icon::svg('cart'); ?>
                    </span>
                    <span class="gein-badge info" id="loja-cart-count" aria-live="polite">0 itens</span>
                </div>
                <button type="button" class="gein-btn sm secondary if-cart-close-mob" id="if-cart-close-mob">Fechar</button>
            </div>

            <div class="loja-cart-items" id="loja-cart-list">
                <p class="gein-muted" style="font-size:0.86rem; margin:0.5rem 0;">Toque em qualquer produto do cardápio para adicionar.</p>
            </div>

            <div class="loja-totals">
                <div class="loja-tot-row">
                    <span>Subtotal</span>
                    <strong id="loja-subtotal">R$ 0,00</strong>
                </div>
                <div class="loja-tot-row">
                    <span>Entrega estimada</span>
                    <strong id="loja-taxa">R$ <?= number_format($taxaBase, 2, ',', '.'); ?></strong>
                </div>
                <div class="loja-tot-row grand">
                    <span>Total Estimado</span>
                    <span id="loja-total">R$ 0,00</span>
                </div>
            </div>

            <button type="button" id="btn-abrir-checkout" class="gein-btn" style="width:100%; justify-content:center; padding:0.82rem;" disabled>
                <?= Icon::svg('truck'); ?> Continuar pedido
            </button>
        </aside>
    </main>

    <!-- Barra Inferior Fixa Mobile (iFood Sacola Bar) -->
    <div class="if-bottom-bar" id="if-bottom-bar">
        <button type="button" class="if-bottom-btn" id="if-open-cart-mob">
            <span class="if-bottom-badge">
                <?= Icon::svg('cart'); ?>
                <span id="if-mob-count">0</span>
            </span>
            <span>Ver pedido</span>
            <span id="if-mob-total">R$ 0,00</span>
        </button>
    </div>

    <!-- Modal de Personalização de Componentes -->
    <div class="wiz-backdrop" id="cust-backdrop" aria-hidden="true">
        <div class="wiz-dialog" role="dialog" aria-modal="true" style="max-width:480px;">
            <div class="wiz-handle"></div>
            <div class="wiz-head">
                <div>
                    <strong id="cust-title" style="font-size:1.05rem; display:block;">Personalizar Produto</strong>
                    <small class="gein-muted" id="cust-subtitle"></small>
                </div>
                <button type="button" class="wiz-close-btn" id="cust-close" aria-label="Fechar">✕</button>
            </div>
            <div class="wiz-body" id="cust-body"></div>
            <div style="padding:0.9rem 1.2rem; border-top:1px solid var(--gein-border); display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
                <div>
                    <small class="gein-muted" style="display:block;">Preço unitário</small>
                    <strong id="cust-price-view" style="font-size:1.15rem; color:var(--loja-primary);">R$ 0,00</strong>
                </div>
                <button type="button" class="gein-btn" id="cust-confirm-btn">
                    <?= Icon::svg('cart'); ?> Adicionar
                </button>
            </div>
        </div>
    </div>

    <!-- Checkout Guiado em 4 Etapas -->
    <div class="wiz-backdrop" id="wiz-backdrop" aria-hidden="true">
        <div class="wiz-dialog" id="wiz-dialog" role="dialog" aria-modal="true" aria-labelledby="wiz-title">
            <div class="wiz-handle"></div>
            <div class="wiz-head">
                <div>
                    <strong id="wiz-title" style="font-size:1.06rem; display:block;">Finalizar Pedido</strong>
                    <small class="gein-muted" id="wiz-step-caption" style="font-size:0.76rem;">Etapa 1 de 5 • Identificação rápida</small>
                </div>
                <button type="button" class="wiz-close-btn" id="wiz-close" aria-label="Fechar">✕</button>
            </div>

            <div class="wiz-progress-track">
                <div class="wiz-progress-fill" id="wiz-progress-fill"></div>
            </div>

            <div class="wiz-steps">
                <div class="wiz-step-pill active" data-step-ind="1"><span class="wiz-step-num">1</span><span>WhatsApp</span></div>
                <div class="wiz-step-pill" data-step-ind="2"><span class="wiz-step-num">2</span><span>Código</span></div>
                <div class="wiz-step-pill" data-step-ind="3"><span class="wiz-step-num">3</span><span>Dados</span></div>
                <div class="wiz-step-pill" data-step-ind="4"><span class="wiz-step-num">4</span><span>Endereço</span></div>
                <div class="wiz-step-pill" data-step-ind="5"><span class="wiz-step-num">5</span><span>Pagar</span></div>
            </div>

            <form method="post" action="/loja/pedido" id="loja-checkout-form" class="wiz-body">
                <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
                <div id="loja-hidden-items"></div>
                <input type="hidden" name="taxa_entrega" id="wiz-taxa-input" value="<?= number_format($taxaBase, 2, '.', ''); ?>">
                <input type="hidden" name="modalidade_entrega" id="wiz-mod-entrega" value="delivery">
                <input type="hidden" name="pagamento_modalidade" id="wiz-pag-mod" value="<?= $pagOnlineAtivo ? 'online' : 'recebimento'; ?>">

                <div class="wiz-msg" id="wiz-msg"></div>

                <div class="wiz-pane active" data-step-pane="1">
                    <div>
                        <div class="wiz-hero-ico"><?= Icon::svg('mobile'); ?></div>
                        <h3 style="margin:0 0 0.25rem; font-size:1.18rem;">Qual é o seu WhatsApp?</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.85rem;">Se você já comprou aqui, puxamos seu nome e endereço automaticamente!</p>
                    </div>
                    <div class="wiz-field">
                        <label for="wiz-tel">Número do WhatsApp (com DDD) *</label>
                        <input id="wiz-tel" type="tel" name="cliente_telefone" required placeholder="(11) 99999-9999" autocomplete="tel" maxlength="15">
                    </div>
                    <button type="button" class="gein-btn" id="wiz-btn-step1" style="width:100%; justify-content:center; padding:0.8rem;">Continuar →</button>
                </div>

                <div class="wiz-pane" data-step-pane="2">
                    <div>
                        <div class="wiz-hero-ico"><?= Icon::svg('key'); ?></div>
                        <h3 style="margin:0 0 0.25rem; font-size:1.18rem;">Código de Verificação</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.84rem;" id="wiz-otp-desc">Digite os 6 dígitos enviados no seu WhatsApp.</p>
                    </div>
                    <input type="hidden" id="wiz-otp" value="">
                    <div class="wiz-otp-grid" id="wiz-otp-grid">
                        <input type="text" class="wiz-otp-digit" maxlength="1" inputmode="numeric" aria-label="Dígito 1">
                        <input type="text" class="wiz-otp-digit" maxlength="1" inputmode="numeric" aria-label="Dígito 2">
                        <input type="text" class="wiz-otp-digit" maxlength="1" inputmode="numeric" aria-label="Dígito 3">
                        <input type="text" class="wiz-otp-digit" maxlength="1" inputmode="numeric" aria-label="Dígito 4">
                        <input type="text" class="wiz-otp-digit" maxlength="1" inputmode="numeric" aria-label="Dígito 5">
                        <input type="text" class="wiz-otp-digit" maxlength="1" inputmode="numeric" aria-label="Dígito 6">
                    </div>
                    <div class="gein-inline" style="justify-content:space-between; margin-top:0.25rem;">
                        <button type="button" class="gein-btn secondary" data-go-step="1">← Alterar</button>
                        <button type="button" class="gein-btn" id="wiz-btn-step2">Verificar →</button>
                    </div>
                </div>

                <!-- Etapa 3: Dados do Cliente -->
                <div class="wiz-pane" data-step-pane="3">
                    <div>
                        <div class="wiz-hero-ico"><?= Icon::svg('user'); ?></div>
                        <h3 style="margin:0 0 0.25rem; font-size:1.15rem;">Seus Dados</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.83rem;" id="wiz-client-badge">Confirme seu nome e e-mail para continuar.</p>
                    </div>
                    <div class="wiz-field">
                        <label for="wiz-nome">Seu Nome Completo *</label>
                        <input id="wiz-nome" type="text" name="cliente_nome" required placeholder="Ex: Maria Souza">
                    </div>
                    <div class="wiz-field">
                        <label for="wiz-email">E-mail (opcional)</label>
                        <input id="wiz-email" type="email" name="cliente_email" placeholder="cliente@email.com">
                    </div>
                    <div class="gein-inline" style="justify-content:space-between; margin-top:0.25rem;">
                        <button type="button" class="gein-btn secondary" data-go-step="1">← Voltar</button>
                        <button type="button" class="gein-btn" id="wiz-btn-step3">Endereço →</button>
                    </div>
                </div>

                <!-- Etapa 4: Endereço & Entrega -->
                <div class="wiz-pane" data-step-pane="4">
                    <div>
                        <h3 style="margin:0 0 0.25rem;">Endereço &amp; Entrega</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.82rem;">Escolha Delivery ou Retirada no Balcão.</p>
                    </div>
                    <div class="wiz-radio-grid">
                        <div class="wiz-radio-card selected" data-entrega-opt="delivery">
                            <strong>🛵 Delivery</strong>
                            <small class="gein-muted">Até <?= number_format($distMaxKm, 1, ',', '.'); ?> km</small>
                        </div>
                        <?php if ($aceitaRetirada): ?>
                            <div class="wiz-radio-card" data-entrega-opt="retirada">
                                <strong>🏪 Retirada</strong>
                                <small class="gein-muted">Sem taxa de frete</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div id="wiz-delivery-fields" style="display:flex; flex-direction:column; gap:0.65rem;">
                        <!-- Seletor de modo de endereço: Manual / Por CEP / Por GPS -->
                        <div class="gein-inline" style="gap:0.4rem; flex-wrap:wrap;">
                            <button type="button" class="gein-btn sm secondary addr-mode-btn active" data-addr-mode="cep">🔎 Buscar por CEP</button>
                            <button type="button" class="gein-btn sm secondary addr-mode-btn" data-addr-mode="gps">📍 Minha Localização</button>
                            <button type="button" class="gein-btn sm secondary addr-mode-btn" data-addr-mode="manual">✏️ Manual</button>
                        </div>

                        <!-- Modo CEP -->
                        <div id="wiz-addr-cep-box" style="display:flex; flex-direction:column; gap:0.45rem;">
                            <div class="wiz-field">
                                <label for="wiz-cep">CEP (preenche o endereço automaticamente)</label>
                                <input id="wiz-cep" type="text" inputmode="numeric" maxlength="9" placeholder="00000-000">
                            </div>
                        </div>

                        <!-- Modo GPS -->
                        <div id="wiz-addr-gps-box" style="display:none; flex-direction:column; gap:0.45rem;">
                            <button type="button" class="gein-btn sm" id="wiz-btn-gps" style="align-self:flex-start;">
                                <?= Icon::svg('pin'); ?> Obter Endereço pelo GPS
                            </button>
                            <small class="gein-muted" id="wiz-gps-coords" style="display:none;"></small>
                        </div>

                        <!-- Campos separados do endereço -->
                        <input type="hidden" id="wiz-end" name="endereco_entrega" value="">
                        <div style="display:grid; grid-template-columns:2fr 1fr; gap:0.55rem;">
                            <div class="wiz-field">
                                <label for="wiz-end-rua">Rua / Logradouro *</label>
                                <input id="wiz-end-rua" type="text" placeholder="Ex: Av. Paulista">
                            </div>
                            <div class="wiz-field">
                                <label for="wiz-end-numero">Número *</label>
                                <input id="wiz-end-numero" type="text" placeholder="Ex: 1000">
                            </div>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.55rem;">
                            <div class="wiz-field">
                                <label for="wiz-end-bairro">Bairro *</label>
                                <input id="wiz-end-bairro" type="text" placeholder="Ex: Bela Vista">
                            </div>
                            <div class="wiz-field">
                                <label for="wiz-end-complemento">Complemento</label>
                                <input id="wiz-end-complemento" type="text" placeholder="Ex: Apto 42, Bloco B">
                            </div>
                        </div>
                        <div style="display:grid; grid-template-columns:2fr 1fr; gap:0.55rem;">
                            <div class="wiz-field">
                                <label for="wiz-end-cidade">Cidade *</label>
                                <input id="wiz-end-cidade" type="text" placeholder="Ex: São Paulo">
                            </div>
                            <div class="wiz-field">
                                <label for="wiz-end-estado">Estado (UF) *</label>
                                <select id="wiz-end-estado">
                                    <option value="">UF</option>
                                    <?php foreach (['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $ufOpt): ?>
                                        <option value="<?= $ufOpt; ?>"><?= $ufOpt; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="button" class="gein-btn sm secondary" id="wiz-btn-frete" style="align-self:flex-start;">
                            <?= Icon::svg('pin'); ?> Calcular Distância (KM) e Frete
                        </button>
                        <div id="wiz-frete-info" class="gein-hint" style="display:none; font-size:0.82rem;"></div>

                        <!-- Aviso personalizado para endereço fora da área de entrega -->
                        <div id="wiz-fora-area-box" style="display:none; padding:0.95rem 1rem; border-radius:14px; border:1.5px solid rgba(245,158,11,0.45); background:linear-gradient(135deg, rgba(254,243,199,0.75), rgba(255,251,235,0.95)); color:#78350f; flex-direction:column; gap:0.6rem; animation:wizFadeSlide 0.28s ease;">
                            <div style="display:flex; align-items:flex-start; gap:0.6rem;">
                                <span style="font-size:1.35rem; line-height:1;">🛵</span>
                                <div>
                                    <strong style="display:block; font-size:0.92rem; color:#92400e;">Poxa! Esse endereço está fora da nossa área de entrega</strong>
                                    <p id="wiz-fora-area-txt" style="margin:0.25rem 0 0; font-size:0.82rem; line-height:1.45; color:#78350f;"></p>
                                </div>
                            </div>
                            <div class="gein-inline" style="gap:0.45rem; flex-wrap:wrap;">
                                <?php if ($aceitaRetirada): ?>
                                    <button type="button" class="gein-btn sm" id="wiz-btn-trocar-retirada">🏪 Trocar para Retirada no Balcão (Grátis)</button>
                                <?php endif; ?>
                                <button type="button" class="gein-btn sm secondary" id="wiz-btn-alterar-end">📍 Alterar Endereço</button>
                            </div>
                        </div>
                    </div>
                    <div class="gein-inline" style="justify-content:space-between; margin-top:0.2rem;">
                        <button type="button" class="gein-btn secondary" data-go-step="3">← Dados</button>
                        <button type="button" class="gein-btn" id="wiz-btn-step4">Pagamento →</button>
                    </div>
                </div>

                <!-- Etapa 5: Pagamento & Observações -->
                <div class="wiz-pane" data-step-pane="5">
                    <div>
                        <h3 style="margin:0 0 0.25rem;">Forma de Pagamento</h3>
                        <p class="gein-muted" style="margin:0; font-size:0.82rem;">Escolha como prefere pagar.</p>
                    </div>
                    <div class="wiz-radio-grid">
                        <?php if ($pagOnlineAtivo): ?>
                            <div class="wiz-radio-card selected" data-pag-mod="online">
                                <strong>⚡ Online</strong>
                                <small class="gein-muted">PIX / Cartão</small>
                            </div>
                        <?php endif; ?>
                        <?php if ($pagEntregaAtivo): ?>
                            <div class="wiz-radio-card <?= !$pagOnlineAtivo ? 'selected' : ''; ?>" data-pag-mod="recebimento">
                                <strong>🤝 Na Entrega</strong>
                                <small class="gein-muted">Pague ao receber</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="wiz-field">
                        <?php if ($canais && $pagOnlineAtivo): ?>
                            <label id="gateway-canal">Pagamento online
                                <select name="canal"><?php foreach ($canais as $id=>$nome): ?>
                                    <option value="<?= $id ?>"><?= $nome ?></option>
                                <?php endforeach ?></select>
                                <small>O pedido segue para a cozinha após a confirmação.</small>
                            </label>
                        <?php endif ?>
                        <label for="wiz-forma">Meio de Pagamento</label>
                        <select id="wiz-forma" name="forma_pagamento">
                            <?php foreach ($labelsMeios as $mk => $ml): ?>
                                <?php if (!empty($meiosPag[$mk])): ?>
                                    <option value="<?= htmlspecialchars($mk, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($ml, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($pagOnlineAtivo && $pixChave !== ''): ?>
                        <div id="wiz-pix-box" class="gein-hint" style="font-size:0.82rem; display:flex; flex-direction:column; gap:0.45rem;">
                            <div><strong>Chave PIX Online:</strong> <code><?= htmlspecialchars($pixChave, ENT_QUOTES, 'UTF-8'); ?></code></div>
                            <div style="display:flex; gap:0.45rem; align-items:center; flex-wrap:wrap;">
                                <input type="text" id="wiz-pix-brcode" readonly style="flex:1; min-width:160px; font-family:monospace; font-size:0.74rem; padding:0.4rem 0.55rem; border-radius:8px; border:1px solid var(--gein-border); background:var(--gein-surface); color:var(--gein-text);">
                                <button type="button" class="gein-btn sm" id="wiz-btn-copy-pix">📋 Copiar PIX</button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Cupom de Desconto -->
                    <input type="hidden" name="cupom_codigo" id="wiz-cupom-hidden" value="">
                    <div class="wiz-field">
                        <label for="wiz-cupom-input">Cupom de Desconto (opcional)</label>
                        <div style="display:flex; gap:0.45rem;">
                            <input id="wiz-cupom-input" type="text" placeholder="Ex: BEMVINDO10" style="flex:1; text-transform:uppercase;">
                            <button type="button" class="gein-btn sm secondary" id="wiz-btn-cupom">Aplicar</button>
                        </div>
                        <small id="wiz-cupom-msg" style="display:none; font-size:0.78rem; margin-top:0.2rem;"></small>
                    </div>

                    <div class="wiz-field">
                        <label for="wiz-obs">Observações do Pedido (opcional)</label>
                        <textarea id="wiz-obs" name="observacao" rows="2" placeholder="Ex: Troco para R$ 50 • Portão azul • Sem cebola • Tocar interfone 12" style="width:100%; border:1.5px solid var(--gein-border); border-radius:10px; padding:0.65rem 0.8rem; font-family:inherit; font-size:0.86rem; background:var(--gein-surface); color:var(--gein-text); resize:vertical;"></textarea>
                    </div>
                    <div class="loja-totals" style="padding:0.7rem; border-radius:10px; background:rgba(148,163,184,0.08); border:1px solid var(--gein-border);">
                        <div class="loja-tot-row"><span>Subtotal</span><strong id="wiz-sum-sub">R$ 0,00</strong></div>
                        <div class="loja-tot-row" id="wiz-sum-desc-row" style="display:none; color:#15803d;"><span>Desconto Cupom</span><strong id="wiz-sum-desc">- R$ 0,00</strong></div>
                        <div class="loja-tot-row"><span>Frete</span><strong id="wiz-sum-frete">R$ 0,00</strong></div>
                        <div class="loja-tot-row grand"><span>Total a Pagar</span><span id="wiz-sum-total">R$ 0,00</span></div>
                    </div>
                    <div class="gein-inline" style="justify-content:space-between; margin-top:0.2rem;">
                        <button type="button" class="gein-btn secondary" data-go-step="4">← Endereço</button>
                        <button type="submit" class="gein-btn" id="wiz-btn-finalizar"><?= Icon::svg('check-square'); ?> Confirmar Pedido</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
    (() => {
        const TAXA_BASE = <?= json_encode($taxaBase); ?>;
        const LOJA_ABERTA = <?= json_encode($lojaAberta); ?>;
        const LOJA_STATUS_TXT = <?= json_encode($lojaStatusTexto); ?>;
        const PEDIDO_MINIMO = <?= json_encode($pedidoMinimo); ?>;
        const PIX_CHAVE = <?= json_encode($pixChave); ?>;
        const LOJA_NOME_PIX = <?= json_encode(preg_replace('/[^A-Za-z0-9 ]/', '', $nomeLoja) ?: 'LOJA GEIN'); ?>;
        const cart = new Map();
        let currentFrete = TAXA_BASE;
        let currentDesconto = 0;
        let cupomFreteGratis = false;
        let freteBloqueadoForaArea = false;

        // Gerador nativo de Payload PIX Copia e Cola (EMV / BR Code com CRC16-CCITT)
        const gerarPixBrCode = (chave, valor, nome) => {
            if (!chave) return '';
            const f = (id, val) => id + String(val.length).padStart(2, '0') + val;
            const merchantAcc = f('00', 'BR.GOV.BCB.PIX') + f('01', chave.slice(0, 77));
            const nomeLimpo = String(nome || 'LOJA').toUpperCase().slice(0, 25);
            let payload = f('00', '01')
                + f('26', merchantAcc)
                + f('52', '0000')
                + f('53', '986')
                + (valor > 0 ? f('54', valor.toFixed(2)) : '')
                + f('58', 'BR')
                + f('59', nomeLimpo)
                + f('60', 'BRASIL')
                + f('62', f('05', 'GEINPEDIDO'))
                + '6304';
            let crc = 0xFFFF;
            for (let i = 0; i < payload.length; i++) {
                crc ^= payload.charCodeAt(i) << 8;
                for (let j = 0; j < 8; j++) {
                    crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) : (crc << 1);
                    crc &= 0xFFFF;
                }
            }
            return payload + crc.toString(16).toUpperCase().padStart(4, '0');
        };

        const fmt = (v) => 'R$ ' + Number(v || 0).toFixed(2).replace('.', ',');
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        // Tema
        document.querySelectorAll('.theme-toggle-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                if (isDark) { document.documentElement.removeAttribute('data-theme'); localStorage.setItem('gein_theme', 'light'); }
                else { document.documentElement.setAttribute('data-theme', 'dark'); localStorage.setItem('gein_theme', 'dark'); }
            });
        });

        // Filtros
        let activeCat = 'todos';
        const cards = Array.from(document.querySelectorAll('.if-prod-card'));
        const searchEl = document.getElementById('loja-search');
        const simplify = text => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
        const filterCards = () => {
            const q = simplify((searchEl?.value || '').trim());
            cards.forEach((c) => {
                const okCat = activeCat === 'todos' || c.dataset.cat === activeCat;
                const okQ = !q || simplify(c.dataset.name || '').includes(q);
                c.style.display = (okCat && okQ) ? '' : 'none';
            });
            const empty = document.getElementById('menu-empty');
            if (empty) empty.hidden = cards.some(c => c.style.display !== 'none');
            document.querySelectorAll('.loja-cat-btn').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.cat === activeCat)));
        };
        document.querySelector('#menu-empty button')?.addEventListener('click', () => {
            searchEl.value = '';
            document.querySelector('.loja-cat-btn').click();
            searchEl.focus();
        });
        filterCards();
        document.querySelectorAll('.loja-cat-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.loja-cat-btn').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                activeCat = btn.dataset.cat || 'todos';
                filterCards();
            });
        });
        searchEl?.addEventListener('input', filterCards);

        // Mobile Drawer da Sacola
        const cartDrawer = document.getElementById('loja-cart-drawer');
        const cartBackdrop = document.getElementById('if-cart-backdrop');
        const bottomBar = document.getElementById('if-bottom-bar');
        const openCartMob = () => { cartDrawer?.classList.add('mobile-open'); cartBackdrop?.classList.add('open'); document.getElementById('if-cart-close-mob')?.focus(); };
        const closeCartMob = () => { cartDrawer?.classList.remove('mobile-open'); cartBackdrop?.classList.remove('open'); };
        document.getElementById('if-open-cart-mob')?.addEventListener('click', openCartMob);
        document.getElementById('if-cart-close-mob')?.addEventListener('click', closeCartMob);
        cartBackdrop?.addEventListener('click', closeCartMob);
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && cartDrawer?.classList.contains('mobile-open') && !document.querySelector('.wiz-backdrop.open')) {
                closeCartMob();
                document.getElementById('if-open-cart-mob')?.focus();
            }
        });

        // Carrinho
        const listEl = document.getElementById('loja-cart-list');
        const countEl = document.getElementById('loja-cart-count');
        const mobCountEl = document.getElementById('if-mob-count');
        const mobTotalEl = document.getElementById('if-mob-total');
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
                listEl.innerHTML = '<p class="gein-muted" style="font-size:0.86rem; margin:0.5rem 0;">Toque em qualquer produto do cardápio para adicionar.</p>';
                countEl.textContent = '0 itens';
                if (mobCountEl) mobCountEl.textContent = '0';
                if (mobTotalEl) mobTotalEl.textContent = fmt(0);
                bottomBar?.classList.remove('has-items');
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
                            ${item.obs ? `<small style="display:block; font-size:0.74rem; color:var(--loja-primary);">${esc(item.obs)}</small>` : ''}
                            <small class="gein-muted">${fmt(unitTotal)} × ${item.qtd} = <strong>${fmt(unitTotal * item.qtd)}</strong></small>
                        </div>
                        <div class="loja-qty-ctrl">
                            <button type="button" class="loja-qty-btn" aria-label="Diminuir quantidade" data-dec="${esc(key)}">−</button>
                            <strong>${item.qtd}</strong>
                            <button type="button" class="loja-qty-btn" aria-label="Aumentar quantidade" data-inc="${esc(key)}">+</button>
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
            if (mobCountEl) mobCountEl.textContent = String(totalQtd);
            if (mobTotalEl) mobTotalEl.textContent = fmt(subtotal);
            bottomBar?.classList.add('has-items');
            subEl.textContent = fmt(subtotal);
            const freteFinal = cupomFreteGratis ? 0 : currentFrete;
            const totalFinal = Math.max(0, subtotal - currentDesconto + freteFinal);
            taxaEl.textContent = freteFinal === 0 ? 'Grátis' : fmt(freteFinal);
            totalEl.textContent = fmt(totalFinal);
            openCheckoutBtn.disabled = !LOJA_ABERTA;
            if (!LOJA_ABERTA) {
                openCheckoutBtn.textContent = '🔒 Loja fechada no momento';
            }

            document.getElementById('wiz-sum-sub').textContent = fmt(subtotal);
            const descRow = document.getElementById('wiz-sum-desc-row');
            const descEl = document.getElementById('wiz-sum-desc');
            if (descRow && descEl) {
                descRow.style.display = currentDesconto > 0 ? 'flex' : 'none';
                descEl.textContent = '- ' + fmt(currentDesconto);
            }
            document.getElementById('wiz-sum-frete').textContent = freteFinal === 0 ? 'Grátis' : fmt(freteFinal);
            document.getElementById('wiz-sum-total').textContent = fmt(totalFinal);
            document.getElementById('wiz-taxa-input').value = freteFinal.toFixed(2);
            const brCodeInput = document.getElementById('wiz-pix-brcode');
            if (brCodeInput && PIX_CHAVE) {
                brCodeInput.value = gerarPixBrCode(PIX_CHAVE, totalFinal, LOJA_NOME_PIX);
            }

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

        // Personalização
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
                        <span>+ ${esc(c.nome_exibicao)} <strong style="color:var(--loja-primary);">(+${fmt(c.preco_adicional)})</strong></span>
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
            const removidos = []; const removidosNomes = [];
            custBody.querySelectorAll('.cust-keep').forEach((el) => {
                if (!el.checked) { removidos.push(el.dataset.id); removidosNomes.push('Sem ' + el.dataset.nome); }
            });
            const adicionados = []; const adicionadosNomes = []; let acrescimo = 0;
            custBody.querySelectorAll('.cust-extra:checked').forEach((el) => {
                adicionados.push(el.dataset.id); adicionadosNomes.push('+ ' + el.dataset.nome);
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
            btn.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    if (!e.repeat) btn.click();
                }
            });
            btn.addEventListener('click', () => {
                const prod = {
                    cardapioId: Number(btn.dataset.cardapioId || 0),
                    estoqueId: Number(btn.dataset.estoqueId || btn.dataset.id || 0),
                    nome: btn.dataset.nome || 'Produto',
                    preco: parseFloat(btn.dataset.preco || '0'),
                    componentes: JSON.parse(btn.dataset.componentes || '[]')
                };
                if (btn.dataset.personalizar === '1' && prod.componentes.length > 0) openCustomizeModal(prod);
                else addToCartDirect({ ...prod, acrescimo: 0, obs: '', removidos: [], adicionados: [] });
            });
        });

        // Wizard Checkout Guiado com animações, máscara de telefone e 6 caixas OTP
        const backdrop = document.getElementById('wiz-backdrop');
        const wizDialog = document.getElementById('wiz-dialog');
        const msgBox = document.getElementById('wiz-msg');
        const progressFill = document.getElementById('wiz-progress-fill');
        const stepCaption = document.getElementById('wiz-step-caption');
        const telInput = document.getElementById('wiz-tel');
        const otpHidden = document.getElementById('wiz-otp');
        const otpDigits = Array.from(document.querySelectorAll('.wiz-otp-digit'));
        let currentStep = 1;

        const CAPTIONS = {
            1: 'Etapa 1 de 5 • Identificação rápida',
            2: 'Etapa 2 de 5 • Validação por WhatsApp',
            3: 'Etapa 3 de 5 • Dados do cliente',
            4: 'Etapa 4 de 5 • Endereço e cálculo de frete',
            5: 'Etapa 5 de 5 • Pagamento e observações'
        };

        const showMsg = (text, type = 'ok') => {
            msgBox.textContent = text;
            msgBox.className = `wiz-msg show ${type}`;
            msgBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            if (type === 'err' && wizDialog) {
                wizDialog.classList.remove('wiz-shake');
                void wizDialog.offsetWidth;
                wizDialog.classList.add('wiz-shake');
            }
        };
        const clearMsg = () => {
            msgBox.className = 'wiz-msg';
            const faBox = document.getElementById('wiz-fora-area-box');
            if (faBox) faBox.style.display = 'none';
        };

        // Máscara automática de telefone brasileiro
        telInput?.addEventListener('input', () => {
            let v = telInput.value.replace(/\D/g, '').slice(0, 11);
            if (v.length > 6) v = `(${v.slice(0,2)}) ${v.slice(2,7)}-${v.slice(7)}`;
            else if (v.length > 2) v = `(${v.slice(0,2)}) ${v.slice(2)}`;
            else if (v.length > 0) v = `(${v}`;
            telInput.value = v;
        });
        telInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); document.getElementById('wiz-btn-step1')?.click(); }
        });

        // 6 caixinhas OTP interativas (auto-avanço, backspace, colar 6 dígitos e auto-submit)
        const syncOtp = () => {
            const val = otpDigits.map((d) => d.value.replace(/\D/g, '')).join('');
            if (otpHidden) otpHidden.value = val;
            return val;
        };
        otpDigits.forEach((inp, idx) => {
            inp.addEventListener('input', () => {
                inp.value = inp.value.replace(/\D/g, '').slice(0, 1);
                const code = syncOtp();
                if (inp.value && idx < otpDigits.length - 1) otpDigits[idx + 1].focus();
                if (code.length === 6) document.getElementById('wiz-btn-step2')?.click();
            });
            inp.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !inp.value && idx > 0) otpDigits[idx - 1].focus();
            });
            inp.addEventListener('paste', (e) => {
                const pasted = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6);
                if (pasted.length > 0) {
                    e.preventDefault();
                    otpDigits.forEach((d, i) => { d.value = pasted[i] || ''; });
                    const code = syncOtp();
                    if (code.length === 6) document.getElementById('wiz-btn-step2')?.click();
                }
            });
        });

        const goStep = (step) => {
            const goingBack = step < currentStep;
            currentStep = step;
            clearMsg();
            document.querySelectorAll('[data-step-pane]').forEach((p) => {
                const isTarget = Number(p.dataset.stepPane) === step;
                p.classList.toggle('from-left', isTarget && goingBack);
                p.classList.toggle('active', isTarget);
            });
            document.querySelectorAll('[data-step-ind]').forEach((ind) => {
                const n = Number(ind.dataset.stepInd);
                ind.classList.toggle('active', n === step);
                ind.classList.toggle('done', n < step);
                const numEl = ind.querySelector('.wiz-step-num');
                if (numEl) numEl.textContent = n < step ? '✓' : String(n);
            });
            if (progressFill) progressFill.style.width = `${step * 20}%`;
            if (stepCaption) stepCaption.textContent = CAPTIONS[step] || '';
            if (step === 2) {
                otpDigits.forEach((d) => { d.value = ''; });
                syncOtp();
                setTimeout(() => otpDigits[0]?.focus(), 100);
            } else if (step === 3) {
                setTimeout(() => document.getElementById('wiz-nome')?.focus(), 100);
            }
            renderCart();
        };

        const closeWizard = () => {
            backdrop.classList.remove('open');
            backdrop.setAttribute('aria-hidden', 'true');
        };
        openCheckoutBtn.addEventListener('click', () => {
            if (cart.size === 0) return;
            closeCartMob();
            backdrop.classList.add('open');
            backdrop.setAttribute('aria-hidden', 'false');
            goStep(1);
            setTimeout(() => telInput?.focus(), 120);
        });
        document.getElementById('wiz-close')?.addEventListener('click', closeWizard);
        backdrop?.addEventListener('click', (e) => { if (e.target === backdrop) closeWizard(); });
        custBackdrop?.addEventListener('click', (e) => { if (e.target === custBackdrop) { custBackdrop.classList.remove('open'); custBackdrop.setAttribute('aria-hidden', 'true'); } });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeWizard();
                custBackdrop?.classList.remove('open');
            }
        });
        document.querySelectorAll('[data-go-step]').forEach((b) => b.addEventListener('click', () => goStep(Number(b.dataset.goStep))));

        const endInput = document.getElementById('wiz-end');
        const ruaInput = document.getElementById('wiz-end-rua');
        const numInput = document.getElementById('wiz-end-numero');
        const bairroInput = document.getElementById('wiz-end-bairro');
        const complInput = document.getElementById('wiz-end-complemento');
        const cidadeInput = document.getElementById('wiz-end-cidade');
        const estadoInput = document.getElementById('wiz-end-estado');
        const cepInput = document.getElementById('wiz-cep');

        const montarEnderecoCompleto = () => {
            const rua = (ruaInput?.value || '').trim();
            const num = (numInput?.value || '').trim();
            const compl = (complInput?.value || '').trim();
            const bairro = (bairroInput?.value || '').trim();
            const cidade = (cidadeInput?.value || '').trim();
            const uf = (estadoInput?.value || '').trim().toUpperCase();
            const cep = (cepInput?.value || '').trim();

            const partes = [];
            if (rua) {
                let linha = num ? `${rua}, ${num}` : rua;
                if (compl) linha += ` (${compl})`;
                partes.push(linha);
            }
            if (bairro) partes.push(bairro);
            if (cidade) partes.push(uf ? `${cidade} - ${uf}` : cidade);
            else if (uf) partes.push(uf);
            if (cep) partes.push(`CEP ${cep}`);

            const full = partes.join(', ');
            if (endInput) endInput.value = full;
            return full;
        };

        [ruaInput, numInput, bairroInput, complInput, cidadeInput, estadoInput].forEach((el) => {
            el?.addEventListener('input', montarEnderecoCompleto);
            el?.addEventListener('change', montarEnderecoCompleto);
        });

        const preencherCamposEndereco = (raw) => {
            const txt = String(raw || '').trim();
            if (!txt) return;
            if (endInput) endInput.value = txt;
            // Tenta separar formato padrão "Rua, Número (Compl), Bairro, Cidade - UF"
            const parts = txt.split(',').map((s) => s.trim()).filter(Boolean);
            if (parts.length >= 1 && ruaInput) ruaInput.value = parts[0];
            if (parts.length >= 2 && numInput) {
                const mCompl = parts[1].match(/^([^(]+)(?:\(([^)]+)\))?$/);
                numInput.value = (mCompl ? mCompl[1] : parts[1]).trim();
                if (mCompl && mCompl[2] && complInput) complInput.value = mCompl[2].trim();
            }
            if (parts.length >= 3 && bairroInput) bairroInput.value = parts[2];
            if (parts.length >= 4) {
                const cidUf = parts[3].split(/\s*[-/]\s*/);
                if (cidadeInput) cidadeInput.value = (cidUf[0] || '').trim();
                if (estadoInput && cidUf[1]) estadoInput.value = cidUf[1].trim().toUpperCase().slice(0, 2);
            }
            montarEnderecoCompleto();
        };

        const preencherCliente = (cliente) => {
            const badge = document.getElementById('wiz-client-badge');
            if (cliente) {
                document.getElementById('wiz-nome').value = cliente.nome || '';
                document.getElementById('wiz-email').value = cliente.email || '';
                preencherCamposEndereco(cliente.endereco || '');
                if (badge) badge.innerHTML = '<strong>Que bom te ver de volta!</strong> Puxamos seus dados e endereço salvos.';
            } else {
                if (badge) badge.textContent = 'Primeira compra! Preencha seu nome e endereço — vamos salvar para a próxima.';
            }
        };

        document.getElementById('wiz-btn-step1')?.addEventListener('click', async () => {
            const tel = (document.getElementById('wiz-tel')?.value || '').trim();
            if (tel.replace(/\D+/g, '').length < 10) { showMsg('Informe um WhatsApp válido com DDD.', 'err'); return; }
            const btn = document.getElementById('wiz-btn-step1');
            btn.disabled = true; btn.textContent = 'Verificando...';
            try {
                const resp = await fetch('/loja/cliente/verificar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ telefone: tel })
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) { showMsg(data.erro || 'Não foi possível verificar o telefone.', 'err'); return; }
                if (!data.exige_otp) { preencherCliente(data.cliente); goStep(3); return; }
                const desc = document.getElementById('wiz-otp-desc');
                if (desc) {
                    desc.innerHTML = data.codigo_demo
                        ? `${esc(data.mensagem)}<br><strong style="color:var(--loja-primary);">Código: ${esc(data.codigo_demo)}</strong>`
                        : esc(data.mensagem);
                }
                goStep(2);
                setTimeout(() => document.getElementById('wiz-otp')?.focus(), 80);
            } catch (_) { showMsg('Erro ao verificar WhatsApp.', 'err'); }
            finally { btn.disabled = false; btn.textContent = 'Continuar →'; }
        });

        document.getElementById('wiz-btn-step2')?.addEventListener('click', async () => {
            const codigo = (document.getElementById('wiz-otp')?.value || '').trim();
            if (codigo.length < 6) { showMsg('Digite os 6 dígitos do código.', 'err'); return; }
            try {
                const resp = await fetch('/loja/cliente/confirmar-codigo', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ codigo })
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) { showMsg(data.erro || 'Código incorreto.', 'err'); return; }
                preencherCliente(data.cliente);
                goStep(3);
            } catch (_) { showMsg('Erro ao validar código.', 'err'); }
        });

        const modInput = document.getElementById('wiz-mod-entrega');
        const delivFields = document.getElementById('wiz-delivery-fields');
        document.querySelectorAll('[data-entrega-opt]').forEach((card) => {
            card.addEventListener('click', () => {
                document.querySelectorAll('[data-entrega-opt]').forEach((c) => c.classList.remove('selected'));
                card.classList.add('selected');
                const opt = card.dataset.entregaOpt;
                modInput.value = opt;
                if (opt === 'retirada') { delivFields.style.display = 'none'; currentFrete = 0; freteBloqueadoForaArea = false; }
                else { delivFields.style.display = 'flex'; currentFrete = TAXA_BASE; }
                renderCart();
            });
        });

        const calcularFrete = async () => {
            if (modInput.value !== 'delivery') return true;
            if (!(ruaInput?.value || '').trim()) { showMsg('Informe a Rua / Logradouro de entrega.', 'err'); ruaInput?.focus(); return false; }
            if (!(numInput?.value || '').trim()) { showMsg('Informe o Número do endereço.', 'err'); numInput?.focus(); return false; }
            if (!(bairroInput?.value || '').trim()) { showMsg('Informe o Bairro.', 'err'); bairroInput?.focus(); return false; }
            if (!(cidadeInput?.value || '').trim()) { showMsg('Informe a Cidade.', 'err'); cidadeInput?.focus(); return false; }
            if (!(estadoInput?.value || '').trim()) { showMsg('Selecione o Estado (UF).', 'err'); estadoInput?.focus(); return false; }
            const end = montarEnderecoCompleto();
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
                const faBox = document.getElementById('wiz-fora-area-box');
                const faTxt = document.getElementById('wiz-fora-area-txt');

                if (!data.ok) {
                    freteBloqueadoForaArea = Boolean(data.fora_area);
                    infoEl.style.display = 'none';

                    if (data.fora_area && faBox && faTxt) {
                        const distKm = Number(data.distancia_km || 0).toFixed(1).replace('.', ',');
                        const maxKm = Number(data.distancia_max_km || 0).toFixed(1).replace('.', ',');
                        faTxt.innerHTML = `Seu endereço fica a cerca de <strong>${distKm} km</strong> da loja, e no momento fazemos entregas em um raio de até <strong>${maxKm} km</strong>. Você pode retirar seu pedido no balcão sem pagar frete ou informar outro endereço mais próximo!`;
                        faBox.style.display = 'flex';
                        faBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        if (wizDialog) {
                            wizDialog.classList.remove('wiz-shake');
                            void wizDialog.offsetWidth;
                            wizDialog.classList.add('wiz-shake');
                        }
                    } else {
                        if (faBox) faBox.style.display = 'none';
                        showMsg(data.erro || 'Não foi possível calcular o frete para este endereço.', 'err');
                    }
                    return false;
                }
                if (faBox) faBox.style.display = 'none';
                freteBloqueadoForaArea = false;
                currentFrete = Number(data.frete || 0);
                renderCart();
                infoEl.style.display = 'block';
                const distTxt = data.distancia_km !== null ? `Distância: <strong>${data.distancia_km} km</strong> (máx ${data.distancia_max_km} km)` : 'Taxa base aplicada';
                infoEl.innerHTML = `${distTxt} • Frete: <strong>${data.frete_gratis ? 'GRÁTIS' : fmt(currentFrete)}</strong>`;
                clearMsg();
                return true;
            } catch (_) { return true; }
            finally { btn.disabled = false; btn.textContent = 'Calcular Distância (KM) e Frete'; }
        };

        document.getElementById('wiz-btn-frete')?.addEventListener('click', calcularFrete);
        document.getElementById('wiz-btn-trocar-retirada')?.addEventListener('click', () => {
            const retCard = document.querySelector('[data-entrega-opt="retirada"]');
            retCard?.click();
            clearMsg();
            showMsg('Ótima escolha! Modalidade alterada para Retirada no Balcão (sem taxa de entrega).', 'ok');
        });
        document.getElementById('wiz-btn-alterar-end')?.addEventListener('click', () => {
            const faBox = document.getElementById('wiz-fora-area-box');
            if (faBox) faBox.style.display = 'none';
            ruaInput?.focus();
            ruaInput?.select();
        });

        // 3 Modos de Endereço: CEP (ViaCEP), GPS (Reverse Geocoding) e Manual
        const cepBox = document.getElementById('wiz-addr-cep-box');
        const gpsBox = document.getElementById('wiz-addr-gps-box');
        const gpsCoordsEl = document.getElementById('wiz-gps-coords');

        document.querySelectorAll('.addr-mode-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.addr-mode-btn').forEach((b) => {
                    b.classList.remove('active');
                    b.classList.add('secondary');
                });
                btn.classList.add('active');
                btn.classList.remove('secondary');
                const mode = btn.dataset.addrMode;
                if (cepBox) cepBox.style.display = mode === 'cep' ? 'flex' : 'none';
                if (gpsBox) gpsBox.style.display = mode === 'gps' ? 'flex' : 'none';
                if (mode === 'manual') ruaInput?.focus();
                if (mode === 'cep') cepInput?.focus();
            });
        });

        cepInput?.addEventListener('input', async () => {
            let digits = cepInput.value.replace(/\D/g, '').slice(0, 8);
            cepInput.value = digits.length > 5 ? `${digits.slice(0, 5)}-${digits.slice(5)}` : digits;
            if (digits.length === 8) {
                try {
                    const r = await fetch(`https://viacep.com.br/ws/${digits}/json/`);
                    const d = await r.json();
                    if (!d.erro) {
                        if (ruaInput) ruaInput.value = d.logradouro || '';
                        if (bairroInput) bairroInput.value = d.bairro || '';
                        if (cidadeInput) cidadeInput.value = d.localidade || '';
                        if (estadoInput && d.uf) estadoInput.value = String(d.uf).toUpperCase();
                        montarEnderecoCompleto();
                        showMsg(`CEP encontrado! Confira os campos e informe o número.`, 'ok');
                        numInput?.focus();
                    } else {
                        showMsg('CEP não encontrado. Verifique os dígitos ou preencha manualmente.', 'err');
                    }
                } catch (_) {
                    showMsg('Não foi possível consultar o CEP agora. Preencha o endereço manualmente.', 'err');
                }
            }
        });

        document.getElementById('wiz-btn-gps')?.addEventListener('click', () => {
            if (!navigator.geolocation) {
                showMsg('Seu navegador não suporta geolocalização. Use CEP ou digite manualmente.', 'err');
                return;
            }
            const btn = document.getElementById('wiz-btn-gps');
            btn.disabled = true; btn.textContent = 'Obtendo coordenadas...';
            navigator.geolocation.getCurrentPosition(
                async (pos) => {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    try {
                        const r = await fetch('/loja/endereco-por-gps', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({ lat, lng })
                        });
                        const data = await r.json();
                        if (data.ok) {
                            if (ruaInput && data.rua) ruaInput.value = data.rua;
                            if (numInput && data.numero) numInput.value = data.numero;
                            if (bairroInput && data.bairro) bairroInput.value = data.bairro;
                            if (cidadeInput && data.cidade) cidadeInput.value = data.cidade;
                            if (estadoInput && data.estado) estadoInput.value = String(data.estado).toUpperCase();
                            if (cepInput && data.cep) {
                                const d = String(data.cep).replace(/\D/g, '').slice(0, 8);
                                cepInput.value = d.length > 5 ? `${d.slice(0, 5)}-${d.slice(5)}` : d;
                            }
                            montarEnderecoCompleto();
                            if (gpsCoordsEl) {
                                gpsCoordsEl.style.display = 'block';
                                gpsCoordsEl.textContent = `📍 Coordenadas capturadas: ${data.coordenadas}`;
                            }
                            if ((numInput?.value || '').trim()) {
                                showMsg('Endereço preenchido pela sua localização! Calculando frete...', 'ok');
                                calcularFrete();
                            } else {
                                showMsg('Endereço preenchido pelo GPS! Informe o número da residência para calcular o frete.', 'ok');
                                numInput?.focus();
                            }
                        } else {
                            showMsg(data.erro || 'Não foi possível identificar o endereço.', 'err');
                        }
                    } catch (_) {
                        showMsg('Erro ao converter localização em endereço.', 'err');
                    } finally {
                        btn.disabled = false; btn.textContent = 'Obter Endereço pelo GPS';
                    }
                },
                () => {
                    btn.disabled = false; btn.textContent = 'Obter Endereço pelo GPS';
                    showMsg('Permissão de localização negada. Use CEP ou digite manualmente.', 'err');
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });
        document.getElementById('wiz-btn-step3')?.addEventListener('click', () => {
            const nome = (document.getElementById('wiz-nome')?.value || '').trim();
            if (!nome) {
                showMsg('Informe seu nome completo para continuar.', 'err');
                document.getElementById('wiz-nome')?.focus();
                return;
            }
            goStep(4);
        });

        document.getElementById('wiz-btn-step4')?.addEventListener('click', async () => {
            if (modInput.value === 'delivery') {
                if (PEDIDO_MINIMO > 0 && getSubtotal() < PEDIDO_MINIMO) {
                    showMsg(`O pedido mínimo para Delivery é de ${fmt(PEDIDO_MINIMO)}. Adicione mais itens ou escolha Retirada no Balcão.`, 'err');
                    return;
                }
                const ok = await calcularFrete();
                if (!ok || freteBloqueadoForaArea) return;
            }
            goStep(5);
        });

        // Aplicar Cupom de Desconto
        document.getElementById('wiz-btn-cupom')?.addEventListener('click', async () => {
            const inp = document.getElementById('wiz-cupom-input');
            const msgEl = document.getElementById('wiz-cupom-msg');
            const hiddenEl = document.getElementById('wiz-cupom-hidden');
            const cod = (inp?.value || '').trim().toUpperCase();
            if (!cod) {
                currentDesconto = 0; cupomFreteGratis = false;
                if (hiddenEl) hiddenEl.value = '';
                if (msgEl) msgEl.style.display = 'none';
                renderCart();
                return;
            }
            try {
                const resp = await fetch('/loja/validar-cupom', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ codigo: cod, subtotal: getSubtotal(), frete: currentFrete })
                });
                const data = await resp.json();
                if (msgEl) msgEl.style.display = 'block';
                if (!data.ok) {
                    currentDesconto = 0; cupomFreteGratis = false;
                    if (hiddenEl) hiddenEl.value = '';
                    if (msgEl) { msgEl.style.color = '#dc2626'; msgEl.textContent = data.erro || 'Cupom inválido.'; }
                } else {
                    currentDesconto = Number(data.desconto || 0);
                    cupomFreteGratis = Boolean(data.frete_gratis);
                    if (hiddenEl) hiddenEl.value = data.codigo || cod;
                    if (msgEl) { msgEl.style.color = '#15803d'; msgEl.textContent = '✓ ' + (data.mensagem || 'Cupom aplicado!'); }
                }
                renderCart();
            } catch (_) {
                showMsg('Não foi possível validar o cupom agora.', 'err');
            }
        });

        // Copiar PIX Copia e Cola
        document.getElementById('wiz-btn-copy-pix')?.addEventListener('click', async () => {
            const br = document.getElementById('wiz-pix-brcode')?.value || PIX_CHAVE;
            if (!br) return;
            try {
                await navigator.clipboard.writeText(br);
                showMsg('Código PIX Copia e Cola copiado! Cole no app do seu banco.', 'ok');
            } catch (_) {
                showMsg('Selecione e copie o código PIX acima.', 'ok');
            }
        });

        const pagModInput = document.getElementById('wiz-pag-mod');
        const pixBox = document.getElementById('wiz-pix-box');
        function exibirCanais() {
            const canal = document.getElementById('gateway-canal');
            if (!canal) return;
            const online = pagModInput.value === 'online';
            canal.style.display = online ? 'block' : 'none';
            document.querySelector('label[for="wiz-forma"]').style.display = online ? 'none' : 'block';
            document.getElementById('wiz-forma').style.display = online ? 'none' : 'block';
        }
        exibirCanais();
        document.querySelectorAll('[data-pag-mod]').forEach((card) => {
            card.addEventListener('click', () => {
                document.querySelectorAll('[data-pag-mod]').forEach((c) => c.classList.remove('selected'));
                card.classList.add('selected');
                pagModInput.value = card.dataset.pagMod;
                exibirCanais();
                if (pixBox) pixBox.style.display = pagModInput.value === 'online' ? 'block' : 'none';
            });
        });

        renderCart();

        // Modal interativo "Acompanhar Meus Pedidos" + barra de pedido ativo na /loja
        const trackBackdrop = document.getElementById('track-modal-backdrop');
        const trackInput = document.getElementById('track-search-input');
        const trackList = document.getElementById('track-results-list');
        const aoBar = document.getElementById('loja-active-order-bar');
        const aoIco = document.getElementById('loja-ao-ico');
        const aoTitle = document.getElementById('loja-ao-title');
        const aoSub = document.getElementById('loja-ao-sub');
        const aoLink = document.getElementById('loja-ao-link');

        const statusHumano = (p) => {
            if (p.status === 'cancelado') return { ico: '❌', label: 'Cancelado' };
            if (p.status === 'concluido' || p.delivery_status === 'entregue') return { ico: '🎉', label: 'Entregue' };
            if (p.delivery_status === 'em_rota' || p.delivery_status === 'saiu_entrega') return { ico: '🛵', label: 'Saiu para Entrega' };
            if (p.kds_status === 'pronto') return { ico: '📦', label: 'Pronto' };
            if (p.kds_status === 'em_preparo') return { ico: '👨‍🍳', label: 'Em Preparo na Cozinha' };
            return { ico: '🧾', label: 'Pedido Recebido' };
        };

        const renderSavedOrders = () => {
            try {
                const saved = JSON.parse(localStorage.getItem('gein_loja_pedidos.<?= (int)\App\Core\Session::get("cardapio_uo",0) ?>') || '[]');
                if (Array.isArray(saved) && saved.length > 0 && trackList && trackList.dataset.searched !== '1') {
                    trackList.innerHTML = `<small class="gein-muted" style="font-weight:700;">Seus pedidos recentes neste dispositivo:</small>` + saved.map((s) => `
                        <a href="/loja/pedido/${encodeURIComponent(s.codigo)}" style="display:flex; align-items:center; justify-content:space-between; gap:0.6rem; padding:0.7rem 0.85rem; border-radius:12px; border:1px solid var(--gein-border); background:var(--gein-surface); text-decoration:none; color:inherit;">
                            <div>
                                <strong style="display:block;">Pedido #${esc(s.codigo)}</strong>
                                <small class="gein-muted">${esc(s.status || 'Em andamento')}</small>
                            </div>
                            <span class="gein-badge info">Acompanhar →</span>
                        </a>
                    `).join('');
                }
            } catch (_) {}
        };

        const checkActiveOrderBar = async () => {
            try {
                const saved = JSON.parse(localStorage.getItem('gein_loja_pedidos.<?= (int)\App\Core\Session::get("cardapio_uo",0) ?>') || '[]');
                const active = Array.isArray(saved) ? saved.find((x) => !x.finished) : null;
                if (!active || !aoBar) return;
                const resp = await fetch(`/loja/pedido/${encodeURIComponent(active.codigo)}/status`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!resp.ok) return;
                const st = await resp.json();
                if (!st.ok) return;
                const info = statusHumano(st);
                if (aoIco) aoIco.textContent = info.ico;
                if (aoTitle) aoTitle.textContent = `Pedido #${st.numero_pedido} • ${info.label}`;
                if (aoSub) aoSub.textContent = st.motoboy_nome ? `Entregador: ${st.motoboy_nome}` : 'Clique para acompanhar em tempo real';
                if (aoLink) aoLink.href = `/loja/pedido/${encodeURIComponent(st.numero_pedido)}`;
                aoBar.style.display = 'flex';
            } catch (_) {}
        };
        checkActiveOrderBar();
        setInterval(checkActiveOrderBar, 15000);

        const openTrackModal = () => {
            if (!trackBackdrop) return;
            renderSavedOrders();
            trackBackdrop.classList.add('open');
            trackBackdrop.setAttribute('aria-hidden', 'false');
            setTimeout(() => trackInput?.focus(), 100);
        };
        const closeTrackModal = () => {
            if (!trackBackdrop) return;
            trackBackdrop.classList.remove('open');
            trackBackdrop.setAttribute('aria-hidden', 'true');
        };
        document.getElementById('loja-btn-track-open')?.addEventListener('click', openTrackModal);
        document.getElementById('track-modal-close')?.addEventListener('click', closeTrackModal);
        trackBackdrop?.addEventListener('click', (e) => { if (e.target === trackBackdrop) closeTrackModal(); });

        const buscarMeusPedidos = async () => {
            const termo = (trackInput?.value || '').trim();
            if (!termo || !trackList) return;
            trackList.dataset.searched = '1';
            trackList.innerHTML = '<small class="gein-muted">Buscando pedidos...</small>';
            try {
                const resp = await fetch('/loja/meus-pedidos', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ termo })
                });
                const data = await resp.json();
                if (!data.ok || !Array.isArray(data.pedidos) || data.pedidos.length === 0) {
                    trackList.innerHTML = '<div class="gein-hint" style="font-size:0.84rem;">Nenhum pedido encontrado para esse WhatsApp ou código.</div>';
                    return;
                }
                trackList.innerHTML = data.pedidos.map((p) => {
                    const info = statusHumano(p);
                    return `
                        <a href="/loja/pedido/${encodeURIComponent(p.numero_pedido)}" style="display:flex; align-items:center; justify-content:space-between; gap:0.6rem; padding:0.75rem 0.9rem; border-radius:12px; border:1px solid var(--gein-border); background:var(--gein-surface); text-decoration:none; color:inherit;">
                            <div>
                                <strong style="display:block;">${info.ico} Pedido #${esc(p.numero_pedido)}</strong>
                                <small class="gein-muted">${esc(info.label)} • ${fmt(p.total)}</small>
                            </div>
                            <span class="gein-badge info">Acompanhar →</span>
                        </a>
                    `;
                }).join('');
            } catch (_) {
                trackList.innerHTML = '<div class="gein-hint">Erro ao buscar pedidos. Tente novamente.</div>';
            }
        };
        document.getElementById('track-search-btn')?.addEventListener('click', buscarMeusPedidos);
        trackInput?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); buscarMeusPedidos(); } });
    })();
    </script>

    <!-- Modal Interativo: Acompanhar Meus Pedidos -->
    <div class="wiz-backdrop" id="track-modal-backdrop" aria-hidden="true">
        <div class="wiz-dialog" role="dialog" aria-modal="true" style="max-width:460px;">
            <div class="wiz-head">
                <div>
                    <strong>📦 Acompanhar Pedido</strong>
                    <small class="gein-muted" style="display:block; font-size:0.76rem;">Consulte ao vivo pelo WhatsApp ou código do pedido</small>
                </div>
                <button type="button" class="wiz-close-btn" id="track-modal-close" aria-label="Fechar">✕</button>
            </div>
            <div class="wiz-body" style="display:flex; flex-direction:column; gap:0.85rem;">
                <div style="display:flex; gap:0.45rem;">
                    <input id="track-search-input" type="text" placeholder="Ex: (11) 99999-9999 ou PDV-0005" style="flex:1; border:1.5px solid var(--gein-border); border-radius:10px; padding:0.65rem 0.8rem; background:var(--gein-surface); color:var(--gein-text); font-size:0.88rem;">
                    <button type="button" class="gein-btn sm" id="track-search-btn">Buscar</button>
                </div>
                <div id="track-results-list" style="display:flex; flex-direction:column; gap:0.55rem;"></div>
            </div>
        </div>
    </div>
</body>
</html>
