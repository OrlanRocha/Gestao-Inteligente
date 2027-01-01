<?php $mapas=\App\Core\Auth::can('mapas'); $gps=\App\Core\Auth::canEdit('rastreamento'); ?>
<?php
use App\Core\Icon;

$ativasLista = $ativas ?? [];
$dispLista = $disponiveis ?? [];
$concLista = $concluidas ?? [];
$dispAtual = (string) ($perfilMotoboy['status_disponibilidade'] ?? 'disponivel');
$origemLoja = (string) ($enderecoLoja ?? 'Av. Paulista, 1000 - São Paulo/SP');

$statusLabel = static fn(string $st): string => match ($st) {
    'aberto' => 'Aguardando retirada',
    'em_andamento' => 'Em preparo',
    'em_retirada' => 'Em retirada',
    'saiu_entrega' => 'Em rota / A caminho',
    'concluido' => 'Entregue',
    default => ucfirst($st),
};
?>

<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;">Portal do Motoboy — Entregas &amp; Rotas</h2>
        <p class="gein-muted" style="margin:0;">
            Base de saída: <strong><?= htmlspecialchars((string) ($nomeLoja ?? 'Loja'), ENT_QUOTES, 'UTF-8'); ?></strong> —
            <?= htmlspecialchars($origemLoja, ENT_QUOTES, 'UTF-8'); ?>
        </p>
    </div>
    <form method="post" action="/minhas-entregas/disponibilidade" class="gein-inline">
        <select name="status_disponibilidade" onchange="this.form.submit()" title="Sua disponibilidade">
            <option value="disponivel" <?= $dispAtual === 'disponivel' ? 'selected' : ''; ?>>🟢 Disponível</option>
            <option value="em_rota" <?= $dispAtual === 'em_rota' ? 'selected' : ''; ?>>🟡 Em rota</option>
            <option value="offline" <?= $dispAtual === 'offline' ? 'selected' : ''; ?>>🔴 Offline</option>
        </select>
    </form>
</section>

<section class="grid-5" style="margin-bottom:1.15rem;">
    <div class="card-s card-status cor-laranja">
        <h4 class="color-ft-1">Minhas Ativas</h4>
        <div class="status-row"><?= Icon::svg('truck'); ?><h1><?= count($ativasLista); ?></h1></div>
    </div>
    <div class="card-s card-status cor-amarelo">
        <h4 class="color-ft-1">Na Fila (Aceitar)</h4>
        <div class="status-row"><?= Icon::svg('clock'); ?><h1><?= count($dispLista); ?></h1></div>
    </div>
    <div class="card-s card-status cor-verde">
        <h4 class="color-ft-1">Entregues Hoje</h4>
        <div class="status-row"><?= Icon::svg('check-square'); ?><h1><?= count($concLista); ?></h1></div>
    </div>
    <div class="card-s card-status cor-azul">
        <h4 class="color-ft-1">Taxas Hoje</h4>
        <div class="status-row"><?= Icon::svg('wallet'); ?><h1>R$ <?= number_format((float) ($totalTaxasHoje ?? 0), 2, ',', '.'); ?></h1></div>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="ent-tab-minhas">
        <?= Icon::svg('truck'); ?> Minhas Entregas
        <span class="gein-tab-count"><?= count($ativasLista); ?></span>
    </button>
<?php if ($mapas): ?>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="ent-tab-rotas">
        <?= Icon::svg('pin'); ?> Sistema de Rotas
        <span class="gein-tab-count"><?= count($ativasLista); ?></span>
    </button>
<?php endif ?>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="ent-tab-fila">
        <?= Icon::svg('clock'); ?> Disponíveis na Fila
        <span class="gein-tab-count"><?= count($dispLista); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="ent-tab-concluidas">
        <?= Icon::svg('check-square'); ?> Concluídas Hoje
        <span class="gein-tab-count"><?= count($concLista); ?></span>
    </button>
</div>

