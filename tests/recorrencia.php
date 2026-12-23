<?php
declare(strict_types=1);

use App\Pagamentos\{Cobrancas,MercadoPago};

$db->exec("UPDATE gateway_config SET opcoes='{\"ativo\":1,\"recorrencia\":1,\"ambiente\":\"producao\"}' WHERE conta='plataforma'");
$contrato = $faturas = $chaves = [];
$http = function ($rota,$body,$op,$metodo) use (&$contrato,&$faturas,&$transacoes,&$chaves) {
    if ($rota==='/preapproval') {
        return $contrato = $body+['id'=>'abc123','collector_id'=>222,'init_point'=>'https://www.mercadopago.com.br/subscriptions/checkout'];
    }
    if ($rota==='/preapproval/abc123') {
        if ($metodo==='PUT') $contrato['status']=$body['status'];
        return $contrato;
    }
    if (str_contains($rota,'/search?')) return ['results'=>$faturas];
    if (str_starts_with($rota,'/authorized_payments/')) return $faturas[0];
    if (str_ends_with($rota,'/refunds')) {
        $chaves[]=$op;
        if (count($chaves)===1) throw new RuntimeException('timeout simulado');
        if (count($chaves)===2) {
            $transacoes[999]['transaction_amount_refunded']=$body['amount'];
            return ['id'=>443,'payment_id'=>999];
        }
        verificar(round($body['amount']+1.25,2)==$transacoes[999]['transaction_amount'],'envia apenas o saldo');
        $transacoes[999]['status']='refunded';
        $transacoes[999]['transaction_amount_refunded']=$transacoes[999]['transaction_amount'];
        return ['id'=>444,'payment_id'=>999];
    }
    return $transacoes[(int)basename($rota)];
};
$g = new Cobrancas($db,fn($o)=>new MercadoPago($o,'mock','segredo',$http));
$antes=$venc();
$g->contratar($loja,'teste@example.org');
$ref=$g->recorrencia($loja)['chave'];
recusar(fn()=>$g->contratar($loja,'teste@example.org'));
recusar(fn()=>$g->reservar('plano',$loja));
$contrato['status']='authorized';
$g->sincronizarContrato($ref);
verificar($antes===$venc(),'autorização sem pagamento não renova');
$valorMensal=$contrato['auto_recurring']['transaction_amount'];
verificar((float)$regua->painel()['metricas']['mrr']==(float)$valorMensal,'MRR inclui contrato autorizado');
$faturas[]=['id'=>555,'preapproval_id'=>'abc123','payment'=>['id'=>999,'status'=>'approved'],'transaction_amount'=>$valorMensal,'currency_id'=>'BRL'];
$transacoes[999]=$dados(999,$ref,$valorMensal,222);
$faturas[0]['payment']['status']='rejected';
$faturas[0]['retry_attempt']=2;
$faturas[0]['status']='recycling';
$faturas[0]['debit_date']='2027-02-01T10:00:00Z';
$g->sincronizarContrato($ref);
$g->sincronizarContrato($ref);
verificar((int)$val("SELECT COUNT(*) FROM gateway_atrasos WHERE fatura='555' AND recuperado IS NULL")===1 && $venc()===$antes,'recusa deduplicada sem renovar');
$g->processarFila();
$g->processarFila();
verificar((int)$val("SELECT avisos FROM gateway_atrasos WHERE fatura='555'")===1,'aviso de recuperação sem duplicar');
$faturas[0]['payment']['status']='approved';
$faturas[0]['status']='processed';
$ts=time();
$sig=hash_hmac('sha256',"id:555;request-id:fatura;ts:$ts;",'segredo');
$evt=$g->notificar('plataforma','producao','555',['HTTP_X_SIGNATURE'=>"ts=$ts,v1=$sig",'HTTP_X_REQUEST_ID'=>'fatura'],'subscription_authorized_payment');
$g->evento($evt);
$g->sincronizarContrato($ref);
$db->exec("UPDATE gateway_atrasos SET proxima=0 WHERE fatura='555'");
$g->processarFila();
verificar((int)$val("SELECT avisos FROM gateway_atrasos WHERE fatura='555' AND tentativas=2")===1,'quitação interrompe lembretes');
verificar((bool)$val("SELECT recuperado FROM gateway_atrasos WHERE fatura='555'"),'recuperação automática confirmada');
$mensal=$val("SELECT chave FROM gateway_cobrancas WHERE pagamento='999'");
verificar($mensal && $venc()>$antes && (int)$val("SELECT COUNT(*) FROM pagamentos_plano WHERE referencia='$mensal'")===1,'fatura mensal única por webhook e consulta');
foreach (['paused','authorized'] as $acao) $g->alterarContrato($loja,$ref,$acao);
recusar(fn()=>$g->programarEncerramento($loja,'invalido'));
$g->programarEncerramento($loja,$ref);
verificar($g->ciclo($loja)['acao']==='cancelar' && $contrato['status']==='cancelled','para débitos e programa o encerramento');
$g->agendar($loja,'desfazer');
verificar(!$g->recorrencia($loja) && $venc()>$antes,'cancelamento preserva o período pago');
recusar(fn()=>$g->solicitarReembolso($mensal,"loja_$loja",1));
$op=bin2hex(random_bytes(16));
foreach (['0','-1','0.001','9999999'] as $invalido) recusar(fn()=>$g->solicitarReembolso($mensal,'plataforma',1,$invalido,$op));
$g->solicitarReembolso($mensal,'plataforma',1,'1,25',$op);
recusar(fn()=>$g->solicitarReembolso($mensal,'plataforma',1,'1.25',bin2hex(random_bytes(16))));
$db->exec('UPDATE gateway_reembolsos SET proxima=0');
$g->processarReembolso($mensal);
verificar($g->solicitarReembolso($mensal,'plataforma',1,'1.25',$op)==='confirmado' && $venc()>$antes && count($chaves)===2,'parcial mantém vigência e evita duplicação');
verificar($g->solicitarReembolso($mensal,'plataforma',1)==='confirmado' && count($chaves)===3 && $chaves[0]===$chaves[1] && $venc()===$antes,'reembolso após timeout com chave única e reversão de vigência');
