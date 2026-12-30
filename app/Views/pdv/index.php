<?php
use App\Core\Icon;

$estorno = static function (array $venda) use ($csrfToken, $caixaAberto): void {
    if (!empty($venda['online'])) {
        if (in_array(\App\Core\Auth::role(),['admin','dono'],true)): ?>
            <form method="post" action="/pagamentos/reembolsar" data-confirm="Reembolsar a parcela online pelo Mercado Pago? A devolução integral cancela o pedido e repõe o estoque. Devolva outras parcelas separadamente.">
                <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                <input type="hidden" name="chave" value="<?= htmlspecialchars($venda['online']) ?>">
                <button class="gein-btn sm secondary">Reembolsar no Mercado Pago</button>
            </form>
        <?php else: ?><small>Solicite o reembolso ao responsável.</small><?php endif;
        return;
    }
    if (!$caixaAberto || (float) $venda['valor_pago'] <= 0 || $venda['status'] === 'cancelado') {
        return;
    }
    ?>
    <form method="post" action="/pos/<?= (int) $venda['id'] ?>/status" data-confirm="Já devolveu os valores ao cliente? Isso cancela o pedido, repõe o estoque e lança a devolução no caixa atual.">
        <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
        <input type="hidden" name="status" value="cancelado">
        <input type="hidden" name="confirmar_estorno" value="1">
        <button type="submit" class="gein-btn sm secondary">Cancelar e estornar R$ <?= number_format((float) $venda['valor_pago'], 2, ',', '.') ?></button>
    </form>
    <?php
};

