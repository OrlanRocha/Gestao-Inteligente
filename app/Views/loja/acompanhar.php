<?php
use App\Core\Icon;

$emp = $empresa ?? [];
$lojaNome = (string) ($emp['nome_fantasia'] ?? $emp['razao_social'] ?? 'Nossa Loja');
$lojaTel = preg_replace('/\D+/', '', (string) ($emp['telefone'] ?? ''));
$lojaEnd = (string) ($emp['endereco'] ?? '');
$lojaPrimary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($emp['loja_cor_primaria'] ?? '')) ? (string) $emp['loja_cor_primaria'] : '#3dbfa7';
$lojaSecondary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($emp['loja_cor_secundaria'] ?? '')) ? (string) $emp['loja_cor_secundaria'] : '#1f8f7b';
$lojaLogo = (string) ($emp['logo'] ?? '');
$siglaLoja = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $lojaNome) ?: 'GE', 0, 2));

$isDelivery = ($pedido['tipo'] ?? 'delivery') === 'delivery';
$numPedido = (string) ($pedido['numero_pedido'] ?? ('#' . ($pedido['id'] ?? '')));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acompanhar Pedido <?= htmlspecialchars($numPedido, ENT_QUOTES, 'UTF-8'); ?> — <?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="/assets/images/logo-icone.png" type="image/x-icon">
    <link rel="stylesheet" href="/assets/css/estilo.css">
    <script>if(localStorage.getItem('gein_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');</script>
    <style>
        :root {
            --loja-primary: <?= htmlspecialchars($lojaPrimary, ENT_QUOTES, 'UTF-8'); ?>;
            --loja-secondary: <?= htmlspecialchars($lojaSecondary, ENT_QUOTES, 'UTF-8'); ?>;
        }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--gein-bg);
            color: var(--gein-text);
        }
        .trk-header {
            background: linear-gradient(135deg, var(--loja-secondary) 0%, var(--loja-primary) 100%);
            color: #fff;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.14);
        }
        .trk-brand { display: flex; align-items: center; gap: 0.7rem; }
        .trk-logo {
            width: 44px; height: 44px; border-radius: 12px;
            background: rgba(255,255,255,0.2); border: 2px solid rgba(255,255,255,0.55);
            display: flex; align-items: center; justify-content: center;
            font-weight: 900; overflow: hidden; flex-shrink: 0;
        }
        .trk-logo img { width: 100%; height: 100%; object-fit: cover; }
        .trk-main {
            max-width: 780px;
            margin: 1.35rem auto 2.5rem;
            padding: 0 1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .trk-card {
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 16px;
            padding: 1.25rem;
            box-shadow: var(--gein-shadow);
        }
        .trk-hero {
            display: flex; align-items: center; justify-content: space-between; gap: 0.85rem; flex-wrap: wrap;
        }
        .trk-live-pill {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.3rem 0.75rem; border-radius: 999px; font-size: 0.76rem; font-weight: 700;
            background: rgba(34, 197, 94, 0.14); color: #15803d; border: 1px solid rgba(34, 197, 94, 0.3);
        }
        html[data-theme="dark"] .trk-live-pill { color: #86efac; }
        .trk-live-dot {
            width: 8px; height: 8px; border-radius: 50%; background: #22c55e;
            animation: trkPulse 1.5s infinite;
        }
        @keyframes trkPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(1.35); }
        }
        /* Pista animada de progresso interativo */
        .trk-road-wrap {
            margin-top: 1.15rem;
            padding: 0.9rem 1rem 0.75rem;
            border-radius: 14px;
            background: color-mix(in srgb, var(--loja-primary) 9%, var(--gein-surface));
            border: 1.5px solid color-mix(in srgb, var(--loja-primary) 28%, transparent);
        }
        .trk-road-top {
            display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.85rem; flex-wrap: wrap;
        }
        .trk-road-track {
            position: relative;
            height: 10px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.24);
            margin: 1.1rem 0.65rem 0.35rem;
        }
        .trk-road-fill {
            height: 100%;
            width: 15%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--loja-secondary), var(--loja-primary));
            transition: width 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .trk-road-rider {
            position: absolute;
            top: -19px;
            left: 15%;
            transform: translateX(-50%);
            font-size: 1.45rem;
            line-height: 1;
            transition: left 0.65s cubic-bezier(0.22, 1, 0.36, 1);
            filter: drop-shadow(0 3px 6px rgba(15, 23, 42, 0.25));
        }
        .trk-actions-bar {
            display: flex; gap: 0.45rem; flex-wrap: wrap; margin-top: 0.95rem;
        }
        .trk-timeline { display: flex; flex-direction: column; margin-top: 1.15rem; }
        .trk-step {
            display: grid; grid-template-columns: 34px 1fr; gap: 0.8rem; position: relative; padding-bottom: 1.05rem;
        }
        .trk-step:last-child { padding-bottom: 0; }
        .trk-step::before {
            content: ''; position: absolute; left: 16px; top: 30px; bottom: 0; width: 2px; background: var(--gein-border);
        }
        .trk-step:last-child::before { display: none; }
        .trk-step.done::before { background: var(--loja-primary); }
        .trk-dot {
            width: 34px; height: 34px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 0.84rem;
            border: 2px solid var(--gein-border); background: var(--gein-surface); color: var(--gein-muted);
            z-index: 1; transition: all 0.25s ease;
        }
        .trk-step.done .trk-dot, .trk-step.active .trk-dot {
            background: var(--loja-primary); border-color: var(--loja-primary); color: #fff;
        }
        .trk-step.active .trk-dot {
            box-shadow: 0 0 0 5px color-mix(in srgb, var(--loja-primary) 24%, transparent);
        }
        .trk-step-title { font-weight: 700; font-size: 0.94rem; color: var(--gein-text-dark); }
        .trk-step.pending .trk-step-title { color: var(--gein-muted); font-weight: 600; }
        .trk-step-desc { font-size: 0.8rem; color: var(--gein-muted); margin-top: 0.1rem; }
        .trk-item {
            display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem;
            padding: 0.55rem 0; border-bottom: 1px dashed var(--gein-border); font-size: 0.9rem;
        }
        .trk-item:last-child { border-bottom: none; }
        .trk-tot-row { display: flex; justify-content: space-between; font-size: 0.9rem; padding: 0.22rem 0; }
        .trk-tot-row.grand {
            font-size: 1.08rem; font-weight: 800; color: var(--loja-primary);
            padding-top: 0.55rem; margin-top: 0.35rem; border-top: 1px solid var(--gein-border);
        }
        .trk-btn-primary {
            background: var(--loja-primary) !important; border-color: var(--loja-primary) !important; color: #fff !important;
        }
        .trk-stars { display: flex; gap: 0.35rem; justify-content: center; margin: 0.65rem 0; }
        .trk-star-btn {
            background: none; border: none; font-size: 1.85rem; cursor: pointer; opacity: 0.35;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .trk-star-btn.lit, .trk-star-btn:hover { opacity: 1; transform: scale(1.18); }
        .trk-toast {
            position: fixed; bottom: 1.25rem; left: 50%; transform: translateX(-50%) translateY(20px);
            background: #0f172a; color: #fff; padding: 0.65rem 1.1rem; border-radius: 999px;
            font-size: 0.84rem; font-weight: 600; opacity: 0; pointer-events: none; z-index: 999;
            transition: opacity 0.22s ease, transform 0.22s ease; box-shadow: 0 12px 28px rgba(15,23,42,0.28);
        }
        .trk-toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
    </style>
</head>
<body>
    <header class="trk-header">
        <div class="trk-brand">
            <div class="trk-logo">
                <?php if ($lojaLogo !== '' && !str_contains($lojaLogo, 'defaultLoja')): ?>
                    <img src="<?= htmlspecialchars($lojaLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8'); ?>">
                <?php else: ?>
                    <?= htmlspecialchars($siglaLoja, ENT_QUOTES, 'UTF-8'); ?>
                <?php endif; ?>
            </div>
            <div>
                <strong style="font-size:1.05rem; display:block;"><?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8'); ?></strong>
                <small style="opacity:0.9; font-size:0.78rem;">Acompanhamento Interativo Ao Vivo</small>
            </div>
        </div>
        <div style="display:flex; gap:0.5rem; align-items:center;">
            <a href="/loja?uo=<?= (int)\App\Core\Session::get('cardapio_uo',0) ?>" class="gein-btn sm" style="background:rgba(255,255,255,0.2); border-color:rgba(255,255,255,0.45); color:#fff;">
                ← Cardápio
            </a>
        </div>
    </header>

    <main class="trk-main">
        <?php if (empty($pedido)): ?>
            <section class="trk-card" style="text-align:center; padding:2.5rem 1.5rem;">
                <div style="font-size:2.6rem; margin-bottom:0.5rem;">🔎</div>
                <h2 style="margin:0 0 0.4rem;">Pedido não encontrado</h2>
                <p class="gein-muted" style="margin:0 0 1.25rem;">Verifique o código do pedido ou volte ao cardápio para fazer um novo pedido.</p>
                <a href="/loja?uo=<?= (int)\App\Core\Session::get('cardapio_uo',0) ?>" class="gein-btn trk-btn-primary">Voltar ao Cardápio</a>
            </section>
        <?php else: ?>
            <section class="trk-card">
                <div class="trk-hero">
                    <div>
                        <small class="gein-muted" style="display:block; font-weight:700; text-transform:uppercase; letter-spacing:0.04em;">Pedido Confirmado</small>
                        <h1 style="margin:0.15rem 0 0; font-size:1.5rem;">#<?= htmlspecialchars($numPedido, ENT_QUOTES, 'UTF-8'); ?></h1>
                        <small class="gein-muted">
                            Realizado em <?= htmlspecialchars(date('d/m/Y \à\s H:i', strtotime((string) ($pedido['created_at'] ?? 'now'))), ENT_QUOTES, 'UTF-8'); ?>
                            • <?= $isDelivery ? '🛵 Delivery' : '🏪 Retirada no Balcão'; ?>
                        </small>
                    </div>
                    <span class="trk-live-pill" id="trk-live-pill">
                        <span class="trk-live-dot"></span> Atualizando ao vivo
                    </span>
                </div>

                <!-- Pista interativa com progresso animado -->
                <div class="trk-road-wrap">
                    <div class="trk-road-top">
                        <div style="display:flex; align-items:center; gap:0.65rem;">
                            <span id="trk-status-ico" style="font-size:1.65rem; line-height:1;">🧾</span>
                            <div>
                                <strong id="trk-status-title" style="display:block; font-size:1rem;">Pedido recebido pela loja!</strong>
                                <span id="trk-status-sub" class="gein-muted" style="font-size:0.82rem;">Aguarde, já vamos iniciar o preparo na cozinha.</span>
                            </div>
                        </div>
                        <span class="gein-badge info" id="trk-eta-badge">⏱ Est. 30–45 min</span>
                    </div>

                    <div class="trk-road-track">
                        <div class="trk-road-fill" id="trk-road-fill"></div>
                        <span class="trk-road-rider" id="trk-road-rider"><?= $isDelivery ? '🛵' : '🛍️'; ?></span>
                    </div>
                </div>

                <!-- Botões interativos de acompanhamento -->
                <div class="trk-actions-bar">
                    <button type="button" class="gein-btn sm secondary" id="trk-btn-notify">🔔 Ativar alertas no navegador</button>
                    <button type="button" class="gein-btn sm secondary" id="trk-btn-refresh">🔄 Atualizar agora</button>
                    <button type="button" class="gein-btn sm secondary" id="trk-btn-copy">🔗 Copiar link</button>
                    <a id="trk-btn-map" href="#" target="_blank" rel="noopener" class="gein-btn sm trk-btn-primary" style="display:none;">📍 Ver saída no mapa</a>
                </div>

                <div class="trk-timeline" id="trk-timeline"></div>
            </section>

            <!-- Avaliação interativa exibida quando entregue -->
            <section class="trk-card" id="trk-rating-card" style="display:none; text-align:center;">
                <h3 style="margin:0 0 0.25rem; font-size:1.02rem;">Como foi seu pedido?</h3>
                <p class="gein-muted" style="margin:0; font-size:0.83rem;">Toque nas estrelas para avaliar sua experiência!</p>
                <div class="trk-stars" id="trk-stars">
                    <button type="button" class="trk-star-btn" data-star="1">⭐</button>
                    <button type="button" class="trk-star-btn" data-star="2">⭐</button>
                    <button type="button" class="trk-star-btn" data-star="3">⭐</button>
                    <button type="button" class="trk-star-btn" data-star="4">⭐</button>
                    <button type="button" class="trk-star-btn" data-star="5">⭐</button>
                </div>
                <small id="trk-rating-thanks" class="gein-muted" style="display:none; font-weight:700; color:var(--loja-primary);"></small>
            </section>

            <section class="trk-card">
                <h3 style="margin:0 0 0.75rem; font-size:1rem;">Resumo do seu pedido</h3>
                <div>
                    <?php foreach (($pedido['itens'] ?? []) as $it): ?>
                        <div class="trk-item">
                            <div>
                                <strong><?= (int) ($it['quantidade'] ?? 1); ?>x <?= htmlspecialchars((string) ($it['descricao'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                                <?php if (!empty($it['observacao'])): ?>
                                    <div class="gein-muted" style="font-size:0.78rem; margin-top:0.15rem;"><?= htmlspecialchars((string) $it['observacao'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php endif; ?>
                            </div>
                            <strong>R$ <?= number_format((float) ($it['subtotal'] ?? 0), 2, ',', '.'); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="margin-top:0.85rem;">
                    <div class="trk-tot-row"><span>Subtotal</span><span>R$ <?= number_format((float) ($pedido['subtotal'] ?? 0), 2, ',', '.'); ?></span></div>
                    <div class="trk-tot-row"><span>Taxa de Entrega</span><span><?= (float) ($pedido['taxa_entrega'] ?? 0) > 0 ? 'R$ ' . number_format((float) $pedido['taxa_entrega'], 2, ',', '.') : 'Grátis'; ?></span></div>
                    <div class="trk-tot-row grand"><span>Total</span><span>R$ <?= number_format((float) ($pedido['total'] ?? 0), 2, ',', '.'); ?></span></div>
                </div>
            </section>

            <section class="trk-card" style="display:flex; flex-direction:column; gap:0.55rem; font-size:0.88rem;">
                <h3 style="margin:0 0 0.25rem; font-size:1rem;">Dados da Entrega &amp; Pagamento</h3>
                <div><strong>Cliente:</strong> <?= htmlspecialchars((string) ($pedido['cliente_nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                <?php if ($isDelivery && !empty($pedido['endereco_entrega'])): ?>
                    <div><strong>Endereço:</strong> <?= htmlspecialchars((string) $pedido['endereco_entrega'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php elseif (!$isDelivery && $lojaEnd !== ''): ?>
                    <div><strong>Retirar em:</strong> <?= htmlspecialchars($lojaEnd, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <div><strong>Forma de Pagamento:</strong> <?= htmlspecialchars(strtoupper(str_replace('_', ' ', (string) ($pedido['forma_pagamento'] ?? 'PIX'))), ENT_QUOTES, 'UTF-8'); ?></div>
                <?php if (!empty($pedido['observacao'])): ?>
                    <div><strong>Observações:</strong> <?= htmlspecialchars((string) $pedido['observacao'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
            </section>

            <div style="display:flex; gap:0.65rem; flex-wrap:wrap; justify-content:center;">
                <?php if ($lojaTel !== ''): ?>
                    <a href="https://wa.me/55<?= htmlspecialchars($lojaTel, ENT_QUOTES, 'UTF-8'); ?>?text=<?= urlencode('Olá! Gostaria de falar sobre meu pedido #' . $numPedido); ?>" target="_blank" rel="noopener" class="gein-btn trk-btn-primary">
                        💬 Falar com a Loja no WhatsApp
                    </a>
                <?php endif; ?>
                <a href="/loja?uo=<?= (int)\App\Core\Session::get('cardapio_uo',0) ?>" class="gein-btn secondary">🛍️ Fazer Novo Pedido</a>
            </div>
        <?php endif; ?>
    </main>

    <div class="trk-toast" id="trk-toast"></div>

    <?php if (!empty($pedido)): ?>
    <script>
    (() => {
        const CODIGO = <?= json_encode($numPedido); ?>;
        const LOJA_NOME = <?= json_encode($lojaNome); ?>;
        const IS_DELIVERY = <?= json_encode($isDelivery); ?>;
        const timelineEl = document.getElementById('trk-timeline');
        const icoEl = document.getElementById('trk-status-ico');
        const titleEl = document.getElementById('trk-status-title');
        const subEl = document.getElementById('trk-status-sub');
        const livePill = document.getElementById('trk-live-pill');
        const roadFill = document.getElementById('trk-road-fill');
        const roadRider = document.getElementById('trk-road-rider');
        const etaBadge = document.getElementById('trk-eta-badge');
        const mapBtn = document.getElementById('trk-btn-map');
        const ratingCard = document.getElementById('trk-rating-card');
        const toastEl = document.getElementById('trk-toast');
        let lastIdx = null;

        const toast = (msg) => {
            if (!toastEl) return;
            toastEl.textContent = msg;
            toastEl.classList.add('show');
            setTimeout(() => toastEl.classList.remove('show'), 2800);
        };

        // Salva no histórico local do cliente para aparecer na barra ativa da /loja
        const saveLocalOrder = (statusLabel, finished) => {
            try {
                const list = JSON.parse(localStorage.getItem('gein_loja_pedidos.<?= (int)\App\Core\Session::get("cardapio_uo",0) ?>') || '[]');
                const filtered = list.filter((x) => x.codigo !== CODIGO);
                filtered.unshift({ codigo: CODIGO, status: statusLabel, finished: Boolean(finished), updatedAt: Date.now() });
                localStorage.setItem('gein_loja_pedidos.<?= (int)\App\Core\Session::get("cardapio_uo",0) ?>', JSON.stringify(filtered.slice(0, 6)));
            } catch (_) {}
        };

        const playChime = () => {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                const ctx = new Ctx();
                const osc = ctx.createOscillator();
                const g = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(784, ctx.currentTime);
                osc.frequency.setValueAtTime(1046.5, ctx.currentTime + 0.14);
                g.gain.setValueAtTime(0.08, ctx.currentTime);
                g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                osc.connect(g); g.connect(ctx.destination);
                osc.start(); osc.stop(ctx.currentTime + 0.36);
            } catch (_) {}
        };

        const computeStepIndex = (st) => {
            if (st.status === 'cancelado') return -1;
            const kds = String(st.kds_status || 'pendente');
            const del = String(st.delivery_status || 'aguardando');
            if (IS_DELIVERY) {
                if (st.status === 'concluido' || del === 'entregue') return 4;
                if (del === 'em_rota' || del === 'saiu_entrega') return 3;
                if (kds === 'pronto' || kds === 'entregue' || del === 'pronto') return 2;
                if (kds === 'em_preparo' || del === 'em_preparo') return 1;
                return 0;
            }
            if (st.status === 'concluido' || kds === 'entregue') return 3;
            if (kds === 'pronto') return 2;
            if (kds === 'em_preparo') return 1;
            return 0;
        };

        const renderStatus = (st, fromPoll = false) => {
            const idx = computeStepIndex(st);
            const steps = IS_DELIVERY ? [
                { ico: '🧾', pct: 12, eta: 'Est. 35–45 min', title: 'Pedido Recebido', desc: 'A loja recebeu seu pedido e confirmou os itens.' },
                { ico: '👨‍🍳', pct: 38, eta: 'Est. 20–30 min', title: 'Em Preparo na Cozinha', desc: 'Seu pedido está sendo preparado com carinho.' },
                { ico: '📦', pct: 62, eta: 'Est. 10–15 min', title: 'Pronto para Envio', desc: 'Embalado e aguardando o entregador sair.' },
                { ico: '🛵', pct: 84, eta: 'Chegando em ~10 min', title: 'Saiu para Entrega', desc: st.motoboy_nome ? `Entregador ${st.motoboy_nome} está a caminho!` : 'O entregador já está a caminho do seu endereço.' },
                { ico: '🎉', pct: 100, eta: 'Entregue!', title: 'Pedido Entregue!', desc: 'Bom apetite! Obrigado por comprar conosco.' },
            ] : [
                { ico: '🧾', pct: 15, eta: 'Est. 20–30 min', title: 'Pedido Recebido', desc: 'A loja recebeu seu pedido.' },
                { ico: '👨‍🍳', pct: 50, eta: 'Est. 10–20 min', title: 'Em Preparo na Cozinha', desc: 'Seu pedido está sendo preparado.' },
                { ico: '🔔', pct: 85, eta: 'Pronto agora!', title: 'Pronto para Retirada!', desc: 'Pode vir retirar no balcão da loja.' },
                { ico: '🎉', pct: 100, eta: 'Retirado!', title: 'Pedido Retirado!', desc: 'Bom apetite! Obrigado pela preferência.' },
            ];

            if (idx === -1) {
                icoEl.textContent = '❌';
                titleEl.textContent = 'Pedido Cancelado';
                subEl.textContent = 'Este pedido foi cancelado. Entre em contato com a loja se tiver dúvidas.';
                livePill.style.display = 'none';
                timelineEl.innerHTML = '';
                saveLocalOrder('Cancelado', true);
                return;
            }

            const cur = steps[Math.min(idx, steps.length - 1)];
            const finished = idx >= steps.length - 1;
            icoEl.textContent = cur.ico;
            titleEl.textContent = cur.title;
            subEl.textContent = cur.desc;
            if (etaBadge) etaBadge.textContent = `⏱ ${cur.eta}`;
            if (roadFill) roadFill.style.width = `${cur.pct}%`;
            if (roadRider) {
                roadRider.style.left = `${cur.pct}%`;
                roadRider.textContent = cur.ico;
            }

            if (st.gps_inicio_lat && st.gps_inicio_lng && mapBtn) {
                mapBtn.href = `https://www.google.com/maps?q=${st.gps_inicio_lat},${st.gps_inicio_lng}`;
                mapBtn.style.display = 'inline-flex';
            }

            if (finished) {
                livePill.innerHTML = '✓ Pedido finalizado';
                if (ratingCard) ratingCard.style.display = 'block';
            }

            saveLocalOrder(cur.title, finished);

            if (fromPoll && lastIdx !== null && idx > lastIdx) {
                playChime();
                toast(`${cur.ico} Atualização: ${cur.title}`);
                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification(`${LOJA_NOME} — Pedido #${CODIGO}`, { body: `${cur.title}: ${cur.desc}` });
                }
            }
            lastIdx = idx;

            timelineEl.innerHTML = steps.map((s, i) => {
                const cls = i < idx ? 'done' : (i === idx ? 'active' : 'pending');
                return `
                    <div class="trk-step ${cls}">
                        <span class="trk-dot">${i < idx ? '✓' : (i + 1)}</span>
                        <div>
                            <div class="trk-step-title">${s.ico} ${s.title}</div>
                            <div class="trk-step-desc">${s.desc}</div>
                        </div>
                    </div>
                `;
            }).join('');
        };

        const initialState = {
            status: <?= json_encode((string) ($pedido['status'] ?? 'aberto')); ?>,
            kds_status: <?= json_encode((string) ($pedido['kds_status'] ?? 'pendente')); ?>,
            delivery_status: <?= json_encode((string) ($pedido['delivery_status'] ?? 'aguardando')); ?>,
            motoboy_nome: <?= json_encode((string) ($pedido['motoboy_nome'] ?? '')); ?>,
            gps_inicio_lat: <?= json_encode($pedido['gps_inicio_lat'] ?? null); ?>,
            gps_inicio_lng: <?= json_encode($pedido['gps_inicio_lng'] ?? null); ?>
        };
        renderStatus(initialState, false);

        const pollStatus = async (manual = false) => {
            try {
                const resp = await fetch(`/loja/pedido/${encodeURIComponent(CODIGO)}/status`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!resp.ok) return;
                const data = await resp.json();
                if (data.ok) {
                    renderStatus(data, true);
                    if (manual) toast('Status atualizado agora!');
                }
            } catch (_) {}
        };
        setInterval(() => pollStatus(false), 8000);

        document.getElementById('trk-btn-refresh')?.addEventListener('click', () => pollStatus(true));

        document.getElementById('trk-btn-copy')?.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(window.location.href);
                toast('Link de acompanhamento copiado!');
            } catch (_) {
                toast('Copie o link pela barra de endereços.');
            }
        });

        const notifyBtn = document.getElementById('trk-btn-notify');
        const syncNotifyBtn = () => {
            if (!notifyBtn || !('Notification' in window)) return;
            if (Notification.permission === 'granted') {
                notifyBtn.textContent = '🔔 Alertas ativados';
                notifyBtn.classList.add('trk-btn-primary');
                notifyBtn.classList.remove('secondary');
            }
        };
        syncNotifyBtn();
        notifyBtn?.addEventListener('click', async () => {
            if (!('Notification' in window)) {
                toast('Seu navegador não suporta notificações.');
                return;
            }
            const perm = await Notification.requestPermission();
            if (perm === 'granted') {
                syncNotifyBtn();
                playChime();
                toast('Alertas ativados! Avisaremos assim que o status mudar.');
            } else {
                toast('Permissão de notificações não concedida.');
            }
        });

        // Estrelas de avaliação
        const starBtns = Array.from(document.querySelectorAll('.trk-star-btn'));
        const ratingThanks = document.getElementById('trk-rating-thanks');
        const savedStar = Number(localStorage.getItem(`gein_rate_${CODIGO}`) || 0);
        const applyStars = (n) => {
            starBtns.forEach((b) => b.classList.toggle('lit', Number(b.dataset.star) <= n));
            if (n > 0 && ratingThanks) {
                ratingThanks.style.display = 'block';
                ratingThanks.textContent = `Obrigado pela avaliação de ${n} estrela${n > 1 ? 's' : ''}! 💚`;
            }
        };
        if (savedStar > 0) applyStars(savedStar);
        starBtns.forEach((b) => {
            b.addEventListener('click', () => {
                const n = Number(b.dataset.star);
                localStorage.setItem(`gein_rate_${CODIGO}`, String(n));
                applyStars(n);
                toast('Avaliação registrada! Muito obrigado!');
            });
        });
    })();
    </script>
    <?php endif; ?>
</body>
</html>
