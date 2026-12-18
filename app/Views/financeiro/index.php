<?php
use App\Core\Auth;
use App\Models\FinanceiroModel;

$esc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$brl = static fn($centavos) => 'R$ ' . number_format($centavos/100, 2, ',', '.');
$data = static fn($dia) => date('d/m/Y', strtotime($dia));
$editar = Auth::canEdit('financeiro');
$tipos = ['receita'=>'A receber','fixa'=>'Despesa fixa','variavel'=>'Despesa variável','compra'=>'Fornecedor'];
$campos = static function ($acao, $id=0) use ($csrfToken,$esc) { ?>
    <input type="hidden" name="csrf" value="<?= $esc($csrfToken) ?>">
    <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
    <input type="hidden" name="acao" value="<?= $acao ?>">
    <input type="hidden" name="id" value="<?= (int)$id ?>">
<?php }; ?>
<section class="gein-card">
    <h2>Financeiro</h2>
    <form method="get" class="gein-inline">
        <label>De <input type="date" name="inicio" value="<?= $esc($inicio) ?>" required></label>
        <label>Até <input type="date" name="fim" value="<?= $esc($fim) ?>" required></label>
        <button class="gein-btn">Filtrar período</button>
    </form>
    <p class="gein-muted">O período filtra o extrato e o resultado. As contas em aberto e a projeção mostram a posição atual.</p>
</section>
<section class="gein-metrics">
    <?php foreach (['Entradas'=>$entradas,'Saídas'=>$saidas,'Fluxo líquido'=>$fluxo,'A receber'=>$receber,'A pagar'=>$pagar] as $nome=>$total): ?>
        <div class="gein-metric"><h4><?= $nome ?></h4><strong><?= $brl($total) ?></strong></div>
    <?php endforeach ?>
</section>
<div class="gein-tabs" role="tablist">
    <?php foreach (['contas'=>'Contas em aberto','extrato'=>'Extrato e conciliação','fluxo'=>'Projeção','resultado'=>'Resultado gerencial'] as $aba=>$titulo): ?>
        <button type="button" role="tab" class="gein-tab-btn <?= $aba==='contas'?'active':'' ?>" data-tab-target="fin-<?= $aba ?>"><?= $titulo ?></button>
    <?php endforeach ?>
</div>
<section class="gein-card gein-tab-panel active" id="fin-contas">
    <?php if ($editar): ?>
        <h3>Nova conta</h3>
        <form method="post" class="gein-inline">
            <?php $campos('criar') ?>
            <label>Categoria<select name="tipo">
                <?php foreach (['fixa','variavel','receita'] as $t): ?><option value="<?= $t ?>"><?= $tipos[$t] ?></option><?php endforeach ?>
            </select></label>
            <label>Descrição<input name="descricao" required maxlength="200"></label>
            <label>Valor (R$)<input name="valor" type="number" step="0.01" min="0.01" required></label>
            <label>Vencimento<input type="date" name="vencimento" required></label>
            <button class="gein-btn success">Adicionar conta</button>
        </form>
    <?php endif ?>
    <p class="gein-muted">Compras entram no recebimento de cada entrega. Ajuste o vencimento conforme a fatura. As baixas registram pagamentos já realizados e não movimentam a gaveta do PDV.</p>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Vencimento</th><th>Conta</th><th>Valor original</th><th>Em aberto</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($contas as $a): ?>
            <tr>
                <td><?= $data($a['vencimento']) ?>
                    <?php if ($a['vencimento'] < date('Y-m-d')): ?><span class="gein-badge danger">Vencida</span><?php endif ?>
                </td>
                <td><?= $esc($a['descricao']) ?><br><small><?= $tipos[$a['tipo']] ?> · #<?= (int)$a['id'] ?></small></td>
                <td><?= $brl($a['valor']*100) ?></td><td><strong><?= $brl($a['saldo']*100) ?></strong></td>
                <td><?php if ($editar): ?>
                    <details><summary>Gerenciar</summary>
                        <form method="post" class="gein-inline">
                            <?php $campos('baixar',$a['id']) ?>
                            <label>Baixa (R$)<input name="valor" type="number" min="0.01" max="<?= $esc($a['saldo']) ?>" step="0.01" required></label>
                            <label>Forma<select name="forma"><?php foreach (FinanceiroModel::FORMAS as $forma): ?><option><?= $forma ?></option><?php endforeach ?></select></label>
                            <button class="gein-btn sm success"><?= $a['tipo']==='receita'?'Registrar recebimento':'Registrar pagamento' ?></button>
                        </form>
                        <form method="post" class="gein-inline">
                            <?php $campos('reagendar',$a['id']) ?>
                            <input aria-label="Novo vencimento" name="vencimento" type="date" required>
                            <button class="gein-btn sm">Reagendar</button>
                        </form>
                        <?php if (Auth::canDelete('financeiro') && $a['tipo']!=='compra' && $a['valor']==$a['saldo']): ?>
                            <form method="post" data-confirm="Cancelar esta conta?">
                                <?php $campos('cancelar',$a['id']) ?><button class="gein-btn sm danger">Cancelar conta</button>
                            </form>
                        <?php endif ?>
                    </details>
                <?php endif ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$contas): ?><tr><td colspan="5">Nenhuma conta com vencimento em aberto.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <h3>Pedidos a receber · <?= $brl($semData) ?></h3>
    <p>Confira os pedidos antigos antes de cobrar. Registre os recebimentos pelo <?php if (Auth::can('pos')): ?><a href="/pos?receber=1">PDV</a><?php else: ?>caixa<?php endif ?>.</p>
    <?php foreach ($pedidos as $p): ?>
        <p><?= $esc($p['numero_pedido'].' · '.$p['cliente_nome']) ?> · <?= $brl(($p['total']-$p['valor_pago'])*100) ?></p>
    <?php endforeach ?>
