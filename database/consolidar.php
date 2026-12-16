<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);
array_splice($files, 1, 0, glob(__DIR__ . '/seeds/*.sql'));
$sql = "-- Gerado por php database/consolidar.php\n";
foreach ($files as $file) {
    $sql .= "\n-- " . basename($file) . "\n" . trim(str_replace("\r\n", "\n", file_get_contents($file))) . "\n";
}
$destino = __DIR__ . '/bancoGestaoInteligente.sql';
if (in_array('--check', $argv, true)) {
    if (str_replace("\r\n", "\n", file_get_contents($destino)) !== $sql) {
        throw new RuntimeException('Execute php database/consolidar.php para atualizar o SQL.');
    }
} elseif (file_put_contents($destino, $sql) === false) {
    throw new RuntimeException('Falha ao gravar SQL.');
}
