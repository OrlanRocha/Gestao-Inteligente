<?php
declare(strict_types=1);

use App\Core\Database;
use App\Pagamentos\Cobrancas;

if (PHP_SAPI!=='cli') {
    exit;
}
require __DIR__.'/../app/autoload.php';
$config = require __DIR__.'/../app/Config/config.php';
date_default_timezone_set($config['app']['timezone'] ?? 'America/Sao_Paulo');
if (!\App\Core\Empresas::carregar(__DIR__.'/../app/Config/empresas.local.json',
    $config['database']['database'], null, $argv[2] ?? 'principal')) exit(2);
$db = Database::connection();
if (($argv[1] ?? '') !== $db->query('SELECT DATABASE()')->fetchColumn()) {
    fwrite(STDERR,"Informe o nome da base configurada como primeiro argumento.\n");
    exit(2);
}
// A tarefa existente sem segundo argumento percorre o catálogo. Cada filho
// inicia um processo para não reutilizar conexões ou caches de outra empresa.
$falha = false;
if (!isset($argv[2])) {
    foreach (\App\Core\Empresas::urls() as $id => $url) {
        if ($id === 'principal') continue;
        $b = \App\Core\Empresas::banco($config['database'], $id);
        $proc = proc_open([PHP_BINARY, __FILE__, $b['database'], $id],
            [0=>STDIN,1=>STDOUT,2=>STDERR], $pipes);
        if (!$proc || proc_close($proc) !== 0) {
            fwrite(STDERR, "Falha na fila de $id.\n");
            $falha = true;
        }
    }
}
exit((new Cobrancas($db))->processarFila() || $falha ? 1 : 0);
