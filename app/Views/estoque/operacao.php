<?php
use App\Core\Auth;

$esc = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$editar = Auth::canEdit('estoque');
$selecionado = (int) ($_GET['produto'] ?? 0);
$porProduto = [];
foreach ($lotes as $l) {
    $porProduto[$l['produto_id']] = ($porProduto[$l['produto_id']] ?? 0) + $l['quantidade'];
}
foreach ($produtosAtivos as $p) {
    $livre = round($p['quantidade'] - ($porProduto[$p['id']] ?? 0), 6);
    if ($livre > 0) {
        $lotes[] = ['produto_id'=>$p['id'], 'descricao'=>$p['descricao'], 'unidade'=>$p['unidade'],
            'codigo'=>'', 'quantidade'=>$livre, 'dias'=>null, 'validade'=>null];
    }
}
$opcoes = static function () use ($produtosAtivos, $esc, $selecionado) {
    foreach ($produtosAtivos as $p): ?>
        <option value="<?= (int) $p['id'] ?>" data-custo="<?= $esc($p['custo_medio']) ?>" <?= $selecionado === (int) $p['id'] ? 'selected' : '' ?>>
            <?= $esc($p['sku'].' · '.$p['descricao'].' ('.$p['unidade'].')') ?>
        </option>
    <?php endforeach;
};
$parceiros = static function () use ($fornecedores, $esc) { ?>
    <select name="fornecedor_id">
        <option value="">Selecionar fornecedor</option>
        <?php foreach ($fornecedores as $f): ?>
            <option value="<?= (int) $f['id'] ?>"><?= $esc($f['nome_fantasia'] ?: $f['razao_social']) ?></option>
        <?php endforeach ?>
    </select>
<?php };
?>
<section class="gein-card gein-tab-panel" id="est-tab-lotes">
    <h3>Lotes e inventário</h3>
    <p class="gein-muted">A saída automática usa primeiro o lote válido mais próximo do vencimento. Na perda e na contagem, deixe o lote em branco para alterar apenas o estoque sem lote.</p>
    <?php if ($editar && $produtosAtivos): ?>
    <form id="mov-estoque" method="post" class="gein-form-stack">
        <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="csrf" value="<?= $esc($csrfToken) ?>">
        <div class="gein-inline">
            <label>Produto<select name="produto" required><?php $opcoes() ?></select></label>
            <label>Operação<select name="tipo">
                <option value="entrada">Entrada</option><option value="saida">Saída</option>
                <option value="perda">Perda</option><option value="ajuste">Inventário</option>
            </select></label>
            <label><span id="rotulo-qtd">Quantidade</span><input type="number" name="quantidade" min="0.000001" step="0.000001" required></label>
            <label>Lote<input name="lote" maxlength="64" placeholder="Opcional"></label>
        </div>
        <div class="gein-inline" id="dados-entrada">
            <label>Validade<input type="date" name="validade"></label>
            <label>Custo por unidade (R$)<input name="valor_unitario" type="number" min="0" step="0.000001" required></label>
            <label>Fornecedor opcional<?php $parceiros() ?></label>
        </div>
        <div class="gein-inline">
            <label>Motivo<input name="observacao" maxlength="200"></label>
            <button class="gein-btn success">Registrar movimentação</button>
        </div>
    </form>
    <?php endif ?>
    <h4>Saldos físicos</h4>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Produto</th><th>Lote</th><th>Validade</th><th>Saldo</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($lotes as $l): ?>
            <tr>
                <td><?= $esc($l['descricao']) ?></td><td><?= $esc($l['codigo'] !== '' ? $l['codigo'] : 'Sem lote') ?></td>
                <td><?= $l['validade'] ? date('d/m/Y', strtotime($l['validade'])) : '—' ?>
                    <?php if ($l['dias'] !== null && $l['dias'] <= 30): ?>
                        <span class="gein-badge <?= $l['dias'] < 0 ? 'danger' : 'warning' ?>"><?= $l['dias'] < 0 ? 'Vencido' : 'Vence em até 30 dias' ?></span>
                    <?php endif ?>
                </td>
                <td><?= (float) $l['quantidade'] ?> <?= $esc($l['unidade']) ?></td>
                <td><?php if ($editar): ?><button class="gein-btn sm" data-contar="<?= (int) $l['produto_id'] ?>" data-lote="<?= $esc($l['codigo']) ?>">Contar</button><?php endif ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
