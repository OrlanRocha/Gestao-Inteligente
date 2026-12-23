<?php
declare(strict_types=1);

use App\Core\Empresas;
use App\Services\ProvisionarEmpresa;

if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../app/autoload.php';
$c = (require __DIR__.'/../app/Config/config.php')['database'];
$d = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$id = $d['id'] ?? '';
$arquivo = __DIR__.'/../app/Config/empresas.local.json';
$lock = fopen($arquivo.'.lock','c');
if (!flock($lock, LOCK_EX)) exit(1);
$lista = is_file($arquivo) ? json_decode(file_get_contents($arquivo), true, flags: JSON_THROW_ON_ERROR)
    : ['principal'=>['database'=>$c['database'],'url'=>$d['principal'] ?? '', 'aliases'=>$d['aliases_principal'] ?? []]];
if (isset($lista[$id])) throw new DomainException('Empresa já cadastrada.');
$lista[$id] = array_intersect_key($d,array_flip(['url','database','username','password']));
$tmp = tempnam(dirname($arquivo),'novo-');
try {
    chmod($tmp,0600);
    file_put_contents($tmp,json_encode($lista,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    if (!Empresas::carregar($tmp,$c['database'],null,$id)) exit(1);
    $b = Empresas::banco($c);
    $pdo = new PDO("mysql:host={$b['host']};port={$b['port']};dbname={$b['database']};charset=utf8mb4",
        getenv('GEIN_DDL_USER') ?: $b['username'],getenv('GEIN_DDL_PASSWORD') !== false
        ? getenv('GEIN_DDL_PASSWORD') : $b['password'],$b['options']);
    ProvisionarEmpresa::criar($pdo,$d);
    $app = App\Core\Database::connection();
    $app->query('SELECT gein_unidade(), COUNT(*) FROM uo_estoque')->fetch();
    if (!rename($tmp,$arquivo)) throw new RuntimeException('Falha ao publicar cadastro.');
    echo "Empresa cadastrada.\n";
} finally {
    if (is_file($tmp)) unlink($tmp);
    fclose($lock);
}
