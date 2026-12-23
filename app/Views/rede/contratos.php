<?php foreach ($empresas as $id=>$item):
$campos=$csrf.'<input type="hidden" name="empresa_id" value="'.$e($id).'">';
$suspensa=($item['situacao'] ?? '')==='suspenso';
?>
<details class="saas-empresa operacao" id="empresa-<?= $e($id) ?>">
<summary><?= $e($item['nome_fantasia'] ?? $id) ?></summary>
<p><a href="<?= $e($item['url']) ?>/plataforma"><?= $e($item['url']) ?> ↗</a></p>
<?php if (isset($item['planos'])): ?>
<h3>Contrato</h3>
<p>Ao salvar, os recursos e a mensalidade mudam imediatamente. Nenhuma cobrança será enviada agora.</p>
<form method="post" action="<?= $rota ?>" class="saas-form">
<?= $campos ?><label>Plano mensal<select name="plano" required>
<?php foreach ($item['planos'] as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $item['plano_id']==$p['id']?'selected':'' ?>><?= $e($p['nome']) ?> — R$ <?= number_format((float)$p['valor_mensal'],2,',','.') ?></option><?php endforeach ?>
</select></label>
<label>Próximo vencimento<input type="date" name="vencimento" value="<?= $e($item['vencimento']) ?>" required></label>
<button class="gein-btn" name="acao" value="contrato">Salvar contrato</button>
</form>
<form method="post" action="<?= $rota ?>" class="gein-inline" data-pergunta="<?= $suspensa?'Liberar o acesso da equipe de ':'Bloquear o acesso da equipe e novos pedidos de ' ?><?= $e($item['nome_fantasia']) ?>?">
<?= $campos ?><button class="gein-btn <?= $suspensa?'':'saas-alerta' ?>" name="acao" value="<?= $suspensa?'ativar':'suspender' ?>"><?= $suspensa?'Reativar empresa':'Suspender empresa' ?></button>
<span>A suspensão preserva os dados e não cancela cobranças recorrentes.</span></form>
<?php endif ?>
<?php if ($id!=='principal'): ?>
<h3>Endereço da empresa</h3>
<form method="post" action="<?= $rota ?>" class="saas-form" data-pergunta="Trocar o endereço? O link anterior deixará de funcionar. Confira também os webhooks.">
<?= $campos ?><label>Nova URL autorizada<input type="url" name="url" required value="<?= $e($item['url']) ?>"></label>
<button class="gein-btn secondary" name="acao" value="dominio">Trocar endereço</button></form>
<?php endif ?>
<h3>Autorizar diagnóstico</h3>
<p>O atendente poderá consultar o estado do plano, da loja e do pagamento online, além do número de filiais e chamados. Cada consulta fica registrada.</p>
<?php if (array_filter($suporte,fn($u)=>$u['ativo'])): ?>
<form method="post" action="<?= $rota ?>" class="saas-form">
<?= $campos ?><label>Atendente<select name="atendente" required><option value="">Escolha uma pessoa</option>
<?php foreach ($suporte as $u): if (!$u['ativo']) continue; ?><option value="<?= (int)$u['id'] ?>"><?= $e($u['nome']) ?></option><?php endforeach ?>
</select></label>
<label>Tempo de acesso<select name="minutos"><?php foreach ([15,30,60] as $min): ?><option value="<?= $min ?>"><?= $min ?> minutos</option><?php endforeach ?></select></label>
<label>Motivo<input name="motivo" required minlength="5" maxlength="240" placeholder="Ex. Verificar loja pausada"></label>
<button class="gein-btn" name="acao" value="autorizar">Autorizar consulta</button></form>
<?php else: ?><a href="#equipe-suporte">Cadastre um atendente primeiro</a><?php endif ?>
</details>
<?php endforeach ?>
