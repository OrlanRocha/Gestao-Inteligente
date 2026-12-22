<?php
declare(strict_types=1);

$envios=[];
$regua=new App\Pagamentos\Regua($db,function($canal,$destino,$mensagem) use (&$envios) {
    $envios[]=$canal;
    return $canal==='email';
});
recusar(fn()=>$regua->configurar(['tolerancia'=>31,'antecedencia'=>3]));
$opcoes=['email'=>1,'whatsapp'=>1,'suspender'=>1,'antecedencia'=>3,'tolerancia'=>2];
$regua->configurar($opcoes);
$db->exec("UPDATE lojistas SET status='ativo',vencimento=CURDATE()-INTERVAL 4 DAY WHERE id=$loja");
$db->exec("UPDATE assinaturas SET fim_vigencia=CURDATE()+INTERVAL 3 DAY WHERE id=$assinatura");
$regua->processar();
$regua->processar();
sort($envios);
verificar($envios===['email','whatsapp'] && $val("SELECT status FROM lojistas WHERE id=$loja")==='ativo','canais deduplicados e maior vigência preservada');
$db->exec('UPDATE gateway_lembretes SET proxima=0');
$regua->processar();
verificar(count($envios)===3 && end($envios)==='whatsapp','repete apenas o canal com falha');
$db->exec("UPDATE assinaturas SET fim_vigencia=CURDATE()-INTERVAL 2 DAY WHERE id=$assinatura");
$regua->processar();
verificar($val("SELECT status FROM lojistas WHERE id=$loja")==='ativo','último dia de tolerância mantém acesso');
$db->exec("UPDATE assinaturas SET fim_vigencia=CURDATE()-INTERVAL 3 DAY WHERE id=$assinatura");
$regua->processar();
verificar($val("SELECT status FROM lojistas WHERE id=$loja")==='suspenso'
    && $val("SELECT status FROM assinaturas WHERE id=$assinatura")==='suspensa','suspensão por atraso após tolerância');
$usuarios=new App\Models\UserModel($db);
$dono=(int)$val("SELECT usuario_id FROM lojistas WHERE id=$loja");
verificar(!empty($usuarios->contaDaInstalacao($dono)['somente_plano']) && !$usuarios->contaDaInstalacao(2),'dono pode regularizar e operador permanece bloqueado');
$regua->configurar(['antecedencia'=>3,'tolerancia'=>5]);
