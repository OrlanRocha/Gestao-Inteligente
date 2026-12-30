<?php
$regra=$avisos->config();
$pessoas=$avisos->equipe();
$recentes=$avisos->historico();
$previa=$avisos->executar();
?>
<details class="avisos-dp" <?= isset($_GET['avisos'])?'open':'' ?>>
<summary>Configurar e-mail e WhatsApp da filial · <?= $regra['canais']?'Ativados conforme seleção':'Desligados' ?></summary>
<p>Configuração de toda a filial. Cada funcionário recebe apenas seus avisos. Os gestores escolhidos recebem também os da equipe.</p>
<form method="post" class="gein-form-stack" data-confirm="Salvar as regras de envio automático para toda a filial?">
<?php $hidden() ?><input type="hidden" name="config_avisos" value="1">
<fieldset><legend>1. Quando lembrar?</legend>
<label>Dias antes do vencimento, separados por vírgulas
<input name="prazos" required value="<?= $e(implode(', ',$regra['prazos'])) ?>"></label>
<small>Use 0 para avisar no dia do vencimento. Se algum prazo já passou, usamos apenas o mais recente.</small>
<label>Após vencer, repetir a cada quantos dias?
<input type="number" min="0" max="365" name="repetir" required value="<?= (int)$regra['repetir'] ?>"></label>
<small>Use 0 para parar no vencimento. Registrar a renovação encerra os lembretes anteriores.</small>
</fieldset>
<fieldset><legend>2. Quem deve receber?</legend>
<?php foreach (['pessoa'=>'Funcionário','gestor'=>'Gestores selecionados'] as $grupo=>$titulo): ?>
<div><strong><?= $titulo ?></strong>
<?php foreach (['email'=>'E-mail','whatsapp'=>'WhatsApp'] as $canal=>$rotulo): ?>
<label><input type="checkbox" name="canais[<?= $grupo ?>][<?= $canal ?>]" value="1" <?= in_array($canal,$regra['canais'][$grupo] ?? [],true)?'checked':'' ?>> <?= $rotulo ?></label>
<?php endforeach ?></div><?php endforeach ?>
<small>Para pausar os envios, desmarque todos os canais e salve. Confira o SMTP e a Evolution API em <a href="/integracoes">Integrações</a>.</small>
</fieldset>
<fieldset><legend>3. Confira os contatos</legend>
<p>O e-mail vem do cadastro do usuário. Informe números autorizados com DDD. Apenas o dono e quem pode consultar cursos da filial podem receber como gestores.</p>
<div class="avisos-equipe">
<?php foreach ($pessoas as $uid=>$u): ?>
<div><strong><?= $e($u['nome']) ?></strong> · <?= $e($u['email']) ?>
<?php if ($u['gestor']): ?><label><input type="checkbox" name="gestores[]" value="<?= $uid ?>" <?= in_array($uid,$regra['gestores'])?'checked':'' ?>> Receber como gestor</label><?php endif ?>
<label>WhatsApp<input type="tel" name="telefones[<?= $uid ?>]" value="<?= $e($regra['telefones'][$uid] ?? '') ?>" placeholder="(27) 99999-9999"></label></div>
<?php endforeach ?>
</div></fieldset>
<button class="gein-btn">Salvar lembretes da filial</button>
</form>
<p>Com as regras salvas, há <?= $previa['previstos'] ?> envios previstos e <?= $previa['pendentes'] ?> sem contato ou canal ativo. A prévia não envia mensagens.</p>
<?php if ($recentes): ?><details><summary>Últimos 20 envios e pendências</summary>
<?php foreach ($recentes as $linha): ?><p><?= date('d/m H:i',strtotime($linha['atualizado'])) ?> · <?= $e($linha['nome']) ?> · <?= $e($linha['descricao']) ?> · <?= $e($linha['canal']) ?> · <?= $e($linha['estado']) ?> (<?= (int)$linha['tentativas'] ?>)</p><?php endforeach ?>
</details><?php endif ?>
</details>
