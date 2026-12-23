<?php
use App\Core\{Auth,Icon};

$acoes=[
    'pos'=>['/pos','Vender','cash-register'],
    'caixa'=>['/caixa','Caixa','wallet'],
    'estoque'=>['/estoque','Estoque','boxes'],
    'delivery'=>['/delivery','Entregas','truck'],
    'loja'=>['/loja?uo='.Auth::unidade(),'Cardápio','store'],
];
?>
<div class="op-heading">
    <div><small><?= htmlspecialchars($lojaNome,ENT_QUOTES,'UTF-8') ?> · <a href="/rede" title="Trocar unidade"><?= $unidadeAtual ?></a></small>
    <h1><?= htmlspecialchars(match($path){
        '/pos','/pdv'=>'Ponto de venda','/delivery'=>'Entregas','/caixa'=>'Caixa',
        '/estoque'=>'Estoque','/produtos'=>'Produtos do cardápio','/dashboard','/painel'=>'Visão geral',
        default=>$breadcrumbTitle
    },ENT_QUOTES,'UTF-8') ?></h1></div>
    <?php if (Auth::isDono()): ?><a class="op-guide" href="/dashboard#primeiros-passos">Guia da loja</a><?php endif ?>
</div>
<nav class="op-nav" aria-label="Tarefas da unidade">
<?php foreach ($acoes as $perm=>[$destino,$texto,$icone]): if (!Auth::can($perm)) continue; ?>
    <a href="<?= $destino ?>" <?= $perm==='loja'?'target="_blank" rel="noopener"':'' ?>
        <?= ($path===$destino || ($path==='/pdv' && $perm==='pos'))?'aria-current="page"':'' ?>><?= Icon::svg($icone) ?><?= $texto ?></a>
<?php endforeach ?>
</nav>
