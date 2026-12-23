<?php
declare(strict_types=1);

$db->beginTransaction();
try {
    $db->exec("UPDATE lojistas SET plano_id=1,vencimento=CURDATE()+INTERVAL 14 DAY WHERE id=$loja");
    $db->exec("UPDATE assinaturas SET plano_id=1,valor_mensal=100,fim_vigencia=CURDATE()+INTERVAL 14 DAY WHERE id=$assinatura");
    $db->exec("UPDATE planos SET valor_mensal=200 WHERE id=2");
    $fim=$venc();
    $g->promocao('GEIN20',20,date('Y-m-d',strtotime('+3 days')));
    recusar(fn()=>$g->promocao('GEIN20',50,date('Y-m-d',strtotime('+3 days'))));
    recusar(fn()=>$g->reservar('plano',$loja,'checkout',2,'INVALIDO'));
    $up=$g->reservar('plano',$loja,'checkout',2,'gein20');
    verificar((float)$g->obter($up)['valor']===40.0,'15 dias de diferença com desconto de 20%');
    recusar(fn()=>$g->agendar($loja,'cancelar'));
    $g->iniciar($up,'');
    $transacoes[913]=$dados(913,$up,40,222);
    $evento(913,'plataforma','upgrade');
    verificar($venc()===$fim && (float)$val("SELECT valor_mensal FROM assinaturas WHERE id=$assinatura")===200.0,
        'upgrade mantém fim de ciclo e preço mensal sem desconto');
    recusar(fn()=>$g->reservar('plano',$loja,'checkout',2,'GEIN20'));
    $g->agendar($loja,'downgrade',1);
    $g->processarCiclos();
    verificar((int)$val("SELECT plano_id FROM lojistas WHERE id=$loja")===2,'downgrade aguarda fim do ciclo');
    $g->agendar($loja,'desfazer');
    verificar(!$g->ciclo($loja)['acao'],'desfaz agendamento');
    $db->exec("UPDATE lojistas SET vencimento=CURDATE()-INTERVAL 1 DAY WHERE id=$loja");
    $db->exec("UPDATE assinaturas SET fim_vigencia=CURDATE()-INTERVAL 1 DAY WHERE id=$assinatura");
    $g->agendar($loja,'downgrade',1);
    $g->processarCiclos();
    verificar((int)$val("SELECT plano_id FROM lojistas WHERE id=$loja")===1,'downgrade efetivado');
    $g->agendar($loja,'cancelar');
    $g->processarCiclos();
    $g->processarCiclos();
    verificar($val("SELECT status FROM assinaturas WHERE id=$assinatura")==='cancelada'
        && (int)$g->indicadores()['churn']['saidas']===1,'churn sem duplicar cancelamento');
    $db->exec("INSERT INTO lojistas(id,nome_fantasia,razao_social,documento,responsavel_nome,email,plano_id,status)
        VALUES (3,'Teste','Teste','99000000000003','Teste','teste@example.org',1,'ativo')");
    $g->agendar(3,'teste',7);
    recusar(fn()=>$g->agendar(3,'teste',7));
    verificar($val("SELECT status FROM lojistas WHERE id=3")==='trial','teste único sem cobrança');
    $db->exec('UPDATE saas_ciclos SET teste_ate=CURDATE()-INTERVAL 1 DAY WHERE loja=3');
    $db->exec('UPDATE lojistas SET vencimento=CURDATE()-INTERVAL 1 DAY WHERE id=3');
    $g->processarCiclos();
    verificar($val("SELECT status FROM lojistas WHERE id=3")==='suspenso','expiração de teste');
} finally {
    unset($transacoes[913]);
    $db->rollBack();
}
