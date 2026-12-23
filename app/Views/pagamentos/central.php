<?php
$e = static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$brl = static fn($v)=>$v===null ? '—' : 'R$ '.number_format((float)$v,2,',','.');
$plataforma = $conta==='plataforma';
?>
<section class="gein-card">
    <div class="gein-inline">
        <h2>Mercado Pago · <?= $plataforma?'Planos do GEIN':'Vendas da loja' ?></h2>
        <span class="gein-badge"><?= $ambiente==='teste'?'Simulação':'Produção' ?></span>
        <a class="gein-btn secondary" href="/pagamentos<?= $plataforma?'?escopo=plataforma':'' ?>">Pagamentos</a>
    </div>
    <form class="gein-inline" method="get">
        <?php if ($plataforma): ?><input type="hidden" name="escopo" value="plataforma"><?php endif ?>
        <label>Liquidação de <input type="date" name="inicio" required value="<?= $e($inicio) ?>"></label>
        <label>até <input type="date" name="fim" required value="<?= $e($fim) ?>"></label>
        <button class="gein-btn">Atualizar relatório</button>
    </form>
    <h3><?= (int)$resumo['quantidade'] ?> pagamentos no período</h3>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Bruto</th><th>Taxas do recebedor</th><th>Líquido informado</th><th>Reembolsos confirmados</th></tr></thead>
        <tbody><tr><td><?= $brl($resumo['bruto'] ?? 0) ?></td>
            <td><?= $brl($resumo['taxas']) ?></td><td><?= $brl($resumo['liquido']) ?></td>
            <td><?= $brl($resumo['devolvido'] ?? 0) ?></td></tr></tbody>
    </table></div>
    <?php if ($resumo['sem_taxas'] || $resumo['sem_liquido']): ?>
        <p>Totais incompletos · <?= (int)$resumo['sem_taxas'] ?> pagamentos sem taxas e <?= (int)$resumo['sem_liquido'] ?> sem líquido.</p>
    <?php endif ?>
    <p class="gein-muted">O líquido reflete o último valor informado pelo provedor. Confira devoluções e contestações no extrato antes de calcular o saldo disponível.</p>
</section>
<?php
if ($plataforma) {
    require __DIR__.'/regua.php';
    require __DIR__.'/saas.php';
}
$secoes = [
    'Pagamentos do período'=>[$pagamentos,['liquidado_em'=>'Liquidação','pagamento'=>'Pagamento','descricao'=>'Descrição','situacao_mp'=>'Estado','valor'=>'Bruto','taxas'=>'Taxas','liquido'=>'Líquido']],
    'Contestações e chargebacks'=>[$casos,['pagamento'=>'Pagamento','tipo'=>'Tipo','caso'=>'Caso','situacao_mp'=>'Pagamento no MP','situacao'=>'Caso no MP','motivo'=>'Motivo','prazo'=>'Prazo de defesa','valor'=>'Compra original']],
];
if ($plataforma) {
    $secoes['Inadimplência e recuperação de mensalidades']=[$atrasos,['lojista_id'=>'Loja','fatura'=>'Fatura','valor'=>'Mensalidade','inicio'=>'Primeira recusa','motivo'=>'Motivo','estado'=>'Contrato','situacao'=>'Fatura no MP','tentativas'=>'Tentativas','tentativa'=>'Data de débito','avisos'=>'Avisos','recuperado'=>'Recuperação']];
}
$secoes['Cobranças vencidas sem baixa']=[$vencidas,['alvo'=>'Pedido ou loja','descricao'=>'Cobrança','valor'=>'Valor','vencimento'=>'Vencimento','estado'=>'Estado']];
foreach ($secoes as $titulo=>[$linhas,$colunas]): ?>
<section class="gein-card">
    <h3><?= $titulo ?></h3>
    <?php if ($linhas===$casos && $casos): ?><p>Confira o prazo e envie documentos pela conta do Mercado Pago.</p><?php endif ?>
    <?php if (!$linhas): ?><p class="gein-muted">Nenhum registro.</p><?php else: ?>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><?php foreach ($colunas as $rotulo): ?><th><?= $rotulo ?></th><?php endforeach ?></tr></thead>
        <tbody><?php foreach ($linhas as $linha): ?><tr>
            <?php foreach ($colunas as $campo=>$rotulo):
                $v=$linha[$campo] ?? null;
                if (in_array($campo,['valor','taxas','liquido'],true)) $v=$brl($v);
                if ($campo==='vencimento') $v=date('d/m/Y H:i',(int)$v);
            ?><td><?= $e($v ?? '—') ?></td><?php endforeach ?>
        </tr><?php endforeach ?></tbody>
    </table></div>
    <?php endif ?>
</section>
<?php endforeach ?>
<p class="gein-muted">Até 100 registros por lista. O filtro de liquidação vale apenas para o resumo e a lista de pagamentos. Vencimento de checkout não comprova dívida.</p>
