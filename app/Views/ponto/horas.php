<?php
use App\Core\Auth;
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$tempo=static function($s) {
    if ($s===null) return 'Sem jornada';
    $n=abs((int)$s);
    return ($s<0?'−':'').sprintf('%dh %02dmin',intdiv($n,3600),intdiv($n%3600,60)).($n%60?' '.($n%60).'s':'');
};
$dias=[1=>'Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo'];
$campos=static function() use($e,$csrfToken,$equipe,$pessoa) { ?>
    <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
    <input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
    <label>Funcionário<select name="pessoa" required>
        <option value="">Escolha uma pessoa</option>
        <?php foreach ($equipe as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $pessoa===(int)$c['id']?'selected':'' ?>><?= $e($c['nome']) ?> · #<?= (int)$c['id'] ?></option><?php endforeach ?>
    </select></label>
<?php };
?>
<div class="ponto jornada">
    <a class="gein-btn secondary" href="/ponto">← Voltar ao ponto</a>
    <?php if (Auth::isDono() && Auth::can('folha')): ?><a class="gein-btn secondary" href="/ponto/folha">Fechamento e folha →</a><?php endif ?>
    <div class="gein-tabs" role="tablist" aria-label="Banco de horas">
        <button type="button" role="tab" class="gein-tab-btn active" data-tab-target="horas-resumo">Resumo</button>
        <button type="button" role="tab" class="gein-tab-btn" data-tab-target="horas-equipe">Por pessoa</button>
        <?php if (Auth::isDono()): ?>
        <button type="button" role="tab" class="gein-tab-btn" data-tab-target="horas-jornada">Jornada</button>
        <button type="button" role="tab" class="gein-tab-btn" data-tab-target="horas-ajustes">Ajustes</button>
        <?php endif ?>
    </div>
    <?php if (Auth::isDono()): ?>
    <section class="gein-card gein-tab-panel" id="horas-jornada">
        <h2>Configurar <?= $e($unidades[Auth::unidade()]) ?></h2>
        <p>Primeiro informe a jornada de cada pessoa. Sem essa informação, só contamos o tempo trabalhado.</p>
        <details open id="definir-jornada">
            <summary>Definir horas por dia</summary>
            <form method="post" action="/ponto/horas" class="gein-form-stack" data-confirm="A nova jornada recalcula os dias desde a data escolhida até a próxima jornada cadastrada. Deseja continuar?">
                <input type="hidden" name="acao" value="jornada">
                <div class="ponto-filtros"><?php $campos() ?><label>A partir de<input type="date" name="dia" required value="<?= date('Y-m-d') ?>"></label></div>
                <p>Informe horas e minutos sem contar as pausas. Por exemplo, das 8h às 17h com uma hora de almoço são 08:00. Para folga use 00:00.</p>
                <div class="jornada-semana">
                    <?php foreach ($dias as $i=>$dia): ?><label><?= $dia ?><input name="semana[<?= $i ?>]" required placeholder="00:00" maxlength="5" pattern="([01]?[0-9]|2[0-3]):[0-5][0-9]"></label><?php endforeach ?>
                </div>
                <button type="button" class="gein-btn secondary" id="copiar-jornada">Repetir segunda até sexta e folgar no fim de semana</button>
                <label>O que fazer com as horas extras?
                    <select name="destino"><option value="banco">Adicionar ao banco de horas</option><option value="separado">Mostrar à parte, sem adicionar ao banco</option></select>
                </label>
                <button type="submit" class="gein-btn">Salvar jornada</button>
            </form>
        </details>
        <?php if ($escalas): ?><details class="escalas" data-paginar="4"><summary>Consultar jornadas cadastradas</summary>
            <?php foreach ($escalas as $j): ?><p><strong><?= $e($j['nome'] ?? '#'.$j['colaborador_id']) ?></strong> · Desde <?= date('d/m/Y',strtotime($j['desde'])) ?> · <?= $j['destino']==='banco'?'Extras no banco':'Extras à parte' ?><br>
                <?php foreach (json_decode($j['semana'],true) as $i=>$m): ?><?= $dias[$i] ?> <?= $tempo($m*60) ?> · <?php endforeach ?>
            </p><?php endforeach ?>
        </details><?php endif ?>
    </section>
    <section class="gein-card gein-tab-panel" id="horas-ajustes">
        <h2>Ajustar o banco · <?= $e($unidades[Auth::unidade()]) ?></h2>
        <details open>
            <summary>Registrar folga compensada ou corrigir saldo</summary>
            <p>Use apenas para horas que ainda não foram contabilizadas. Uma folga de dia inteiro sem ponto precisa de um débito para consumir o saldo.</p>
            <form method="post" action="/ponto/horas" class="ponto-filtros" data-confirm="Este lançamento ficará no histórico. Confirmar o ajuste?">
                <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
                <?php $campos() ?>
                <label>Dia<input name="dia" type="date" required value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></label>
                <label>Operação<select name="acao" required><option value="">Escolha uma opção</option><option value="debito">Descontar horas</option><option value="credito">Adicionar horas</option></select></label>
                <label>Duração<input name="tempo" required placeholder="Ex. 02:30" maxlength="5" pattern="([01]?[0-9]|2[0-3]):[0-5][0-9]"></label>
                <label>Motivo<input name="motivo" required maxlength="255" placeholder="Ex. Folga compensada"></label>
                <button type="submit" class="gein-btn">Confirmar ajuste</button>
            </form>
        </details>
    </section>
    <?php endif ?>
    <section class="gein-card" id="horas-filtro">
        <details>
        <summary>Filtrar ou baixar CSV · <?= $e($filial==='todas'?'Todas as filiais':$unidades[(int)$filial]) ?> · <?= $e($pessoas[$pessoa] ?? 'Todos') ?> · <?= date('d/m/Y',strtotime($inicio)) ?> a <?= date('d/m/Y',strtotime($fim)) ?></summary>
        <form method="get" action="/ponto/horas" class="ponto-filtros">
            <label>Filial<select name="filial">
                <?php if (Auth::isDono()): ?><option value="todas" <?= $filial==='todas'?'selected':'' ?>>Todas as filiais</option><?php endif ?>
                <?php foreach ($unidades as $id=>$nome): ?><option value="<?= (int)$id ?>" <?= $filial===(string)$id?'selected':'' ?>><?= $e($nome) ?></option><?php endforeach ?>
            </select></label>
            <label>Funcionário<select name="pessoa"><option value="0">Todos</option>
                <?php foreach ($pessoas as $id=>$nome): ?><option value="<?= (int)$id ?>" <?= $pessoa===(int)$id?'selected':'' ?>><?= $e($nome) ?> · #<?= (int)$id ?></option><?php endforeach ?>
            </select></label>
            <label>De<input type="date" name="inicio" required value="<?= $e($inicio) ?>"></label>
            <label>Até<input type="date" name="fim" required value="<?= $e($fim) ?>"></label>
            <button class="gein-btn">Ver relatório</button>
            <button class="gein-btn secondary" name="formato" value="csv">Baixar CSV</button>
        </form>
        </details>
        <details><summary>Como calculamos as horas?</summary>
            <p>Somamos os turnos encerrados no dia da entrada, mesmo quando terminam no dia seguinte. Subtraímos os intervalos e as outras pausas. Se houver turno aberto, a diferença desse dia aguarda a saída.</p>
            <p>O tempo abaixo da jornada reduz o saldo. O que passar dela vira hora extra e só aumenta o saldo se a jornada indicar essa opção. Um dia sem entrada não gera débito automático. O saldo considera também os ajustes e dias anteriores ao período escolhido.</p>
        </details>
        <?php if (!$relatorio): ?><p>Nenhum turno ou saldo para estes filtros. Confira o período e a filial.</p><?php endif ?>
    </section>
    <div class="gein-tab-panel active" id="horas-resumo">
    <?php
    $totais=[];
    foreach ($relatorio as $r) {
        foreach (['liquido','pausas','extras','separado','saldo'] as $k) {
            $totais[$r['unidade']][$k]=($totais[$r['unidade']][$k] ?? 0)+$r[$k];
        }
    }
    if ($totais): ?>
        <section class="gein-card" data-paginar="5">
            <h2>Totais por filial</h2>
            <?php foreach ($totais as $id=>$t): ?>
                <article><div>
                    <h3><?= $e($unidades[$id]) ?></h3>
                    <p>Trabalho líquido <?= $tempo($t['liquido']) ?> · Pausas <?= $tempo($t['pausas']) ?></p>
                    <p>Extras <?= $tempo($t['extras']) ?> · Fora do banco <?= $tempo($t['separado']) ?></p>
                </div><strong>Saldo final <?= $tempo($t['saldo']) ?></strong></article>
            <?php endforeach ?>
        </section>
    <?php endif ?>
    </div>
    <div class="gein-tab-panel" id="horas-equipe" data-paginar="3">
    <?php foreach ($relatorio as $r): ?>
        <section class="gein-card jornada-pessoa">
            <h2><?= $e($r['nome']) ?> · #<?= (int)$r['id'] ?> · <?= $e($r['filial']) ?></h2>
            <div class="jornada-totais">
                <?php foreach (['liquido'=>'Trabalho líquido','pausas'=>'Pausas descontadas','extras'=>'Horas extras','separado'=>'Das extras, fora do banco','anterior'=>'Saldo anterior','ajustes'=>'Ajustes no período','saldo'=>'Saldo final'] as $k=>$nome): ?>
                    <div><?= $nome ?><strong><?= $tempo($r[$k]) ?></strong></div>
                <?php endforeach ?>
            </div>
            <?php if ($r['dias']): ?><details data-paginar="5"><summary>Conferir dia a dia</summary>
                <?php foreach ($r['dias'] as $dia=>$v): ?>
                    <article><div>
                        <h3><?= date('d/m/Y',strtotime($dia)) ?></h3>
                        <?php if ($v['turnos']): ?><p>Trabalho líquido <?= $tempo($v['liquido']) ?> · Pausas <?= $tempo($v['pausas']) ?> · Previsto <?= $tempo($v['previsto']) ?></p>
                            <p><?= $v['abertos']?'Aguardando saída para calcular as extras.':'Extras '.$tempo($v['extras']).' · Fora do banco '.$tempo($v['separado']) ?></p>
                        <?php endif ?>
                        <?php foreach ($v['ajustes'] as $ajuste): ?><p>Ajuste de <?= $tempo($ajuste['minutos']*60) ?> · <?= $e($ajuste['motivo']) ?> · Autor #<?= (int)$ajuste['autor'] ?></p><?php endforeach ?>
                        <p>Movimento no banco <?= $tempo($v['movimento']) ?></p>
                    </div><strong>Saldo <?= $tempo($v['saldo']) ?></strong></article>
                <?php endforeach ?>
            </details><?php endif ?>
        </section>
    <?php endforeach ?>
    </div>
</div>
<script defer src="/assets/js/paginacao-ponto.js"></script>
<script>
document.querySelector('#copiar-jornada')?.addEventListener('click',event=>{
    const dias=event.target.form.querySelectorAll('.jornada-semana input');
    if (!dias[0].reportValidity()) return;
    dias.forEach((campo,i)=>campo.value=i<5?dias[0].value:'00:00');
});
</script>
