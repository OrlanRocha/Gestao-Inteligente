<?php
use App\Models\RecursosModel;
$prazos=$prazos ?? [];
$cargos=array_filter($cargos ?? [],fn($cargo)=>(int)$cargo['unidade']=== (int)($_GET['unidade'] ?? $uo));
$mods=RecursosModel::MODULOS;
$mapa=array_column($equipe,null,'id');
$alvo=(int)($_GET['unidade'] ?? $uo);
if (!isset($unidades[$alvo])) $alvo=$uo;
$uid=(int)($_GET['pessoa'] ?? 0);
if (!isset($mapa[$uid])) $uid=array_key_first($mapa);
$p=$mapa[$uid] ?? null;
$principal=$p && (int)$p['unidade_id']===$alvo;
$extra=isset($acessos[$uid][$alvo]);
$selecionados=$acessos[$uid][$alvo] ?? ($principal?array_keys($mods):[]);
$modelos=['Atendimento'=>'pos caixa mesa comanda clientes','Cozinha'=>'kds','Entregas'=>'minhas_entregas mapas rastreamento','Estoque'=>'estoque fornecedores','Gerência'=>'pos caixa mesa comanda clientes estoque relatorios delivery kds financeiro motoboys','Departamento pessoal'=>'pessoal dp_admissao dp_contratos dp_ferias dp_afastamentos dp_beneficios dp_documentos dp_cursos'];
?>
<section class="gein-card" id="permissoes">
<h2>Permissões por unidade</h2>
<p>Escolha uma unidade para revisar os acessos. Sua unidade de trabalho continua sendo <?= $e($unidades[$uo]) ?>.</p>
<a href="/usuarios">Cadastrar funcionário na unidade de trabalho</a>
<details><summary>Matriz de vínculos · <?= count($equipe) ?> pessoas</summary>
<div class="gein-table-wrap"><table class="gein-table"><thead><tr><th>Equipe</th>
<?php foreach ($unidades as $nome): ?><th><?= $e($nome) ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach ($equipe as $f): ?><tr><th><?= $e($f['nome']) ?> <?= $f['ativo']?'':'(inativo)' ?></th>
<?php foreach ($unidades as $k=>$nome): ?><td><a href="/rede?unidade=<?= $k ?>&amp;pessoa=<?= $f['id'] ?>#permissoes"><?= (int)$f['unidade_id']===$k?'Principal':(isset($acessos[$f['id']][$k])?'Adicional':'Sem acesso') ?><?= isset($prazos[$f['id']][$k])?' até '.date('d/m/Y',strtotime($prazos[$f['id']][$k])):'' ?></a></td><?php endforeach ?>
</tr><?php endforeach ?></tbody></table></div></details>
<?php if ($p): ?>
<form method="get" action="/rede#permissoes" class="gein-inline">
<label>1. Unidade <select name="unidade"><?php foreach ($unidades as $k=>$nome): ?><option value="<?= $k ?>" <?= $alvo===$k?'selected':'' ?>><?= $e($nome) ?></option><?php endforeach ?></select></label>
<label>2. Funcionário <select name="pessoa"><?php foreach ($equipe as $f): ?><option value="<?= $f['id'] ?>" <?= (int)$f['id']===$uid?'selected':'' ?>><?= $e($f['nome']) ?></option><?php endforeach ?></select></label>
<button class="gein-btn">Abrir ficha</button></form>
<h3><?= $e($p['nome']) ?> · <?= $e($unidades[$alvo]) ?> · <?= $principal?'Principal':($extra?'Adicional':'Sem acesso') ?></h3>
<p>Perfil atual · <?= $e($perfisUo[$p['perfil']]['nome'] ?? $p['perfil']) ?> <?= $p['ativo']?'':' · Conta inativa' ?></p>
<form method="post" action="/rede" id="uo-editor">
<?= $csrf ?><input type="hidden" name="acao" value="acesso"><input type="hidden" name="usuario" value="<?= $uid ?>"><input type="hidden" name="uo" value="<?= $alvo ?>">
<div class="gein-inline">
<label>Modelo de cargo <select id="uo-modelo"><option value="">Escolha um modelo</option>
<?php foreach ($cargos as $cargo): ?><option data-local="1" value="<?= $e(implode(' ',json_decode($cargo['modulos'],true))) ?>">Da unidade · <?= $e($cargo['nome']) ?></option><?php endforeach ?>
<?php foreach ($modelos as $nome=>$itensModelo): ?><option value="<?= $itensModelo ?>"><?= $nome ?></option><?php endforeach ?></select></label>
<button type="button" id="uo-aplicar" class="gein-btn secondary">Aplicar na prévia</button>
<button type="reset" class="gein-btn secondary">Desfazer prévia</button></div>
<p>Modelos prontos mantêm ponto e portal. Modelos da unidade e cópias substituem todas as marcações. O perfil e o plano limitam o acesso final.</p>
<div class="gein-inline">
<label>Copiar permissões de <select id="uo-origem"><option value="">Escolha pessoa e unidade</option>
<?php foreach ($equipe as $f) foreach ($unidades as $k=>$nome):
if ((int)$f['unidade_id']!==$k && !isset($acessos[$f['id']][$k])) continue; ?>
<option value="<?= $f['id'] ?>,<?= $k ?>"><?= $e($f['nome'].' · '.$nome) ?><?= isset($prazos[$f['id']][$k])?' (temporário)':'' ?></option><?php endforeach ?>
</select></label><button type="button" class="gein-btn secondary" id="uo-copiar">Copiar para a prévia</button>
<p>Copiar traz as marcações da unidade de origem. Confira o perfil de destino e defina o prazo separadamente.</p>
</div><div class="gein-inline">
<label>Simular perfil <select id="uo-perfil">
<?php foreach ($perfisUo as $k=>$perfil): ?><option value="<?= $e($k) ?>" <?= $p['perfil']===$k?'selected':'' ?>><?= $e($perfil['nome']) ?></option><?php endforeach ?></select></label>
<label>Comparar com <select id="uo-par"><option value="">Escolha outra pessoa</option>
<?php foreach ($equipe as $f): if ((int)$f['id']===$uid) continue; ?><option value="<?= $f['id'] ?>"><?= $e($f['nome']) ?></option><?php endforeach ?></select></label>
<label><input type="checkbox" id="uo-dif"> Só diferenças</label>
<input type="search" id="uo-busca" aria-label="Filtrar ferramentas" placeholder="Buscar ferramenta"></div>
<p role="status" id="uo-resumo"></p>
<div class="gein-table-wrap" style="max-height:390px;overflow:auto"><table class="gein-table">
<thead style="position:sticky;top:0;background:var(--adm-card,#fff);color:#17443d"><tr><th>Ferramenta</th><th>Hoje</th><th>Prévia</th><th>Comparação</th></tr></thead>
<tbody><?php foreach ($mods as $k=>$nome): ?>
<tr><td><label><input type="checkbox" name="modulos[]" value="<?= $k ?>" <?= in_array($k,$selecionados,true)?'checked':'' ?>> <?= $e($nome) ?></label></td><td></td><td></td><td></td></tr>
<?php endforeach ?></tbody></table></div>
<p>A simulação não troca o perfil cadastrado. Volte ao perfil atual para salvar. Tornar principal remove o vínculo com a antiga unidade principal.</p>
<div class="gein-inline">
<button class="gein-btn" name="tipo" value="principal"><?= $principal?'Salvar permissões':'Tornar principal' ?></button>
<?php if (!$principal): ?><button class="gein-btn secondary" name="tipo" value="adicional">Salvar acesso adicional</button>
<?php if ($extra): ?><button class="gein-btn danger" name="tipo" value="revogar">Revogar acesso</button><?php endif; endif ?>
</div>
<details><summary>Salvar minhas marcações como modelo desta unidade</summary>
<label>Nome do cargo <input name="nome_cargo" maxlength="80" placeholder="Ex. Líder da noite"></label>
<button class="gein-btn" name="tipo" value="cargo">Salvar ou atualizar modelo</button>
<p>Usar o mesmo nome atualiza o modelo. Os acessos já concedidos ficam como estão.</p>
<?php if ($cargos): ?><select aria-label="Modelo para excluir" name="cargo_id"><?php foreach ($cargos as $cargo): ?><option value="<?= $cargo['id'] ?>"><?= $e($cargo['nome']) ?></option><?php endforeach ?></select>
<button class="gein-btn danger" name="tipo" value="excluir_cargo">Excluir modelo</button><?php endif ?>
</details>
<details <?= isset($prazos[$uid][$alvo])?'open':'' ?>><summary>Definir prazo ou aplicar em lote</summary>
<?php if (isset($prazos[$uid][$alvo])): ?><p>Permissões temporárias até <?= date('d/m/Y',strtotime($prazos[$uid][$alvo])) ?>. Salvar sem prazo substitui o acesso permanente.</p>
<button class="gein-btn secondary" name="tipo" value="restaurar">Encerrar prazo e restaurar acesso anterior</button><?php endif ?>
<p>Após o último dia, o acesso anterior volta automaticamente. Encerre o ponto e o caixa antes do vencimento.</p>
<label>Último dia de acesso <input type="date" name="ate"></label>
<button class="gein-btn" name="tipo" value="temporario">Aplicar prazo nesta ficha</button>
<h4>Aplicar a várias pessoas e unidades</h4>
<p>Marque os destinos abaixo. Cada pessoa receberá as ferramentas da prévia em todas as unidades escolhidas. A unidade principal não muda. Sem data, a alteração é permanente.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:1rem">
<fieldset style="max-height:230px;overflow:auto"><legend>Funcionários</legend>
<?php foreach ($equipe as $f): if (!$f['ativo']) continue; ?><label style="display:block"><input type="checkbox" name="pessoas[]" value="<?= $f['id'] ?>"> <?= $e($f['nome']) ?></label><?php endforeach ?></fieldset>
<fieldset style="max-height:230px;overflow:auto"><legend>Unidades</legend>
<?php foreach ($unidades as $k=>$nome): ?><label style="display:block"><input type="checkbox" name="unidades[]" value="<?= $k ?>"> <?= $e($nome) ?></label><?php endforeach ?></fieldset>
</div><button class="gein-btn" name="tipo" value="lote">Conferir e aplicar lote</button>
</details>
</form>
<script type="application/json" id="uo-dados"><?= json_encode(compact('mapa','uid','alvo','acessos','perfisUo','liberados'),JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?></script>
<script src="/assets/js/permissoes-uo.js" defer></script>
<?php else: ?><p>Cadastre o primeiro funcionário para configurar os acessos.</p><?php endif ?>
<details><summary>Histórico da rede · últimas 100 alterações</summary>
<?php if (!$alteracoes): ?>Ainda não há alterações registradas.<?php endif ?>
<?php foreach ($alteracoes as $h): ?>
<details><summary><?= date('d/m/Y H:i',strtotime($h['criado'])) ?> · <?= $e($h['pessoa'] ?? '#'.$h['usuario']) ?> · <?= $e($historico[$h['unidade']] ?? $h['unidade']) ?> · <?= $e($h['acao']) ?> por <?= $e($h['responsavel'] ?? '#'.$h['autor']) ?></summary>
<?php foreach (['antes'=>'Antes','depois'=>'Depois'] as $campo=>$titulo):
$estado=json_decode($h[$campo],true); $lista=$estado['regras'][$h['unidade']] ?? null; ?>
<p><?= $titulo ?> <?= isset($estado['prazos'][$h['unidade']])?' · até '.date('d/m/Y',strtotime($estado['prazos'][$h['unidade']])):'' ?> · Principal em <?= $e($historico[$estado['principal']] ?? $estado['principal']) ?> · Nesta unidade,
<?= $lista===null?($estado['principal']==$h['unidade']?'conforme o perfil':'sem acesso'):($e(implode(', ',array_intersect_key($mods,array_flip($lista)))) ?: 'nenhuma ferramenta') ?></p>
<?php endforeach ?></details><?php endforeach ?></details>
</section>