</section>
<section class="gein-card gein-tab-panel" id="fin-extrato">
    <h3>Movimentos do período</h3>
    <p>Compare com o comprovante ou extrato e informe o valor sem sinal e uma referência única. Estornos aparecem como saídas.</p>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Data</th><th>Origem</th><th>Forma</th><th>Valor</th><th>Conciliação</th></tr></thead>
        <tbody>
        <?php foreach ($extrato as $x): ?>
            <tr><td><?= date('d/m/Y H:i',strtotime($x['criado_em'])) ?></td><td><?= $esc($x['descricao']) ?></td>
                <td><?= $esc($x['forma']) ?></td><td><?= $brl($x['valor']*100) ?></td>
                <td><?php if ($x['referencia']!==null): ?>
                    <span class="gein-badge success">Conciliado</span> <?= $esc($x['referencia']) ?>
                <?php elseif ($editar): ?>
                    <form method="post" class="gein-inline">
                        <?php $campos('conciliar',$x['id']) ?>
                        <input type="hidden" name="origem" value="<?= $esc($x['origem']) ?>">
                        <input name="referencia" placeholder="Referência" maxlength="100" required>
                        <input type="number" name="valor" placeholder="Valor (R$)" step="0.01" min="0.01" required>
                        <button class="gein-btn sm">Conciliar</button>
                    </form>
                <?php else: ?>Pendente<?php endif ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$extrato): ?><tr><td colspan="5">Nenhuma movimentação no período.</td></tr><?php endif ?>
        </tbody>
    </table></div>
</section>
<section class="gein-card gein-tab-panel" id="fin-fluxo">
    <h3>Fluxo projetado por vencimento</h3>
    <p>Variação acumulada a partir de zero, incluindo vencidos. Pedidos sem data de recebimento ficam fora da projeção (<?= $brl($semData) ?>).</p>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Vencimento</th><th>Entradas</th><th>Saídas</th><th>Variação acumulada</th></tr></thead>
        <tbody>
        <?php $acumulado=0; foreach ($projecao as $dia=>$v): $acumulado+=$v['entrada']-$v['saida']; ?>
            <tr><td><?= $data($dia) ?></td><td><?= $brl($v['entrada']) ?></td><td><?= $brl($v['saida']) ?></td><td><?= $brl($acumulado) ?></td></tr>
        <?php endforeach ?>
        <?php if (!$projecao): ?><tr><td colspan="4">Nenhum vencimento previsto.</td></tr><?php endif ?>
        </tbody>
    </table></div>
</section>
<section class="gein-card gein-tab-panel" id="fin-resultado">
    <h3>Resultado gerencial do período</h3>
    <table class="gein-table"><tbody>
        <?php foreach (['Vendas quitadas'=>$vendas,'Outras receitas recebidas'=>$outras,'Custo das vendas'=>-$custos,
            'Perdas de estoque'=>-$perdas,'Despesas fixas pagas'=>-$fixas,'Despesas variáveis pagas'=>-$variaveis] as $label=>$n): ?>
            <tr><td><?= $label ?></td><td><?= $brl($n) ?></td></tr>
        <?php endforeach ?>
        <tr><th>Resultado estimado</th><th><?= $brl($resultado) ?></th></tr>
    </tbody></table>
    <p class="gein-muted">Vendas estornadas saem do período de quitação. O custo vem das baixas de estoque vinculadas à venda. Compras afetam o caixa no pagamento. Vendas antigas sem vínculo, taxas e impostos não lançados podem superestimar o resultado.</p>
</section>
<script>
window.addEventListener('load', () => {
    if (location.hash === '#fin-extrato') document.querySelector('[data-tab-target="fin-extrato"]').click();
});
</script>
