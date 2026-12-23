<?php
$e = static fn($v)=>htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$estado = $c['motivo'] ? 'revisao' : $c['estado'];
$pix = $c['canal']==='pix';
$limite = (int)(($pix || $estado==='analise') ? $c['vencimento'] : $c['limite']);
$ativo = in_array($estado,['criando','pendente','analise'],true);
$titulos = ['criando'=>'Escolha confirmada','pendente'=>'Aguardando pagamento','analise'=>'Aguardando o provedor',
    'expirado'=>'Prazo encerrado','cancelado'=>'Pagamento cancelado','simulado'=>'Teste aprovado',
    'revisao'=>'Pagamento em conferência','pago'=>'Pagamento confirmado'];
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Pagamento · GEIN</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f1f5f3;color:#14382e;font:16px/1.5 system-ui}
main{max-width:490px;margin:5vh auto;padding:30px;background:white;border-radius:20px;box-shadow:0 12px 45px #14382e12}
header,footer{display:flex;justify-content:space-between;gap:1em;flex-wrap:wrap}header{color:#176749;font-weight:700}h1{font-size:1.4rem;margin:30px 0 6px}
strong{font-size:2rem}section{padding:16px;background:#edf7f1;border-radius:12px;margin:18px 0}
small,footer{color:#4f695f;font-size:.88rem}a{color:#176749}button,.btn,input,textarea{display:block;border-radius:10px;padding:14px;width:100%;font:inherit;margin:12px 0}
button,.btn{background:#126440;color:#fff;font-weight:650;text-align:center;border:0;text-decoration:none;cursor:pointer}
input,textarea{border:1px solid #bbcfc5}img{display:block;max-width:100%;margin:auto}footer{border-top:1px solid #dae5de;margin-top:24px;padding-top:16px}
@media(max-width:520px){main{margin:12px;padding:22px}}
</style></head><body><main>
<header><span>GEIN</span><span>Mercado Pago</span></header>
<?php if ($c['ambiente']==='teste'): ?><section>Ambiente de teste. A simulação não libera pedidos ou assinaturas.</section><?php endif ?>
<h1><?= $titulos[$estado] ?></h1>
<div><?= $e($c['descricao']) ?></div><strong>R$ <?= number_format($c['valor'],2,',','.') ?></strong>
<?php if ($ativo): ?>
<section>
    <?= $estado==='analise' || $pix && $estado!=='criando'?'Vencimento do pagamento':'Prazo para iniciar' ?>
    <b><?= date('d/m/Y H:i',$limite) ?></b><br><span id="tempo" role="timer"></span>
</section>
<p id="erro" role="status"><?= $e($erro) ?></p>
<div id="acoes" <?= $limite<=time()?'hidden':'' ?>>
<?php if ($estado==='criando'): ?>
    <form method="post" action="/pagar/<?= $c['chave'] ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="acao" value="iniciar">
        <?php if ($pix): ?><label>E-mail do pagador<input type="email" name="email" required autocomplete="email"></label><?php endif ?>
        <button><?= $pix?'Gerar QR Code Pix':'Preparar Checkout Pro' ?></button>
    </form>
<?php elseif ($pix && $c['codigo']): ?>
    <?php if ($c['imagem']): ?><img alt="QR Code Pix" width="245" src="data:image/png;base64,<?= $e($c['imagem']) ?>"><?php endif ?>
    <textarea aria-label="Pix Copia e Cola" readonly id="codigo"><?= $e($c['codigo']) ?></textarea>
    <button id="copiar">Copiar código Pix</button>
<?php elseif ($estado==='pendente' && $c['link']): ?>
    <a class="btn" rel="noreferrer" href="<?= $e($c['link']) ?>">Pagar no Mercado Pago</a>
    <small>Confira os meios disponíveis e o vencimento do boleto ou Pix no checkout.</small>
<?php endif ?>
</div>
<p>Esta página verifica o pagamento automaticamente. Guarde o link para retomar.</p>
<script>
const inicio = performance.now(), prazo = <?= $limite-time() ?>;
const erro = document.getElementById('erro');
function relogio() {
    const n = Math.max(0, prazo - Math.floor((performance.now()-inicio)/1000));
    document.getElementById('tempo').textContent = n ? [Math.floor(n/3600), Math.floor(n/60)%60,n%60].map(i=>String(i).padStart(2,'0')).join(':') : 'Prazo encerrado. Aguardando conferência final.';
    if (!n) document.getElementById('acoes').hidden = true;
}
relogio();
setInterval(relogio,1000);
document.getElementById('copiar')?.addEventListener('click',async e=>{
    const campo = document.getElementById('codigo');
    campo.select();
    try { await navigator.clipboard.writeText(campo.value); e.target.textContent='Copiado'; }
    catch { e.target.textContent='Código selecionado. Copie manualmente.'; }
});
async function consultar(){
    try {
        const res = await fetch(location.pathname,{method:'POST',headers:{Accept:'application/json'},
            body:new URLSearchParams({csrf:<?= json_encode($csrfToken) ?>,acao:'consultar'})});
        const d = await res.json();
        if (!res.ok || !d.estado) throw new Error();
        if (d.estado!==<?= json_encode($estado) ?> || Number(d.vencimento)!==<?= (int)$c['vencimento'] ?>) {
            location.replace(location.pathname); return;
        }
        if (d.erro) erro.textContent=d.erro;
    } catch { erro.textContent='Atualização indisponível. Recarregue a página para conferir.'; }
    setTimeout(consultar,10000);
}
setTimeout(consultar,3000);
</script>
<?php elseif ($estado==='pago'): ?>
    <p><?= $c['finalidade']==='plano'?'Assinatura atualizada por 30 dias.':'Recebimento registrado.' ?></p>
    <?php if ($c['finalidade']==='venda'): ?>
        <a class="btn" href="/loja/pedido/<?= rawurlencode($numeroPedido) ?>">Acompanhar pedido</a>
    <?php endif ?>
<?php elseif ($estado==='revisao'): ?><p>Procure o responsável antes de tentar pagar novamente.</p>
<?php elseif ($estado!=='simulado'): ?><p>Se você já pagou, confirme com o responsável antes de gerar outra cobrança.</p><?php endif ?>
<?php if (\App\Core\Auth::isSuperAdmin() && $c['finalidade']==='plano' && $ativo): ?>
    <label>Link para o lojista<input readonly onclick="this.select()" value="<?= $e(rtrim((string)\App\Core\Empresas::url('GEIN_PUBLIC_URL'),'/').'/pagar/'.$c['chave']) ?>"></label>
<?php endif ?>
<footer><span><?= $pix?'Pix':'Checkout Pro' ?></span>
<a href="<?= $c['finalidade']==='plano'?'/meu-plano':'/loja' ?>">Voltar</a></footer>
</main></body></html>
