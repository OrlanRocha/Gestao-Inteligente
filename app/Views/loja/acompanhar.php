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
        .trk-brand {
            display: flex;
            align-items: center;
            gap: 0.7rem;
        }
        .trk-logo {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(255,255,255,0.2);
            border: 2px solid rgba(255,255,255,0.55);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            overflow: hidden;
            flex-shrink: 0;
        }
        .trk-logo img { width: 100%; height: 100%; object-fit: cover; }
        .trk-main {
            max-width: 760px;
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
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
            flex-wrap: wrap;
        }
        .trk-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.72rem;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            background: rgba(34, 197, 94, 0.14);
            color: #15803d;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        html[data-theme="dark"] .trk-live-pill { color: #86efac; }
        .trk-live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            animation: trkPulse 1.5s infinite;
        }
        @keyframes trkPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(1.35); }
        }
        .trk-status-banner {
            margin-top: 1rem;
            padding: 0.95rem 1.1rem;
            border-radius: 14px;
            background: color-mix(in srgb, var(--loja-primary) 12%, var(--gein-surface));
            border: 1.5px solid color-mix(in srgb, var(--loja-primary) 35%, transparent);
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .trk-status-ico {
            font-size: 1.85rem;
            line-height: 1;
            flex-shrink: 0;
        }
        .trk-timeline {
            display: flex;
            flex-direction: column;
            gap: 0;
            margin-top: 1.15rem;
        }
        .trk-step {
            display: grid;
            grid-template-columns: 34px 1fr;
            gap: 0.8rem;
            position: relative;
            padding-bottom: 1.15rem;
        }
        .trk-step:last-child { padding-bottom: 0; }
        .trk-step::before {
            content: '';
            position: absolute;
            left: 16px;
            top: 30px;
            bottom: 0;
            width: 2px;
            background: var(--gein-border);
        }
        .trk-step:last-child::before { display: none; }
        .trk-step.done::before { background: var(--loja-primary); }
        .trk-dot {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.84rem;
            border: 2px solid var(--gein-border);
            background: var(--gein-surface);
            color: var(--gein-muted);
            z-index: 1;
            transition: all 0.25s ease;
        }
        .trk-step.done .trk-dot {
            background: var(--loja-primary);
            border-color: var(--loja-primary);
            color: #fff;
        }
        .trk-step.active .trk-dot {
            background: var(--loja-primary);
            border-color: var(--loja-primary);
            color: #fff;
            box-shadow: 0 0 0 5px color-mix(in srgb, var(--loja-primary) 24%, transparent);
        }
        .trk-step-title {
            font-weight: 700;
            font-size: 0.94rem;
            color: var(--gein-text-dark);
        }
        .trk-step.pending .trk-step-title { color: var(--gein-muted); font-weight: 600; }
        .trk-step-desc {
            font-size: 0.8rem;
            color: var(--gein-muted);
            margin-top: 0.1rem;
        }
        .trk-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.55rem 0;
            border-bottom: 1px dashed var(--gein-border);
            font-size: 0.9rem;
        }
        .trk-item:last-child { border-bottom: none; }
        .trk-tot-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            padding: 0.22rem 0;
        }
        .trk-tot-row.grand {
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--loja-primary);
            padding-top: 0.55rem;
            margin-top: 0.35rem;
            border-top: 1px solid var(--gein-border);
        }
        .trk-btn-primary {
            background: var(--loja-primary) !important;
            border-color: var(--loja-primary) !important;
            color: #fff !important;
        }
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
                <small style="opacity:0.9; font-size:0.78rem;">Acompanhamento do Pedido</small>
            </div>
        </div>
        <div style="display:flex; gap:0.5rem; align-items:center;">
            <a href="/loja" class="gein-btn sm" style="background:rgba(255,255,255,0.2); border-color:rgba(255,255,255,0.45); color:#fff;">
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
                <a href="/loja" class="gein-btn trk-btn-primary">Voltar ao Cardápio</a>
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
                        <span class="trk-live-dot"></span> Atualizando em tempo real
                    </span>
                </div>

                <div class="trk-status-banner" id="trk-status-banner">
                    <span class="trk-status-ico" id="trk-status-ico">🧾</span>
                    <div>
                        <strong id="trk-status-title" style="display:block; font-size:1.02rem;">Pedido recebido pela loja!</strong>
                        <span id="trk-status-sub" class="gein-muted" style="font-size:0.84rem;">Aguarde, já vamos iniciar o preparo na cozinha.</span>
                    </div>
                </div>

                <div class="trk-timeline" id="trk-timeline"></div>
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
                <a href="/loja" class="gein-btn secondary">🛍️ Fazer Novo Pedido</a>
            </div>
        <?php endif; ?>
    </main>

    <?php if (!empty($pedido)): ?>
    <script>
    (() => {
        const CODIGO = <?= json_encode($numPedido); ?>;
        const IS_DELIVERY = <?= json_encode($isDelivery); ?>;
        const timelineEl = document.getElementById('trk-timeline');
        const icoEl = document.getElementById('trk-status-ico');
        const titleEl = document.getElementById('trk-status-title');
        const subEl = document.getElementById('trk-status-sub');
        const livePill = document.getElementById('trk-live-pill');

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

        const renderStatus = (st) => {
            const idx = computeStepIndex(st);
            const steps = IS_DELIVERY ? [
                { ico: '🧾', title: 'Pedido Recebido', desc: 'A loja recebeu seu pedido e confirmou os itens.' },
                { ico: '👨‍🍳', title: 'Em Preparo na Cozinha', desc: 'Seu pedido está sendo preparado com carinho.' },
                { ico: '📦', title: 'Pronto para Envio', desc: 'Embalado e aguardando o entregador sair.' },
                { ico: '🛵', title: 'Saiu para Entrega', desc: st.motoboy_nome ? `Entregador ${st.motoboy_nome} está a caminho!` : 'O entregador já está a caminho do seu endereço.' },
                { ico: '🎉', title: 'Pedido Entregue!', desc: 'Bom apetite! Obrigado por comprar conosco.' },
            ] : [
                { ico: '🧾', title: 'Pedido Recebido', desc: 'A loja recebeu seu pedido.' },
                { ico: '👨‍🍳', title: 'Em Preparo na Cozinha', desc: 'Seu pedido está sendo preparado.' },
                { ico: '🔔', title: 'Pronto para Retirada!', desc: 'Pode vir retirar no balcão da loja.' },
                { ico: '🎉', title: 'Pedido Retirado!', desc: 'Bom apetite! Obrigado pela preferência.' },
            ];

            if (idx === -1) {
                icoEl.textContent = '❌';
                titleEl.textContent = 'Pedido Cancelado';
                subEl.textContent = 'Este pedido foi cancelado. Entre em contato com a loja se tiver dúvidas.';
                livePill.style.display = 'none';
                timelineEl.innerHTML = '';
                return;
            }

            const cur = steps[Math.min(idx, steps.length - 1)];
            icoEl.textContent = cur.ico;
            titleEl.textContent = cur.title;
            subEl.textContent = cur.desc;

            if (idx >= steps.length - 1) {
                livePill.innerHTML = '✓ Pedido finalizado';
            }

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
            motoboy_nome: <?= json_encode((string) ($pedido['motoboy_nome'] ?? '')); ?>
        };
        renderStatus(initialState);

        const pollStatus = async () => {
            try {
                const resp = await fetch(`/loja/pedido/${encodeURIComponent(CODIGO)}/status`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!resp.ok) return;
                const data = await resp.json();
                if (data.ok) renderStatus(data);
            } catch (_) {}
        };
        setInterval(pollStatus, 10000);
    })();
    </script>
    <?php endif; ?>
</body>
</html>
