<?php
declare(strict_types=1);

use App\Models\{RedeModel,EstoqueModel,RecursosModel,UserModel,CaixaModel,PdvModel};
use App\Core\Auth;

function testarRede(PDO $db): void
{
    $rede=new RedeModel($db);
    $users=new UserModel($db);
    $estoque=new EstoqueModel($db);
    $caixa=new CaixaModel($db);
    $dono=$users->contaDaInstalacao(4);
    $operador=$users->contaDaInstalacao(2);
    $rede->ativar($dono,0);
    (new RecursosModel($db))->filial('Loja Norte','Rua das Palmeiras');
    $norte=array_search('Loja Norte',$rede->unidades(),true);
    recusar(fn()=>$rede->ativar($operador,$norte));
    verificar(!isset($rede->permitidas($operador)[$norte]),'filial fechada sem vínculo');
    $item=$estoque->create(['sku'=>'REDE-A','descricao'=>'Teste de rede','quantidade'=>10,'unidade'=>'kg','custo_medio'=>7,
        'lote'=>'N1','validade'=>date('Y-m-d',strtotime('+3 months'))],4);
    $op=bin2hex(random_bytes(16));
    $rede->transferir($norte,$item,'2,5',$op,4);
    recusar(fn()=>$rede->transferir($norte,$item,'2,5',$op,4));
    recusar(fn()=>$rede->transferir($norte,$item,'9',bin2hex(random_bytes(16)),4));
    verificar((float)$estoque->find($item)['quantidade']===7.5,'transferência atômica sem duplicação ou saldo negativo');
    $terminal=$caixa->criarTerminal('UO1','Caixa da matriz');
    $rede->ativar($dono,$norte);
    verificar(!$estoque->find($item) && !$caixa->listarTerminais(),'filial não consulta saldo nem terminal da matriz');
    $saldo=$db->query("SELECT e.quantidade,e.custo_medio,l.codigo,l.validade FROM uo_estoque e JOIN uo_estoque_lotes l ON l.produto_id=e.id WHERE e.sku='REDE-A'")->fetch();
    verificar((float)$saldo['quantidade']===2.5 && (float)$saldo['custo_medio']===7.0 && $saldo['codigo']==='N1'
        && $saldo['validade']===date('Y-m-d',strtotime('+3 months')),'destino mantém custo, lote e validade');
    recusar(fn()=>$caixa->abrir(0,'Teste',4,null,$terminal));
    $tn=$caixa->criarTerminal('UO1','Caixa do Norte');
    $uid=$users->create(['nome'=>'Gerente Norte','email'=>'norte@example.org','senha'=>'teste','perfil'=>'gerente']);
    $gerente=$users->contaDaInstalacao($uid);
    verificar(array_keys($rede->permitidas($gerente))===[$norte],'novo gerente pertence apenas à UO selecionada');
    $rede->acesso($uid,0,'adicional',['estoque'],4);
    $linha=$rede->alteracoes()[0];
    verificar((int)$linha['autor']===4 && json_decode($linha['depois'],true)['regras'][0]===['estoque'],'histórico identifica dono e alteração por UO');
    verificar($rede->ativar($gerente,0)===['estoque'],'permissões adicionais por unidade');
    verificar($rede::selecionar([0=>'Matriz',$norte=>'Norte'],999,$norte)===$norte,'perda de acesso retorna à unidade principal');
    verificar(!$rede->permitidas(['perfil'=>'admin']+$dono) && !$rede->permitidas(['perfil'=>'suporte_gein']+$dono),'plataforma sem UO comercial');
    $pontoRede=new \App\Models\PontoModel($db);
    $turno=$pontoRede->abrir(['colaborador_id'=>$uid,'inicio'=>'2026-01-05 08:00:00']);
    recusar(fn()=>$rede->acesso($uid,0,'revogar',[]));
    $pontoRede->encerrar($turno,'2026-01-05 12:00:00');
    verificar(count($rede->alteracoes())===1,'recusa não grava alteração');
    $rede->acesso($uid,0,'revogar',[],4);
    verificar($rede->alteracoes()[0]['acao']==='revogar','revogação auditada');
    recusar(fn()=>$rede->ativar($gerente,0));
    $rede->cargo($norte,'Turno',['estoque']);
    verificar(count($rede->cargos())===1,'modelo por UO');
    $rede->cargo($norte,'',[],(int)$rede->cargos()[0]['id']);
    recusar(fn()=>$rede->lote([$uid],[0,999999],['ponto'],4));
    verificar(!isset($rede->permitidas($gerente)[0]),'lote inválido não aplica alterações parciais');
    $rede->lote([$uid],[0,$norte],['estoque'],4,date('Y-m-d',strtotime('+1 day')));
    verificar($rede->ativar($gerente,0)===['estoque'] && $rede->ativar($gerente,$norte)===['estoque'],'lote temporário em duas unidades');
    $db->exec("UPDATE rede_temporarios SET ate=CURDATE()-INTERVAL 1 DAY WHERE usuario=$uid");
    recusar(fn()=>$rede->ativar($gerente,0));
    verificar($rede->ativar($gerente,$norte)===null,'expiração restaura perfil da unidade principal');
    $rede->ativar($dono,$norte);
    $guia=new \App\Models\DashboardModel($db);
    $progresso=new \App\Models\GuiaModel($db);
    $progresso->salvar(4,['loja'=>true,'delivery'=>true],true);
    $progresso->salvar(4,['delivery'=>false]);
    $salvo=$progresso->salvar(4,['delivery'=>true,'closed'=>true],true);
    verificar($salvo['loja']==='conferido' && $salvo['delivery']==='pendente' && $salvo['closed']==='fechado',
        'importação preserva decisões mais recentes do guia');
    verificar(!isset($progresso->carregar($uid)['loja']),'preferências separadas por usuário');
    recusar(fn()=>$progresso->salvar(4,['loja'=>'feito']));
    recusar(fn()=>$progresso->salvar(4,['unidade'=>true]));
    $inicio=$guia->primeirosPassos($uid);
    verificar($inicio['estoque'] && !$inicio['caixa'] && !$inicio['pos'], 'guia detecta saldo da filial antes da primeira venda');
    $caixa->abrir(10,'Gerente Norte',$uid,null,$tn);
    verificar($guia->primeirosPassos($uid)['caixa'] && !$guia->primeirosPassos(4)['caixa'], 'guia considera o caixa do próprio operador');
    $pdv=new PdvModel($db);
    $produto=(int)$db->query("SELECT id FROM uo_estoque WHERE sku='REDE-A'")->fetchColumn();
    recusar(fn()=>$pdv->criarVenda(['tipo'=>'balcao'],[['produto_id'=>$item,'quantidade'=>1]],$uid));
    $pedido=$pdv->criarVenda(['tipo'=>'balcao','forma_pagamento'=>'dinheiro','finalizar_imediato'=>1],
        [['produto_id'=>$produto,'quantidade'=>1]],$uid);
    $progresso->carregar(4);
    verificar($progresso->salvar(4,['pos'=>true])['pos']==='feito','venda confirmada prevalece sobre preferência antiga');
    verificar($guia->primeirosPassos($uid)['pos'] && !$guia->primeirosPassos($uid)['delivery'], 'guia distingue venda de balcão e entrega');
    $rede->ativar($dono,0);
    verificar(!isset($progresso->carregar(4)['loja']),'progresso do guia separado por filial');
    verificar(!$guia->primeirosPassos($uid)['caixa'], 'guia separa o caixa de cada unidade');
    verificar(!$pdv->findWithItems($pedido) && (float)$estoque->find($item)['quantidade']===7.5,'venda da filial não altera saldo nem histórico da matriz');
    $res=$rede->relatorio(date('Y-m-01'),date('Y-m-d'));
    verificar((int)$res[$norte]['caixas']===1 && (float)$res[$norte]['estoque']===10.5 && (float)$res[$norte]['receita']===7.0 && (int)$res[$norte]['pedidos']===1,'rede consolida estoque e caixas individuais');
    verificar(!in_array($uid,array_column($users->all(),'id')),'equipe de outra unidade não aparece na matriz');
    recusar(fn()=>(new RecursosModel($db))->remover($norte));
    $rede->chamado('Pedido de suporte da matriz');
    $chamado=$rede->chamados(true)[0];
    $rede->chamado('Resolvido',1,(int)$chamado['id']);
    verificar($rede->chamados(false)[0]['resposta']==='Resolvido','suporte vinculado à loja');

    verificar(Auth::login($users->find(1), $users) && Auth::isSuperAdmin()
        && !Auth::can('pos') && !Auth::can('estoque'), 'admin sem operação da loja');
    $db->exec("INSERT INTO usuarios(nome,email,senha,perfil,ativo)
        VALUES ('Equipe','suporteqa@example.org','teste','suporte_gein',1)");
    verificar(Auth::login($users->find((int)$db->lastInsertId()), $users)
        && Auth::plataforma() && !Auth::isSuperAdmin() && !Auth::can('integracoes')
        && !Auth::can('caixa'), 'suporte sem acesso administrativo ou comercial');
    Auth::logout();
}