<section class="gein-card gein-tab-panel" id="est-tab-compras">
    <h3>Pedidos de compra</h3>
    <p class="gein-muted">O saldo e o custo médio mudam a cada recebimento. Para dividir a entrega em lotes, receba uma quantidade por vez.</p>
    <?php if ($editar && $produtosAtivos && $fornecedores): ?>
    <form method="post" action="/estoque/compras" class="gein-form-stack">
        <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="csrf" value="<?= $esc($csrfToken) ?>">
        <label>Fornecedor<?php $parceiros() ?></label>
        <div id="itens-compra">
            <div class="gein-inline">
                <label>Produto<select name="itens[0][produto_id]" required><?php $opcoes() ?></select></label>
                <label>Quantidade<input name="itens[0][quantidade]" type="number" step="0.000001" min="0.000001" required></label>
                <label>Custo unitário (R$)<input name="itens[0][custo]" type="number" step="0.000001" min="0.000001" required></label>
            </div>
        </div>
        <div class="gein-inline">
            <button type="button" class="gein-btn" id="mais-item">Adicionar item</button>
            <button class="gein-btn success">Criar compra</button>
        </div>
    </form>
    <?php elseif ($editar): ?><p>Cadastre produtos e um fornecedor ativo para fazer compras.</p><?php endif ?>
    <?php $anterior = null; foreach ($compras as $c): ?>
        <?php if ($anterior !== $c['id']): $anterior = $c['id']; ?>
            <hr>
            <div class="gein-inline">
                <h4>#<?= (int) $c['id'] ?> · <?= $esc($c['razao_social']) ?> · <?= $esc($c['status']) ?></h4>
                <?php if ($c['status'] === 'aberta' && Auth::canDelete('estoque')): ?>
                    <form method="post" action="/estoque/compras/<?= (int) $c['id'] ?>" data-confirm="Cancelar esta compra?">
                        <input type="hidden" name="_method" value="DELETE">
                        <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="csrf" value="<?= $esc($csrfToken) ?>">
                        <button class="gein-btn sm danger">Cancelar compra</button>
                    </form>
                <?php endif ?>
            </div>
        <?php endif ?>
        <p><strong><?= $esc($c['descricao']) ?></strong> · Recebido <?= (float) $c['recebido'] ?> de <?= (float) $c['quantidade'] ?> <?= $esc($c['unidade']) ?> · R$ <?= (float) $c['custo'] ?> por <?= $esc($c['unidade']) ?></p>
        <?php if ($editar && $c['restante'] > 0 && $c['status'] !== 'cancelada'): ?>
            <form class="gein-inline" method="post" action="/estoque/compras/<?= (int) $c['id'] ?>/receber/<?= (int) $c['item_id'] ?>">
                <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="csrf" value="<?= $esc($csrfToken) ?>">
                <label>Receber agora<input name="quantidade" type="number" step="0.000001" min="0.000001" max="<?= $esc($c['restante']) ?>" required></label>
                <label>Lote<input name="lote" maxlength="64"></label>
                <label>Validade<input name="validade" type="date"></label>
                <button class="gein-btn success">Receber</button>
            </form>
        <?php endif ?>
    <?php endforeach ?>
</section>
<script>
window.addEventListener('load', () => {
    const aba = new URLSearchParams(location.search).get('aba');
    if (['compras','lotes'].includes(aba)) document.querySelector('[data-tab-target="est-tab-' + aba + '"]').click();
    const itens = document.getElementById('itens-compra');
    let indice = 0;
    document.getElementById('mais-item')?.addEventListener('click', () => {
        const linha = itens.firstElementChild.cloneNode(true);
        indice = Math.max(indice, Number(itens.dataset.indice || 0)) + 1;
        linha.querySelectorAll('[name]').forEach(campo => {
            campo.name = campo.name.replace('[0]', '[' + indice + ']');
            if (campo.tagName === 'INPUT') campo.value = '';
        });
        const excluir = document.createElement('button');
        excluir.type = 'button';
        excluir.className = 'gein-btn sm';
        excluir.textContent = 'Remover';
        excluir.onclick = () => { linha.remove(); itens.dispatchEvent(new Event('input',{bubbles:true})); };
        linha.append(excluir);
        itens.append(linha);
        itens.dispatchEvent(new Event('input',{bubbles:true}));
    });
    const form = document.getElementById('mov-estoque');
    if (!form) return;
    const f = form.elements;
    function produto() {
        form.action = '/estoque/' + f.produto.value + '/movimentar';
        f.valor_unitario.value = f.produto.selectedOptions[0].dataset.custo;
        f.lote.value = f.validade.value = f.quantidade.value = '';
    }
    function operacao() {
        const entrada = f.tipo.value === 'entrada';
        const contar = f.tipo.value === 'ajuste';
        document.getElementById('dados-entrada').style.display = entrada ? '' : 'none';
        f.validade.disabled = f.valor_unitario.disabled = f.fornecedor_id.disabled = !entrada;
        f.observacao.required = contar || f.tipo.value === 'perda';
        f.quantidade.min = contar ? '0' : '0.000001';
        document.getElementById('rotulo-qtd').textContent = contar ? 'Saldo final contado' : 'Quantidade';
    }
    f.produto.onchange = produto;
    f.tipo.onchange = operacao;
    produto();
    operacao();
    document.querySelectorAll('[data-contar]').forEach(btn => btn.onclick = () => {
        f.produto.value = btn.dataset.contar;
        produto();
        f.lote.value = btn.dataset.lote;
        f.tipo.value = 'ajuste';
        operacao();
        f.quantidade.focus();
    });
});
</script>
