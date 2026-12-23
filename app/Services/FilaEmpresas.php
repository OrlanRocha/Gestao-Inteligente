<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Empresas;
use PDO;
use RuntimeException;

final class FilaEmpresas
{
    public function __construct(private PDO $central, private array $config, private string $arquivo) {}

    public function executar(): int
    {
        if (PHP_SAPI!=='cli') throw new RuntimeException('Processo exclusivo do servidor.');
        $lock=fopen($this->arquivo.'.lock','c');
        if (!flock($lock,LOCK_EX|LOCK_NB)) return 0;
        try {
            $this->central->exec("UPDATE painel_fila SET estado='falhou',dados=NULL WHERE estado='processando'");
            $erro=0;
            foreach ($this->central->query("SELECT * FROM painel_fila WHERE estado='pendente' ORDER BY id LIMIT 5")->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $this->central->prepare("UPDATE painel_fila SET estado='processando' WHERE id=?")->execute([$r['id']]);
                try {
                    $this->publicar($r);
                    $estado='concluido';
                } catch (\Throwable $e) {
                    $erro=1;
                    $estado='falhou';
                    fwrite(STDERR,"Pedido {$r['id']} · ".get_class($e).' '.$e->getCode().' linha '.$e->getLine().PHP_EOL);
                }
                $this->central->prepare('UPDATE painel_fila SET estado=?,dados=NULL WHERE id=?')->execute([$estado,$r['id']]);
            }
            return $erro;
        } finally {
            fclose($lock);
        }
    }

    private function publicar(array $r): void
    {
        $c=$this->config;
        $lista=json_decode(file_get_contents($this->arquivo),true,flags:JSON_THROW_ON_ERROR);
        $id=$r['empresa'];
        $nova=$r['dados']!==null;
        if ($id==='principal' || $nova===isset($lista[$id])) throw new RuntimeException('Empresa inválida.');
        $url=PainelSaas::dominio($r['url']);
        if ($nova) {
            $nome='gein'.bin2hex(random_bytes(10));
            $senha=bin2hex(random_bytes(28));
            $lista[$id]=['database'=>$nome,'username'=>$nome,'password'=>$senha];
        }
        $lista[$id]['url']=$url;
        $tmp=tempnam(dirname($this->arquivo),'novo-');
        try {
            chmod($tmp,0600);
            file_put_contents($tmp,json_encode($lista,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
            if (!Empresas::carregar($tmp,$c['database'],null,$id)) throw new RuntimeException('Domínio inválido.');
            if ($nova) {
                $host=getenv('GEIN_APP_DB_ORIGIN') ?: 'localhost';
                if (!preg_match('/^[a-zA-Z0-9.-]+$/D',$host)) throw new RuntimeException('Origem inválida.');
                $this->central->exec("CREATE DATABASE $nome CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $db=new PDO("mysql:host={$c['host']};port={$c['port']};dbname=$nome;charset=utf8mb4",
                    $c['username'],$c['password'],$c['options']);
                $db->exec("SET time_zone='".date('P')."'");
                ProvisionarEmpresa::instalar($db,json_decode($r['dados'],true,flags:JSON_THROW_ON_ERROR));
                $this->central->exec("CREATE USER '$nome'@'$host' IDENTIFIED BY '$senha'");
                $this->central->exec("GRANT SELECT,INSERT,UPDATE,DELETE,EXECUTE ON $nome.* TO '$nome'@'$host'");
                $app=new PDO("mysql:host={$c['host']};port={$c['port']};dbname=$nome;charset=utf8mb4",$nome,$senha,$c['options']);
                $app->query('SELECT gein_unidade(),COUNT(*) FROM uo_estoque')->fetch();
            }
            if (!rename($tmp,$this->arquivo)) throw new RuntimeException('Erro ao publicar domínio.');
        } finally {
            if (is_file($tmp)) unlink($tmp);
        }
    }
}
