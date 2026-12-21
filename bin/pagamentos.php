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
$db = Database::connection();
if (($argv[1] ?? '') !== $db->query('SELECT DATABASE()')->fetchColumn()) {
    fwrite(STDERR,"Informe o nome da base configurada como primeiro argumento.\n");
    exit(2);
}
exit((new Cobrancas($db))->processarFila() ? 1 : 0);
