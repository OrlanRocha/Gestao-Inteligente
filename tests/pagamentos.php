<?php
declare(strict_types=1);

use App\Models\{PdvModel,EstoqueModel,RecebimentoModel};
use App\Pagamentos\{Cobrancas,Configuracao,MercadoPago};

function testarPagamentos(PDO $db): void
{
    $loja = (int)$db->query('SELECT lojista_id FROM empresa LIMIT 1')->fetchColumn();
    $assinatura = (int)$db->query('SELECT assinatura_id FROM empresa LIMIT 1')->fetchColumn();
    $val = fn($sql)=>$db->query($sql)->fetchColumn();
    $venc = fn()=>$val("SELECT fim_vigencia FROM assinaturas WHERE id=$assinatura");
    $config = function (string $conta, string $ambiente) use ($db) {
        $d = Configuracao::validar(['ativo'=>true,'ambiente'=>$ambiente,'pix'=>true,'checkout'=>true,
            'parcelas'=>6,'excluir_tipos'=>'atm,ticket','retorno'=>1]);
        $db->prepare('REPLACE INTO gateway_config(conta,opcoes,alterado_por) VALUES (?,?,1)')->execute([$conta,json_encode($d)]);
    };
    recusar(fn()=>Configuracao::validar(['pix_minutos'=>15]));
    $config("loja_$loja",'producao');
    $config('plataforma','producao');
    $apiCalls = $transacoes = [];
    $fake = function ($op) use (&$apiCalls,&$transacoes) {
        $op['recebedor'] = $op['conta']==='plataforma'?'222':'111';
        $http = function ($rota,$body,$idemp) use (&$apiCalls,&$transacoes,$op) {
            $apiCalls[] = [$rota,$body,$idemp];
            if ($rota==='/checkout/preferences') {
                return ['id'=>'pref','collector_id'=>$op['recebedor'],'init_point'=>'https://www.mercadopago.com.br/checkout/start',
                    'sandbox_init_point'=>'https://sandbox.mercadopago.com.br/checkout/start'];
            }
            if ($rota==='/v1/payments') {
                return $transacoes[88]+['point_of_interaction'=>['transaction_data'=>['qr_code'=>'copia-e-cola']]];
            }
            if (str_contains($rota,'/search?')) {
                return ['results'=>array_values(array_filter($transacoes,fn($p)=>str_ends_with($rota,$p['external_reference'])))];
            }
            if (!isset($transacoes[(int)basename($rota)])) {
                throw new RuntimeException('Indisponibilidade simulada');
            }
            return $transacoes[(int)basename($rota)];
        };
        return new MercadoPago($op,'mock-token','mock-'.$op['conta'],$http);
    };
    foreach (['LOJA_'.$loja=>'111','PLATAFORMA'=>'222'] as $prefixo=>$id) {
        foreach (['PRODUCAO','TESTE'] as $amb) putenv("GEIN_MP_{$prefixo}_{$amb}_USER_ID=$id");
    }
    $g = new Cobrancas($db,$fake);
    $p = new PdvModel($db);
    $sku = (new EstoqueModel($db))->create(['sku'=>'GATEWAY','descricao'=>'Teste','preco_venda'=>25,'custo_medio'=>2,'quantidade'=>8]);
    $venda = fn()=> $p->criarVenda(['tipo'=>'balcao'],[['produto_id'=>$sku,'quantidade'=>1]]);
    $prefixo = 'GEIN_MP_LOJA_'.$loja.'_PRODUCAO_';
    putenv('GEIN_PUBLIC_URL=https://gein.example.org');
    putenv($prefixo.'ACCESS_TOKEN=teste-local');
    putenv($prefixo.'WEBHOOK_SECRET=teste-local');
    $pedido = $p->criarVenda(['tipo'=>'balcao','gateway'=>'checkout','enviar_kds'=>1],[['produto_id'=>$sku,'quantidade'=>1]]);
    verificar($p->findWithItems($pedido)['kds_status']==='nao_enviado', 'pedido aguarda aprovação fora da cozinha');
    $key = $g->reservar('venda',$pedido,'checkout');
    verificar($key===$g->reservar('venda',$pedido,'checkout'), 'cobrança única por pedido');
    recusar(fn()=>$p->atualizarStatus($pedido,'cancelado'));
    $g->iniciar($key,'');
    $g->iniciar($key,'');
    $body = $apiCalls[0][1];
    verificar(count($apiCalls)===1 && $body['external_reference']===$key && $body['payment_methods']['installments']===6
        && count($body['payment_methods']['excluded_payment_types'])===2 && strtotime($body['expiration_date_to'])-strtotime($body['expiration_date_from'])===1800,
        'Checkout Pro com referência, parcelas, exclusões e validade');
    $dados = fn($id,$key,$valor,$conta)=>['id'=>$id,'external_reference'=>$key,'transaction_amount'=>$valor,
        'collector_id'=>$conta,'currency_id'=>'BRL','live_mode'=>true,'status'=>'approved','date_approved'=>date(DATE_ATOM),
        'payment_method_id'=>'visa','payment_type_id'=>'credit_card'];
    $evento = function ($id,$conta,$req='a',$idade=0,$ambiente='producao',$topico='payment') use ($g) {
        $ts = time()-$idade;
        $sig = hash_hmac('sha256',"id:$id;request-id:$req;ts:$ts;","mock-$conta");
        $k = $g->notificar($conta,$ambiente,(string)$id,['HTTP_X_SIGNATURE'=>"ts=$ts,v1=$sig",'HTTP_X_REQUEST_ID'=>$req],$topico);
        $g->evento($k);
        return $k;
    };
    recusar(fn()=>$g->notificar("loja_$loja",'producao','77',['HTTP_X_SIGNATURE'=>'ts='.time().',v1=falso','HTTP_X_REQUEST_ID'=>'b']));
    recusar(fn()=>$evento(77,"loja_$loja",'a',301));
    try {
        $evento(77,"loja_$loja",'falha');
        throw new LogicException('Deveria registrar a falha');
    } catch (RuntimeException $ex) {
        verificar($ex->getMessage()==='Indisponibilidade simulada' && $val("SELECT estado FROM gateway_eventos WHERE pagamento='77'")==='recebido',
            'notificação persistida durante falha do provedor');
    }
    $transacoes[77] = $dados(77,$key,25,111)+[
        'fee_details'=>[['fee_payer'=>'collector','amount'=>1.55],['fee_payer'=>'payer','amount'=>2]],
        'transaction_details'=>['net_received_amount'=>23.45]];
    $evento(77,'plataforma');
    verificar($g->obter($key)['estado']==='pendente','webhook de outra conta não liquida venda');
    $db->exec("UPDATE gateway_eventos SET proxima=0 WHERE estado='recebido'");
    verificar($g->processarFila()===0 && $g->obter($key)['estado']==='pago','retentativa sem navegador');
    $ev = $evento(77,"loja_$loja");
    $g->evento($ev);
    $evento(77,"loja_$loja",'b');
    verificar(count((new RecebimentoModel($db))->movimentos($pedido))===1 && $p->findWithItems($pedido)['kds_status']==='pendente'
        && $g->obter($key)['estado']==='pago','webhook assinado, deduplicação e liberação da cozinha');
    $relatorio = fn($conta)=>$g->central($conta,'producao','2000-01-01','2099-12-31');
    $resumo=$relatorio("loja_$loja")['resumo'];
    verificar((float)$resumo['taxas']===1.55 && (float)$resumo['liquido']===23.45,'taxas do recebedor e líquido do provedor');
    $transacoes[701]=['id'=>701,'payments'=>[77],'reason'=>'Fraude','currency'=>'BRL','coverage_applied'=>false,'date_documentation_deadline'=>'2027-02-01T00:00:00Z'];
    $transacoes[702]=['id'=>702,'resource'=>'payment','resource_id'=>77,'status'=>'opened'];
    $transacoes[77]['status']='charged_back';
    foreach (['cb1','cb2'] as $req) $evento(701,"loja_$loja",$req,0,'producao','topic_chargebacks_wh');
    $evento(702,"loja_$loja",'claim',0,'producao','claims');
    verificar(count($relatorio("loja_$loja")['casos'])===2 && !$relatorio('plataforma')['casos']
        && $g->obter($key)['situacao_mp']==='charged_back','casos isolados por conta sem duplicar chargeback');
    verificar($val("SELECT prazo FROM gateway_disputas WHERE caso='701'")==='2027-02-01T00:00:00Z','prazo de defesa do chargeback');
    unset($transacoes[701],$transacoes[702]);
    $transacoes[77]['status']='approved';
    $evento(77,"loja_$loja",'resolvido');
    $transacoes[77]['transaction_amount_refunded']=5.25;
    $evento(77,"loja_$loja",'parcial');
    $evento(77,"loja_$loja",'duplicado');
    verificar((float)$val("SELECT valor_pago FROM pedidoloja WHERE id=$pedido")===19.75 && !$g->obter($key)['motivo'],'parcial deduplicado');
    unset($transacoes[77]['transaction_amount_refunded']);
    $transacoes[77]['status']='refunded';
    $evento(77,"loja_$loja",'devolucao');
    verificar($g->obter($key)['motivo']!==null && count((new RecebimentoModel($db))->movimentos($pedido))===2,'devolução sinalizada para conferência');
    $antes = $venc();
    require __DIR__.'/regua.php';
    $antes=$venc();
    $pl = $g->reservar('plano',$loja,'pix');
    $transacoes[88] = ['payment_method_id'=>'pix','status'=>'pending']+$dados(88,$pl,$g->obter($pl)['valor'],222);
    $g->iniciar($pl,'cliente@example.org');
    verificar($venc()===$antes && $g->obter($pl)['codigo']==='copia-e-cola','Pix pendente não renova plano');
    $transacoes[88]['status']='approved';
    $db->exec("UPDATE gateway_cobrancas SET proxima=0 WHERE chave='$pl'");
    $g->processarFila();
    $evento(88,'plataforma');
    verificar($val("SELECT status FROM lojistas WHERE id=$loja")==='ativo' &&
        $val("SELECT status FROM assinaturas WHERE id=$assinatura")==='ativa','quitação reativa suspensão por atraso');
    verificar($venc()===date('Y-m-d',strtotime(max($antes,date('Y-m-d')).' +30 days')) &&
        (int)$val("SELECT COUNT(*) FROM pagamentos_plano WHERE referencia='$pl'")===1,'consulta automática e webhook renovam apenas uma vez');
    $antes = $venc();
    $db->exec("INSERT INTO lojistas(id,nome_fantasia,razao_social,documento,responsavel_nome,email,plano_id,status)
        VALUES (2,'Outra','Outra','99000000000001','Teste','plano-externo@example.org',1,'suspenso')");
    $outra = $g->reservar('plano',2,'checkout');
    $g->iniciar($outra,'');
    $transacoes[90] = $dados(90,$outra,$g->obter($outra)['valor'],222);
    $evento(90,'plataforma','loja2');
    verificar($venc()===$antes && $val('SELECT status FROM lojistas WHERE id=2')==='suspenso' && $g->obter($outra)['motivo']!==null,
        'pagamento preserva suspensão manual e assinatura local');
    require __DIR__.'/saas.php';
    $config('plataforma','teste');
    $sim = $g->reservar('plano',$loja,'checkout');
    $g->iniciar($sim,'');
    $transacoes[89] = ['live_mode'=>false]+$dados(89,$sim,$g->obter($sim)['valor'],222);
    $evento(89,'plataforma','sim',0,'teste');
    verificar($venc()===$antes && $g->obter($sim)['estado']==='simulado','sandbox não libera assinatura');
    $id = $p->criarVenda(['tipo'=>'balcao','gateway'=>'checkout'],[['produto_id'=>$sku,'quantidade'=>1]]);
    $exp = $g->reservar('venda',$id);
    $db->exec("UPDATE gateway_cobrancas SET proxima=0,limite=1 WHERE chave='$exp'");
    $g->processarFila();
    verificar($g->obter($exp)['estado']==='expirado' && $p->findWithItems($id)['status']==='cancelado'
        && (int)$val("SELECT quantidade FROM estoque WHERE id=$sku")===7,'prazo expirado devolve estoque');
    foreach (['transaction_amount'=>1,'currency_id'=>'USD','collector_id'=>222,'live_mode'=>false,'date_approved'=>'2035-01-01'] as $campo=>$v) {
        $id = $venda();
        $k = $g->reservar('venda',$id);
        $g->iniciar($k,'');
        $n = count($transacoes)+100;
        $transacoes[$n] = [$campo=>$v]+$dados($n,$k,25,111);
        $evento($n,"loja_$loja");
        verificar($g->obter($k)['estado']==='revisao' && $p->findWithItems($id)['pagamento_status']==='pendente',"bloqueio de divergência em $campo");
    }
    $antesEstoque = (float)$val("SELECT quantidade FROM estoque WHERE id=$sku");
    $transacoes[77]['transaction_amount_refunded']=25;
    $evento(77,"loja_$loja",'integral');
    $evento(77,"loja_$loja",'repetido');
    verificar($p->findWithItems($pedido)['pagamento_status']==='estornado' &&
        (float)$val("SELECT quantidade FROM estoque WHERE id=$sku")===$antesEstoque+1 &&
        count((new RecebimentoModel($db))->movimentos($pedido))===3,'devolução integral online repõe estoque uma vez');
    require __DIR__ . '/recorrencia.php';
}
