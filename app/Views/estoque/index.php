<?php use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;"><?= htmlspecialchars($title ?? 'Controle de Estoque', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="gein-muted" style="margin:0;">Cadastre produtos, ajuste saldos e acompanhe entradas e saídas.</p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <form method="get" action="/estoque" class="gein-inline">
            <input type="text" name="q" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por SKU, nome ou categoria">
            <button type="submit" class="gein-btn secondary sm">Buscar</button>
            <?php if (!empty($search)): ?>
                <a class="gein-btn sm secondary" href="/estoque">Limpar</a>
            <?php endif; ?>
        </form>
        <?php if (\App\Core\Auth::canEdit('estoque')): ?>
            <button type="button" class="gein-btn sm" id="btn-novo-produto"><?= Icon::svg('plus'); ?> Novo Produto</button>
        <?php endif; ?>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="est-tab-produtos">
        <?= Icon::svg('boxes'); ?> Produtos Cadastrados
        <span class="gein-tab-count"><?= count($itens ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="est-tab-movs">
        <?= Icon::svg('list'); ?> Movimentações Recentes
        <span class="gein-tab-count"><?= count($movimentacoes ?? []); ?></span>
    </button>
</div>

<section class="gein-card gein-tab-panel active" id="est-tab-produtos">
    <h3>Produtos Cadastrados (<?= count($itens ?? []); ?>)</h3>
    <?php if (empty($itens)): ?>
        <p class="gein-muted">Nenhum produto encontrado.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Produto / Categoria</th>
                        <th>Saldo</th>
                        <th>Custo</th>
                        <th>Venda</th>
                        <th>Movimentar</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($itens as $item): ?>
                    <?php $baixo = (int) $item['quantidade'] <= (int) $item['estoque_minimo']; ?>
                    <tr>
                        <td><code><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td>
                            <strong><?= htmlspecialchars($item['descricao'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <small class="gein-muted"><?= htmlspecialchars($item['categoria'] ?? 'Geral', ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td>
                            <span class="gein-badge <?= $baixo ? 'danger' : 'success'; ?>">
                                <?= (int) $item['quantidade']; ?>
                            </span>
                            <small class="gein-muted">(mín. <?= (int) $item['estoque_minimo']; ?>)</small>
                        </td>
                        <td>R$ <?= number_format((float) $item['custo_medio'], 2, ',', '.'); ?></td>
                        <td><strong>R$ <?= number_format((float) $item['preco_venda'], 2, ',', '.'); ?></strong></td>
                        <td>
                            <form method="post" action="/estoque/<?= (int) $item['id']; ?>/movimentar" class="gein-inline">
                                <select name="tipo">
                                    <option value="entrada">Entrada</option>
                                    <option value="saida">Saída</option>
                                    <option value="ajuste">Ajuste</option>
                                </select>
                                <input type="number" name="quantidade" min="1" value="1" style="width:65px;" required>
                                <input type="hidden" name="valor_unitario" value="<?= htmlspecialchars((string) $item['custo_medio'], ENT_QUOTES, 'UTF-8'); ?>">
                                <select name="fornecedor_id" style="max-width:140px;" title="Fornecedor (opcional)">
                                    <option value="">Fornecedor...</option>
                                    <?php foreach (($fornecedores ?? []) as $forn): ?>
                                        <option value="<?= (int) $forn['id']; ?>"><?= htmlspecialchars((string) ($forn['nome_fantasia'] ?: $forn['razao_social']), ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="observacao" placeholder="Motivo" style="width:105px;">
                                <button type="submit" class="gein-btn sm success">Aplicar</button>
                            </form>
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
                                            'quantidade' => (int) $item['quantidade'],
                                            'estoque_minimo' => (int) $item['estoque_minimo'],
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
    <h3>Movimentações Recentes</h3>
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
                        <td><?= (int) $mov['quantidade']; ?></td>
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
                    <div class="gein-form-grid">
                        <div>
                            <label for="np-sku">SKU *</label>
                            <input id="np-sku" type="text" name="sku" placeholder="Ex.: BEB-002" required>
                        </div>
                        <div>
                            <label for="np-cat">Categoria</label>
                            <input id="np-cat" type="text" name="categoria" value="Geral">
                        </div>
                    </div>
                    <div>
                        <label for="np-desc">Descrição do Produto *</label>
                        <input id="np-desc" type="text" name="descricao" placeholder="Nome do produto" required>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="np-qtd">Quantidade inicial *</label>
                            <input id="np-qtd" type="number" name="quantidade" min="0" value="0" required>
                        </div>
                        <div>
                            <label for="np-min">Estoque mínimo *</label>
                            <input id="np-min" type="number" name="estoque_minimo" min="0" value="5" required>
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="np-custo">Custo médio (R$) *</label>
                            <input id="np-custo" type="number" step="0.01" min="0" name="custo_medio" value="0.00" required>
                        </div>
                        <div>
                            <label for="np-preco">Preço de venda (R$) *</label>
                            <input id="np-preco" type="number" step="0.01" min="0" name="preco_venda" value="0.00" required>
                            <label>Venda direta no PDV
                                <select name="venda_direta"><option value="1">Sim, com preço positivo</option><option value="0" >Não, somente insumo</option></select>
                            </label>
                        </div>
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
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
                        <label for="side-sku">SKU</label>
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
                            <label for="side-qtd">Quantidade Atual</label>
                            <input id="side-qtd" type="number" name="quantidade" min="0" value="${Number(p.quantidade || 0)}" required>
                        </div>
                        <div>
                            <label for="side-min">Estoque Mínimo</label>
                            <input id="side-min" type="number" name="estoque_minimo" min="0" value="${Number(p.estoque_minimo || 0)}" required>
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="side-custo">Custo Médio (R$)</label>
                            <input id="side-custo" type="number" step="0.01" min="0" name="custo_medio" value="${esc(p.custo_medio)}" required>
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

