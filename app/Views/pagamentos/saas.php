<section class="gein-card">
    <h3>Cancelamentos do mês · Churn</h3>
    <?php if (!$captura || !$churn['base']): ?>
        <p>Sem base ativa registrada para calcular o churn neste mês.</p>
    <?php else: ?>
        <p>Base de <?= (int)$churn['base'] ?> lojas ativas em <?= $e($captura) ?>. Inclui planos pagos com e sem débito automático.</p>
        <div class="gein-table-wrap"><table class="gein-table">
            <thead><tr><th>Cancelamentos efetivados</th><th>Churn de lojas</th><th>Receita mensal perdida</th><th>Churn de receita</th></tr></thead>
            <tbody><tr><td><?= (int)$churn['saidas'] ?></td>
            <td><?= number_format(100*$churn['saidas']/$churn['base'],2,',','.') ?>%</td>
            <td><?= $brl($churn['perda']) ?></td>
            <td><?= number_format(100*$churn['perda']/$churn['receita'],2,',','.') ?>%</td></tr></tbody>
        </table></div>
    <?php endif ?>
</section>
<section class="gein-card">
    <h3>Cupons para mensalidades e upgrades avulsos</h3>
    <p>Um uso por loja e código. O desconto vale somente para a cobrança em que foi aplicado.</p>
    <form class="gein-inline" method="post" action="/pagamentos/beneficio">
        <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
        <label>Código <input name="codigo" required pattern="[A-Za-z0-9_\-]{3,32}" placeholder="BOASVINDAS"></label>
        <label>Desconto (%) <input type="number" name="percentual" min="1" max="99" required></label>
        <label>Validade <input type="date" name="validade" min="<?= date('Y-m-d') ?>" required></label>
        <button class="gein-btn" name="acao" value="cupom">Criar cupom</button>
    </form>
    <?php foreach ($cupons as $cupom): ?>
        <form class="gein-inline" method="post" action="/pagamentos/beneficio">
            <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="codigo" value="<?= $e($cupom['codigo']) ?>">
            <strong><?= $e($cupom['codigo']) ?></strong> <?= (int)$cupom['percentual'] ?>% até <?= $e($cupom['validade']) ?>
            <button class="gein-btn secondary" name="acao" value="desativar">Desativar</button>
        </form>
    <?php endforeach ?>
    <h3>Período gratuito</h3>
    <p>Uma concessão por loja sem vigência atual nem mensalidades pagas. O acesso expira sem débito automático.</p>
    <form class="gein-inline" method="post" action="/pagamentos/beneficio">
        <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
        <label>ID do lojista <input type="number" name="loja" min="1" required></label>
        <label>Dias <input type="number" name="dias" min="1" max="90" value="14" required></label>
        <button class="gein-btn" name="acao" value="teste">Conceder teste</button>
    </form>
</section>
