<?php use App\Core\Auth;
[$classe,$estado]=$curso['situacao'];
$base=$portal?'':'/pessoal?aba=cursos&amp;pessoa='.(int)$id;
?>
<article class="ficha-curso">
<span class="selo <?= $classe ?>"><?= $estado ?></span>
<strong><?= $e($curso['descricao']) ?></strong>
<div><?= $e($curso['instituicao']) ?> · <?= intdiv($curso['minutos'],60) ?>h <?= $curso['minutos']%60 ?>min</div>
<div>Conclusão em <?= date('d/m/Y',strtotime($curso['inicio'])) ?>
<?= $curso['fim']?' · Validade até '.date('d/m/Y',strtotime($curso['fim'])):'' ?></div>
<?php if ($curso['competencias']): ?><div>Competências · <?= $e($curso['competencias']) ?></div><?php endif ?>
<?php if ($curso['codigo_certificado']): ?><div>Código · <?= $e($curso['codigo_certificado']) ?></div><?php endif ?>
<?php if ($curso['pdf']): ?>
<a class="gein-btn secondary" href="<?= $portal?'/portal?certificado=':$base.'&amp;arquivo=' ?><?= (int)$curso['id'] ?>">Baixar certificado</a>
<?php else: ?>Sem PDF anexado<?php endif ?>
<?php if (!$portal && $estado!=='Renovado' && Auth::canEdit('dp_cursos')): ?>
<a href="<?= $base ?>&amp;renovar=<?= (int)$curso['id'] ?>#dp-guia">Registrar renovação</a>
<?php endif ?>
</article>
