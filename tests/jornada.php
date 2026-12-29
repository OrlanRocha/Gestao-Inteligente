<?php
declare(strict_types=1);

use App\Models\{JornadaModel,PontoModel,RelatorioModel};

function testarJornada(PDO $db): void
{
    $p=new PontoModel($db);
    $j=new JornadaModel($db);
    $recusar=static function(callable $fn): void {
        try { $fn(); } catch (DomainException) { return; }
        throw new RuntimeException('Marcação ou ajuste inválido aceito.');
    };
    $db->exec('SET @gein_uo=0');
    $regra=['acao'=>'jornada','pessoa'=>2,'semana'=>array_fill(1,7,'08:00')];
    $j->configurar($regra+['dia'=>'2025-03-01','destino'=>'banco'],2);
    $abrir=static fn($hora)=>$p->abrir(['colaborador_id'=>2,'inicio'=>$hora.':00']);
    $a=$abrir('2025-03-03 08:00');
    $p->marcar($a,'pausa','2025-03-03 10:00:00',2);
    $recusar(fn()=>$p->marcar($a,'intervalo','2025-03-03 10:01:00',2));
    $recusar(fn()=>$p->encerrar($a,'2025-03-03 10:02:00'));
    $recusar(fn()=>$p->marcar($a,'voltar','2025-03-03 09:59:00',2));
    $p->marcar($a,'voltar','2025-03-03 10:15:00',2);
    $p->encerrar($a,'2025-03-03 12:15:00');
    $b=$abrir('2025-03-03 13:00');
    $p->marcar($b,'intervalo','2025-03-03 15:00:00',2);
    $p->marcar($b,'voltar','2025-03-03 15:30:00',2);
    $resumo=static fn($inicio,$fim)=>$j->relatorio([0=>'Matriz'],$inicio,$fim,2)[0];
    validarEmpresa($resumo('2025-03-01','2025-03-03')['saldo']===0,'dia com turno aberto aguarda encerramento');
    $p->encerrar($b,'2025-03-03 18:30:00');
    $r=$resumo('2025-03-01','2025-03-03');
    validarEmpresa($r['liquido']===32400 && $r['pausas']===2700 && $r['extras']===3600 && $r['saldo']===3600,
        'dois turnos, 45 minutos de pausas e uma única jornada de oito horas');
    $geral=(new RelatorioModel($db))->horasTrabalhadas('2025-03-03','2025-03-03');
    validarEmpresa((int)$geral[0]['minutos_totais']===540,'relatório gerencial usa horas líquidas');
    $j->configurar($regra+['dia'=>'2025-03-04','destino'=>'separado'],2);
    $c=$abrir('2025-03-04 18:00');
    $p->marcar($c,'intervalo','2025-03-04 23:30:00',2);
    $p->marcar($c,'voltar','2025-03-05 00:30:00',2);
    $p->encerrar($c,'2025-03-05 04:00:00');
    $ajuste=['acao'=>'debito','dia'=>'2025-03-05','tempo'=>'00:30','pessoa'=>2,'motivo'=>'Folga','operacao'=>bin2hex(random_bytes(16))];
    $j->configurar($ajuste,2);
    $recusar(fn()=>$j->configurar($ajuste,2));
    $r=$resumo('2025-03-04','2025-03-05');
    validarEmpresa($r['anterior']===3600 && $r['saldo']===1800 && $r['separado']===3600 && $r['pausas']===3600,
        'virada de dia, saldo anterior, extras separadas e débito sem duplicar');
    $d=$abrir('2025-03-06 08:00');
    $db->exec('SET @gein_uo=1');
    $recusar(fn()=>$p->marcar($d,'pausa','2025-03-06 09:00:00',2));
    $e=$abrir('2025-03-07 08:00');
    $p->encerrar($e,'2025-03-07 10:00:00');
    $filial=$j->relatorio([1=>'Centro'],'2025-03-01','2025-03-08',2);
    validarEmpresa(count($filial)===1 && $filial[0]['saldo']===0 && $filial[0]['liquido']===7200,'filial sem jornada não herda regras nem saldo da matriz');
    $db->exec('SET @gein_uo=0');
    $p->encerrar($d,'2025-03-06 15:00:00');
    validarEmpresa($resumo('2025-03-06','2025-03-08')['saldo']===-1800,'saldo negativo e dia sem ponto sem desconto');
}
