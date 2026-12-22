<section class="gein-card">
    <h3>Receita recorrente · Produção hoje</h3>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Contratos autorizados</th><th>Mensal (MRR)</th><th>Anual projetada (ARR)</th><th>Faturas sem recuperação</th></tr></thead>
        <tbody><tr><td><?= (int)$metricas['contratos'] ?></td><td><?= $brl($metricas['mrr']) ?></td>
        <td><?= $brl($metricas['mrr']*12) ?></td><td><?= (int)$risco['faturas'] ?> · <?= $brl($risco['risco']) ?></td></tr></tbody>
    </table></div>
    <p class="gein-muted">Projeção bruta dos contratos mensais autorizados de lojas ativas. Independente do filtro de liquidações.</p>
</section>
<section class="gein-card">
    <h3>Régua de cobrança dos planos</h3>
    <p>Aplica-se aos planos pagos da plataforma, inclusive com o Mercado Pago em teste. Os canais usam as <a href="/integracoes">integrações da plataforma</a> e os contatos do lojista.</p>
    <form method="post" action="/pagamentos/regua" data-confirm="Aplicar a régua aos planos existentes? Os canais habilitados fazem envios reais e a suspensão pode atingir planos já vencidos.">
        <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
        <div class="gein-inline">
            <?php foreach (['email'=>'E-mail','whatsapp'=>'WhatsApp','suspender'=>'Suspender após a tolerância'] as $nome=>$rotulo): ?>
            <label><input type="checkbox" name="<?= $nome ?>" value="1" <?= $regua[$nome]?'checked':'' ?>> <?= $rotulo ?></label>
            <?php endforeach ?>
        </div>
        <div class="gein-inline">
            <?php foreach (['antecedencia'=>'Antecedência (dias)','tolerancia'=>'Tolerância (dias)'] as $nome=>$rotulo): ?>
            <label><?= $rotulo ?> <input type="number" min="0" max="30" required name="<?= $nome ?>" value="<?= (int)$regua[$nome] ?>"></label>
            <?php endforeach ?>
            <button class="gein-btn">Salvar régua</button>
        </div>
    </form>
    <p class="gein-muted">Um aviso por canal em cada etapa aplicável. Antes do vencimento, no dia, durante o atraso e após a tolerância. Com zero dias de tolerância, a suspensão ocorre no dia seguinte ao vencimento.</p>
    <h3>Últimos lembretes</h3>
    <?php if (!$historico): ?><p>Nenhum lembrete registrado.</p><?php else: ?>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Loja</th><th>Vencimento</th><th>Etapa</th><th>Canal</th><th>Tentativas</th><th>Estado</th><th>Atualização</th></tr></thead>
        <tbody><?php foreach ($historico as $item): ?><tr>
        <?php foreach (['loja','vencimento','etapa','canal','tentativas','estado','atualizado'] as $campo): ?><td><?= $e($item[$campo]) ?></td><?php endforeach ?>
        </tr><?php endforeach ?></tbody>
    </table></div>
    <?php endif ?>
</section>
