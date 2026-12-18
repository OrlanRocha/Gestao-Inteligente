<?php
declare(strict_types=1);

use App\Models\{CaixaModel,EstoqueModel,PdvModel,PixModel,RecebimentoModel};

function testarAutomacao(PDO $db): void
{
    $caixa = new CaixaModel($db);
    $pdv = new PdvModel($db);
    $pix = new PixModel($db);
    $rec = new RecebimentoModel($db);
    $sku = (new EstoqueModel($db))->create(['sku'=>'TESTPIX','descricao'=>'Pix','quantidade'=>3,'preco_venda'=>15,'custo_medio'=>2]);
    $itens = [['produto_id'=>$sku,'quantidade'=>1]];
    $id = $pdv->criarVenda(['tipo'=>'balcao'], $itens);
    $api = fn($c) => ['id'=>12345,'payment_method_id'=>'pix','currency_id'=>'BRL','transaction_amount'=>12.5,
        'external_reference'=>$c['chave'],'status'=>'pending','point_of_interaction'=>['transaction_data'=>['qr_code'=>'TESTE']]];
    $email = 'teste@example.org';
    recusar(fn() => $pix->processar($id,1,$email,$api));
    $sessao = $caixa->abrir(0,'Pix',1,null,1);
    recusar(fn() => $pix->processar($id,1,$email,fn()=>['recusa_http'=>400]));
    recusar(fn() => $pix->processar($id,1,$email,$api,true));
    $rec->receber($id,1,['dinheiro'=>'2.50'],bin2hex(random_bytes(16)));
    recusar(fn() => $pix->processar($id,1,$email,fn()=>throw new DomainException('Timeout')));
    $chave = $db->query("SELECT chave FROM pix_cobrancas WHERE ativo=$id")->fetchColumn();
    recusar(fn() => $pix->processar($id,1,'outro@example.org',$api));
    $r = $pix->processar($id,1,$email,$api);
    verificar($r['codigo']==='TESTE' && $db->query("SELECT chave FROM pix_cobrancas WHERE ativo=$id")->fetchColumn()===$chave,
        'Pix usa o saldo e preserva a chave após timeout');
    recusar(fn() => $rec->receber($id,1,['pix'=>'12.50'],bin2hex(random_bytes(16))));
    recusar(fn() => $pdv->atualizarStatus($id,'cancelado',1,true));
    recusar(fn() => $pdv->adicionarItens($id,$itens));
    foreach (['transaction_amount'=>12.51,'currency_id'=>'USD','id'=>12346,'external_reference'=>'outra','transaction_amount_refunded'=>1] as $k=>$v) {
        recusar(fn() => $pix->processar($id,1,'',fn($c)=>[$k=>$v,'status'=>'approved']+$api($c)));
    }
    $aprovar = fn($c) => ['status'=>'approved']+$api($c);
    $r = $pix->processar($id,1,'',$aprovar);
    recusar(fn() => $pix->processar($id,1,'',$aprovar));
    verificar($r['novo'] && count($rec->movimentos($id))===2 && $pdv->findWithItems($id)['pagamento_status']==='pago',
        'Pix aprovado uma única vez após conferência');
    $pedido = $pdv->findWithItems($id);
    $previa = App\Services\PreviaFiscalService::montar([], $pedido, $rec->movimentos($id));
    verificar(!$previa['emitida'] && $previa['pagamentos_centavos']['pix']===1250 && !isset($previa['venda']['cliente_nome']),
        'prévia não fiscal com pagamentos combinados');
    recusar(fn() => App\Services\PreviaFiscalService::montar([], $pedido, []));
    $id = $pdv->criarVenda(['tipo'=>'balcao'], $itens);
    $r = $pix->processar($id,1,$email,fn($c)=>['id'=>12346,'status'=>'rejected','transaction_amount'=>15]+$api($c));
    $rec->receber($id,1,['pix'=>'15'],bin2hex(random_bytes(16)));
    verificar($r['estado']==='cancelado' && count($rec->movimentos($id))===1, 'Pix rejeitado libera pagamento manual');
    verificar($pdv->atualizarKdsStatus($id,'em_preparo') && !$pdv->atualizarKdsStatus($id,'em_preparo'), 'KDS ignora evento repetido');
    $caixa->fechar($sessao,2.50,1);
}
