<?php
declare(strict_types=1);

use App\Models\PdvModel;

require __DIR__ . '/../app/autoload.php';

if (PHP_SAPI !== 'cli') {
    exit;
}

function verificar(bool $ok, string $caso): void
{
    if (!$ok) {
        throw new RuntimeException($caso);
    }
    echo "OK $caso\n";
}

function recusar(callable $acao): void
{
    try {
        $acao();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException('A operação deveria ter sido recusada.');
}

function conectar(): PDO
{
    return new PDO('mysql:host=127.0.0.1;charset=utf8mb4', getenv('TEST_USER') ?: 'root', getenv('TEST_PASSWORD') ?: '', [
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone='".date('P')."'",
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

$db = conectar();
$dados = ['tipo' => 'balcao', 'forma_pagamento' => 'pix'];
$direto = ['produto_id' => 1, 'quantidade' => 1];
$pdv = new PdvModel($db);
if (isset($argv[1])) {
    if (!preg_match('/^gein_test_[a-f0-9]{16}$/D', $argv[1])) {
        exit(2);
    }
    $db->exec("USE `$argv[1]`");
    try {
        if ($argv[2] === 'venda') {
            $pdv->criarVenda($dados, [$direto]);
        } else {
            $pdv->atualizarStatus((int) $argv[2], 'cancelado');
        }
    } catch (DomainException) {
        exit(3);
    }
    exit(0);
}

ob_start();
$base = 'gein_test_' . bin2hex(random_bytes(8));
$db->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $db->exec("USE `$base`");
    $sql = file_get_contents(__DIR__ . '/../database/bancoGestaoInteligente.sql');
    $sql = str_replace('`gestao_inteligente`', "`$base`", $sql);
    $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
    $db->exec($sql);
    $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    $valor = fn(string $sql) => (int) $db->query($sql)->fetchColumn();
    $saldo = fn() => $valor('SELECT quantidade FROM estoque WHERE id=1');
    $usos = fn() => $valor("SELECT usos_atuais FROM cupons_desconto WHERE codigo='BEMVINDO10'");
    $db->exec("UPDATE estoque SET quantidade=10 WHERE id=1");
    $db->exec("INSERT INTO produtos (sku,nome,preco_venda,estoque_id) VALUES ('TEST','Teste',30,1)");
    $produto = (int) $db->lastInsertId();
    $item = ['cardapio_id' => $produto, 'quantidade' => 2];
    $db->exec("UPDATE cupons_desconto SET limite_usos=1 WHERE codigo='BEMVINDO10'");
    $promo = $dados + ['cupom_codigo' => 'BEMVINDO10'];
    $id = $pdv->criarVenda($promo, [$item]);
    verificar($saldo() === 8 && $usos() === 1 && $valor("SELECT total FROM pedidoloja WHERE id=$id") === 54, 'baixa única e desconto');
    recusar(fn() => $pdv->criarVenda($promo, [$item]));
    $pdv->atualizarStatus($id, 'cancelado');
    $pdv->atualizarStatus($id, 'cancelado');
    recusar(fn() => $pdv->atualizarStatus($id, 'aberto'));
    verificar($saldo() === 10 && $usos() === 0, 'estorno único e devolução do cupom');
    $antes = $valor('SELECT COUNT(*) FROM pedidoloja');
    recusar(fn() => $pdv->criarVenda($promo, array_fill(0, 6, $item)));
    verificar($saldo() === 10 && $usos() === 0 && $antes === $valor('SELECT COUNT(*) FROM pedidoloja'), 'rollback de itens repetidos, venda e cupom');
    $db->exec("UPDATE produtos SET estoque_id=NULL WHERE id=$produto");
    $id = $pdv->criarVenda($dados, [$item]);
    verificar($saldo() === 10 && $valor("SELECT COUNT(*) FROM pedido_itens WHERE pedido_id=$id AND produto_id IS NULL") === 1, 'sem vínculo não movimenta estoque');
    $db->exec("INSERT INTO produto_componentes (produto_id,insumo_id,nome_exibicao,quantidade_consumo,preco_adicional) VALUES ($produto,1,'Teste',2,3)");
    $comp = (int) $db->lastInsertId();
    $id = $pdv->criarVenda($dados, [$item + ['adicionados' => [$comp]]]);
    verificar($saldo() === 2 && $valor("SELECT total FROM pedidoloja WHERE id=$id") === 66, 'ficha com adicional');
    recusar(fn() => $pdv->criarVenda($promo, [$item]));
    $db->exec("UPDATE produto_componentes SET quantidade_consumo=1 WHERE id=$comp");
    $pdv->atualizarStatus($id, 'cancelado');
    verificar($saldo() === 10 && $usos() === 0, 'estorno usa ficha da venda');
    $id = $pdv->criarVenda($dados, [$item + ['removidos' => [$comp]]]);
    verificar($saldo() === 10, 'remoção de insumo');
    $pdv->adicionarItens($id, [$direto]);
    verificar($saldo() === 9, 'inclusão na comanda');
    $db->beginTransaction();
    try {
        $db->exec("UPDATE uo_pedidoloja SET tipo='delivery',status='saiu_entrega',motoboy_id=2 WHERE id=$id");
        $rota=new \App\Models\MotoboyModel($db);
        recusar(fn()=>$rota->posicao($id,3,-20.1,-40.2));
        $rota->posicao($id,2,-20.1,-40.2);
        $lista=array_column($rota->entregasDoDiaParaUsuario(2)['ativas'],null,'id');
        verificar((float)$lista[$id]['atual_lat']===-20.1,'localização da entrega restrita ao responsável');
        $rota->posicao($id,2,null,null);
        verificar(!(int)$db->query('SELECT COUNT(*) FROM entrega_posicao')->fetchColumn(),'encerrar compartilhamento apaga posição');
    } finally { $db->rollBack(); }
    $paralelo = function (string $acao) use ($base): array {
        $filhos = [];
        for ($i = 0; $i < 2; $i++) {
            $filhos[] = proc_open([PHP_BINARY, __FILE__, $base, $acao], [], $pipes);
        }
        $resultados = array_map('proc_close', $filhos);
        sort($resultados);
        return $resultados;
    };
    verificar($paralelo((string) $id) === [0, 0] && $saldo() === 10, 'cancelamentos concorrentes');
    $db->exec('UPDATE estoque SET quantidade=1 WHERE id=1');
    verificar($paralelo('venda') === [0, 3] && $saldo() === 0, 'duas vendas disputam a última unidade');
    $installer = new App\Services\InstallerService($db);
    $migration = $installer->executarMigracoes('018_consumo_pedidos.sql');
    verificar($migration['ok'] && $migration['total_statements'] === 2, 'reaplicação da migração 018');
    $migracao = $installer->executarMigracoes('020_recebimentos.sql');
    verificar($migracao['ok'], 'reaplicação da migração 020');
    require __DIR__ . '/caixa.php';
    testarCaixa($db);
    $db->exec('UPDATE estoque SET quantidade=0 WHERE id=1');
    require __DIR__ . '/estoque.php';
    testarEstoque($db);
    require __DIR__ . '/financeiro.php';
    testarFinanceiro($db);
    require __DIR__ . '/automacao.php';
    testarAutomacao($db);
    require __DIR__ . '/pagamentos.php';
    testarPagamentos($db);
    require __DIR__.'/recursos.php';
    testarRecursos($db);
    $backup = $installer->gerarBackupSql();
    $db->exec('UPDATE estoque SET quantidade=99 WHERE id=1');
    $restore = $installer->restaurarBackupSql($backup);
    verificar($restore['ok'] && $saldo() === 0, 'restauração do backup ' . implode(', ', $restore['erros'] ?? []));
    $acessos = $installer->executarMigracoes('019_acessos.sql');
    verificar($acessos['ok'], 'reaplicação da migração 019');
    require __DIR__ . '/acessos.php';
    testarAcessos($db);
    require __DIR__.'/rede.php';
    testarRede($db);
} finally {
    $db->exec("DROP DATABASE `$base`");
}

$base = 'gein_test_' . bin2hex(random_bytes(8));
$db->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $db->exec("USE `$base`");
    $resultado = $installer->executarMigracoes();
    foreach ($resultado['resultados'] as $arquivo) {
        if (!$arquivo['ok']) {
            throw new RuntimeException($arquivo['arquivo'] . ': ' . implode(', ', $arquivo['erros']));
        }
    }
    verificar($resultado['ok'] && $db->query('SELECT DATABASE()')->fetchColumn() === $base, 'instalação em base personalizada');
} finally {
    $db->exec("DROP DATABASE `$base`");
}
