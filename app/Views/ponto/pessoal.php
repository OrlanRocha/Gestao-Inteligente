<?php
use App\Core\Auth;
$e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$hidden=function() use ($id,$aba,$csrfToken,$e) { ?>
<input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>"><input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
<input type="hidden" name="pessoa" value="<?= $id ?>"><input type="hidden" name="aba" value="<?= $aba ?>">
<?php };
$rotulos=['cursos'=>'Nome do curso','admissao'=>'Cargo e setor','contratos'=>'Tipo de contrato e jornada','ferias'=>'Período aquisitivo de referência','afastamentos'=>'Tipo de licença, sem diagnóstico','beneficios'=>'Nome do benefício','documentos'=>'Nome do documento'];
?>
<div class="ponto folha"><section class="gein-card">
<h2>Departamento pessoal</h2>
<form class="ponto-filtros" method="get"><input type="hidden" name="aba" value="<?= $aba ?>">
<label>1. Escolha quem já tem conta na filial<select name="pessoa"><?php foreach ($equipe as $k=>$nome): ?>
<option value="<?= (int)$k ?>" <?= $id===$k?'selected':'' ?>><?= $e($nome) ?></option><?php endforeach ?></select></label>
<button class="gein-btn">Abrir ficha</button></form>
<nav class="gein-tabs" style="flex-wrap:wrap"><?php foreach ($abas as $k=>$nome): ?>
<a class="gein-tab-btn <?= $aba===$k?'active':'' ?>" href="/pessoal?pessoa=<?= $id ?>&amp;aba=<?= $k ?>"><?= $nome ?></a><?php endforeach ?></nav>
<?php if ($avisos) require __DIR__.'/avisos-cursos.php' ?>
<?php if ($alertas): ?>
<details class="curso-alertas" <?= $aba==='cursos'?'open':'' ?>>
<summary>Certificados vencidos ou com vencimento em até 30 dias na filial (<?= count($alertas) ?>)</summary>
<?php foreach ($alertas as $a): ?>
<a href="/pessoal?aba=cursos&amp;pessoa=<?= (int)$a['pessoa'] ?>#historico-cursos"><?= $e($a['nome']) ?> · <?= $e($a['descricao']) ?> · <?= \App\Models\PessoalModel::validade($a['fim'])[1] ?> (<?= date('d/m/Y',strtotime($a['fim'])) ?>)</a>
<?php endforeach ?></details><?php endif ?>
</section>
<section class="gein-card">
<h3><?= $abas[$aba] ?> · <?= $e($equipe[$id]) ?></h3>
<?php if (Auth::canEdit('dp_'.$aba)): ?>
<?php if ($aba==='cursos'): ?>
<p>Cadastre primeiro a admissão. Você pode registrar cursos concluídos antes dela. Se o certificado não indicar validade, deixe o vencimento em branco.</p>
<?php if ($renovar): ?><strong>Renovar <?= $e($renovar['descricao']) ?></strong> · <a href="/pessoal?aba=cursos&amp;pessoa=<?= $id ?>">Voltar ao novo cadastro</a><?php endif ?>
<?php else: ?><p>Comece pela admissão. Confira os lançamentos separadamente na folha antes de fechá-la.</p><?php endif ?>
<form method="post" enctype="multipart/form-data" id="dp-guia" class="gein-form-stack">
<?php $hidden() ?>
<fieldset><legend>2. Preencha os dados</legend>
<label><?= $rotulos[$aba] ?><input required maxlength="180" name="descricao" <?= $renovar?'readonly value="'.$e($renovar['descricao']).'"':'' ?>></label>
<?php if ($aba==='cursos'): ?>
<?php if ($renovar): ?><input type="hidden" name="renovar" value="<?= (int)$renovar['id'] ?>"><?php endif ?>
<label>Instituição<input name="instituicao" required maxlength="150" placeholder="Ex. LinkedIn Learning" value="<?= $e($renovar['instituicao'] ?? '') ?>"></label>
<label>Horas inteiras<input type="number" min="0" max="9999" name="horas" required placeholder="Ex. 1"></label>
<label>Minutos adicionais<input type="number" min="0" max="59" name="minutos" value="0" required></label>
<label>Competências (opcional)<input name="competencias" maxlength="500" placeholder="Ex. IA, criação de prompts"></label>
<label>Código do certificado (opcional)<input name="codigo" maxlength="180"></label>
<label>Certificado em PDF (opcional, até 2 MB)<input type="file" name="arquivo" accept="application/pdf"></label>
<?php endif ?>
<label><?= $aba==='documentos'?'Data do documento':($aba==='cursos'?'Conclusão':'Início') ?><input required name="inicio" type="date"></label>
<?php if ($aba!=='admissao'): ?><label><?= $aba==='documentos'?'Validade':($aba==='cursos'?'Vencimento (opcional)':'Último dia') ?><input name="fim" type="date" <?= in_array($aba,['ferias','afastamentos'])?'required':'' ?>></label><?php endif ?>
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
   revisao.querySelector('p').textContent=[...dados.querySelectorAll('input')].filter(c=>c.type!=='hidden' && c.value).map(c=>c.parentElement.textContent+' — '+(c.files?.[0]?.name || (c.type==='date'?c.value.split('-').reverse().join('/'):c.value))).join(' · ');
 }
 f.querySelector('[data-next]').onclick=()=>{if(f.reportValidity())mostrar(true)};
 f.querySelector('[data-back]').onclick=()=>mostrar(false);
 f.onsubmit=e=>{if(revisao.hidden){e.preventDefault();mostrar(true)}};
})();
</script>
<?php endif ?>
<?php if (Auth::isDono() && Auth::can('folha')): ?><a href="/ponto/folha?pessoa=<?= $id ?>">Conferir na folha →</a><?php endif ?>
<h3 id="historico-cursos">Histórico</h3>
<?php if (!$registros): ?><p>Não há registros nesta aba.</p><?php endif ?>
<?php foreach ($registros as $r): ?>
<div class="folha-linha"><?php if ($aba==='cursos' && !$r['cancelado']): ?>
<?php $curso=$cursos[$r['id']]; $portal=false; require __DIR__.'/curso.php' ?>
<?php else: ?><span><?= $e($r['descricao']) ?> · <?= date('d/m/Y',strtotime($r['inicio'])) ?>
<?= $r['fim']?' até '.date('d/m/Y',strtotime($r['fim'])):'' ?>
<?= $r['valor']!==null?' · R$ '.number_format((float)$r['valor'],2,',','.') : '' ?></span><?php endif ?>
<?php if ($r['cancelado']): ?>Cancelado<?php else: ?>
<?php if ($aba==='documentos' && $r['pdf']): ?><a href="/pessoal?aba=documentos&amp;pessoa=<?= $id ?>&amp;arquivo=<?= (int)$r['id'] ?>">Baixar PDF</a><?php endif ?>
<?php if (Auth::canDelete('dp_'.$aba) && Auth::canEdit('dp_'.$aba)): ?>
<form method="post" data-confirm="Cancelar este registro e manter o histórico?"><?php $hidden() ?>
<input type="hidden" name="cancelar" value="<?= (int)$r['id'] ?>"><button class="gein-btn secondary">Cancelar registro</button></form>
<?php endif; endif ?></div><?php endforeach ?>
</section></div>
