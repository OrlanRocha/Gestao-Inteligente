<?php
use App\Core\Auth;
$e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$hidden=function() use ($id,$aba,$csrfToken,$e) { ?>
<input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>"><input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
<input type="hidden" name="pessoa" value="<?= $id ?>"><input type="hidden" name="aba" value="<?= $aba ?>">
<?php };
$rotulos=['admissao'=>'Cargo e setor','contratos'=>'Tipo de contrato e jornada','ferias'=>'Período aquisitivo de referência','afastamentos'=>'Tipo de licença, sem diagnóstico','beneficios'=>'Nome do benefício','documentos'=>'Nome do documento'];
?>
<div class="ponto folha"><section class="gein-card">
<h2>Departamento pessoal</h2>
<form class="ponto-filtros" method="get"><input type="hidden" name="aba" value="<?= $aba ?>">
<label>1. Escolha quem já tem conta na filial<select name="pessoa"><?php foreach ($equipe as $k=>$nome): ?>
<option value="<?= (int)$k ?>" <?= $id===$k?'selected':'' ?>><?= $e($nome) ?></option><?php endforeach ?></select></label>
<button class="gein-btn">Abrir ficha</button></form>
<nav class="gein-tabs" style="flex-wrap:wrap"><?php foreach ($abas as $k=>$nome): ?>
<a class="gein-tab-btn <?= $aba===$k?'active':'' ?>" href="/pessoal?pessoa=<?= $id ?>&amp;aba=<?= $k ?>"><?= $nome ?></a><?php endforeach ?></nav>
</section>
<section class="gein-card">
<h3><?= $abas[$aba] ?> · <?= $e($equipe[$id]) ?></h3>
<?php if (Auth::canEdit('dp_'.$aba)): ?>
<p>Comece pela admissão. Confira os lançamentos separadamente na folha antes de fechá-la.</p>
<form method="post" enctype="multipart/form-data" id="dp-guia" class="gein-form-stack">
<?php $hidden() ?>
<fieldset><legend>2. Preencha os dados</legend>
<label><?= $rotulos[$aba] ?><input required maxlength="180" name="descricao"></label>
<label><?= $aba==='documentos'?'Data do documento':'Início' ?><input required name="inicio" type="date"></label>
<?php if ($aba!=='admissao'): ?><label><?= $aba==='documentos'?'Validade':'Último dia' ?><input name="fim" type="date" <?= in_array($aba,['ferias','afastamentos'])?'required':'' ?>></label><?php endif ?>
<?php if (in_array($aba,['contratos','beneficios'])): ?><label>Valor mensal (R$)<input name="valor" required inputmode="decimal" placeholder="Ex. 150,00"></label><?php endif ?>
<?php if ($aba==='documentos'): ?><label>PDF de até 2 MB<input type="file" name="arquivo" required accept="application/pdf"></label><?php endif ?>
<button type="button" class="gein-btn" data-next>Conferir →</button></fieldset>
<fieldset hidden><legend>3. Confira antes de salvar</legend><p></p>
<button class="gein-btn secondary" type="button" data-back>Corrigir</button>
<button class="gein-btn">Salvar para <?= $e($equipe[$id]) ?></button></fieldset>
</form>
<script>
(()=>{
 const f=document.querySelector('#dp-guia'), [dados,revisao]=f.querySelectorAll('fieldset');
 function mostrar(conferir){
   dados.hidden=conferir; revisao.hidden=!conferir;
   revisao.querySelector('p').textContent=[...dados.querySelectorAll('input')].filter(c=>c.value).map(c=>c.parentElement.textContent+' — '+(c.files?.[0]?.name || (c.type==='date'?c.value.split('-').reverse().join('/'):c.value))).join(' · ');
 }
 f.querySelector('[data-next]').onclick=()=>{if(f.reportValidity())mostrar(true)};
 f.querySelector('[data-back]').onclick=()=>mostrar(false);
 f.onsubmit=e=>{if(revisao.hidden){e.preventDefault();mostrar(true)}};
})();
</script>
<?php endif ?>
<?php if (Auth::isDono() && Auth::can('folha')): ?><a href="/ponto/folha?pessoa=<?= $id ?>">Conferir na folha →</a><?php endif ?>
<h3>Histórico</h3>
<?php if (!$registros): ?><p>Não há registros nesta aba.</p><?php endif ?>
<?php foreach ($registros as $r): ?>
<div class="folha-linha"><span><?= $e($r['descricao']) ?> · <?= date('d/m/Y',strtotime($r['inicio'])) ?>
<?= $r['fim']?' até '.date('d/m/Y',strtotime($r['fim'])):'' ?>
<?= $r['valor']!==null?' · R$ '.number_format((float)$r['valor'],2,',','.') : '' ?></span>
<?php if ($r['cancelado']): ?>Cancelado<?php else: ?>
<?php if ($r['pdf']): ?><a href="/pessoal?aba=documentos&amp;pessoa=<?= $id ?>&amp;arquivo=<?= (int)$r['id'] ?>">Baixar PDF</a><?php endif ?>
<?php if (Auth::canDelete('dp_'.$aba) && Auth::canEdit('dp_'.$aba)): ?>
<form method="post" data-confirm="Cancelar este registro e manter o histórico?"><?php $hidden() ?>
<input type="hidden" name="cancelar" value="<?= (int)$r['id'] ?>"><button class="gein-btn secondary">Cancelar registro</button></form>
<?php endif; endif ?></div><?php endforeach ?>
</section></div>
