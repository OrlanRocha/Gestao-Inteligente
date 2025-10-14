<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Gestão de estoque', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Controle as entradas e saídas dos produtos acompanhando o histórico em tempo real.</p>
    <div class="actions">
        <a class="button" href="/docs/REFATORACAO_MVC.md">Guia de integração</a>
    </div>
</section>

<section class="card">
    <h3>Itens cadastrados</h3>
    <?php if (empty($itens)): ?>
        <p>Nenhum produto cadastrado.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Descrição</th>
                    <th>Quantidade</th>
                    <th>Custo médio</th>
                    <th>Atualizado em</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($itens as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['sku'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($item['descricao'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= (int) ($item['quantidade'] ?? 0); ?></td>
                    <td>R$ <?= number_format((float) ($item['custo_medio'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?= htmlspecialchars($item['updated_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="card">
    <h3>Movimentações recentes</h3>
    <?php if (empty($movimentacoes)): ?>
        <p>Nenhum registro encontrado.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Produto</th>
                    <th>Tipo</th>
                    <th>Quantidade</th>
                    <th>Valor unitário</th>
                    <th>Observação</th>
                    <th>Data</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($movimentacoes as $movimentacao): ?>
                <tr>
                    <td>#<?= (int) ($movimentacao['produto_id'] ?? 0); ?></td>
                    <td><?= htmlspecialchars($movimentacao['tipo'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= (int) ($movimentacao['quantidade'] ?? 0); ?></td>
                    <td>R$ <?= number_format((float) ($movimentacao['valor_unitario'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?= htmlspecialchars($movimentacao['observacao'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($movimentacao['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
