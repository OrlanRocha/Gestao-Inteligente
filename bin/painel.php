<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../app/autoload.php';
$config=require __DIR__.'/../app/Config/config.php';
date_default_timezone_set($config['app']['timezone']);
$c=$config['database'];
if (!getenv('GEIN_DDL_USER') || ($argv[1] ?? '')!==$c['database']) exit(2);
$c['username']=getenv('GEIN_DDL_USER');
$c['password']=(string)getenv('GEIN_DDL_PASSWORD');
$arquivo=__DIR__.'/../app/Config/empresas.local.json';
if (!is_file($arquivo) || !App\Core\Empresas::carregar($arquivo,$c['database'],null)) exit(2);
$db=new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4",
    $c['username'],$c['password'],$c['options']);
exit((new App\Services\FilaEmpresas($db,$c,$arquivo))->executar());
