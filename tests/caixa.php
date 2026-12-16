<?php
declare(strict_types=1);

use App\Models\CaixaModel;
use App\Models\DashboardModel;
use App\Models\EstoqueModel;
use App\Models\PdvModel;
use App\Models\RecebimentoModel;
use App\Models\RelatorioModel;

function testarCaixa(PDO $db): void
{
    $caixa = new CaixaModel($db);
    $pdv = new PdvModel($db);
    $receber = new RecebimentoModel($db);
    $rel = new RelatorioModel($db);
    $dash = new DashboardModel($db);
    $estoque = new EstoqueModel($db);
    $hoje = $db->query('SELECT CURDATE()')->fetchColumn();
    $chave = static fn() => bin2hex(random_bytes(16));
    $db->exec('UPDATE estoque SET quantidade=30, preco_venda=10 WHERE id=1');
    $itens = [['produto_id' => 1, 'quantidade' => 1]];
    $dados = ['forma_pagamento' => 'dinheiro', 'operacao' => $chave()];
    recusar(fn() => $pdv->criarVenda($dados, $itens, 1));
    $a = $caixa->abrir(100, 'A', 1, null, 1);
    recusar(fn() => $caixa->abrir(100, 'B', 2, null, 1));
    recusar(fn() => $caixa->abrir(100, 'A', 1, null, 2));
    $b = $caixa->abrir(20, 'B', 2, null, 2);
    recusar(fn() => $caixa->fechar($a, 100, 2));
    recusar(fn() => $caixa->registrarMovimentacao($b, 'sangria', 2, 'Teste', 1));
    verificar(count($caixa->listarTerminais(true)) === 1, 'sessões exclusivas por terminal e operador');
    $produto = $estoque->create(['sku'=>'INTEST','descricao'=>'Insumo','preco_venda'=>12,'quantidade'=>10,'custo_medio'=>2,'venda_direta'=>0]);
    recusar(fn() => $pdv->criarVenda($dados, [['produto_id'=>$produto,'quantidade'=>1]], 1));
    $estoque->update($produto, ['venda_direta'=>1,'preco_venda'=>0,'descricao'=>'Insumo','sku'=>'INTEST']);
    recusar(fn() => $pdv->criarVenda($dados, [['produto_id'=>$produto,'quantidade'=>1]], 1));
    verificar(!in_array($produto, array_column($estoque->disponiveisParaVenda(), 'id')), 'sem venda de insumos e itens zerados');
    $id = $pdv->criarVenda($dados, $itens, 1);
    recusar(fn() => $pdv->criarVenda($dados, $itens, 1));
    verificar((int) $estoque->find(1)['quantidade'] === 29 && (int) $pdv->findWithItems($id)['caixa_id'] === $a, 'reenvio sem segunda baixa');
    $db->exec("UPDATE pedidoloja SET created_at = DATE_SUB(NOW(), INTERVAL 2 DAY) WHERE id=$id");
    $key = $chave();
    $receber->receber($id, 1, ['dinheiro'=>'3,33'], $key);
    recusar(fn() => $receber->receber($id, 1, ['dinheiro'=>'3,33'], $key));
    recusar(fn() => $receber->receber($id, 1, ['pix'=>'6.68'], $chave()));
    recusar(fn() => $receber->receber($id, 1, ['pix'=>'1.999'], $chave()));
    recusar(fn() => $receber->receber($id, 1, ['pix'=>'1'], $chave(), true));
    verificar($pdv->findWithItems($id)['pagamento_status'] === 'parcial'
        && (float) $dash->overview()['faturamentoDia'] === 0.0 && $caixa->sessaoAberta(1)['resumo']['total_vendas'] === 3.33,
        'parcial entra no caixa sem inflar faturamento');
    $receber->receber($id, 2, ['pix'=>'5.67','cartao_credito'=>'1.00'], $chave(), true);
    recusar(fn() => $receber->receber($id, 2, ['pix'=>'1'], $chave()));
    $formas = $rel->porFormaPagamento($hoje, $hoje);
    verificar(count($formas) === 3 && round(array_sum(array_column($formas, 'total')), 2) === 10.0
        && (float) $dash->overview()['faturamentoDia'] === 10.0 && (float) $pdv->totaisDoDia()['faturamento'] === 10.0
        && (float) $rel->resumoVendas($hoje, $hoje)['faturamento_total'] === 10.0
        && count($rel->vendasDetalhadasCsv($hoje, $hoje)) === 1, 'quitação por data de recebimento sem duplicar pagamentos combinados');
    $caixa->registrarMovimentacao($a, 'suprimento', 10, 'Teste', 1);
    $caixa->registrarMovimentacao($a, 'sangria', 4, 'Teste', 1);
    $fechado = $caixa->fechar($a, 109.33, 1);
    verificar($fechado['diferenca'] === 0.0 && $fechado['total_geral'] === 3.33
        && $caixa->sessaoAberta(2)['resumo']['total_vendas'] === 6.67, 'fechamento isolado por caixa com suprimento e sangria');
    recusar(fn() => $pdv->atualizarStatus($id, 'cancelado', 1, true));
    recusar(fn() => $pdv->atualizarStatus($id, 'cancelado', 2));
    $pdv->atualizarStatus($id, 'cancelado', 2, true);
    $pdv->atualizarStatus($id, 'cancelado', 2, true);
    verificar(count($receber->movimentos($id)) === 6 && $caixa->sessaoAberta(2)['resumo']['total_vendas'] === -3.33
        && (float) $caixa->findSessao($a)['total_vendas_dinheiro'] === 3.33
        && (float) $dash->overview()['faturamentoDia'] === 0.0 && (int) $estoque->find(1)['quantidade'] === 30,
        'estorno único no turno atual preserva fechamento antigo e repõe estoque');
    $imediato = $pdv->criarVenda(['finalizar_imediato'=>1, 'forma_pagamento'=>'pix'], $itens, 2);
    verificar($pdv->findWithItems($imediato)['pagamento_status'] === 'pago'
        && count($receber->movimentos($imediato)) === 1, 'balcão com recebimento integral confirmado');
    $online = $pdv->criarVenda(['origem'=>'loja_online'], $itens);
    $pdv->atualizarStatus($online, 'concluido', 2);
    verificar($pdv->findWithItems($online)['pagamento_status'] === 'pendente'
        && (float) $dash->overview()['faturamentoDia'] === 10.0, 'conclusão operacional não presume pagamento');
    $receber->receber($online, 2, ['vale_refeicao'=>'10.00'], $chave());
    $caixa->fechar($b, 16.67, 2);
    verificar((float) $caixa->findSessao($b)['total_vendas_vale'] === 10.0, 'vale-refeição separado de PIX e dinheiro');
}
