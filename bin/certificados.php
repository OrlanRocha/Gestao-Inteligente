<?php
declare(strict_types=1);

use App\Core\{Database,Empresas};
use App\Models\RedeModel;
use App\Services\AvisosCursos;

if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../app/autoload.php';
$config=require __DIR__.'/../app/Config/config.php';
date_default_timezone_set($config['app']['timezone']);
$modo=$argv[1] ?? '--simular';
if (!in_array($modo,['--simular','--enviar'],true)) exit(2);
$catalogo=__DIR__.'/../app/Config/empresas.local.json';
$base=$config['database']['database'];
if (!Empresas::carregar($catalogo,$base,null)) exit(2);
$falha=false;
foreach (array_keys(Empresas::urls() ?: ['principal'=>'']) as $id) {
    try {
        Database::reset();
        if (!Empresas::carregar($catalogo,$base,null,$id)) throw new RuntimeException();
        $db=Database::connection();
        $servico=new AvisosCursos($db);
        foreach ((new RedeModel($db))->unidades() as $uo=>$nome) {
            try {
                $db->exec('SET @gein_uo='.(int)$uo);
                $resultado=$servico->executar($modo==='--simular');
                echo "$id / $uo ".json_encode($resultado).PHP_EOL;
                if ($resultado['falhas']) $falha=true;
            } catch (Throwable $e) {
                fwrite(STDERR,"Erro na unidade $uo de $id (".get_class($e).").\n");
                $falha=true;
            }
        }
    } catch (Throwable $e) {
        fwrite(STDERR,"Falha na empresa $id (".get_class($e).").\n");
        $falha=true;
    }
}
exit($falha?1:0);
