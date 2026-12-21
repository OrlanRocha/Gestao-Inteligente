<section class="gein-card">
<h3>Assinatura mensal · Mercado Pago</h3>
<p>R$ <?= number_format($contrato['valor'] ?? $valorAtual,2,',','.') ?> por mês · <?= htmlspecialchars($contrato['ambiente'] ?? $ambiente) ?></p>
<form action="/meu-plano/recorrencia" method="post" class="gein-inline">
<input type="hidden" name="csrf" value="<?= $csrfToken ?>">
<?php if (!$contrato): ?>
<label>E-mail do pagador<input type="email" name="email" required></label>
<button name="acao" value="criar" class="gein-btn">Preparar assinatura</button>
<small>Autorize no Mercado Pago para iniciar os débitos mensais.</small>
<?php else: ?>
<strong><?= ['criando'=>'Em criação','pending'=>'Aguardando autorização','authorized'=>'Ativa','paused'=>'Pausada'][$contrato['estado']] ?></strong>
<?php if ($contrato['proximo_debito'] && $contrato['estado']==='authorized'): ?>
<span>Próximo débito em <?= date('d/m/Y',strtotime($contrato['proximo_debito'])) ?></span>
<?php endif ?>
<?php if ($contrato['link']): ?><a class="gein-btn" href="<?= htmlspecialchars($contrato['link']) ?>" rel="noreferrer">Autorizar no Mercado Pago</a><?php endif ?>
<input type="hidden" name="chave" value="<?= htmlspecialchars($contrato['chave']) ?>">
<?php if ($contrato['contrato']): ?>
<button class="gein-btn secondary" name="acao" value="consultar">Atualizar</button>
<?php if ($contrato['estado']==='authorized'): ?><button class="gein-btn secondary" name="acao" value="paused">Pausar</button><?php endif ?>
<?php if ($contrato['estado']==='paused'): ?><button class="gein-btn" name="acao" value="authorized">Retomar débitos</button><?php endif ?>
<button class="gein-btn danger" name="acao" value="cancelled" onclick="return confirm('Encerrar os próximos débitos e manter o período pago?')">Cancelar recorrência</button>
<?php else: ?><small>Aguardando confirmação. Confira a referência <?= htmlspecialchars($contrato['chave']) ?> no provedor.</small><?php endif ?>
<?php endif ?>
</form></section>
