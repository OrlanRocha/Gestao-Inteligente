<?php
declare(strict_types=1);

use App\Models\{CompraModel, EstoqueModel, PdvModel, ProdutoModel};
use App\Services\InstallerService;

function testarEstoque(PDO $db): void
{
    $estoque = new EstoqueModel($db);
    $pdv = new PdvModel($db);
    $compras = new CompraModel($db);
    $installer = new InstallerService($db);
    $id = $estoque->create(['sku'=>'FAR', 'descricao'=>'Farinha', 'unidade'=>'kg', 'custo_medio'=>10]);
    foreach (['B'=>30,'A'=>2,'V'=>-1] as $codigo => $dias) {
        $estoque->movimentar($id, 'entrada', 0.2, 10, 'Teste', 1, null, $codigo, date('Y-m-d', strtotime("$dias days")));
    }
    $saldo = fn(string $lote) => (float) $db->query("SELECT quantidade FROM estoque_lotes WHERE produto_id=$id AND codigo='$lote'")->fetchColumn();
    verificar((float) $estoque->find($id)['disponivel'] === 0.4, 'bloqueio dos vencidos');
    $db->exec("INSERT INTO produtos(sku,nome,preco_venda) VALUES ('PAOT','Pão teste',5)");
    $pao = (int) $db->lastInsertId();
    $produto = new ProdutoModel($db);
    $ficha = ['insumo_id'=>$id, 'quantidade_consumo'=>125];
    recusar(fn() => $produto->adicionarComponente($pao, $ficha + ['unidade'=>'ml']));
    $produto->adicionarComponente($pao, $ficha + ['unidade'=>'g']);
    $vender = fn(int $q) => $pdv->criarVenda(['tipo'=>'balcao','forma_pagamento'=>'pix'], [['cardapio_id'=>$pao,'quantidade'=>$q]]);
    recusar(fn() => $vender(4));
    $pedido = $vender(2);
    verificar($saldo('A') === 0.0 && $saldo('B') === 0.15 && $saldo('V') === 0.2, 'consumo fracionado por validade');
    $pdv->atualizarStatus($pedido, 'cancelado');
    verificar($saldo('A') === 0.2 && $saldo('B') === 0.2, 'estorno nos lotes originais');
    recusar(fn() => $estoque->movimentar($id,'perda',0.2,0,'',1,null,'V'));
    $estoque->movimentar($id,'perda',0.2,0,'Vencido',1,null,'V');
    $estoque->movimentar($id,'ajuste',0,0,'Contagem',1,null,'A');
    verificar((float) $estoque->find($id)['quantidade'] === 0.2, 'perda e contagem isoladas');

    $db->exec("INSERT INTO fornecedores(razao_social,cnpj) VALUES ('Moinho teste','11111111111010')");
    $fornecedor = (int) $db->lastInsertId();
    $itens = [['produto_id'=>$id,'quantidade'=>'0,4','custo'=>20]];
    $compra = $compras->criar($fornecedor, $itens, 1, bin2hex(random_bytes(16)));
    $item = (int) $compras->listar()[0]['item_id'];
    $chave = bin2hex(random_bytes(16));
    $compras->receber($compra,$item,0.2,'C',null,1,$chave);
    recusar(fn() => $compras->receber($compra,$item,0.2,'C',null,1,$chave));
    recusar(fn() => $estoque->delete($id));
    verificar((float) $estoque->find($id)['custo_medio'] === 15.0 && $compras->listar()[0]['status'] === 'parcial', 'custo médio parcial');
    recusar(fn() => $compras->cancelar($compra));
    recusar(fn() => $compras->receber($compra,$item,0.3,'C',null,1,bin2hex(random_bytes(16))));
    $compras->receber($compra,$item,0.2,'C',null,1,bin2hex(random_bytes(16)));
    verificar($compras->listar()[0]['status'] === 'recebida' && $saldo('C') === 0.4, 'limite de recebimento');
    $compras->cancelar($compras->criar($fornecedor, $itens, 1, bin2hex(random_bytes(16))));

    $csv = "sku;nome;unidade;quantidade;custo;preco\nCSV1;Leite;l;1,5;4;7";
    verificar($installer->importarProdutosCsv($csv)['importados'] === 1, 'importação de insumo');
    $installer->importarProdutosCsv(str_replace('1,5','20',$csv));
    verificar((float) $db->query("SELECT quantidade FROM estoque WHERE sku='CSV1'")->fetchColumn() === 1.5, 'reimportação preserva saldo');
    verificar($installer->executarMigracoes('021_estoque.sql')['ok'] && $saldo('C') === 0.4, 'reaplicação preserva lotes');
}
