<?php
declare(strict_types=1);

use App\Core\Empresas;
use App\Services\ProvisionarEmpresa;
use App\Models\UserModel;

require __DIR__.'/../app/autoload.php';
function validarEmpresa(bool $ok,string $msg): void {
    if (!$ok) throw new RuntimeException($msg);
    echo "OK $msg\n";
}

$lista=['principal'=>['url'=>'https://sede.example']];
$tmp=tempnam(sys_get_temp_dir(),'gein');
$bancos=[];
try {
    foreach (['norte','sul'] as $id) {
        $nome='gein_test_'.bin2hex(random_bytes(8));
        $db=new PDO('mysql:host=127.0.0.1;charset=utf8mb4',getenv('TEST_USER') ?: 'root',getenv('TEST_PASSWORD') ?: '');
        $db->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        $db->exec("CREATE DATABASE $nome CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $bancos[$nome]=$db;
        $db->exec("USE $nome");
        $lista[$id]=['url'=>"https://$id.example",'database'=>$nome,'username'=>'teste','password'=>'teste'];
        ProvisionarEmpresa::criar($db,['empresa'=>$id,'responsavel'=>'Dono','documento'=>'123',
            'email'=>'dono@example.org','admin'=>'admin@example.org','senha'=>bin2hex(random_bytes(12)),
            'senha_admin'=>bin2hex(random_bytes(12)),'plano'=>$id==='norte'?1:2]);
        validarEmpresa((bool)(new UserModel($db))->contaDaInstalacao(2) &&
            !$db->query('SELECT COUNT(*) FROM uo_estoque')->fetchColumn(),"$id sem estoque de demonstração e com dono válido");
    }
    file_put_contents($tmp,json_encode($lista));
    validarEmpresa(!Empresas::carregar($tmp,'principal','fora.example'),'domínio desconhecido recusado');
    $pastas=[];
    foreach (['norte','sul'] as $id) {
        validarEmpresa(Empresas::carregar($tmp,'principal',"$id.example:8300") &&
            Empresas::prefixo()==='EMPRESA_'.strtoupper($id).'_', "credenciais de $id");
        $pastas[]=Empresas::uploads();
        $db=$bancos[Empresas::banco([])['database']];
        validarEmpresa($db->query('SELECT nome_fantasia FROM empresa')->fetchColumn()===$id,"roteamento de $id");
        if ($id==='norte') {
            $db->exec("INSERT INTO filiais(lojista_id,nome,endereco) VALUES(1,'Centro','Rua A')");
            $db->exec("INSERT INTO pagamentos_plano(assinatura_id,valor,referencia) VALUES(1,10,'teste-norte')");
            $db->exec("UPDATE assinaturas SET status='suspensa'");
            $db->exec("UPDATE empresa SET loja_pausada=1");
        }
    }
    validarEmpresa($pastas[0]!==$pastas[1] && !$db->query('SELECT COUNT(*) FROM filiais')->fetchColumn()
        && !$db->query('SELECT COUNT(*) FROM pagamentos_plano')->fetchColumn()
        && !$db->query('SELECT loja_pausada FROM empresa')->fetchColumn()
        && $db->query("SELECT status FROM assinaturas WHERE plano_id=2")->fetchColumn()==='ativa',
        'arquivos, filiais, faturamento, configurações e contrato isolados');
    require __DIR__.'/jornada.php';
    testarJornada($bancos[$lista['norte']['database']]);
    require __DIR__.'/folha.php';
    testarFolha($bancos[$lista['norte']['database']]);
    require __DIR__.'/painel.php';
    $lista['sul']['database']=$lista['norte']['database'];
    file_put_contents($tmp,json_encode($lista));
    try {
        Empresas::carregar($tmp,'principal','norte.example');
        throw new LogicException('Banco compartilhado aceito.');
    } catch (RuntimeException) { echo "OK banco duplicado recusado\n"; }
} finally {
    foreach ($bancos as $nome=>$db) $db->exec("DROP DATABASE $nome");
    unlink($tmp);
}
