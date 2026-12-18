<?php
declare(strict_types=1);

use App\Models\FinanceiroModel;
use App\Services\InstallerService;

function testarFinanceiro(PDO $db): void
{
    $modelo = new FinanceiroModel($db);
    $hoje = $db->query('SELECT CURDATE()')->fetchColumn();
    $painel = fn() => $modelo->painel($hoje,$hoje);
    $registrar = fn(array $d) => $modelo->registrar($d + ['operacao'=>bin2hex(random_bytes(16))],1);
    $base = $painel();
    verificar($base['pagar'] === 800 && count($base['contas']) === 2, 'duas entregas geram duas obrigações');
    verificar($base['fluxo'] === 2000 && (int)$base['vendas'] === 2000 && (int)$base['perdas'] === 200,
        'vendas do caixa, estornos e perdas de estoque');
    $pedido = $base['extrato'][0];
    $registrar(['acao'=>'conciliar','origem'=>'pedido','id'=>$pedido['id'],'valor'=>abs((float)$pedido['valor']),'referencia'=>'PDV-1']);
    verificar(in_array('PDV-1',array_column($painel()['extrato'],'referencia'),true), 'conciliação de pagamento do PDV');
    $m = (new InstallerService($db))->executarMigracoes('022_financeiro.sql');
    verificar($m['ok'] && $painel()['pagar'] === 800, 'migração financeira sem duplicidade');
    $compra = $base['contas'][0]['id'];
    recusar(fn() => $registrar(['acao'=>'cancelar','id'=>$compra]));
    $baixar = ['acao'=>'baixar','forma'=>'pix','valor'=>'1,25'];
    $parcial = $baixar + ['id'=>$compra,'operacao'=>bin2hex(random_bytes(16))];
    $registrar($parcial);
    recusar(fn() => $registrar($parcial));
    recusar(fn() => $registrar(['id'=>$compra,'valor'=>'2,76'] + $baixar));
    $atual = $painel();
    verificar($atual['pagar'] === 675 && $atual['fluxo'] === $base['fluxo']-125 && $atual['resultado'] == $base['resultado'], 'baixa de compra afeta somente fluxo');
    $id = (int)$db->query('SELECT MAX(id) FROM financeiro_baixas')->fetchColumn();
    $conferir = ['acao'=>'conciliar','origem'=>'conta','id'=>$id,'referencia'=>'PIX-1','valor'=>'1.25'];
    recusar(fn() => $registrar(['valor'=>'1.24']+$conferir));
    $registrar($conferir);
    recusar(fn() => $registrar(['referencia'=>'PIX-2']+$conferir));
    verificar(in_array('PIX-1',array_column($painel()['extrato'],'referencia'),true), 'conciliação exata e única');
    $nova = ['acao'=>'criar','descricao'=>'Teste','tipo'=>'fixa','valor'=>'12.50','vencimento'=>$hoje];
    recusar(fn() => $registrar(['valor'=>'0.001']+$nova));
    recusar(fn() => $registrar(['vencimento'=>'2026-02-30']+$nova));
    foreach (['fixa','variavel','receita'] as $tipo) {
        $registrar(['tipo'=>$tipo]+$nova);
        $id = (int)$db->query('SELECT MAX(id) FROM financeiro_contas')->fetchColumn();
        $registrar(['id'=>$id]+$baixar);
        recusar(fn() => $registrar(['acao'=>'cancelar','id'=>$id]));
    }
    $fim = $painel();
    verificar($fim['resultado'] == $base['resultado']-125 && $fim['receber'] === $base['receber']+1125
        && $fim['projecao'][$hoje]['saida'] === 2925, 'resultado, recebíveis e projeção por vencimento');
    $registrar($nova);
    $id = (int)$db->query('SELECT MAX(id) FROM financeiro_contas')->fetchColumn();
    $registrar(['acao'=>'reagendar','id'=>$id,'vencimento'=>'2030-02-01']);
    $registrar(['acao'=>'cancelar','id'=>$id]);
    verificar($painel()['pagar'] === $fim['pagar'], 'cancelamento preserva histórico e remove previsão');
}
