<?php
use App\Services\VerbasFolha;
$e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$dinheiro=static fn($v)=>'R$ '.number_format($v/100,2,',','.');
$empresa=$resumo['empresa'] ?? $empresaInfo;
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Holerites · <?= $mes ?></title>
<style>
*{box-sizing:border-box}body{font:15px/1.5 system-ui;color:#162f43;background:#edf3f6;margin:0}
main{max-width:780px;margin:auto;padding:16px}article{background:white;padding:5%;margin:18px 0;overflow-wrap:anywhere}
header,footer{border-top:4px solid #007364;padding-top:14px}h1{font-size:1.4rem;margin:6px 0}h2{font-size:1.1rem}
button{font:inherit;border:0;border-radius:8px;color:white;background:#00695e;padding:12px;cursor:pointer}
table{width:100%;border-collapse:collapse}th,td{padding:9px 3px;text-align:right;border-bottom:1px solid #d4dedf}
th:first-child,td:first-child{text-align:left}strong{display:block;text-align:right;font-size:1.3rem;padding:14px 0}
small{color:#43576a}footer{border-width:1px;font-size:.9rem}
@media(max-width:500px){body{font-size:13px}main{padding:6px}article{padding:10px}th,td{padding:7px 2px}}
@page{size:A4;margin:14mm}
@media print{body{background:white;font-size:10pt}main,article{margin:0;padding:0;max-width:none}nav{display:none}article+article{break-before:page}tr,footer{break-inside:avoid}}
</style></head>
<body><main>
<nav><button onclick="window.print()">Imprimir ou salvar em PDF</button> <small>Confira o destinatário antes de compartilhar.</small></nav>
<?php foreach ($recibos as $id=>$r): [$mais,$menos]=VerbasFolha::linhas($r); ?>
<article>
<header>
<small><?= isset($resumo['fechado'])?'Fechamento #'.(int)$resumo['fechado']:'PRÉVIA · MÊS EM ABERTO' ?></small>
<h1>Demonstrativo de pagamento · <?= date('m/Y',strtotime($mes.'-01')) ?></h1>
<?= $e($empresa['razao_social'] ?? '') ?> · <?= $e($empresa['documento'] ?? '') ?><br>
Filial · <?= $e($empresa['filial'] ?? $filial) ?>
</header>
<h2><?= $e($r['nome']) ?> · #<?= (int)$id ?></h2>
<p>Salário de referência <?= $dinheiro($r['cfg']['salario']) ?> · Horas extras pagáveis <?= intdiv($r['extras'],3600) ?>h <?= intdiv($r['extras']%3600,60) ?>min · Faltas <?= (int)$r['faltas'] ?></p>
<table><thead><tr><th>Descrição</th><th>Proventos</th><th>Descontos</th></tr></thead>
<tbody>
<?php foreach ($mais as $nome=>$valor): ?><tr><td><?= $e($nome) ?></td><td><?= $dinheiro($valor) ?></td><td></td></tr><?php endforeach ?>
<?php foreach ($menos as $nome=>$valor): ?><tr><td><?= $e($nome) ?></td><td></td><td><?= $dinheiro($valor) ?></td></tr><?php endforeach ?>
<tr><th>Total</th><th><?= $dinheiro($r['bruto']) ?></th><th><?= $dinheiro($r['descontos']) ?></th></tr>
</tbody></table>
<strong>Líquido <?= $dinheiro($r['liquido']) ?></strong>
<footer>
<?php if (isset($r['verbas'])): ?>
Base FGTS <?= $dinheiro($r['verbas']['baseFgts']) ?> · Depósito (<?= (int)$r['verbas']['taxa'] ?>%) <?= $dinheiro($r['fgts']) ?> · Multa <?= $dinheiro($r['multa']) ?>
<?php else: ?>Fechamento anterior ao cálculo do FGTS.<?php endif ?>
<p>Documento interno de conferência. Não comprova pagamento ou recolhimento.</p>
</footer></article>
<?php endforeach ?>
</main></body></html>
