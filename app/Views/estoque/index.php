<?php use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;"><?= htmlspecialchars($title ?? 'Controle de Estoque', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="gein-muted" style="margin:0;">Cadastre produtos, ajuste saldos e acompanhe entradas e saídas.</p>
    </div>
    <form method="get" action="/estoque" class="gein-inline">
        <input type="text" name="q" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por SKU, nome ou categoria">
        <button type="submit" class="gein-btn secondary sm">Buscar</button>
        <?php if (!empty($search)): ?>
            <a class="gein-btn sm secondary" href="/estoque">Limpar</a>
        <?php endif; ?>
    </form>
</section>

<section class="gein-card">
    <h3>Cadastrar Novo Produto</h3>
    <form method="post" action="/estoque" class="gein-form">
        <div class="gein-fields four">
            <div>
                <label for="sku">SKU</label>
                <input type="text" id="sku" name="sku" placeholder="Ex.: BEB-002" required>
            </div>
            <div>
                <label for="descricao">Descrição</label>
                <input type="text" id="descricao" name="descricao" placeholder="Nome do produto" required>
            </div>
            <div>
                <label for="categoria">Categoria</label>
                <input type="text" id="categoria" name="categoria" value="Geral">
            </div>
            <div>
                <label for="quantidade">Quantidade inicial</label>
                <input type="number" id="quantidade" name="quantidade" min="0" value="0" required>
            </div>
        </div>
        <div class="gein-fields three">
            <div>
                <label for="estoque_minimo">Estoque mínimo</label>
                <input type="number" id="estoque_minimo" name="estoque_minimo" min="0" value="5" required>
            </div>
            <div>
                <label for="custo_medio">Custo médio (R$)</label>
                <input type="number" id="custo_medio" name="custo_medio" step="0.01" min="0" value="0.00" required>
            </div>
            <div>
                <label for="preco_venda">Preço de venda (R$)</label>
                <input type="number" id="preco_venda" name="preco_venda" step="0.01" min="0" value="0.00" required>
            </div>
        </div>
        <div>
            <button type="submit" class="gein-btn">Cadastrar Produto</button>
        </div>
    </form>
</section>

<section class="gein-card">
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
                                <input type="text" name="observacao" placeholder="Motivo" style="width:110px;">
                                <button type="submit" class="gein-btn sm success">Aplicar</button>
                            </form>
                        </td>
                        <td>
                            <div class="gein-inline">
                                <details class="gein-edit-details">
                                    <summary class="gein-icon-btn edit" title="Editar produto" aria-label="Editar produto"><?= Icon::svg('pencil'); ?></summary>
                                    <form method="post" action="/estoque/<?= (int) $item['id']; ?>" class="gein-form" style="margin-top:0.5rem; min-width:220px;">
                                        <input type="hidden" name="_method" value="PUT">
                                        <input type="text" name="sku" value="<?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                        <input type="text" name="descricao" value="<?= htmlspecialchars($item['descricao'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                        <input type="text" name="categoria" value="<?= htmlspecialchars($item['categoria'] ?? 'Geral', ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="number" name="quantidade" value="<?= (int) $item['quantidade']; ?>" min="0" required>
                                        <input type="number" name="estoque_minimo" value="<?= (int) $item['estoque_minimo']; ?>" min="0" required>
                                        <input type="number" name="custo_medio" step="0.01" value="<?= htmlspecialchars((string) $item['custo_medio'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                        <input type="number" name="preco_venda" step="0.01" value="<?= htmlspecialchars((string) $item['preco_venda'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                        <button type="submit" class="gein-btn sm">Salvar</button>
                                    </form>
                                </details>
                                <form method="post" action="/estoque/<?= (int) $item['id']; ?>" onsubmit="return confirm('Remover este produto?');">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="gein-icon-btn delete" title="Excluir produto" aria-label="Excluir produto"><?= Icon::svg('trash'); ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="gein-card">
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
                        <td><?= htmlspecialchars($mov['observacao'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><small><?= htmlspecialchars($mov['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

