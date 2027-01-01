<?php
declare(strict_types=1);

use App\Services\ProvisionarEmpresa;

if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'cli-server') exit(1);
$root=dirname(__DIR__);
require $root.'/app/autoload.php';
$base=getenv('GEIN_TEST_DB');
if (!preg_match('/^gein_test_[a-f0-9]{16}$/D',(string)$base) || is_file($root.'/app/Config/db.local.php')) exit(2);
if (PHP_SAPI==='cli-server') {
    if (str_starts_with($_SERVER['REQUEST_URI'],'/assets/')) return false;
    foreach (['DB_HOST'=>'127.0.0.1','DB_PORT'=>'3306','DB_NAME'=>$base,'DB_USER'=>getenv('TEST_USER') ?: 'root',
        'DB_PASS'=>getenv('TEST_PASSWORD') ?: '','APP_DEBUG'=>'false'] as $key=>$value) putenv("$key=$value");
    if (App\Core\Database::connection()->query('SELECT DATABASE()')->fetchColumn()!==$base) exit(2);
    require $root.'/app/bootstrap.php';
    return;
}

$db=new PDO('mysql:host=127.0.0.1;charset=utf8mb4',getenv('TEST_USER') ?: 'root',getenv('TEST_PASSWORD') ?: '');
$db->exec("CREATE DATABASE $base CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $db->exec("USE $base");
    $senha=bin2hex(random_bytes(16));
    ProvisionarEmpresa::criar($db,['empresa'=>'Vitrine','documento'=>'123','responsavel'=>'Teste',
        'email'=>'dono@example.org','admin'=>'gestao@example.org','senha'=>$senha,'senha_admin'=>strrev($senha),'plano'=>2]);
    echo $senha.PHP_EOL;
    flush();
    $comando=trim((string)fgets(STDIN));
    if ($comando==='lembrete') {
        // A conexão da fixture pode estar em UTC. Use o horário gravado pela aplicação.
        $afetados=$db->exec("UPDATE cadastro_rascunhos SET lembrar_em=lembrar_em-INTERVAL 61 MINUTE, atualizado=atualizado
            WHERE cadastro='/clientes' AND lembrar_em IS NOT NULL");
        if ($afetados!==1) throw new RuntimeException('Esperado um lembrete de cliente.');
        echo "OK simulação do horário do lembrete".PHP_EOL;
        flush();
        $comando=trim((string)fgets(STDIN));
    }
    if ($comando!=='verificar') return;
    if ((int)$db->query("SELECT COUNT(*) FROM cadastro_rascunhos")->fetchColumn()!==0) {
        throw new RuntimeException('Rascunho concluído ou descartado ainda presente.');
    }
    $pedido=$db->query('SELECT pagamento_status,total,forma_pagamento FROM pedidoloja')->fetchAll(PDO::FETCH_ASSOC);
    if (count($pedido)!==1 || $pedido[0]['pagamento_status']!=='pago' || $pedido[0]['forma_pagamento']!=='dinheiro'
        || (float)$pedido[0]['total']!==17.0 || (float)$db->query('SELECT quantidade FROM estoque')->fetchColumn()!==3.0
        || (int)$db->query("SELECT COUNT(*) FROM guia_progresso WHERE etapa='pos' AND estado='feito'")->fetchColumn()!==1) {
        throw new RuntimeException('Pedido, estoque ou guia divergente.');
    }
    $resumo=(new App\Models\CaixaModel($db))->sessaoAberta(2)['resumo'];
    if ((float)$resumo['esperado_gaveta']!==67.0) throw new RuntimeException('Saldo do caixa divergente.');
    echo "OK venda em dinheiro de R$ 17,00, saldo de 3 unidades, gaveta de R$ 67,00 e guia persistido\n";
} finally {
    $db->exec("DROP DATABASE $base");
}
