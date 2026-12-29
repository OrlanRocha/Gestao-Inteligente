<?php use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>

        <p class="gein-muted" style="margin:0;">Cadastre o que você vende ou usa no preparo. Para registrar uma entrada, perda ou contagem, abra os lotes do item.</p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <form method="get" action="/estoque" class="gein-inline">
            <input type="text" name="q" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Nome ou código" aria-label="Buscar item no estoque">
            <button type="submit" class="gein-btn secondary sm">Buscar</button>
            <?php if (!empty($search)): ?>
                <a class="gein-btn sm secondary" href="/estoque">Limpar</a>
            <?php endif; ?>
        </form>
        <?php if (\App\Core\Auth::canEdit('estoque')): ?>
            <button type="button" class="gein-btn sm" id="btn-novo-produto"><?= Icon::svg('plus'); ?> Novo item</button>
        <?php endif; ?>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="est-tab-produtos">
        <?= Icon::svg('boxes'); ?> Itens em estoque
        <span class="gein-tab-count"><?= count($itens ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="est-tab-lotes">Lotes e inventário</button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="est-tab-compras">Compras</button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="est-tab-movs">
        <?= Icon::svg('list'); ?> Movimentações
        <span class="gein-tab-count"><?= count($movimentacoes ?? []); ?></span>
    </button>
</div>

<?php require __DIR__ . '/operacao.php'; ?>
<section class="gein-card gein-tab-panel active" id="est-tab-produtos">
    <div class="op-row"><h3>Itens em estoque (<?= count($itens ?? []); ?>)</h3>
        <label><input type="checkbox" id="op-low"> Só itens para repor</label>
    </div>
    <p id="op-low-empty" hidden role="status">Nenhum dos itens encontrados precisa de reposição.</p>
    <?php if (empty($itens)): ?>
        <p class="gein-muted">Nenhum item encontrado. Limpe a busca ou cadastre o primeiro item.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Produto / Categoria</th>
                        <th>Disponível</th>
                        <th>Custo</th>
                        <th>Venda</th>
                        <th>Movimentar</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($itens as $item): ?>
                    <?php $baixo = (float) $item['disponivel'] <= (float) $item['estoque_minimo']; ?>
                    <tr data-baixo="<?= $baixo?'1':'0' ?>">
                        <td><code><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td>
                            <strong><?= htmlspecialchars($item['descricao'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <small class="gein-muted"><?= htmlspecialchars($item['categoria'] ?? 'Geral', ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td>
                            <span class="gein-badge <?= $baixo ? 'danger' : 'success'; ?>">
                                <?= $baixo ? 'Repor · ' : '' ?><?= (float) $item['disponivel'] ?> <?= $esc($item['unidade']) ?>
                            </span>
                            <small class="gein-muted">Físico <?= (float) $item['quantidade'] ?> (mín. <?= (float) $item['estoque_minimo']; ?>)</small>
                        </td>
                        <td>R$ <?= number_format((float) $item['custo_medio'], 2, ',', '.'); ?></td>
                        <td><strong>R$ <?= number_format((float) $item['preco_venda'], 2, ',', '.'); ?></strong></td>
                        <td>
                            <a class="gein-btn sm" href="/estoque?aba=lotes&amp;produto=<?= (int) $item['id'] ?>">Lotes e saldo</a>
                        </td>
                        <td>
                            <div class="gein-inline">
                                <?php if (\App\Core\Auth::canEdit('estoque')): ?>
                                    <button
                                        type="button"
                                        class="gein-icon-btn edit btn-edit-produto"
                                        title="Editar produto"
                                        aria-label="Editar produto"
                                        data-produto="<?= htmlspecialchars(json_encode([
                                            'id' => (int) $item['id'],
                                            'sku' => (string) $item['sku'],
                                            'descricao' => (string) $item['descricao'],
                                            'categoria' => (string) ($item['categoria'] ?? 'Geral'),
                                            'quantidade' => (float) $item['quantidade'],
                                            'estoque_minimo' => (float) $item['estoque_minimo'],
                                            'custo_medio' => (string) $item['custo_medio'],
                                            'venda_direta' => (int) $item['venda_direta'],
                                            'preco_venda' => (string) $item['preco_venda'],
                                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <?= Icon::svg('pencil'); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if (\App\Core\Auth::canDelete('estoque')): ?>
                                    <form method="post" action="/estoque/<?= (int) $item['id']; ?>" data-confirm="Deseja remover este produto do estoque?" data-confirm-title="Remover produto?" data-confirm-btn="Remover">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="gein-icon-btn delete" title="Excluir produto" aria-label="Excluir produto"><?= Icon::svg('trash'); ?></button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!\App\Core\Auth::canEdit('estoque') && !\App\Core\Auth::canDelete('estoque')): ?>
                                    <span class="gein-muted">—</span>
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

<section class="gein-card gein-tab-panel" id="est-tab-movs">
    <h3>Movimentações</h3>
    <?php if (empty($movimentacoes)): ?>
        <p class="gein-muted">Nenhuma movimentação registrada.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Tipo</th>
                        <th>Quantidade</th>
                        <th>Valor Unit.</th>
                        <th>Fornecedor</th>
                        <th>Observação</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($movimentacoes as $mov): ?>
                    <tr>
                        <td>
                            <code><?= htmlspecialchars($mov['sku'] ?? ('#' . $mov['produto_id']), ENT_QUOTES, 'UTF-8'); ?></code>
                            <?= htmlspecialchars($mov['produto_descricao'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td>
                            <span class="gein-badge <?= $mov['tipo'] === 'entrada' ? 'success' : ($mov['tipo'] === 'saida' ? 'danger' : 'info'); ?>">
                                <?= htmlspecialchars($mov['tipo'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td><?= (float) $mov['quantidade'] ?> <?= $esc($mov['unidade'] ?? '') ?>
                            <small><?= $esc($mov['lote'] ?? '') ?></small>
                            <?php if ($mov['saldo_final'] !== null): ?>
                                <div class="gein-muted"><?= (float) $mov['saldo_anterior'] ?> → <?= (float) $mov['saldo_final'] ?></div>
                            <?php endif ?></td>
                        <td>R$ <?= number_format((float) $mov['valor_unitario'], 2, ',', '.'); ?></td>
                        <td><?= htmlspecialchars((string) ($mov['fornecedor_nome'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($mov['observacao'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><small><?= htmlspecialchars($mov['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.getElementById('btn-novo-produto')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Cadastrar Novo Produto',
            subtitle: 'Adicione um item ao estoque e ao catálogo de vendas',
            html: `
                <form method="post" action="/estoque" class="gein-form-stack">
                    <h3 data-ajuda="Digite o nome que você quer ver na hora da venda. Vamos criar o código para você.">Qual é o produto?</h3>
                    <div>
                        <label for="np-desc">Nome do produto *</label>
                        <input id="np-desc" type="text" name="descricao" placeholder="Ex. Suco de laranja 300 ml" required>
                    </div>
                    <details class="passos-extra">
                        <summary>Usar meu próprio código ou mudar a categoria</summary>
                        <label for="np-sku">Código do item *</label>
                        <input id="np-sku" type="text" name="sku" required>
                        <label for="np-cat">Categoria</label>
                        <input id="np-cat" type="text" name="categoria" value="Geral">
                    </details>
                    <h3 data-ajuda="Se tiver 12 garrafas, escolha Unidades e digite 12. Se ainda não recebeu o produto, deixe zero.">Quanto você tem?</h3>
                    <div class="gein-form-grid">
                        <label>Como você conta?
                            <select name="unidade"><option value="un">Unidades</option><option value="kg">Quilos</option><option value="g">Gramas</option><option value="l">Litros</option><option value="ml">Mililitros</option></select>
                        </label>
                        <div><label for="np-qtd">Quantidade inicial *</label>
                            <input id="np-qtd" type="number" step="0.000001" name="quantidade" min="0" value="0" required>
                        </div>
                    </div>
                    <details class="passos-extra">
                        <summary>Informar lote, validade ou estoque mínimo</summary>
                        <label>Lote inicial<input name="lote"></label>
                        <label>Validade do lote<input type="date" name="validade"></label>
                        <label for="np-min">Estoque mínimo para reposição *</label>
                        <input id="np-min" type="number" step="0.000001" name="estoque_minimo" min="0" value="5" required>
                    </details>
                    <h3 data-ajuda="Custo é quanto você pagou. Preço é quanto o cliente paga. Para ingredientes que não vende separadamente, escolha a segunda opção.">Quanto custa?</h3>
                    <div class="gein-form-grid">
                        <div>
                            <label for="np-custo">Custo médio (R$) *</label>
                            <input id="np-custo" type="number" step="0.000001" min="0" name="custo_medio" value="0.00" required>
                        </div>
                        <div>
                            <label for="np-preco">Preço de venda (R$) *</label>
                            <input id="np-preco" type="number" step="0.01" min="0" name="preco_venda" value="0.00" required>
                            <label>Vende no balcão?
                                <select name="venda_direta"><option value="1">Sim, se o preço for maior que zero</option><option value="0" >Não, só uso no preparo</option></select>
                            </label>
                        </div>
                    </div>
                    <div data-final class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Cadastrar Produto</button>
                    </div>
                </form>
            `
        });
    });

    document.querySelectorAll('.btn-edit-produto').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = JSON.parse(btn.dataset.produto || '{}');
            const html = `
                <form method="post" action="/estoque/${p.id}" class="gein-form-stack">
                    <input type="hidden" name="_method" value="PUT">
                    <div>
                        <label for="side-sku">Código do item (SKU)</label>
                        <input id="side-sku" type="text" name="sku" value="${esc(p.sku)}" required>
                    </div>
                    <div>
                        <label for="side-descricao">Descrição do Produto</label>
                        <input id="side-descricao" type="text" name="descricao" value="${esc(p.descricao)}" required>
                    </div>
                    <div>
                        <label for="side-categoria">Categoria</label>
                        <input id="side-categoria" type="text" name="categoria" value="${esc(p.categoria || 'Geral')}" required>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="side-qtd">Quantidade atual (via movimentações)</label>
                            <input id="side-qtd" type="number" step="0.000001" readonly name="quantidade" min="0" value="${Number(p.quantidade || 0)}" required>
                        </div>
                        <div>
                            <label for="side-min">Estoque Mínimo</label>
                            <input id="side-min" type="number" step="0.000001" name="estoque_minimo" min="0" value="${Number(p.estoque_minimo || 0)}" required>
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="side-custo">Custo Médio (R$)</label>
                            <input id="side-custo" type="number" step="0.000001" readonly min="0" name="custo_medio" value="${esc(p.custo_medio)}" required>
                        </div>
                        <div>
                            <label for="side-preco">Preço de Venda (R$)</label>
                            <input id="side-preco" type="number" step="0.01" min="0" name="preco_venda" value="${esc(p.preco_venda)}" required>
                            <label>Venda direta no PDV
                                <select name="venda_direta"><option value="1">Sim, com preço positivo</option><option value="0" ${Number(p.venda_direta) === 0 ? 'selected' : ''}>Não, somente insumo</option></select>
                            </label>
                        </div>
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Salvar alterações</button>
                    </div>
                </form>
            `;
            window.GeinSideModal.open({
                title: 'Editar Produto',
                subtitle: `${p.sku} — ${p.descricao}`,
                html
            });
        });
    });
})();
</script>

