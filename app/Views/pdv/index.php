<section class="gein-metrics">
    <div class="gein-metric">
        <h3>Vendas Hoje</h3>
        <strong><?= (int) ($totais['quantidade'] ?? 0); ?></strong>
        <span class="gein-badge info"><?= (int) ($totais['balcao'] ?? 0); ?> balcÃ£o &middot; <?= (int) ($totais['delivery'] ?? 0); ?> delivery</span>
    </div>
    <div class="gein-metric">
        <h3>Faturamento Hoje</h3>
        <strong>R$ <?= number_format((float) ($totais['faturamento'] ?? 0), 2, ',', '.'); ?></strong>
        <span class="gein-badge success">Pedidos vÃ¡lidos</span>
    </div>
    <div class="gein-metric">
        <h3>Pedidos Abertos</h3>
        <strong><?= count($abertas ?? []); ?></strong>
        <span class="gein-badge warning">Aguardando conclusÃ£o</span>
    </div>
</section>

<section class="gein-card">
    <h3>Registrar Nova Venda (PDV / Delivery)</h3>
    <form method="post" action="/pdv" id="pdv-form" class="gein-form">
        <div class="gein-fields three">
            <div>
                <label for="tipo">Modalidade</label>
                <select name="tipo" id="tipo">
                    <option value="balcao">BalcÃ£o</option>
                    <option value="delivery">Delivery</option>
                </select>
            </div>
            <div>
                <label for="cliente_id">Cliente cadastrado (opcional)</label>
                <select name="cliente_id" id="cliente_id">
                    <option value="">Consumidor Final</option>
                    <?php foreach (($clientes ?? []) as $cliente): ?>
                        <option value="<?= (int) $cliente['id']; ?>" data-endereco="<?= htmlspecialchars($cliente['endereco'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <?= htmlspecialchars($cliente['razao_social'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="cliente_nome">Nome do cliente (se avulso)</label>
                <input type="text" name="cliente_nome" id="cliente_nome" placeholder="Ex.: JoÃ£o da Silva">
            </div>
        </div>

        <div class="gein-fields three" id="delivery-fields" style="display:none;">
            <div style="grid-column: span 2;">
                <label for="endereco_entrega">EndereÃ§o de entrega</label>
                <input type="text" name="endereco_entrega" id="endereco_entrega" placeholder="Rua, nÃºmero, bairro, complemento">
            </div>
            <div>
                <label for="taxa_entrega">Taxa de entrega (R$)</label>
                <input type="number" name="taxa_entrega" id="taxa_entrega" step="0.01" min="0" value="8.00">
            </div>
        </div>

        <div class="gein-fields three">
            <div>
                <label for="forma_pagamento">Forma de pagamento</label>
                <select name="forma_pagamento" id="forma_pagamento">
                    <option value="pix">PIX</option>
                    <option value="dinheiro">Dinheiro</option>
                    <option value="cartao_debito">CartÃ£o de DÃ©bito</option>
                    <option value="cartao_credito">CartÃ£o de CrÃ©dito</option>
                </select>
            </div>
            <div>
                <label for="desconto">Desconto (R$)</label>
                <input type="number" name="desconto" id="desconto" step="0.01" min="0" value="0.00">
            </div>
            <div>
                <label for="observacao">ObservaÃ§Ã£o</label>
                <input type="text" name="observacao" id="observacao" placeholder="Ex.: Sem cebola, troco para R$ 50">
            </div>
        </div>

        <div>
            <label>Itens do Pedido</label>
            <div id="itens-container" class="gein-form" style="gap:0.5rem;">
                <div class="gein-fields three item-row">
                    <div style="grid-column: span 2;">
                        <select name="produto_id[]" required>
                            <option value="">Selecione um produto...</option>
                            <?php foreach (($produtos ?? []) as $produto): ?>
                                <option value="<?= (int) $produto['id']; ?>">
                                    <?= htmlspecialchars($produto['sku'] . ' â€” ' . $produto['descricao'], ENT_QUOTES, 'UTF-8'); ?>
                                    (R$ <?= number_format((float) $produto['preco_venda'], 2, ',', '.'); ?> | Estoque: <?= (int) $produto['quantidade']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex; gap:0.5rem;">
                        <input type="number" name="quantidade[]" min="1" value="1" required>
                        <button type="button" class="gein-btn secondary sm" onclick="removerItem(this)">Remover</button>
                    </div>
                </div>
            </div>
            <div style="margin-top:0.65rem;">
                <button type="button" class="gein-btn secondary sm" onclick="adicionarItem()">+ Adicionar outro item</button>
            </div>
        </div>

        <div class="gein-inline">
            <label style="display:inline-flex; align-items:center; gap:0.4rem; margin:0; font-weight:500;">
                <input type="checkbox" name="finalizar_imediato" value="1" style="width:auto;">
                Finalizar imediatamente (somente balcÃ£o)
            </label>
            <button type="submit" class="gein-btn">Registrar Pedido</button>
        </div>
    </form>
</section>

<section class="gein-card">
    <h3>Pedidos em Andamento</h3>
    <?php if (empty($abertas)): ?>
        <p class="gein-muted">Nenhuma venda em aberto no momento.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente / EndereÃ§o</th>
                        <th>Itens</th>
                        <th>Pagamento</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Atualizar Status</th>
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
                            <?= htmlspecialchars($venda['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($venda['endereco_entrega'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars($venda['endereco_entrega'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php foreach (($venda['itens'] ?? []) as $it): ?>
                                <div><?= (int) $it['quantidade']; ?>x <?= htmlspecialchars($it['descricao'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endforeach; ?>
                        </td>
                        <td><?= htmlspecialchars(str_replace('_', ' ', (string) $venda['forma_pagamento']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><strong>R$ <?= number_format((float) $venda['total'], 2, ',', '.'); ?></strong></td>
                        <td><span class="gein-badge warning"><?= htmlspecialchars($venda['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <form method="post" action="/pdv/<?= (int) $venda['id']; ?>/status" class="gein-inline">
                                <select name="status">
                                    <option value="em_andamento" <?= $venda['status'] === 'em_andamento' ? 'selected' : ''; ?>>Em andamento</option>
                                    <option value="saiu_entrega" <?= $venda['status'] === 'saiu_entrega' ? 'selected' : ''; ?>>Saiu p/ entrega</option>
                                    <option value="concluido">ConcluÃ­do</option>
                                    <option value="cancelado">Cancelar (estornar)</option>
                                </select>
                                <button type="submit" class="gein-btn sm">Salvar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="gein-card">
    <h3>HistÃ³rico de Pedidos ConcluÃ­dos e Cancelados</h3>
    <?php if (empty($historico)): ?>
        <p class="gein-muted">Nenhum pedido finalizado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Modalidade</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Atualizado em</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historico as $venda): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($venda['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars($venda['cliente_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($venda['tipo'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>R$ <?= number_format((float) $venda['total'], 2, ',', '.'); ?></td>
                        <td>
                            <span class="gein-badge <?= $venda['status'] === 'concluido' ? 'success' : 'danger'; ?>">
                                <?= htmlspecialchars($venda['status'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td><small><?= htmlspecialchars($venda['updated_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
    const tipoSelect = document.getElementById('tipo');
    const deliveryFields = document.getElementById('delivery-fields');
    const clienteSelect = document.getElementById('cliente_id');
    const enderecoInput = document.getElementById('endereco_entrega');

    function toggleDelivery() {
        const isDelivery = tipoSelect.value === 'delivery';
        deliveryFields.style.display = isDelivery ? 'grid' : 'none';
        enderecoInput.required = isDelivery;
    }

    tipoSelect?.addEventListener('change', toggleDelivery);
    clienteSelect?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.dataset.endereco && !enderecoInput.value) {
            enderecoInput.value = opt.dataset.endereco;
        }
    });
    toggleDelivery();

    function adicionarItem() {
        const container = document.getElementById('itens-container');
        const firstRow = container.querySelector('.item-row');
        const clone = firstRow.cloneNode(true);
        clone.querySelector('select').value = '';
        clone.querySelector('input[type="number"]').value = 1;
        container.appendChild(clone);
    }

    function removerItem(btn) {
        const container = document.getElementById('itens-container');
        if (container.querySelectorAll('.item-row').length > 1) {
            btn.closest('.item-row').remove();
        }
    }
</script>

