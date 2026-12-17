<?php use App\Core\Auth; use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;">Produtos &amp; Ficha Técnica</h2>
        <p class="gein-muted" style="margin:0;">
            Cadastre os produtos vendidos no Cardápio/POS e defina quais <strong>insumos do Estoque</strong> cada produto consome (ex: 100g carne, 1 fatia queijo 24g, 1 noz molho).
        </p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <form method="get" action="/produtos" class="gein-inline">
            <input type="search" name="q" value="<?= htmlspecialchars((string) ($search ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por nome, SKU ou categoria...">
            <button type="submit" class="gein-btn sm secondary"><?= Icon::svg('search'); ?> Filtrar</button>
        </form>
        <?php if (Auth::canEdit('estoque')): ?>
            <button type="button" class="gein-btn sm" id="btn-novo-produto-cardapio"><?= Icon::svg('plus'); ?> Novo Produto</button>
        <?php endif; ?>
        <a href="/estoque" class="gein-btn sm secondary"><?= Icon::svg('boxes'); ?> Estoque (Insumos)</a>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="prd-tab-lista">
        <?= Icon::svg('utensils'); ?> Produtos do Cardápio
        <span class="gein-tab-count"><?= count($produtos ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="prd-tab-fichas">
        <?= Icon::svg('list'); ?> Fichas Técnicas &amp; Consumo
    </button>
</div>

<!-- Aba 1: Lista de Produtos -->
<section class="gein-card gein-tab-panel active" id="prd-tab-lista">
    <h3 style="margin-top:0;">Produtos Cadastrados (<?= count($produtos ?? []); ?>)</h3>
    <?php if (empty($produtos)): ?>
        <p class="gein-muted">Nenhum produto cadastrado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Produto / SKU</th>
                        <th>Categoria</th>
                        <th>Ficha Técnica (Insumos)</th>
                        <th>Custo / Venda</th>
                        <th>Personalizar Loja</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($produtos as $p): ?>
                    <?php
                        $comps = $p['componentes'] ?? [];
                        $margem = (float) ($p['margem_pct'] ?? 0);
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars((string) $p['nome'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <code><?= htmlspecialchars((string) $p['sku'], ENT_QUOTES, 'UTF-8'); ?></code>
                            <?php if (!empty($p['descricao'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars((string) $p['descricao'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="gein-badge info"><?= htmlspecialchars((string) ($p['categoria'] ?? 'Lanches'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <?php if (!empty($comps)): ?>
                                <span class="gein-badge success"><?= count($comps); ?> ingrediente(s)</span>
                                <div style="margin-top:0.25rem; font-size:0.76rem;" class="gein-muted">
                                    <?= htmlspecialchars(implode(', ', array_slice(array_column($comps, 'nome_exibicao'), 0, 3)), ENT_QUOTES, 'UTF-8'); ?>
                                    <?= count($comps) > 3 ? '...' : ''; ?>
                                </div>
                            <?php elseif (!empty($p['estoque_nome'])): ?>
                                <span class="gein-badge info">Direto do estoque</span>
                                <div style="font-size:0.76rem;" class="gein-muted"><?= htmlspecialchars((string) $p['estoque_nome'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php else: ?>
                                <span class="gein-badge warning">Sem ficha técnica</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small class="gein-muted">Custo: R$ <?= number_format((float) ($p['custo_ficha'] ?? 0), 2, ',', '.'); ?></small><br>
                            <strong>R$ <?= number_format((float) $p['preco_venda'], 2, ',', '.'); ?></strong>
                            <span class="gein-badge <?= $margem >= 40 ? 'success' : ($margem >= 20 ? 'warning' : 'danger'); ?>" style="font-size:0.68rem;">
                                <?= number_format($margem, 0); ?>%
                            </span>
                        </td>
                        <td>
                            <span class="gein-badge <?= !empty($p['permite_personalizar']) ? 'success' : 'info'; ?>">
                                <?= !empty($p['permite_personalizar']) ? 'Sim (Adic./Rem.)' : 'Fixo'; ?>
                            </span>
                        </td>
                        <td>
                            <div class="gein-inline">
                                <?php if (Auth::canEdit('estoque')): ?>
                                    <button
                                        type="button"
                                        class="gein-btn sm secondary btn-ficha-tecnica"
                                        title="Gerenciar Ficha Técnica (Ingredientes do Estoque)"
                                        data-produto="<?= htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <?= Icon::svg('utensils'); ?> Ficha
                                    </button>
                                    <button
                                        type="button"
                                        class="gein-icon-btn edit btn-edit-prd"
                                        title="Editar produto"
                                        data-produto="<?= htmlspecialchars(json_encode([
                                            'id' => (int) $p['id'],
                                            'sku' => (string) $p['sku'],
                                            'nome' => (string) $p['nome'],
                                            'descricao' => (string) ($p['descricao'] ?? ''),
                                            'categoria' => (string) ($p['categoria'] ?? 'Lanches'),
                                            'preco_venda' => (string) $p['preco_venda'],
                                            'imagem' => (string) ($p['imagem'] ?? ''),
                                            'permite_personalizar' => (int) ($p['permite_personalizar'] ?? 1),
                                            'estoque_id' => (int) ($p['estoque_id'] ?? 0),
                                            'ativo' => (int) ($p['ativo'] ?? 1),
                                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <?= Icon::svg('pencil'); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if (Auth::canDelete('estoque')): ?>
                                    <form method="post" action="/produtos/<?= (int) $p['id']; ?>" data-confirm="Remover este produto do cardápio?" data-confirm-title="Excluir produto?" data-confirm-btn="Excluir">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="gein-icon-btn delete" title="Excluir produto"><?= Icon::svg('trash'); ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Aba 2: Resumo de Fichas Técnicas -->
<section class="gein-card gein-tab-panel" id="prd-tab-fichas">
    <h3 style="margin-top:0;">Consumo de Insumos por Produto</h3>
    <div class="gein-role-grid">
        <?php foreach (($produtos ?? []) as $p): ?>
            <article class="gein-role-card">
                <div class="gein-role-head">
                    <strong><?= htmlspecialchars((string) $p['nome'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span class="gein-badge info">R$ <?= number_format((float) $p['preco_venda'], 2, ',', '.'); ?></span>
                </div>
                <?php if (empty($p['componentes'])): ?>
                    <p class="gein-muted" style="margin:0; font-size:0.82rem;">
                        <?= !empty($p['estoque_nome']) ? 'Baixa direta do estoque: ' . htmlspecialchars((string) $p['estoque_nome'], ENT_QUOTES, 'UTF-8') : 'Sem ficha técnica cadastrada.'; ?>
                    </p>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:0.35rem; font-size:0.82rem;">
                        <?php foreach ($p['componentes'] as $c): ?>
                            <div class="gein-inline" style="justify-content:space-between;">
                                <span>• <strong><?= rtrim(rtrim((string) $c['quantidade_consumo'], '0'), '.'); ?> <?= htmlspecialchars((string) $c['unidade'], ENT_QUOTES, 'UTF-8'); ?></strong> — <?= htmlspecialchars((string) $c['nome_exibicao'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if ((float) ($c['preco_adicional'] ?? 0) > 0): ?>
                                    <span class="gein-badge success">+R$ <?= number_format((float) $c['preco_adicional'], 2, ',', '.'); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<script>
(() => {
    const insumos = <?= json_encode(array_map(static fn(array $i): array => [
        'id' => (int) $i['id'],
        'sku' => (string) $i['sku'],
        'descricao' => (string) $i['descricao'],
        'qtd' => (float) $i['disponivel'], 'unidade' => $i['unidade'],
    ], $insumos ?? []), JSON_UNESCAPED_UNICODE); ?>;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const insumoOpts = (selected = 0, includeEmpty = false) => {
        let html = includeEmpty ? '<option value="">Nenhum (usar Ficha Técnica)</option>' : '';
        html += insumos.map((i) => `<option value="${i.id}" ${i.id === selected ? 'selected' : ''}>[${esc(i.sku)}] ${esc(i.descricao)} (Saldo: ${i.qtd} ${esc(i.unidade)})</option>`).join('');
        return html;
    };

    // + Novo Produto
    document.getElementById('btn-novo-produto-cardapio')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Novo Produto do Cardápio',
            subtitle: 'Depois de cadastrar, clique em "Ficha" para vincular os insumos do estoque',
            html: `
                <form method="post" action="/produtos" enctype="multipart/form-data" class="gein-form-stack">
                    <div class="gein-form-grid">
                        <div>
                            <label>SKU *</label>
                            <input type="text" name="sku" required placeholder="Ex: PRD-XSALADA">
                        </div>
                        <div>
                            <label>Categoria *</label>
                            <input type="text" name="categoria" value="Lanches" required>
                        </div>
                    </div>
                    <div>
                        <label>Nome do Produto *</label>
                        <input type="text" name="nome" required placeholder="Ex: X-Salada Artesanal">
                    </div>
                    <div>
                        <label>Descrição para o Cardápio</label>
                        <textarea name="descricao" rows="2" placeholder="Ex: Pão brioche, carne 100g, queijo cheddar 24g, alface e molho"></textarea>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>Imagem (Upload)</label>
                            <input type="file" name="imagem_file" accept=".png,.jpg,.jpeg,.webp,.gif">
                        </div>
                        <div>
                            <label>Ou URL da Imagem</label>
                            <input type="url" name="imagem" placeholder="https://...">
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>Preço de Venda (R$) *</label>
                            <input type="number" step="0.01" min="0" name="preco_venda" value="25.00" required>
                        </div>
                        <div>
                            <label>Baixa Direta no Estoque (opcional)</label>
                            <select name="estoque_id">${insumoOpts(0, true)}</select>
                        </div>
                    </div>
                    <label class="cfg-toggle-item" style="margin:0;">
                        <div>
                            <strong style="font-size:0.84rem;">Permitir personalizar na Loja</strong>
                            <small class="gein-muted" style="display:block; font-size:0.74rem;">Cliente pode adicionar/remover ingredientes no carrinho</small>
                        </div>
                        <span class="gein-switch sm"><input type="checkbox" name="permite_personalizar" value="1" checked><span class="gein-switch-slider"></span></span>
                    </label>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Cadastrar Produto</button>
                    </div>
                </form>
            `
        });
    });

    // Editar Produto
    document.querySelectorAll('.btn-edit-prd').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = JSON.parse(btn.dataset.produto || '{}');
            window.GeinSideModal.open({
                title: 'Editar Produto',
                subtitle: `${p.sku} — ${p.nome}`,
                html: `
                    <form method="post" action="/produtos/${p.id}" enctype="multipart/form-data" class="gein-form-stack">
                        <input type="hidden" name="_method" value="PUT">
                        <div class="gein-form-grid">
                            <div>
                                <label>SKU *</label>
                                <input type="text" name="sku" value="${esc(p.sku)}" required>
                            </div>
                            <div>
                                <label>Categoria *</label>
                                <input type="text" name="categoria" value="${esc(p.categoria)}" required>
                            </div>
                        </div>
                        <div>
                            <label>Nome do Produto *</label>
                            <input type="text" name="nome" value="${esc(p.nome)}" required>
                        </div>
                        <div>
                            <label>Descrição</label>
                            <textarea name="descricao" rows="2">${esc(p.descricao)}</textarea>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>Trocar Imagem (Upload)</label>
                                <input type="file" name="imagem_file" accept=".png,.jpg,.jpeg,.webp,.gif">
                            </div>
                            <div>
                                <label>Ou URL da Imagem</label>
                                <input type="url" name="imagem" value="${esc(p.imagem)}" placeholder="https://...">
                            </div>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>Preço de Venda (R$) *</label>
                                <input type="number" step="0.01" min="0" name="preco_venda" value="${esc(p.preco_venda)}" required>
                            </div>
                            <div>
                                <label>Baixa Direta no Estoque</label>
                                <select name="estoque_id">${insumoOpts(Number(p.estoque_id || 0), true)}</select>
                            </div>
                        </div>
                        <label class="cfg-toggle-item" style="margin:0;">
                            <div><strong style="font-size:0.84rem;">Permitir personalizar na Loja</strong></div>
                            <span class="gein-switch sm"><input type="checkbox" name="permite_personalizar" value="1" ${p.permite_personalizar ? 'checked' : ''}><span class="gein-switch-slider"></span></span>
                        </label>
                        <div>
                            <label>Status</label>
                            <select name="ativo">
                                <option value="1" ${p.ativo ? 'selected' : ''}>Ativo no Cardápio</option>
                                <option value="0" ${!p.ativo ? 'selected' : ''}>Inativo</option>
                            </select>
                        </div>
                        <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                            <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                            <button type="submit" class="gein-btn">Salvar alterações</button>
                        </div>
                    </form>
                `
            });
        });
    });

    // Ficha Técnica (Componentes do Estoque) no Side Modal
    document.querySelectorAll('.btn-ficha-tecnica').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = JSON.parse(btn.dataset.produto || '{}');
            const comps = Array.isArray(p.componentes) ? p.componentes : [];
            const listaHtml = comps.length === 0
                ? '<p class="gein-muted" style="font-size:0.85rem;">Nenhum ingrediente vinculado ainda. Adicione abaixo os insumos do estoque que compõem este produto.</p>'
                : comps.map((c) => `
                    <div class="gein-notif-row" style="padding:0.55rem 0.7rem; margin-bottom:0.45rem;">
                        <div style="font-size:0.82rem;">
                            <strong>${esc(c.nome_exibicao)}</strong><br>
                            <small class="gein-muted">
                                Consome: ${Number(c.quantidade_consumo)} ${esc(c.unidade)} •
                                ${Number(c.removivel) ? 'Removível' : 'Fixo'} •
                                ${Number(c.adicionavel) ? `Adicional (+R$ ${Number(c.preco_adicional || 0).toFixed(2).replace('.', ',')})` : 'Sem extra'}
                            </small>
                        </div>
                        <form method="post" action="/produtos/componentes/${Number(c.id)}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="gein-icon-btn delete" title="Remover ingrediente">✕</button>
                        </form>
                    </div>
                `).join('');

            window.GeinSideModal.open({
                title: `Ficha Técnica — ${p.nome}`,
                subtitle: `Custo estimado: R$ ${Number(p.custo_ficha || 0).toFixed(2).replace('.', ',')} • Venda: R$ ${Number(p.preco_venda || 0).toFixed(2).replace('.', ',')}`,
                html: `
                    <div style="margin-bottom:1rem;">
                        <strong style="display:block; font-size:0.84rem; margin-bottom:0.45rem;">Ingredientes Atuais (${comps.length})</strong>
                        ${listaHtml}
                    </div>
                    <hr style="border:none; border-top:1px solid var(--gein-border); margin:0.85rem 0;">
                    <strong style="display:block; font-size:0.86rem; margin-bottom:0.55rem;">Adicionar Insumo do Estoque</strong>
                    <form method="post" action="/produtos/${Number(p.id)}/componentes" class="gein-form-stack">
                        <div>
                            <label>Insumo no Estoque *</label>
                            <select name="insumo_id" required>${insumoOpts(0, false)}</select>
                        </div>
                        <div>
                            <label>Nome exibido ao cliente (ex: Queijo Cheddar 24g)</label>
                            <input type="text" name="nome_exibicao" placeholder="Deixe vazio para usar o nome do estoque">
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>Qtd. Consumida *</label>
                                <input type="number" step="0.001" min="0.001" name="quantidade_consumo" value="1" required>
                            </div>
                            <div>
                                <label>Unidade *</label>
                                <select name="unidade"><option value="">Mesma do estoque</option><option>un</option><option>kg</option><option>g</option><option>l</option><option>ml</option></select>
                            </div>
                        </div>
                        <div>
                            <label>Preço se cliente pedir Extra / Adicional (R$)</label>
                            <input type="number" step="0.01" min="0" name="preco_adicional" value="0.00">
                        </div>
                        <label class="cfg-toggle-item" style="margin:0; padding:0.45rem 0.65rem;">
                            <span style="font-size:0.82rem; font-weight:600;">Cliente pode REMOVER (ex: Sem molho)</span>
                            <span class="gein-switch sm"><input type="checkbox" name="removivel" value="1" checked><span class="gein-switch-slider"></span></span>
                        </label>
                        <label class="cfg-toggle-item" style="margin:0; padding:0.45rem 0.65rem;">
                            <span style="font-size:0.82rem; font-weight:600;">Cliente pode ADICIONAR extra na loja</span>
                            <span class="gein-switch sm"><input type="checkbox" name="adicionavel" value="1" checked><span class="gein-switch-slider"></span></span>
                        </label>
                        <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                            <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Fechar</button>
                            <button type="submit" class="gein-btn">+ Adicionar à Ficha</button>
                        </div>
                    </form>
                `
            });
        });
    });
})();
</script>
