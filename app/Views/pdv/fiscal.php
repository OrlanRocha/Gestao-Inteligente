<?php use App\Core\Auth;
$e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); ?>
<div class="ponto folha">
<section class="gein-card">
<h2>Notas e cupons fiscais</h2>
<p>Use o XML processado com o protocolo da SEFAZ. A importação verifica a assinatura, o emitente e o valor. Confirme a situação atual na SEFAZ antes da entrega ao cliente.</p>
<?php if (Auth::canEdit('fiscal')): ?>
<form method="post" enctype="multipart/form-data" class="gein-form-stack">
<input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>"><input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
<label>1. Escolha a venda paga<select name="pedido" required><option value="">Selecione</option>
<?php foreach ($vendas as $v): ?><option value="<?= (int)$v['id'] ?>" <?= $pedido===$v['id']?'selected':'' ?>><?= $e($v['numero_pedido']) ?> · R$ <?= number_format((float)$v['total'],2,',','.') ?></option><?php endforeach ?>
</select></label>
<label>2. Selecione a NF-e (55) ou NFC-e (65)<input type="file" required name="nota" accept=".xml"></label>
<button class="gein-btn">3. Conferir e vincular XML</button>
</form>
<?php if ($ambiente): ?>
<details><summary>Emitir pela SEFAZ · <?= $ambiente===1?'PRODUÇÃO':'HOMOLOGAÇÃO' ?></summary>
<form method="post" enctype="multipart/form-data" class="gein-form-stack" data-confirm="Assinar e transmitir a nota para a SEFAZ?">
<input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>"><input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
<input type="hidden" name="emitir" value="<?= $ambiente ?>">
<label>Venda<select name="pedido" required><option value="">Escolha a venda</option>
<?php foreach ($vendas as $v): ?><option value="<?= (int)$v['id'] ?>"><?= $e($v['numero_pedido']) ?> · R$ <?= number_format((float)$v['total'],2,',','.') ?></option><?php endforeach ?></select></label>
<label>XML da venda com tributação preenchida, sem assinatura<input type="file" required name="nota" accept=".xml"></label>
<label><input type="checkbox" name="confirme" required> Conferi os itens, impostos e destinatário. Autorizo o envio em <?= $ambiente===1?'produção com valor fiscal':'teste' ?>.</label>
<button class="gein-btn">Assinar e transmitir</button>
</form></details>
<?php else: ?><p>Envio à SEFAZ indisponível. O responsável pela instalação deve configurar a emissão desta unidade.</p><?php endif ?>
<?php endif ?>
<?php foreach ($pendentes as $pend): ?><p style="overflow-wrap:anywhere">Pedido #<?= (int)$pend['pedido'] ?> · <?= $pend['retorno']?'Retorno para conferir':'Sem retorno' ?> · Consulte na SEFAZ a chave <?= $e($pend['chave']) ?>. Reenvio bloqueado.</p><?php endforeach ?>
</section>
<section class="gein-card"><h3>Últimos documentos desta unidade</h3>
<?php if (!$notas): ?>Nenhum XML vinculado.<?php endif ?>
<?php foreach ($notas as $n): ?><div class="folha-linha">
<span><?= $e($n['numero_pedido']) ?> · <?= substr($n['chave'],20,2)==='65'?'NFC-e':'NF-e' ?> · <?= (int)$n['ambiente']===2?'TESTE · Sem valor fiscal':'Produção' ?>
<?= $n['status']==='cancelado'?' · Venda cancelada, confira o cancelamento fiscal':'' ?></span>
<a href="/fiscal?xml=<?= (int)$n['id'] ?>">XML</a>
<a class="gein-btn secondary" href="/fiscal?pdf=<?= (int)$n['id'] ?>">Baixar DANFE em PDF</a></div><?php endforeach ?>
</section></div>