$receberAgora = (int) ($_GET['receber'] ?? 0);
$categorias = [];
foreach (($produtos ?? []) as $p) {
    $cat = trim((string) ($p['categoria'] ?? 'Geral')) ?: 'Geral';
    $categorias[$cat] = true;
}
$categoriasLista = array_keys($categorias);
?>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn <?= $receberAgora ? '' : 'active' ?>" role="tab" data-tab-target="pos-tab-terminal">
        <?= Icon::svg('cash-register'); ?> Nova venda
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="pos-tab-abertos">
        <?= Icon::svg('clock'); ?> Em aberto
        <span class="gein-tab-count"><?= count($abertas ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn <?= $receberAgora ? 'active' : '' ?>" role="tab" data-tab-target="pos-tab-receber">
        <?= Icon::svg('cash') ?> Receber <span class="gein-tab-count"><?= count($pendentes) ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="pos-tab-historico">
        <?= Icon::svg('list'); ?> Histórico
        <span class="gein-tab-count"><?= count($historico ?? []); ?></span>
    </button>
</div>

<?php if (!empty($_GET['recibo']) && (int) $_GET['recibo'] > 0): ?>
    <div class="gein-card" style="margin-bottom:1rem; border-left: 4px solid #3DBFA7;">
        <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
            <div>
                <strong>Operação registrada com sucesso!</strong> Deseja imprimir o comprovante térmico 80mm agora?
            </div>
            <a href="/pos/<?= (int) $_GET['recibo']; ?>/recibo" target="_blank" class="gein-btn sm">
                <?= Icon::svg('printer'); ?> Imprimir Recibo 80mm
            </a>
        </div>
    </div>
<?php endif; ?>

<div class="gein-tab-panel <?= $receberAgora ? '' : 'active' ?>" id="pos-tab-terminal">
<div class="pos-shell" id="pos-shell">
    <!-- Barra superior do POS -->
    <div class="pos-topbar">
        <div class="pos-search-wrap">
            <span class="pos-search-ico"><?= Icon::svg('search'); ?></span>
            <input type="text" id="pos-search" placeholder="Nome ou código do produto" aria-label="Buscar produto por nome, código ou categoria" autocomplete="off">
            <span class="pos-kbd">F2</span>
        </div>

        <div class="pos-top-actions">
            <button type="button" <?= \App\Core\Auth::canEdit('caixa')?'':'disabled' ?> class="pos-pill-btn <?= !empty($caixaAberto) ? 'active' : ''; ?>" id="pos-btn-caixa" title="<?= !empty($caixaAberto) ? 'Fechar caixa atual' : 'Abrir caixa'; ?>">
                <?= Icon::svg('wallet'); ?>
                <span><?= !empty($caixaAberto) ? htmlspecialchars((string) ($caixaAberto['terminal_nome'] ?: 'Caixa Aberto'), ENT_QUOTES, 'UTF-8') : 'Abrir Caixa'; ?></span>
            </button>
            <button type="button" class="pos-pill-btn" id="pos-btn-comandas" title="Puxar mesas ou comandas abertas (F10)">
                <?= Icon::svg('utensils'); ?>
                <span>Comandas</span>
                <?php if (!empty($comandasAbertas)): ?>
                    <span class="pos-pill-badge"><?= count($comandasAbertas); ?></span>
                <?php endif; ?>
            </button>
            <button type="button" class="pos-pill-btn" id="pos-btn-mode" title="Alternar modalidade: Balcão / Mesa-Comanda / Delivery (F4)">
                <?= Icon::svg('truck'); ?> <span id="pos-mode-label">Balcão</span>
            </button>
            <button type="button" class="pos-pill-btn" id="pos-btn-hold" title="Pausar ou retomar venda atual (F8)">
                <?= Icon::svg('pause'); ?> <span id="pos-hold-label">Pausar</span>
            </button>
            <button type="button" class="pos-pill-btn" id="pos-btn-shortcuts" title="Ver atalhos de teclado">
                <?= Icon::svg('keyboard'); ?> <span>Atalhos</span>
            </button>
            <?php if (\App\Core\Auth::can('kds')): ?><a href="/kds" class="pos-pill-btn" title="Abrir monitor da cozinha (KDS)">
                <?= Icon::svg('bell'); ?> <span>Cozinha</span>
            </a><?php endif ?>
            <button type="button" class="pos-pill-btn" id="pos-btn-fullscreen" title="Modo tela cheia">
                <?= Icon::svg('fullscreen'); ?>
            </button>
        </div>
    </div>

    <!-- Workspace principal: Catálogo (esquerda) + Venda Atual (direita) -->
    <button type="button" class="op-cart-jump" aria-live="polite" hidden>Conferir venda</button>
    <div class="pos-workspace">
        <div class="pos-catalog">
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
                    Não há produtos disponíveis para vender.
                    <?php if (\App\Core\Auth::can('estoque')): ?><a href="/estoque">Confira o saldo e o preço de venda.</a><?php else: ?>Peça ao responsável para conferir o estoque.<?php endif ?>
                </div>
            <?php else: ?>
                <p class="op-empty" id="op-no-products" hidden role="status">Nenhum produto encontrado. <button type="button" id="op-clear-products">Limpar filtros</button></p>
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
                            data-id="<?= !empty($produto['cardapio']) ? -(int) $produto['id'] : (int) $produto['id'] ?>"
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

            <!-- 3 ações rápidas na base -->
            <div class="pos-quick-actions">
                <button type="button" class="pos-quick-btn highlight" id="pos-quick-sku">
                    <?= Icon::svg('barcode'); ?> Ler Código / SKU (F2)
                </button>
                <button type="button" class="pos-quick-btn" id="pos-quick-discount">
                    <?= Icon::svg('tags'); ?> Aplicar Desconto (F6)
                </button>
                <button type="button" class="pos-quick-btn" id="pos-quick-note">
                    <?= Icon::svg('note'); ?> Observação (F7)
                </button>
            </div>
        </div>

        <!-- Carrinho: Venda Atual -->
        <aside class="pos-cart" id="op-venda" tabindex="-1">
            <div class="pos-cart-header">
                <h3>Venda atual (<span id="pos-cart-count">0</span>)</h3>
                <button type="button" class="gein-icon-btn delete" id="pos-clear-cart" title="Limpar carrinho (Shift+L)" aria-label="Limpar carrinho">
                    <?= Icon::svg('trash'); ?>
                </button>
            </div>

            <!-- Banner quando estiver lançando acréscimo em uma Comanda/Mesa aberta -->
            <div id="pos-active-comanda-banner" class="pos-comanda-banner" style="display:none;">
                <div>
                    <strong id="pos-active-comanda-label">Comanda #...</strong><br>
                    <small>Lançando novos itens/acréscimos</small>
                </div>
                <button type="button" class="gein-btn sm secondary" id="pos-detach-comanda">Sair</button>
            </div>

            <div class="pos-cart-items" id="pos-cart-items">
                <div class="pos-cart-empty">Escolha um produto para começar a venda.</div>
            </div>

            <form method="post" action="/pos" id="pos-checkout-form" style="display:flex; flex-direction:column; gap:0.75rem;">
                <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
                <input type="hidden" name="tipo" id="pos-tipo" value="balcao">
                <input type="hidden" name="forma_pagamento" id="pos-pagamento" value="pix">
                <input type="hidden" name="pedido_existente_id" id="pos-pedido-existente-id" value="">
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

                    <!-- Campos de Mesa / Comanda -->
                    <div id="pos-mesa-box" style="display:none;">
                        <input type="text" name="mesa_comanda" id="pos-mesa-comanda" placeholder="Nº da Mesa ou Comanda (ex.: Mesa 05, Comanda 12)">
                    </div>

                    <!-- Campos de Delivery -->
                    <div id="pos-delivery-box" style="display:none; gap:0.45rem;">
                        <input type="text" name="endereco_entrega" id="pos-endereco" placeholder="Endereço completo para entrega">
                        <input type="number" name="taxa_entrega" id="pos-taxa" step="0.01" min="0" value="8.00" placeholder="Taxa de entrega (R$)">
                    </div>

                    <div id="pos-discount-box" style="display:none;">
                        <input type="number" name="desconto" id="pos-desconto" step="0.01" min="0" value="0.00" placeholder="Desconto em R$">
                    </div>

                    <div id="pos-note-box" style="display:none;">
                        <input type="text" name="observacao" id="pos-observacao" placeholder="Observação geral do pedido">
                    </div>

                    <div class="pos-switch-list">
                        <label class="pos-switch-row">
                            <span>Enviar para a cozinha</span>
                            <span class="gein-switch sm">
                                <input type="checkbox" name="enviar_kds" id="pos-enviar-kds" value="1" checked>
                                <span class="gein-switch-slider"></span>
                            </span>
                        </label>

                        <label id="pos-finalizar-wrap" class="pos-switch-row">
                            <span>Já recebi o valor total</span>
                            <span class="gein-switch sm">
                                <input type="checkbox" name="finalizar_imediato" id="pos-finalizar" value="1">
                                <span class="gein-switch-slider"></span>
                            </span>
                        </label>
                    </div>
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

                <strong class="op-payment-title">Forma de pagamento</strong>

                <div class="pos-pay-grid" id="pos-pay-grid">
                    <button type="button" class="pos-pay-btn" data-pay="dinheiro" title="Shift + 1">
                        <?= Icon::svg('cash'); ?>
                        <span>Dinheiro</span>
                    </button>
                    <button type="button" class="pos-pay-btn" data-pay="cartao_debito" title="Shift + 2">
                        <?= Icon::svg('card'); ?>
                        <span>Débito</span>
                    </button>
                    <button type="button" class="pos-pay-btn" data-pay="cartao_credito" title="Shift + 3">
                        <?= Icon::svg('card'); ?>
                        <span>Crédito</span>
                    </button>
                    <button type="button" class="pos-pay-btn active" data-pay="pix" title="Shift + 4">
                        <?= Icon::svg('pix'); ?>
                        <span>PIX</span>
                    </button>
                </div>
                <button type="submit" class="pos-checkout-btn" id="pos-submit-btn" <?= empty($caixaAberto)?'hidden':'' ?> disabled>
                    <span id="pos-submit-label">Finalizar Venda (F9)</span>
                    <span id="pos-btn-total">R$ 0,00</span>
                </button>
                <?php if (empty($caixaAberto)): ?>
                <?php if (\App\Core\Auth::canEdit('caixa')): ?>
                    <button class="gein-btn" id="op-open-caixa" type="button">Abrir caixa para continuar</button>
                    <?php else: ?><p>Solicite acesso ao caixa ao responsável pela unidade.</p><?php endif ?>
                <?php endif ?>
            </form>
        </aside>
    </div>
</div>
</div>

<?php require __DIR__ . '/receber.php'; ?>

<!-- Pedidos em Andamento (inclui Comandas/Mesas e Delivery) -->
<section class="gein-card gein-tab-panel" id="pos-tab-abertos">
    <h3>Pedidos e Comandas em Aberto (<?= count($abertas ?? []); ?>)</h3>
    <?php if (empty($abertas)): ?>
        <p class="gein-muted">Nenhuma venda ou comanda aberta no momento.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente / Mesa</th>
                        <th>Itens e Acréscimos</th>
                        <th>KDS</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Ações</th>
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
                            <strong><?= htmlspecialchars($venda['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php if (!empty($venda['mesa_comanda'])): ?>
                                <br><span class="gein-badge warning"><?= htmlspecialchars($venda['mesa_comanda'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($venda['endereco_entrega'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars($venda['endereco_entrega'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php foreach (($venda['itens'] ?? []) as $it): ?>
                                <div>
                                    <?= (int) $it['quantidade']; ?>x <?= htmlspecialchars($it['descricao'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (!empty($it['observacao']) || (float) ($it['acrescimo'] ?? 0) > 0): ?>
                                        <span class="kds-item-obs">
                                            <?= htmlspecialchars((string) ($it['observacao'] ?? 'Acréscimo'), ENT_QUOTES, 'UTF-8'); ?>
                                            <?php if ((float) ($it['acrescimo'] ?? 0) > 0): ?>
                                                (+R$ <?= number_format((float) $it['acrescimo'], 2, ',', '.'); ?>)
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td><span class="gein-badge info"><?= htmlspecialchars((string) ($venda['kds_status'] ?? 'nao_enviado'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><strong>R$ <?= number_format((float) $venda['total'], 2, ',', '.'); ?></strong></td>
                        <td><span class="gein-badge warning"><?= htmlspecialchars($venda['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <small><?= htmlspecialchars($venda['pagamento_status']) ?></small>
                            <?php if ((float) $venda['total'] > (float) $venda['valor_pago']): ?>
                                <a class="gein-btn sm" href="/pos?receber=<?= (int) $venda['id'] ?>">Receber</a>
                            <?php endif; ?></td>
                        <td>
                            <div class="gein-inline">
                                <form method="post" action="/pos/<?= (int) $venda['id']; ?>/status" class="gein-inline">
                                    <select name="status">
                                        <option value="em_andamento" <?= $venda['status'] === 'em_andamento' ? 'selected' : ''; ?>>Em andamento</option>
                                        <option value="concluido">Concluir pedido</option>
                                        <?php if ((float) $venda['valor_pago'] === 0.0): ?>
                                            <option value="cancelado">Cancelar e repor estoque</option>
                                        <?php endif; ?>
                                    </select>
                                    <button type="submit" class="gein-btn sm">Salvar</button>
                                </form>
                                <?php $estorno($venda); ?>
                                <a href="/pos/<?= (int) $venda['id']; ?>/recibo" target="_blank" class="gein-icon-btn edit" title="Imprimir recibo 80mm" aria-label="Imprimir recibo">
                                    <?= Icon::svg('printer'); ?>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="gein-card gein-tab-panel" id="pos-tab-historico">
    <h3>Histórico Recente de Vendas (<?= count($historico ?? []); ?>)</h3>
    <?php if (empty($historico)): ?>
        <p class="gein-muted">Nenhuma venda finalizada ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Canal</th>
                        <th>Pagamento</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Recibo</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historico as $h): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string) $h['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars((string) $h['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="gein-badge info"><?= htmlspecialchars((string) $h['tipo'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><?= htmlspecialchars($h['pagamento_status']) ?> · R$ <?= number_format((float) $h['valor_pago'], 2, ',', '.') ?></td>
                        <td><strong>R$ <?= number_format((float) $h['total'], 2, ',', '.'); ?></strong></td>
                        <td><span class="gein-badge <?= $h['status'] === 'concluido' ? 'success' : 'danger'; ?>"><?= htmlspecialchars((string) $h['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <?php if (\App\Core\Auth::can('fiscal') && $h['pagamento_status']==='pago' && $h['status']!=='cancelado'): ?>
                                <a class="gein-btn sm secondary" href="/fiscal?pedido=<?= (int)$h['id'] ?>">Nota ou cupom</a>
                            <?php endif ?>
                            <?php if ($h['status'] !== 'cancelado' && (float) $h['total'] > (float) $h['valor_pago']): ?>
                                <a class="gein-btn sm" href="/pos?receber=<?= (int) $h['id'] ?>">Receber</a>
                            <?php endif; ?>
                            <?php $estorno($h); ?>
                            <a href="/pos/<?= (int) $h['id']; ?>/recibo" target="_blank" class="gein-btn sm secondary" title="Imprimir recibo 80mm">
                                <?= Icon::svg('printer'); ?> 80mm
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const caixaAberto = <?= json_encode($caixaAberto ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const terminaisCaixa = <?= json_encode($terminaisCaixa ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const emailEmpresa = <?= json_encode($emailEmpresa ?? '', JSON_UNESCAPED_UNICODE); ?>;
    const escPos = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.getElementById('pos-btn-caixa')?.addEventListener('click', () => {
        if (!caixaAberto) {
            const termOpts = terminaisCaixa.map((t) =>
                `<option value="${Number(t.id)}">${escPos(t.codigo)} — ${escPos(t.nome)}</option>`
            ).join('');
            window.GeinSideModal.open({
                title: 'Abrir caixa para vender',
                subtitle: cart.size ? 'Abrir o caixa recarrega a página. Para guardar os itens, feche esta janela e use Pausar antes de abrir o caixa.' : 'Escolha o terminal e informe o dinheiro disponível para troco.',
                html: `
                    <form method="post" action="/caixa/abrir" class="gein-form-stack">
                        <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                    <input type="hidden" name="redirect" value="/pos">
                        <div>
                            <label for="pos-cx-term">Caixa Cadastrado *</label>
                            <select id="pos-cx-term" name="terminal_id" required>${termOpts || '<option value="">Nenhum terminal livre</option>'}</select>
                        </div>
                        <div>
                            <label for="pos-cx-val">Fundo de Troco (R$) *</label>
                            <input id="pos-cx-val" type="number" step="0.01" min="0" name="valor_abertura" placeholder="Sem troco? Informe 0" required>
                        </div>
                        <div>
                            <label for="pos-cx-obs">Observação</label>
                            <input id="pos-cx-obs" type="text" name="observacao" placeholder="Ex: Turno tarde">
                        </div>
                        <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                            <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                            <button type="submit" class="gein-btn">Abrir Caixa</button>
                        </div>
                    </form>
                `
            });
            return;
        }

        const r = caixaAberto.resumo || {};

        window.GeinSideModal.open({
            title: `Fechar ${caixaAberto.terminal_nome || 'Caixa #' + caixaAberto.id}`,
            subtitle: `Operador: ${caixaAberto.operador_nome || ''} • Aberto em ${caixaAberto.aberto_em || ''}`,
            html: `
                <div class="gein-hint" style="margin-bottom:0.85rem; font-size:0.84rem;">
                    <strong>Esperado em Gaveta:</strong> R$ ${Number(r.esperado_gaveta || 0).toFixed(2).replace('.', ',')}<br>
                    Dinheiro: R$ ${Number(r.vendas_dinheiro || 0).toFixed(2).replace('.', ',')} •
                    PIX: R$ ${Number(r.vendas_pix || 0).toFixed(2).replace('.', ',')} •
                    Cartão e vale: R$ ${(Number(r.vendas_debito || 0) + Number(r.vendas_credito || 0) + Number(r.vendas_vale || 0)).toFixed(2).replace('.', ',')}
                </div>
                <form method="post" action="/caixa/${Number(caixaAberto.id)}/fechar" class="gein-form-stack">
                    <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                    <input type="hidden" name="redirect" value="/pos">
                    <div>
                        <label for="pos-fc-val">Valor Conferido em Gaveta (R$) *</label>
                        <input id="pos-fc-val" type="number" step="0.01" min="0" name="valor_fechamento" placeholder="Conte apenas o dinheiro na gaveta" required>
                    </div>
                    <div>
                        <label for="pos-fc-obs">Observações</label>
                        <input id="pos-fc-obs" type="text" name="observacao" placeholder="Ex: Conferido e fechado no POS">
                    </div>
                    <label class="cfg-toggle-item" style="margin:0; padding:0.5rem 0.7rem;">
                        <div>
                            <strong style="display:block; font-size:0.82rem;">Enviar fechamento por E-mail</strong>
                            <small class="gein-muted" style="font-size:0.72rem;">Confira o e-mail de destino</small>
                        </div>
                        <span class="gein-switch sm"><input type="checkbox" name="enviar_email" value="1" checked><span class="gein-switch-slider"></span></span>
                    </label>
                    <div>
                        <label for="pos-fc-email">E-mail de destino</label>
                        <input id="pos-fc-email" type="email" name="email_destino" value="${escPos(emailEmpresa)}" placeholder="financeiro@sualoja.com.br">
                    </div>
                    <label class="cfg-toggle-item" style="margin:0; padding:0.5rem 0.7rem;">
                        <div>
                            <strong style="display:block; font-size:0.82rem;">Imprimir comprovante 80mm</strong>
                            <small class="gein-muted" style="font-size:0.72rem;">Abre janela de impressão térmica</small>
                        </div>
                        <span class="gein-switch sm"><input type="checkbox" name="imprimir_comprovante" value="1" checked><span class="gein-switch-slider"></span></span>
                    </label>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <a href="/caixa" class="gein-btn secondary">Conferir o caixa</a>
                        <button type="submit" class="gein-btn danger">Fechar Caixa</button>
                    </div>
                </form>
            `
        });
    });

    const comandasData = <?= json_encode($comandasAbertas ?? [], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const cart = new Map();
    let seqKey = 1;
    const formatBRL = (val) => 'R$ ' + Number(val || 0).toFixed(2).replace('.', ',');

    const searchInput = document.getElementById('pos-search');
    const productCards = Array.from(document.querySelectorAll('.pos-product-card'));
    const catButtons = Array.from(document.querySelectorAll('.pos-cat-btn'));
    const cartItemsEl = document.getElementById('pos-cart-items');
    const cartCountEl = document.getElementById('pos-cart-count');
    const hiddenItemsEl = document.getElementById('pos-hidden-items');
    const submitBtn = document.getElementById('pos-submit-btn');
    const submitLabel = document.getElementById('pos-submit-label');

    const tipoInput = document.getElementById('pos-tipo');
    const pedidoExistenteInput = document.getElementById('pos-pedido-existente-id');
    const modeBtn = document.getElementById('pos-btn-mode');
    const modeLabel = document.getElementById('pos-mode-label');
    const mesaBox = document.getElementById('pos-mesa-box');
    const mesaInput = document.getElementById('pos-mesa-comanda');
    const deliveryBox = document.getElementById('pos-delivery-box');
    const enderecoInput = document.getElementById('pos-endereco');
    const taxaInput = document.getElementById('pos-taxa');
    const taxaRow = document.getElementById('pos-taxa-row');
    const finalizarCheck = document.getElementById('pos-finalizar');
    const finalizarWrap = document.getElementById('pos-finalizar-wrap');
    const kdsCheck = document.getElementById('pos-enviar-kds');

    const activeComandaBanner = document.getElementById('pos-active-comanda-banner');
    const activeComandaLabel = document.getElementById('pos-active-comanda-label');

    const descontoInput = document.getElementById('pos-desconto');
    const discountBox = document.getElementById('pos-discount-box');
    const noteBox = document.getElementById('pos-note-box');
    const obsInput = document.getElementById('pos-observacao');
    const clienteSelect = document.getElementById('pos-cliente-id');
    const pagamentoInput = document.getElementById('pos-pagamento');
    const payButtons = Array.from(document.querySelectorAll('.pos-pay-btn'));

    const holdBtn = document.getElementById('pos-btn-hold');
    const holdLabel = document.getElementById('pos-hold-label');
    const HOLD_KEY = 'gein_pos_held_cart.<?= \App\Core\Auth::id() ?>.<?= \App\Core\Auth::unidade() ?>';

    const MODES = <?= json_encode(array_values(array_filter(['balcao','mesa','comanda','delivery'],fn($k)=>!in_array($k,['mesa','comanda']) || \App\Core\Auth::canEdit($k)))) ?>;
    const MODE_LABELS = { balcao: 'Balcão', mesa:'Mesa', comanda:'Comanda', delivery: 'Delivery' };
    let activeCategory = 'todos';

    function applyMode(mode) {
        tipoInput.value = mode;
        modeLabel.textContent = MODE_LABELS[mode] || 'Balcão';
        modeBtn.classList.toggle('active', mode !== 'balcao');

        const isDelivery = mode === 'delivery';
        const isComanda = mode === 'comanda' || mode === 'mesa';

        deliveryBox.style.display = isDelivery ? 'grid' : 'none';
        taxaRow.style.display = isDelivery ? 'flex' : 'none';
        enderecoInput.required = isDelivery;

        mesaBox.style.display = (isComanda && !pedidoExistenteInput.value) ? 'block' : 'none';
        mesaInput.placeholder=mode==='mesa'?'Número da mesa':'Número da comanda';
        mesaInput.required = isComanda && !pedidoExistenteInput.value;

        finalizarWrap.style.display = (mode === 'balcao' && !pedidoExistenteInput.value) ? 'inline-flex' : 'none';
        finalizarCheck.checked = false;

        if (isComanda || isDelivery) {
            kdsCheck.checked = true;
        }
        renderCart();
    }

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
        const vazio = document.getElementById('op-no-products');
        if (vazio) vazio.hidden = productCards.some(card => card.style.display !== 'none');
    }

    document.getElementById('op-clear-products')?.addEventListener('click', () => {
        searchInput.value = '';
        catButtons[0]?.click();
        searchInput.focus();
    });

    function openAddonModal(key) {
        const item = cart.get(key);
        if (!item) return;

        window.GeinModal.custom({
            title: `Acréscimo / Observação — ${item.name}`,
            html: `
                <div class="gein-form">
                    <div>
                        <label for="gm-obs-item">Descrição do acréscimo ou preparo</label>
                        <input type="text" id="gm-obs-item" value="${(item.observacao || '').replace(/"/g, '&quot;')}" placeholder="Ex.: + Bacon, + Queijo extra, sem cebola">
                    </div>
                    <div>
                        <label for="gm-acr-item">Valor adicional por unidade (R$)</label>
                        <input type="number" id="gm-acr-item" step="0.01" min="0" value="${Number(item.acrescimo || 0).toFixed(2)}">
                    </div>
                </div>
            `,
            footerHtml: `
                <button type="button" class="gein-btn secondary" id="gm-acr-cancel">Cancelar</button>
                <button type="button" class="gein-btn" id="gm-acr-save">Aplicar no item</button>
            `,
            onOpen(body, foot, close) {
                const obsField = body.querySelector('#gm-obs-item');
                const acrField = body.querySelector('#gm-acr-item');
                obsField?.focus();
                foot.querySelector('#gm-acr-cancel')?.addEventListener('click', close);
                foot.querySelector('#gm-acr-save')?.addEventListener('click', () => {
                    item.observacao = (obsField?.value || '').trim();
                    item.acrescimo = Math.max(0, parseFloat(acrField?.value || '0') || 0);
                    renderCart();
                    close();
                    window.GeinToast?.show('Acréscimo aplicado ao item!');
                });
            }
        });
    }

    function renderCart() {
        let totalQty = 0;
        let subtotal = 0;
        cartItemsEl.innerHTML = '';
        hiddenItemsEl.innerHTML = '';

        if (cart.size === 0) {
            cartItemsEl.innerHTML = '<div class="pos-cart-empty">Escolha um produto para começar a venda.</div>';
        } else {
            cart.forEach((item, key) => {
                totalQty += item.qty;
                const unitFull = item.price + (item.acrescimo || 0);
                const lineTotal = unitFull * item.qty;
                subtotal += lineTotal;

                const row = document.createElement('div');
                row.className = 'pos-cart-item';
                const addonTag = (item.observacao || item.acrescimo > 0)
                    ? `<div class="kds-item-obs">${item.observacao || 'Acréscimo'}${item.acrescimo > 0 ? ' (+' + formatBRL(item.acrescimo) + ')' : ''}</div>`
                    : '';

                row.innerHTML = `
                    <div class="pos-cart-item-icon">
                        <svg class="gein-ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </div>
                    <div>
                        <div class="pos-cart-item-name"></div>
                        <div class="pos-cart-item-sku"></div>
                        ${addonTag}
                        <div style="display:flex; align-items:center; gap:0.4rem; margin-top:0.25rem;">
                            <div class="pos-qty-ctrl">
                                <button type="button" class="pos-qty-btn" data-act="dec" aria-label="Diminuir quantidade">-</button>
                                <span style="font-size:0.8rem; font-weight:700; min-width:18px; text-align:center;">${item.qty}</span>
                                <button type="button" class="pos-qty-btn" data-act="inc" aria-label="Aumentar quantidade">+</button>
                            </div>
                            <button type="button" class="gein-icon-btn edit" style="width:24px; height:24px;" data-act="addon" title="Adicionar acréscimo ou observação">
                                <svg class="gein-ico" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </button>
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
                row.querySelector('[data-act="dec"]').addEventListener('click', () => updateQty(key, -1));
                row.querySelector('[data-act="inc"]').addEventListener('click', () => updateQty(key, 1));
                row.querySelector('[data-act="addon"]').addEventListener('click', () => openAddonModal(key));
                row.querySelector('[data-act="del"]').addEventListener('click', () => { cart.delete(key); renderCart(); });
                cartItemsEl.appendChild(row);

                [
                    ['produto_id[]', Math.abs(item.id)],
                    ['cardapio_id[]', item.id < 0 ? -item.id : 0],
                    ['quantidade[]', item.qty],
                    ['acrescimo[]', Number(item.acrescimo || 0).toFixed(2)],
                    ['item_observacao[]', item.observacao || ''],
                ].forEach(([name, value]) => {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = name;
                    inp.value = String(value);
                    hiddenItemsEl.appendChild(inp);
                });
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

        if (pedidoExistenteInput.value) {
            submitLabel.textContent = 'Lançar na '+MODE_LABELS[tipoInput.value]+' e enviar à cozinha (F9)';
        } else if (['mesa','comanda'].includes(tipoInput.value)) {
            submitLabel.textContent = 'Abrir '+MODE_LABELS[tipoInput.value]+' e enviar à cozinha (F9)';
        } else {
            submitLabel.textContent = finalizarCheck.checked ? 'Concluir venda paga (F9)' : 'Salvar para receber depois (F9)';
        }

        submitBtn.disabled = !caixaAberto || cart.size === 0;
        if (!caixaAberto) submitLabel.textContent = 'Abra o caixa para vender';
    }

    finalizarCheck.addEventListener('change', renderCart);

    function addProduct(card) {
        const id = Number(card.dataset.id);
        const stock = Number(card.dataset.stock);
        let usedQty = 0;
        let existingKey = null;
        cart.forEach((it, k) => {
            if (it.id === id) {
                usedQty += it.qty;
                if (!it.observacao && !it.acrescimo) existingKey = k;
            }
        });

        if (usedQty >= stock) {
            window.GeinModal?.alert('Estoque insuficiente', `Estoque máximo atingido para <strong>${card.dataset.name}</strong> (${stock} unidades disponíveis).`);
            return;
        }

        if (existingKey !== null) {
            cart.get(existingKey).qty += 1;
        } else {
            cart.set(seqKey++, {
                id,
                sku: card.dataset.sku,
                name: card.dataset.name,
                price: parseFloat(card.dataset.price),
                stock,
                qty: 1,
                acrescimo: 0,
                observacao: '',
            });
        }
        renderCart();
    }

    function updateQty(key, delta) {
        const item = cart.get(key);
        if (!item) return;
        const next = item.qty + delta;
        if (next <= 0) {
            cart.delete(key);
        } else if (next > item.stock) {
            window.GeinModal?.alert('Limite de estoque', `Limite disponível em estoque para este item: <strong>${item.stock}</strong>.`);
            return;
        } else {
            item.qty = next;
        }
        renderCart();
    }

    async function clearCartWithModal() {
        if (cart.size === 0) {
            window.GeinToast?.show('O carrinho já está vazio.');
            return;
        }
        const ok = await window.GeinModal.confirm(
            'Limpar venda atual?',
            'Todos os itens adicionados ao carrinho serão removidos. Deseja continuar?',
            'Limpar carrinho',
            true
        );
        if (ok) {
            cart.clear();
            renderCart();
            window.GeinToast?.show('Carrinho limpo!');
        }
    }

    function openComandasModal() {
        if (!comandasData || comandasData.length === 0) {
            window.GeinModal.alert(
                'Nenhuma comanda/mesa aberta',
                'Não há mesas ou comandas abertas no momento. Altere a modalidade para <strong>Mesa / Comanda (F4)</strong> para abrir uma nova.'
            );
            return;
        }

        const cardsHtml = comandasData.filter(c=>MODES.includes(c.tipo)).map((c) => `
            <div class="pos-comanda-card">
                <div>
                    <strong>${c.tipo==="mesa"?"Mesa":"Comanda"} · ${escPos(c.mesa_comanda || c.cliente_nome)}</strong>
                    <span class="gein-badge info">#${c.numero_pedido}</span>
                    <div class="gein-muted" style="font-size:0.82rem; margin-top:0.2rem;">
                        ${(c.itens || []).length} item(ns) &middot; Total acumulado: <strong>${formatBRL(c.total)}</strong>
                    </div>
                </div>
                <div class="gein-inline">
                    <button type="button" class="gein-btn sm" data-channel="${escPos(c.tipo)}" data-pick-comanda="${c.id}" data-pick-label="${escPos(c.mesa_comanda || c.numero_pedido)}">
                        + Lançar Acréscimos
                    </button>
                    <form method="post" action="/pos/${c.id}/status" style="margin:0;">
                        <input type="hidden" name="status" value="concluido">
                        <button type="submit" class="gein-btn sm secondary">Encerrar pedido</button>
                    </form>
                </div>
            </div>
        `).join('');

        window.GeinModal.custom({
            title: `Mesas e Comandas Abertas (${comandasData.length})`,
            html: cardsHtml,
            large: true,
            onOpen(body, foot, close) {
                body.querySelectorAll('[data-pick-comanda]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        pedidoExistenteInput.value = btn.dataset.pickComanda;
                        activeComandaLabel.textContent = `Comanda: ${btn.dataset.pickLabel}`;
                        activeComandaBanner.style.display = 'flex';
                        applyMode(btn.dataset.channel);
                        close();
                        window.GeinToast?.show(`Comanda "${btn.dataset.pickLabel}" puxada! Adicione os itens.`);
                    });
                });
            }
        });
    }

    function openShortcutsModal() {
        const posCommands = [
            { key: 'F2 / Ctrl+K', name: 'Buscar Produto / Ler SKU', desc: 'Foca a busca de produtos; pressione Enter para adicionar direto', run: () => searchInput?.focus() },
            { key: 'F4', name: 'Alternar Modalidade', desc: 'Alterna entre Balcão, Mesa / Comanda e Delivery', run: () => modeBtn?.click() },
            { key: 'F6', name: 'Aplicar Desconto', desc: 'Abre o campo de desconto em reais na venda atual', run: () => document.getElementById('pos-quick-discount')?.click() },
            { key: 'F7', name: 'Adicionar Observação', desc: 'Abre o campo de observação geral do pedido', run: () => document.getElementById('pos-quick-note')?.click() },
            { key: 'F8', name: 'Pausar / Retomar Venda', desc: 'Salva o carrinho atual para atender outro cliente e retoma depois', run: () => toggleHoldSale() },
            { key: 'F9', name: 'Finalizar / Enviar KDS', desc: 'Registra a venda, atualiza estoque e envia para o KDS se marcado', run: () => { if (!submitBtn.disabled) document.getElementById('pos-checkout-form')?.requestSubmit(); else window.GeinToast?.show('Adicione itens antes de finalizar.'); } },
            { key: 'F10', name: 'Puxar Comandas / Mesas', desc: 'Lista mesas e comandas abertas para lançar acréscimos ou fechar conta', run: () => openComandasModal() },
            { key: 'Shift + L', name: 'Limpar Carrinho', desc: 'Abre confirmação em modal para remover todos os itens da venda', run: () => clearCartWithModal() },
            { key: 'Shift + 1', name: 'Pagamento Dinheiro', desc: 'Seleciona Dinheiro como forma de pagamento', run: () => payButtons.find((b) => b.dataset.pay === 'dinheiro')?.click() },
            { key: 'Shift + 2', name: 'Pagamento Débito', desc: 'Seleciona Cartão de Débito como forma de pagamento', run: () => payButtons.find((b) => b.dataset.pay === 'cartao_debito')?.click() },
            { key: 'Shift + 3', name: 'Pagamento Crédito', desc: 'Seleciona Cartão de Crédito como forma de pagamento', run: () => payButtons.find((b) => b.dataset.pay === 'cartao_credito')?.click() },
            { key: 'Shift + 4', name: 'Pagamento PIX', desc: 'Seleciona PIX como forma de pagamento', run: () => payButtons.find((b) => b.dataset.pay === 'pix')?.click() },
        ];
        window.GeinAccessibility?.open(posCommands);
    }
    window.openPosShortcuts = openShortcutsModal;

    // Eventos dos botões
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

    modeBtn?.addEventListener('click', () => {
        const idx = MODES.indexOf(tipoInput.value);
        applyMode(MODES[(idx + 1) % MODES.length]);
    });

    document.getElementById('pos-btn-comandas')?.addEventListener('click', openComandasModal);
    document.getElementById('pos-btn-shortcuts')?.addEventListener('click', openShortcutsModal);
    document.getElementById('pos-detach-comanda')?.addEventListener('click', () => {
        pedidoExistenteInput.value = '';
        activeComandaBanner.style.display = 'none';
        applyMode('balcao');
    });

    clienteSelect?.addEventListener('change', () => {
        const opt = clienteSelect.options[clienteSelect.selectedIndex];
        if (opt?.dataset.endereco && !enderecoInput.value) {
            enderecoInput.value = opt.dataset.endereco;
        }
    });

    taxaInput?.addEventListener('input', renderCart);
    descontoInput?.addEventListener('input', renderCart);

    document.getElementById('pos-quick-sku')?.addEventListener('click', () => searchInput?.focus());
    document.getElementById('pos-quick-discount')?.addEventListener('click', () => {
        discountBox.style.display = discountBox.style.display === 'none' ? 'block' : 'none';
        if (discountBox.style.display === 'block') descontoInput?.focus();
    });
    document.getElementById('pos-quick-note')?.addEventListener('click', () => {
        noteBox.style.display = noteBox.style.display === 'none' ? 'block' : 'none';
        if (noteBox.style.display === 'block') obsInput?.focus();
    });

    payButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            payButtons.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            pagamentoInput.value = btn.dataset.pay;
        });
    });

    document.getElementById('pos-clear-cart')?.addEventListener('click', clearCartWithModal);

    // Pausar / Retomar venda
    const refreshHoldLabel = () => {
        const hasHeld = Boolean(localStorage.getItem(HOLD_KEY));
        holdLabel.textContent = hasHeld ? 'Retomar' : 'Pausar';
        holdBtn.classList.toggle('active', hasHeld);
    };
    refreshHoldLabel();

    function toggleHoldSale() {
        const saved = localStorage.getItem(HOLD_KEY);
        if (saved && cart.size === 0) {
            try {
                const items = JSON.parse(saved);
                items.forEach((it) => cart.set(seqKey++, it));
                localStorage.removeItem(HOLD_KEY);
                renderCart();
                refreshHoldLabel();
                window.GeinToast?.show('Venda pausada retomada!');
            } catch (_) {}
            return;
        }
        if (cart.size > 0) {
            localStorage.setItem(HOLD_KEY, JSON.stringify(Array.from(cart.values())));
            cart.clear();
            renderCart();
            refreshHoldLabel();
            window.GeinToast?.show('Venda pausada com sucesso!');
        } else {
            window.GeinToast?.show('Adicione itens antes de pausar a venda.');
        }
    }
    holdBtn?.addEventListener('click', toggleHoldSale);

    // Tela cheia
    document.getElementById('pos-btn-fullscreen')?.addEventListener('click', () => {
        const shell = document.getElementById('pos-shell');
        if (!document.fullscreenElement) {
            shell?.requestFullscreen?.();
        } else {
            document.exitFullscreen?.();
        }
    });

    // Atalhos de teclado globais do POS
    document.addEventListener('keydown', (event) => {
        const isTyping = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '');

        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            searchInput?.focus();
            return;
        }
        if (event.key === 'F2') { event.preventDefault(); searchInput?.focus(); return; }
        if (event.key === 'F4') { event.preventDefault(); modeBtn?.click(); return; }
        if (event.key === 'F6') { event.preventDefault(); document.getElementById('pos-quick-discount')?.click(); return; }
        if (event.key === 'F7') { event.preventDefault(); document.getElementById('pos-quick-note')?.click(); return; }
        if (event.key === 'F8') { event.preventDefault(); toggleHoldSale(); return; }
        if (event.key === 'F9') {
            event.preventDefault();
            if (!submitBtn.disabled) document.getElementById('pos-checkout-form')?.requestSubmit();
            return;
        }
        if (event.key === 'F10') { event.preventDefault(); openComandasModal(); return; }

        if (!isTyping && event.shiftKey) {
            const k = event.key.toLowerCase();
            if (k === 'l') { event.preventDefault(); clearCartWithModal(); return; }
            if (['1', '2', '3', '4'].includes(event.key)) {
                event.preventDefault();
                const payOrder = ['dinheiro', 'cartao_debito', 'cartao_credito', 'pix'];
                const target = payButtons.find((b) => b.dataset.pay === payOrder[Number(event.key) - 1]);
                target?.click();
            }
        }
    });

    if (new URLSearchParams(window.location.search).get('modo') === 'delivery') {
        applyMode('delivery');
    } else {
        applyMode('balcao');
    }
})();
</script>
