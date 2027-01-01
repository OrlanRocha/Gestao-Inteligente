<?php
use App\Services\VerbasFolha;
$v=$cfg['verbas'] ?? [];
$valor=static fn($k,$padrao=0)=>number_format(($v[$k] ?? $padrao)/100,2,',','');
$datas='min="'.$mes.'-01" max="'.date('Y-m-t',strtotime($mes.'-01')).'"';
?>
<section class="gein-card">
    <h2><?= $e($r['nome']) ?> · Verbas do mês</h2>
    <?php if ($fechada): ?>
        <p>O mês está fechado. Consulte os lançamentos no demonstrativo.</p>
        <a class="gein-btn" href="<?= $link('folha') ?>">Ver valores</a>
    <?php else: ?>
    <form id="guia-verbas" method="post" action="/ponto/folha">
        <?php $campos() ?><input type="hidden" name="acao" value="salvar">
        <p role="status"></p>
        <progress max="3" value="1" aria-label="Etapa"></progress>
        <fieldset>
            <legend>Qual é o tipo de contrato?</legend>
            <label>Depósito de FGTS<select name="taxa">
                <option value="8">Contrato comum · 8%</option>
                <option value="2" <?= ($v['taxa'] ?? 8)===2?'selected':'' ?>>Aprendiz · 2%</option>
            </select></label>
            <p>O depósito é da empresa. Não reduz o valor que a pessoa recebe.</p>
            <label>A pessoa saiu da empresa neste mês?
                <select name="motivo">
                    <?php foreach (VerbasFolha::MOTIVOS as $k=>$nome): ?><option value="<?= $k ?>" <?= ($v['motivo'] ?? 'normal')===$k?'selected':'' ?>><?= $nome ?></option><?php endforeach ?>
                </select>
            </label>
        </fieldset>
        <fieldset hidden>
            <legend>Férias e desligamento</legend>
            <div data-grupo="normal">
                <label>Houve férias neste mês?<select name="gozo"><option value="0">Não</option><option value="1" <?= isset($v['gozo'])?'selected':'' ?>>Sim</option></select></label>
                <div data-grupo="ferias">
                    <p>Informe apenas os dias desta competência. Se as férias atravessarem o mês, lance o restante no próximo.</p>
                    <label>Primeiro dia<input type="date" required name="inicio" <?= $datas ?> value="<?= $e($v['inicio'] ?? '') ?>"></label>
                    <label>Último dia, inclusive<input type="date" required name="fim" <?= $datas ?> value="<?= $e($v['fim'] ?? '') ?>"></label>
                    <label>Valor líquido já adiantado neste mês (R$)<input name="pagoFerias" required inputmode="decimal" value="<?= $valor('pagoFerias') ?>"></label>
                    <p>O sistema substitui a parte correspondente do salário e acrescenta o terço de férias.</p>
                </div>
            </div>
            <div data-grupo="saida">
                <label>Último dia do contrato<input type="date" required name="saida" <?= $datas ?> value="<?= $e($v['saida'] ?? '') ?>"></label>
                <label>Dias de saldo salarial, até 30<input type="number" required name="diasSaldo" min="0" max="30" value="<?= $v['diasSaldo'] ?? '' ?>"></label>
                <label>Dias de férias adquiridas ainda devidos<input type="number" required name="adquiridas" min="0" max="360" value="<?= $v['adquiridas'] ?? 0 ?>"></label>
                <div data-grupo="proporcional"><label>Meses de férias proporcionais, de 0 a 12<input type="number" required name="avosFerias" min="0" max="12" value="<?= $v['avosFerias'] ?? '' ?>"></label></div>
                <div data-grupo="multa">
                    <label>Dias de aviso indenizado antes de aplicar o acordo<input type="number" required name="aviso" min="0" max="90" value="<?= $v['aviso'] ?? 0 ?>"></label>
                    <label>Base rescisória do extrato do FGTS (R$)<input required inputmode="decimal" name="baseMulta" value="<?= isset($v['baseMulta'])?$valor('baseMulta'):'' ?>"></label>
                    <p>Use a base para fins rescisórios atualizada, incluindo os depósitos pendentes. No acordo, calculamos metade do aviso indenizado e multa de 20%. Na dispensa sem justa causa, a multa é de 40%.</p>
                </div>
                <div data-grupo="pedido"><label>Dias de aviso a descontar<input required type="number" name="avisoDesconto" min="0" max="30" value="<?= $v['avisoDesconto'] ?? 0 ?>"></label></div>
                <p>Confira os dias e meses de direito com a contabilidade, incluindo a projeção do aviso se aplicável. A simulação não desativa o funcionário.</p>
            </div>
        </fieldset>
        <fieldset hidden>
            <legend>Décimo terceiro</legend>
            <div data-grupo="normal"><label>Qual é a parcela?
                <select name="parcela">
                    <?php foreach (VerbasFolha::PARCELAS as $k=>$nome): ?><option value="<?= $k ?>" <?= ($v['parcela'] ?? 'nenhum')===$k?'selected':'' ?>><?= $nome ?></option><?php endforeach ?>
                </select>
            </label></div>
            <p data-grupo="justa">A simulação de justa causa não inclui o 13º proporcional.</p>
            <div data-grupo="adiantamento">
                <label>Salário do mês anterior (R$)<input name="anterior" inputmode="decimal" required value="<?= $valor('anterior',$cfg['salario']) ?>"></label>
                <p>O adiantamento corresponde à metade deste valor.</p>
            </div>
            <div data-grupo="final">
                <p>Conte os meses com pelo menos 15 dias de trabalho. Confira também as projeções e os afastamentos.</p>
                <label>Meses de direito ao 13º<input type="number" min="0" max="12" name="avos" required value="<?= $v['avos'] ?? '' ?>"></label>
                <?php foreach (['adiantado'=>'Primeira parcela já paga','inss13'=>'INSS do 13º','irrf13'=>'IRRF do 13º'] as $k=>$nome): ?>
                    <label><?= $nome ?> (R$)<input name="<?= $k ?>" required inputmode="decimal" value="<?= isset($v[$k])?$valor($k):'' ?>" placeholder="Informe zero se não houver"></label>
                <?php endforeach ?>
            </div>
            <p>Ao salvar, confira os valores antes do fechamento. Informe os tributos do 13º separadamente dos descontos mensais.</p>
        </fieldset>
        <div class="gein-inline">
            <button type="button" class="gein-btn secondary" data-voltar>Voltar</button>
            <button type="button" class="gein-btn" data-proximo>Continuar →</button>
            <button type="submit" class="gein-btn" hidden>Calcular e conferir</button>
        </div>
    </form>
    <script src="/assets/js/verbas.js"></script>
    <?php endif ?>
</section>
