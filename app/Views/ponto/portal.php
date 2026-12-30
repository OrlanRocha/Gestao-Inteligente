<?php use App\Core\Auth; ?>
<div class="ponto folha">
<section class="gein-card">
<h2>Meu portal</h2>
<form method="get" class="ponto-filtros"><label>Escolha o mês <input type="month" name="mes" required value="<?= $mes ?>"></label>
<button class="gein-btn">Consultar</button></form>
<?php if (Auth::can('meu_holerite')): ?>
<h3>Meu holerite</h3>
<?php if ($resumo): ?><a class="gein-btn" target="_blank" rel="noopener" href="/portal?mes=<?= $mes ?>&amp;imprimir=1">Ver e imprimir holerite</a>
<?php else: ?><p>Ainda não há holerite fechado para este mês nesta filial.</p><?php endif; endif ?>
</section><section class="gein-card"><h3>Meu ponto</h3>
<?php if (!$ponto): ?><p>Nenhuma entrada neste mês.</p><?php endif ?>
<?php foreach ($ponto as $r): ?><p><?= date('d/m H:i',strtotime($r['inicio'])) ?> → <?= $r['fim']?date('d/m H:i',strtotime($r['fim'])):'Em andamento' ?></p><?php endforeach ?>
<?php if (Auth::can('ponto')): ?><a href="/ponto" class="gein-btn secondary">Registrar ponto</a><?php endif ?>
</section></div>
