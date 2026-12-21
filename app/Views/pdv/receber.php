<section class="gein-card gein-tab-panel <?= $receberAgora ? 'active' : '' ?>" id="pos-tab-receber">
    <h3>Contas a receber</h3>
    <?php if (!$caixaAberto): ?>
        <p class="gein-muted">Abra seu caixa na aba Frente de Caixa para registrar recebimentos.</p>
    <?php elseif (!$pendentes): ?>
        <p class="gein-muted">Nenhum pedido com saldo pendente.</p>
    <?php else: ?>
        <p class="gein-muted">Registre apenas valores já recebidos. Confira o PIX ou cartão antes de confirmar. Use mais de uma forma para combinar pagamentos.</p>
        <label for="filtrar-contas">Buscar pedido, cliente ou mesa</label>
        <input type="search" id="filtrar-contas" placeholder="Ex. PDV-0001" style="width:100%;max-width:28rem;margin:.75rem 0">
        <?php foreach ($pendentes as $conta):
            $saldo = round((float) $conta['total'] - (float) $conta['valor_pago'], 2);
            $nome = implode(' · ', array_filter([$conta['numero_pedido'], $conta['mesa_comanda'], $conta['cliente_nome']]));
        ?>
            <details <?= $receberAgora === (int) $conta['id'] ? 'open' : '' ?> class="pos-conta" style="border-top:1px solid var(--gein-border);padding:1rem 0">
                <summary style="cursor:pointer"><strong><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?></strong>
                    · <?= htmlspecialchars($conta['status']) ?>
                    · Saldo <strong>R$ <?= number_format($saldo, 2, ',', '.') ?></strong>
                </summary>
                <p>Pedido de R$ <?= number_format((float) $conta['total'], 2, ',', '.') ?>
                    · Recebido R$ <?= number_format((float) $conta['valor_pago'], 2, ',', '.') ?>
                    · <a target="_blank" href="/pos/<?= (int) $conta['id'] ?>/recibo">Conferir itens e pagamentos</a>
                </p>
                <?php if ($conta['gateway']): ?>
                    <a class="gein-btn" href="/pagar/<?= htmlspecialchars($conta['gateway']) ?>">Acompanhar cobrança online</a>
                <?php elseif ($canais && !$conta['pix_estado'] && \App\Core\Auth::canEdit('caixa')): ?>
                    <form method="post" action="/pos/<?= (int)$conta['id'] ?>/cobranca" class="gein-inline">
                        <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                        <?php foreach ($canais as $canal=>$label): ?>
                            <button name="canal" value="<?= $canal ?>" class="gein-btn"><?= $label ?></button>
                        <?php endforeach ?>
                    </form>
                <?php else: require __DIR__.'/pix.php'; endif ?>
                <?php if (!$conta['pix_estado'] && !$conta['gateway']): ?>
                <form method="post" class="gein-form-stack pos-receber" action="/pos/<?= (int) $conta['id'] ?>/receber"
                      data-saldo="<?= (int) round($saldo * 100) ?>">
                    <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                    <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
                    <div style="display:grid;gap:.8rem;grid-template-columns:repeat(auto-fit,minmax(145px,1fr))">
                        <?php foreach (\App\Models\RecebimentoModel::FORMAS as $codigo => $rotulo): ?>
                            <div>
                                <label><?= $rotulo ?> (R$)
                                    <input type="number" min="0" step=".01" max="<?= $saldo ?>" name="valores[<?= $codigo ?>]" placeholder="0,00">
                                </label>
                                <button type="button" class="gein-btn secondary sm" data-restante>Completar saldo</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="gein-inline" style="flex-wrap:wrap">
                        <label>Dividir entre <input type="number" data-divisor min="1" max="100" step="1" value="1" style="width:5rem"> pessoas</label>
                        <output aria-live="polite"></output>
                    </div>
                    <?php if ($conta['status'] !== 'concluido' && $conta['tipo'] !== 'delivery'): ?>
                        <label><input type="checkbox" name="concluir" value="1"> Também concluir o pedido ao quitar</label>
                    <?php endif; ?>
                    <button type="submit" class="gein-btn" disabled>Confirmar recebimento</button>
                </form>
                <?php endif ?>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<script src="/assets/js/pix.js" defer></script>
<script>
document.querySelector('.pos-conta[open]')?.scrollIntoView({block: 'center'});
document.getElementById('filtrar-contas')?.addEventListener('input', (event) => {
    const query = event.target.value.trim().toLocaleLowerCase();
    document.querySelectorAll('.pos-conta').forEach((el) => {
        el.hidden = !el.querySelector('summary').textContent.toLocaleLowerCase().includes(query);
    });
});
document.querySelectorAll('.pos-receber').forEach((form) => {
    const saldo = Number(form.dataset.saldo);
    const dinheiro = (n) => (n / 100).toLocaleString('pt-BR', {style:'currency', currency:'BRL'});
    const campos = [...form.querySelectorAll('input[name^="valores"]')];
    const soma = (exceto) => campos.reduce((s, el) => s + (el === exceto ? 0 : Math.round(Number(el.value) * 100)), 0);
    const divisor = form.querySelector('[data-divisor]');
    const parcela = () => Math.ceil(saldo / Math.max(1, Number(divisor.value)));
    const atualizar = () => {
        const recebido = soma();
        const falta = saldo - recebido;
        const partes = Number(divisor.value);
        const divisao = partes > 1 ? 'Cota atual ' + dinheiro(parcela()) + ' · ' : '';
        form.querySelector('output').textContent = divisao + (falta < 0 ? 'Valor acima do saldo' : 'Restante ' + dinheiro(falta));
        const btn = form.querySelector('[type="submit"]');
        btn.disabled = recebido <= 0 || falta < 0;
        btn.textContent = 'Confirmar recebimento de ' + dinheiro(recebido);
        const concluir = form.querySelector('[name="concluir"]');
        if (concluir) concluir.disabled = falta !== 0;
        form.querySelectorAll('[data-restante]').forEach((b) => b.textContent = partes > 1 ? 'Completar cota' : 'Completar saldo');
    };
    form.querySelectorAll('[data-restante]').forEach((btn, i) => btn.addEventListener('click', () => {
        campos[i].value = (Math.max(0, parcela() - soma(campos[i])) / 100).toFixed(2);
        atualizar();
    }));
    form.addEventListener('input', atualizar);
    atualizar();
});
</script>
