<?php
declare(strict_types=1);

use App\Models\{FolhaModel,JornadaModel,PontoModel};
use App\Services\CalculoFolha;

function testarFolha(PDO $db): void
{
    $recusar=static function(callable $fn): void {
        try { $fn(); } catch (DomainException) { return; }
        throw new RuntimeException('Esperada recusa do fechamento ou alteração.');
    };
    $f=new FolhaModel($db);
    $p=new PontoModel($db);
    $j=new JornadaModel($db);
    $mes='2025-04';
    $db->exec('SET @gein_uo=1');
    $regra=['acao'=>'jornada','pessoa'=>2,'semana'=>array_fill(1,7,'08:00'),'dia'=>'2025-04-27','destino'=>'separado'];
    $j->configurar($regra,2);
    $id=$p->abrir(['colaborador_id'=>2,'inicio'=>'2025-04-27 20:15:00']);
    $p->marcar($id,'intervalo','2025-04-27 23:45:00',2);
    $p->marcar($id,'voltar','2025-04-28 00:15:00',2);
    $cfg=['mes'=>$mes,'acao'=>'salvar','modo'=>'folha','pessoa'=>2,'salario'=>'2200,00','divisor'=>'220','tolerancia'=>5,'entrada'=>'20:00',
        'extra'=>'50','noturno'=>'20','percentual'=>'10','adicional'=>'100','desconto'=>'30','inss'=>'150','irrf'=>'0','dependentes'=>'0'];
    $gravar=static fn($d)=>$f->gravar($d+['mes'=>$mes,'versao'=>$f->resumo($mes)['versao']],2);
    $gravar($cfg);
    $fechar=['acao'=>'fechar','conferido'=>1];
    $recusar(fn()=>$gravar($fechar));
    $p->encerrar($id,'2025-04-28 05:45:00');
    $recusar(fn()=>$gravar($fechar));
    $gravar(['acao'=>'salvar','aba'=>'ponto','pessoa'=>2,'ausencias'=>['2025-04-28'=>'abono','2025-04-29'=>'falta','2025-04-30'=>'folga']]);
    $antes=$f->resumo($mes);
    $r=$antes['itens'][2];
    validarEmpresa($r['faltas']===1 && $r['atraso']===900 && $r['trabalho']===32400 && $r['noturno']===23400,'falta, atraso e horas noturnas sem pausa');
    validarEmpresa($r['valorNoite']===1486 && $r['valorExtra']===1500 && $r['valorFalta']===8000 && $r['valorPercentual']===22000 && $r['liquido']===228986,'proventos e descontos em centavos');
    $recusar(fn()=>$f->gravar($fechar+['mes'=>$mes,'versao'=>'desatualizada'],2));
    $gravar($fechar);
    $final=$f->resumo($mes);
    $dp=new \App\Models\PessoalModel($db);
    $base=['inicio'=>'2025-02-01','descricao'=>'Operação'];
    $recusar(fn()=>$dp->salvar(2,'ferias',$base,2));
    $dp->salvar(2,'admissao',$base,2);
    $dp->salvar(2,'contratos',['valor'=>'2200,00']+$base,2);
    $dp->salvar(2,'ferias',['fim'=>'2025-02-15']+$base,2);
    $recusar(fn()=>$dp->salvar(2,'afastamentos',['fim'=>'2025-02-07']+$base,2));
    $dp->salvar(2,'documentos',$base,2,'%PDF-1.4');
    validarEmpresa(count($dp->lista(2))===4 && array_keys($dp->recibo(2,$mes)['itens'])===[2] && !$dp->recibo(99999,$mes),'ficha e holerite pessoal');

    $curso=['descricao'=>'Formação digital','instituicao'=>'LinkedIn Learning','horas'=>1,'minutos'=>7,
        'inicio'=>'2024-01-01','fim'=>date('Y-m-d',strtotime('+30 days')),'codigo'=>'ABC'];
    $pdf=getenv('GEIN_QA_CERTIFICADO')?file_get_contents(getenv('GEIN_QA_CERTIFICADO')):'%PDF-1.4';
    $dp->salvar(2,'cursos',$curso,2,$pdf);
    $cid=array_key_first($dp->cursos(2));
    validarEmpresa($dp->arquivo(2,$cid,'cursos')===$pdf && (int)$dp->cursos(2)[$cid]['minutos']===67 && count($dp->alertasCursos())===1,'certificado preservado e alerta de 30 dias');
    $avisos=new \App\Services\AvisosCursos($db);
    $captura=[];
    $transporte=static function($canal,$destino,$texto) use (&$captura) {
        $captura[]=$canal.' '.$destino.' '.$texto;
        return true;
    };
    $regras=['prazos'=>'30, 7, 0','repetir'=>'7','gestores'=>[2],'canais'=>['pessoa'=>['email'=>1,'whatsapp'=>1],
        'gestor'=>['email'=>1,'whatsapp'=>1]],'telefones'=>[2=>'(27) 99999-9999']];
    $recusar(fn()=>$avisos->salvar(['gestores'=>[99999]]+$regras,2));
    $recusar(fn()=>$avisos->salvar(['prazos'=>'-1']+$regras,2));
    $avisos->salvar($regras,2);
    validarEmpresa($avisos->executar(true,$transporte)['previstos']===2 && !$captura,'simulação de avisos sem disparo');
    validarEmpresa($avisos->executar(false,$transporte)['enviados']===2 && $avisos->executar(false,$transporte)['enviados']===0 &&
        count($captura)===2 && str_contains($captura[1],'5527999999999'),'e-mail e WhatsApp sem duplicar gestor e funcionário');
    validarEmpresa($avisos::etapa(-6,$avisos->config())===null && $avisos::etapa(-15,$avisos->config())===-14 &&
        $avisos::etapa(6,$avisos->config())===7 && $avisos::etapa(0,$avisos->config())===0,'cadência de renovação e recuperação sem acumular mensagens');
    $db->beginTransaction();
    try {
        $db->exec("INSERT INTO usuarios(nome,email,senha,perfil,ativo,lojista_id,unidade_id)
            VALUES('Pessoa Teste','teste@example.org','bloqueada','operador',1,1,1)");
        $func=(int)$db->lastInsertId();
        $db->exec("INSERT INTO pessoal_eventos(unidade_id,pessoa,tipo,descricao,inicio,fim,autor)
            VALUES(1,$func,'cursos','Formação de equipe','2024-01-01',CURDATE(),2)");
        $avisos->salvar(['telefones'=>[2=>'27999999999',$func=>'27988888888']]+$regras,2);
        $captura=[];
        $envios=$avisos->executar(false,$transporte);
        validarEmpresa($envios['enviados']===4 && count(array_filter($captura,fn($msg)=>str_contains($msg,'Pessoa Teste')))===2 &&
            count(array_filter($captura,fn($msg)=>str_contains($msg,'Seu certificado')))===2,'avisos distintos para funcionário e gestor nos dois canais');
        $db->exec("UPDATE cursos_disparos SET estado='falha',atualizado=NOW()-INTERVAL 2 HOUR WHERE usuario=$func AND canal='email'");
        validarEmpresa($avisos->executar(false,$transporte)['enviados']===1,'nova tentativa apenas para o canal que falhou');
    } finally { $db->rollBack(); }
    $recusar(fn()=>$dp->arquivo(2,$cid));
    $recusar(fn()=>$dp->arquivo(99999,$cid,'cursos'));
    $recusar(fn()=>$dp->salvar(2,'cursos',$curso,2));
    $recusar(fn()=>$dp->salvar(2,'cursos',['fim'=>'2023-01-01']+$curso,2));
    $dp->salvar(2,'cursos',['codigo'=>'DEF','inicio'=>date('Y-m-d'),'fim'=>'','renovar'=>$cid]+$curso,2);
    validarEmpresa(!$dp->alertasCursos() && $dp->cursos(2)[$cid]['situacao'][1]==='Renovado','renovação preserva histórico sem alertas antigos');
    $avisos->salvar(['prazos'=>'31']+$regras,2);
    validarEmpresa(!$avisos->executar(true,$transporte)['previstos'],'renovação encerra os disparos');
    $dp->salvar(2,'cursos',['cancelar'=>array_key_first($dp->cursos(2))],2);
    validarEmpresa(count($dp->alertasCursos())===1 && $dp::validade('2025-01-01','2025-01-02')[0]==='vencido'
        && $dp::validade('2025-01-02','2025-01-02')[1]==='Vence hoje' && $dp::validade(null)[0]==='neutro','cancelamento restaura aviso e limites de validade');
    validarEmpresa(isset($final['fechado']) && $final['totais']===$antes['totais'],'fechamento preserva a folha');
    $recusar(fn()=>$j->configurar($regra,2));
    $recusar(fn()=>$p->abrir(['colaborador_id'=>2,'inicio'=>'2025-04-29 12:00:00']));
    $recusar(fn()=>$f->gravar($cfg,2));
    $db->exec('SET @gein_uo=0');
    $recusar(fn()=>$dp->arquivo(2,$cid,'cursos'));
    validarEmpresa(!$avisos->historico() && !$avisos->config()['canais'],'histórico e regras de alertas isolados');
    validarEmpresa(!$dp->alertasCursos(),'alertas isolados por filial');
    validarEmpresa(!$dp->lista(2) && !$dp->recibo(2,$mes),'portal isolado por unidade');
    validarEmpresa(empty($f->resumo($mes)['fechado']) && !$f->resumo($mes)['totais']['liquido'],'salário e fechamento isolados por filial');
    $db->exec('SET @gein_uo=1');
    $reabrir=['mes'=>$mes,'acao'=>'reabrir','id'=>$final['fechado']];
    $recusar(fn()=>$f->gravar($reabrir,2));
    $f->gravar($reabrir+['motivo'=>'Correção de jornada'],2);
    validarEmpresa(!$dp->recibo(2,$mes),'reabertura retira holerite do portal');
    $j->configurar(array_replace($regra,['destino'=>'banco']),2);
    $novo=$f->resumo($mes)['itens'][2];
    validarEmpresa($novo['valorExtra']===0 && $novo['banco']===3600 && $f->historico()[0]['motivo']==='Correção de jornada','reabertura auditada e extra no banco sem pagamento duplo');
    $db->exec('SET @gein_uo=0');
    validarEmpresa(CalculoFolha::tributos2026(162100,0)===[12158,0] && CalculoFolha::tributos2026(500000,0)[1]===0 &&
        CalculoFolha::tributos2026(600000,0)[1]>0 && CalculoFolha::tributos2026(900000,0)[0]===CalculoFolha::tributos2026(1200000,0)[0],
        'INSS progressivo, teto e redução mensal de IRRF');
    $calc=static fn($campos)=>\App\Services\VerbasFolha::calcular(['salario'=>300000,'inss'=>0,'irrf'=>0,
        'verbas'=>\App\Services\VerbasFolha::validar('2025-04',$campos+['taxa'=>8])],0,0);
    validarEmpresa($calc([])['fgts']===24000 && $calc(['taxa'=>2])['fgts']===6000,'FGTS comum e aprendiz');
    $ferias=$calc(['gozo'=>1,'inicio'=>'2025-04-01','fim'=>'2025-04-15','pagoFerias'=>'2000,00']);
    validarEmpresa(array_sum($ferias['creditos'])===350000 && array_sum($ferias['debitos'])===200000 && $ferias['fgts']===28000,'férias com terço sem duplicar salário');
    validarEmpresa($calc(['parcela'=>'final','avos'=>12,'adiantado'=>'1500'])['fgts']===36000,'13º desconta primeira parcela na base');
    $saida=['saida'=>'2025-04-15','diasSaldo'=>15,'avosFerias'=>6,'aviso'=>30,'baseMulta'=>'10000','avos'=>6];
    $acordo=$calc(['motivo'=>'acordo']+$saida);
    validarEmpresa($acordo['multa']===200000 && $acordo['fgts']===36000 && array_sum($acordo['creditos'])===650000 &&
        $calc(['motivo'=>'dispensa']+$saida)['multa']===400000,'acordo e dispensa');
    $recusar(fn()=>$calc(['taxa'=>7]));
    $recusar(fn()=>$calc(['gozo'=>1,'inicio'=>'2025-04-01','fim'=>'2025-05-01']));
}