<!-- Aba 1: Minhas Entregas Ativas -->
<section class="gein-tab-panel active" id="ent-tab-minhas">
    <?php if (empty($ativasLista)): ?>
        <div class="gein-card">
            <p class="gein-muted" style="margin:0;">Você não possui entregas ativas no momento. Veja a aba <strong>Disponíveis na Fila</strong> para aceitar novos pedidos.</p>
        </div>
    <?php else: ?>
        <div class="gein-role-grid">
            <?php foreach ($ativasLista as $p): ?>
                <?php
                    $st = (string) ($p['status'] ?? 'aberto');
                    $end = (string) ($p['endereco_entrega'] ?? '');
                    $telDigits = preg_replace('/\D+/', '', (string) ($p['cliente_telefone'] ?? ''));
                    if (strlen($telDigits) === 10 || strlen($telDigits) === 11) $telDigits = '55' . $telDigits;
                    $gmapsUrl = 'https://www.google.com/maps/dir/?api=1&origin=' . urlencode($origemLoja) . '&destination=' . urlencode($end) . '&travelmode=driving';
                    $wazeUrl = 'https://waze.com/ul?q=' . urlencode($end) . '&navigate=yes';
                ?>
                <article class="gein-card" style="margin:0; border-left:4px solid <?= $st === 'saiu_entrega' ? '#f59e0b' : '#3DBFA7'; ?>; display:flex; flex-direction:column; justify-content:space-between; gap:0.75rem;">
                    <div>
                        <div class="gein-inline" style="justify-content:space-between; margin-bottom:0.45rem;">
                            <strong><?= htmlspecialchars((string) $p['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span class="gein-badge <?= $st === 'saiu_entrega' ? 'warning' : 'info'; ?>"><?= htmlspecialchars($statusLabel($st), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div style="font-size:0.96rem; font-weight:700; margin-bottom:0.25rem;">
                            <?= htmlspecialchars((string) $p['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div style="font-size:0.86rem; margin-bottom:0.5rem; display:flex; align-items:flex-start; gap:0.35rem;">
                            <?= Icon::svg('pin'); ?>
                            <span><?= htmlspecialchars($end ?: 'Endereço não informado', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="gein-inline" style="justify-content:space-between; font-size:0.84rem; margin-bottom:0.5rem;">
                            <span>Pag: <strong><?= htmlspecialchars(strtoupper(str_replace('_', ' ', (string) $p['forma_pagamento'])), ENT_QUOTES, 'UTF-8'); ?></strong></span>
                            <strong style="font-size:1rem; color:#3DBFA7;">R$ <?= number_format((float) $p['total'], 2, ',', '.'); ?></strong>
                        </div>
                        <?php if (!empty($p['itens'])): ?>
                            <div style="font-size:0.8rem; padding:0.45rem 0.6rem; border-radius:8px; background:rgba(148,163,184,0.1); margin-bottom:0.45rem;">
                                <?php foreach ($p['itens'] as $it): ?>
                                    <div>• <?= (int) $it['quantidade']; ?>x <?= htmlspecialchars((string) $it['descricao'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($p['observacao'])): ?>
                            <div class="gein-hint" style="font-size:0.78rem; padding:0.4rem 0.6rem;">
                                <strong>Obs:</strong> <?= htmlspecialchars((string) $p['observacao'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:0.45rem;">
                        <div class="gein-inline" style="flex-wrap:wrap;">
                            <?php if ($end !== ''): ?>
<?php if ($mapas): ?>
                                <a href="<?= htmlspecialchars($gmapsUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="gein-btn sm secondary" style="flex:1; justify-content:center;"><?= Icon::svg('pin'); ?> Maps</a>
                                <a href="<?= htmlspecialchars($wazeUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="gein-btn sm secondary" style="flex:1; justify-content:center;">Waze</a>
<?php endif ?>
                            <?php endif; ?>
                            <?php if ($telDigits !== ''): ?>
                                <a href="https://wa.me/<?= htmlspecialchars($telDigits, ENT_QUOTES, 'UTF-8'); ?>?text=<?= urlencode('Olá ' . (string) $p['cliente_nome'] . ', sou o entregador do seu pedido ' . (string) $p['numero_pedido'] . '!'); ?>" target="_blank" rel="noopener" class="gein-btn sm success" style="flex:1; justify-content:center;"><?= Icon::svg('chat'); ?> WhatsApp</a>
                            <?php endif; ?>
                        </div>

                        <div class="gein-inline" style="flex-wrap:wrap;">
                            <?php if ((int) $p['motoboy_id'] !== $usuarioAtual): ?>
                                <span>Em atendimento por outro entregador</span>
                            <?php elseif ($st !== 'saiu_entrega'): ?>
                                <form method="post" action="/minhas-entregas/<?= (int) $p['id']; ?>/iniciar-rota" class="<?= $gps?'form-gps-action':'' ?>" style="flex:1;">
                                    <input type="hidden" name="lat" value="">
                                    <input type="hidden" name="lng" value="">
                                    <button type="submit" class="gein-btn sm" style="width:100%; justify-content:center;"><?= Icon::svg('truck'); ?> Iniciar rota <?= $gps?'(GPS)':'' ?></button>
                                </form>
                            <?php elseif ($mapas && !empty($p['inicio_rota_lat']) && !empty($p['inicio_rota_lng'])): ?>
                                <a href="https://www.google.com/maps?q=<?= urlencode((string) $p['inicio_rota_lat'] . ',' . (string) $p['inicio_rota_lng']); ?>" target="_blank" rel="noopener" class="gein-badge info" style="text-decoration:none;">
                                    📍 Saída GPS registrada
                                </a>
                            <?php endif; ?>
                            <?php if ($mapas && isset($p['atual_lat'],$p['atual_lng'])): ?>
                            <a class="gein-btn secondary" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= (float)$p['atual_lat'] ?>,<?= (float)$p['atual_lng'] ?>">Localização às <?= date('H:i:s',strtotime($p['posicao_em'])) ?></a>
                            <?php endif ?>
                            <?php if ($st === 'saiu_entrega' && (int) $p['motoboy_id'] === $usuarioAtual): ?>
                            <?php if ($gps): ?><button type="button" class="gein-btn secondary" data-rastrear="<?= (int)$p['id'] ?>">Compartilhar GPS nesta entrega</button>
                            <small aria-live="polite">Só com a tela aberta. Atualize a página para consultar posições recentes.</small><?php endif ?>
                            <form method="post" action="/minhas-entregas/<?= (int) $p['id']; ?>/concluir" class="<?= $gps?'form-gps-action':'' ?>" data-confirm-gps="Confirmar entrega e registrar sua localização GPS atual?" style="flex:1;">
                                <input type="hidden" name="lat" value="">
                                <input type="hidden" name="lng" value="">
                                <button type="submit" class="gein-btn sm success" style="width:100%; justify-content:center;"><?= Icon::svg('check-square'); ?> Entregue <?= $gps?'(GPS)':'' ?></button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($mapas): ?>
<!-- Aba 2: Sistema de Rotas (Roteiro Sequencial + Google Maps Multi-Paradas + Mapa SVG) -->
<section class="gein-card gein-tab-panel" id="ent-tab-rotas">
    <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
        <div>
            <h3 style="margin:0;">Sistema de Rotas do Dia</h3>
            <small class="gein-muted">Ordene suas paradas abaixo e abra a rota completa multi-paradas no Google Maps ou Waze.</small>
        </div>
        <div class="gein-inline" style="flex-wrap:wrap;">
            <a href="#" id="btn-abrir-rota-maps" target="_blank" rel="noopener" class="gein-btn sm"><?= Icon::svg('pin'); ?> Abrir Rota Completa (Google Maps)</a>
            <a href="#" id="btn-abrir-proxima-waze" target="_blank" rel="noopener" class="gein-btn sm secondary">Próxima Parada (Waze)</a>
        </div>
    </div>

    <?php if (empty($ativasLista)): ?>
        <p class="gein-muted">Nenhuma parada pendente para montar rota. Aceite pedidos na aba "Disponíveis na Fila".</p>
    <?php else: ?>
        <!-- Mapa Esquemático da Rota em SVG puro -->
        <div style="overflow-x:auto; padding:0.75rem 0; margin-bottom:1rem;">
            <svg id="rota-svg-map" viewBox="0 0 760 110" width="100%" height="110" style="min-width:520px; display:block;"></svg>
        </div>

        <div id="rota-stops-list" style="display:flex; flex-direction:column; gap:0.6rem;"></div>
    <?php endif; ?>
</section>
<?php endif ?>

<!-- Aba 3: Pedidos Disponíveis na Fila -->
<section class="gein-card gein-tab-panel" id="ent-tab-fila">
    <h3 style="margin-top:0;">Pedidos de Delivery Aguardando Entregador (<?= count($dispLista); ?>)</h3>
    <?php if (empty($dispLista)): ?>
        <p class="gein-muted">Todos os pedidos de delivery já possuem entregador atribuído.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Endereço de Entrega</th>
                        <th>Valor</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($dispLista as $d): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string) $d['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars((string) $d['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars((string) ($d['endereco_entrega'] ?: '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><strong>R$ <?= number_format((float) $d['total'], 2, ',', '.'); ?></strong></td>
                        <td>
                            <form method="post" action="/minhas-entregas/<?= (int) $d['id']; ?>/aceitar">
                                <button type="submit" class="gein-btn sm"><?= Icon::svg('truck'); ?> Aceitar Entrega</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Aba 4: Concluídas Hoje -->
<section class="gein-card gein-tab-panel" id="ent-tab-concluidas">
    <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
        <h3 style="margin:0;">Entregas Concluídas Hoje (<?= count($concLista); ?>)</h3>
        <span class="gein-badge success">Total entregue: R$ <?= number_format((float) ($totalEntregueHoje ?? 0), 2, ',', '.'); ?> • Taxas: R$ <?= number_format((float) ($totalTaxasHoje ?? 0), 2, ',', '.'); ?></span>
    </div>
    <?php if (empty($concLista)): ?>
        <p class="gein-muted">Nenhuma entrega concluída hoje ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Endereço</th>
                        <th>Pagamento</th>
                        <th>GPS (Início / Entrega)</th>
                        <th>Taxa</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($concLista as $c): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string) $c['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars((string) $c['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><small><?= htmlspecialchars((string) ($c['endereco_entrega'] ?: '-'), ENT_QUOTES, 'UTF-8'); ?></small></td>
                        <td><?= htmlspecialchars((string) $c['forma_pagamento'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <div class="gein-inline" style="gap:0.3rem; flex-wrap:wrap;">
                                <?php if ($mapas && !empty($c['inicio_rota_lat']) && !empty($c['inicio_rota_lng'])): ?>
                                    <a href="https://www.google.com/maps?q=<?= urlencode((string) $c['inicio_rota_lat'] . ',' . (string) $c['inicio_rota_lng']); ?>" target="_blank" rel="noopener" class="gein-badge info" style="text-decoration:none;">Início</a>
                                <?php endif; ?>
                                <?php if ($mapas && !empty($c['entrega_lat']) && !empty($c['entrega_lng'])): ?>
                                    <a href="https://www.google.com/maps?q=<?= urlencode((string) $c['entrega_lat'] . ',' . (string) $c['entrega_lng']); ?>" target="_blank" rel="noopener" class="gein-badge success" style="text-decoration:none;">Entrega</a>
                                <?php endif; ?>
                                <?php if (empty($c['inicio_rota_lat']) && empty($c['entrega_lat'])): ?>
                                    <small class="gein-muted">—</small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><strong>R$ <?= number_format((float) ($c['taxa_entrega'] ?? 0), 2, ',', '.'); ?></strong></td>
                        <td><strong>R$ <?= number_format((float) $c['total'], 2, ',', '.'); ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const origem = <?= json_encode($origemLoja, JSON_UNESCAPED_UNICODE); ?>;
    const stops = <?= json_encode(array_values(array_map(static fn(array $p): array => [
        'id' => (int) $p['id'],
        'numero' => (string) $p['numero_pedido'],
        'cliente' => (string) $p['cliente_nome'],
        'endereco' => (string) ($p['endereco_entrega'] ?? ''),
        'status' => (string) ($p['status'] ?? 'aberto'),
        'total' => number_format((float) ($p['total'] ?? 0), 2, ',', '.'),
    ], $ativasLista)), JSON_UNESCAPED_UNICODE); ?>;

    const listEl = document.getElementById('rota-stops-list');
    const svgEl = document.getElementById('rota-svg-map');
    const mapsBtn = document.getElementById('btn-abrir-rota-maps');
    const wazeBtn = document.getElementById('btn-abrir-proxima-waze');
    if (!listEl || !svgEl || stops.length === 0) return;

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const renderRoute = () => {
        // Atualiza links Google Maps multi-paradas e Waze
        const validEnds = stops.map((s) => s.endereco).filter(Boolean);
        if (mapsBtn && validEnds.length > 0) {
            const dest = validEnds[validEnds.length - 1];
            const way = validEnds.slice(0, -1);
            let url = `https://www.google.com/maps/dir/?api=1&origin=${encodeURIComponent(origem)}&destination=${encodeURIComponent(dest)}&travelmode=driving`;
            if (way.length > 0) {
                url += `&waypoints=${encodeURIComponent(way.join('|'))}`;
            }
            mapsBtn.href = url;
        }
        if (wazeBtn && validEnds.length > 0) {
            wazeBtn.href = `https://waze.com/ul?q=${encodeURIComponent(validEnds[0])}&navigate=yes`;
        }

        // Renderiza SVG da rota (Loja -> Paradas)
        const nodes = [{ label: 'LOJA', sub: 'Saída', color: '#3DBFA7' }, ...stops.map((s, i) => ({
            label: `#${i + 1}`,
            sub: s.numero,
            color: s.status === 'saiu_entrega' ? '#f59e0b' : '#3b82f6'
        }))];
        const step = 680 / Math.max(1, nodes.length - 1);
        let svg = `<line x1="40" y1="45" x2="720" y2="45" stroke="#3DBFA7" stroke-width="4" stroke-dasharray="8 6" opacity="0.55"/>`;
        nodes.forEach((n, i) => {
            const cx = nodes.length === 1 ? 380 : 40 + (i * step);
            svg += `
                <g>
                    <circle cx="${cx}" cy="45" r="20" fill="${n.color}" />
                    <text x="${cx}" y="49" text-anchor="middle" font-size="11" font-weight="700" fill="#ffffff">${esc(n.label)}</text>
                    <text x="${cx}" y="86" text-anchor="middle" font-size="11" font-weight="600" fill="currentColor">${esc(n.sub)}</text>
                </g>
            `;
        });
        svgEl.innerHTML = svg;

        // Renderiza lista ordenável de paradas
        listEl.innerHTML = stops.map((s, i) => `
            <div class="gein-notif-row ${s.status === 'saiu_entrega' ? 'is-unread' : ''}">
                <div style="display:flex; align-items:center; gap:0.85rem; flex:1; min-width:0;">
                    <span class="gein-badge info" style="font-size:0.82rem;">Parada ${i + 1}</span>
                    <div style="min-width:0;">
                        <strong>${esc(s.numero)} — ${esc(s.cliente)}</strong> (R$ ${esc(s.total)})<br>
                        <small class="gein-muted">${esc(s.endereco || 'Endereço não informado')}</small>
                    </div>
                </div>
                <div class="gein-inline" style="flex-shrink:0;">
                    <button type="button" class="gein-btn sm secondary" data-up="${i}" ${i === 0 ? 'disabled' : ''}>↑</button>
                    <button type="button" class="gein-btn sm secondary" data-down="${i}" ${i === stops.length - 1 ? 'disabled' : ''}>↓</button>
                    <a href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(s.endereco)}" target="_blank" rel="noopener" class="gein-btn sm">Maps</a>
                </div>
            </div>
        `).join('');

        listEl.querySelectorAll('[data-up]').forEach((b) => {
            b.addEventListener('click', () => {
                const idx = Number(b.dataset.up);
                if (idx > 0) {
                    [stops[idx - 1], stops[idx]] = [stops[idx], stops[idx - 1]];
                    renderRoute();
                }
            });
        });
        listEl.querySelectorAll('[data-down]').forEach((b) => {
            b.addEventListener('click', () => {
                const idx = Number(b.dataset.down);
                if (idx < stops.length - 1) {
                    [stops[idx + 1], stops[idx]] = [stops[idx], stops[idx + 1]];
                    renderRoute();
                }
            });
        });
    };

    renderRoute();

    // Captura localização GPS do celular ao iniciar rota e ao concluir entrega
    const getGeoCoords = () => new Promise((resolve) => {
        if (!navigator.geolocation) { resolve(null); return; }
        navigator.geolocation.getCurrentPosition(
            (pos) => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude }),
            () => resolve(null),
            { enableHighAccuracy: true, timeout: 6000, maximumAge: 15000 }
        );
    });

    document.querySelectorAll('.form-gps-action').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (form.dataset.confirmGps) {
                const ok = await window.GeinModal.confirm('Confirmar Entrega', form.dataset.confirmGps, 'Confirmar Entrega', false);
                if (!ok) return;
            }
            const btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.textContent = 'Obtendo GPS...'; }
            const coords = await getGeoCoords();
            if (coords) {
                const latIn = form.querySelector('input[name="lat"]');
                const lngIn = form.querySelector('input[name="lng"]');
                if (latIn) latIn.value = String(coords.lat);
                if (lngIn) lngIn.value = String(coords.lng);
            }
            form.submit();
        });
    });
})();
</script>

<?php if ($gps): ?><script>
document.querySelectorAll('[data-rastrear]').forEach(btn=>{
    const aviso=btn.nextElementSibling, inicial=btn.textContent;
    let timer,versao=0;
    async function enviar(dados){
        const body=new URLSearchParams({...dados,csrf:<?= json_encode($csrfToken) ?>,_uo:'<?= \App\Core\Auth::unidade() ?>'});
        const resp=await fetch('/minhas-entregas/'+btn.dataset.rastrear+'/posicao',{method:'POST',body,headers:{Accept:'application/json'},keepalive:true});
        if(!resp.ok || !(await resp.json()).ok) throw Error();
    }
    function parar(msg){
        versao++;
        clearInterval(timer);timer=null;
        btn.textContent=inicial;aviso.textContent=msg;
        enviar({parar:'1'}).catch(()=>aviso.textContent='GPS parado. A última posição expira na tela em até dois minutos.');
    }
    btn.onclick=()=>{
        if(timer)return parar('Compartilhamento encerrado.');
        if(!navigator.geolocation || !isSecureContext){aviso.textContent='Abra em HTTPS ou localhost e permita o GPS.';return}
        const atual=++versao;
        function publicar(){
            navigator.geolocation.getCurrentPosition(async ({coords})=>{
                if(atual!==versao)return;
                try{
                    await enviar({lat:coords.latitude,lng:coords.longitude});
                    if(atual===versao)aviso.textContent='GPS ativo · enviado às '+new Date().toLocaleTimeString();
                }catch{if(atual===versao)parar('Verifique sua conexão e a entrega.')}
            },()=>{if(atual===versao)parar('GPS indisponível. Confira a permissão.')},{timeout:12000});
        }
        btn.textContent='Parar GPS';aviso.textContent='Enviando sua posição à gestão a cada 30 segundos.';
        timer=setInterval(publicar,30000);publicar();
    };
    window.addEventListener('pagehide',()=>{if(timer)parar('Compartilhamento encerrado.')});
});
</script><?php endif ?>
