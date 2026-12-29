<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;

final class CalculoFolha
{
    // Valores em centavos. Referências e limites de aplicação no README.
    public static function tributos2026(int $base,int $dependentes,?int $inssConferido=null): array
    {
        $anterior=$soma=0;
        foreach ([162100=>750,290284=>900,435427=>1200,847555=>1400] as $limite=>$taxa) {
            $soma+=max(0,min($base,$limite)-$anterior)*$taxa;
            $anterior=$limite;
        }
        $inss=$inssConferido ?? (int)round($soma/10000);
        $tributavel=max(0,$base-max(60720,$inss+18959*$dependentes));
        [$taxa,$deducao]=match(true) {
            $tributavel<=242880=>[0,0],
            $tributavel<=282665=>[750,18216],
            $tributavel<=375105=>[1500,39416],
            $tributavel<=466468=>[2250,67549],
            default=>[2750,90873]
        };
        $reducao=$base<=500000?31289:($base<=735000?max(0,97862-round($base*0.133145)):0);
        return [$inss,(int)max(0,round($tributavel*$taxa/10000)-$deducao-$reducao)];
    }

    public static function parametros(array $d,string $mes): array
    {
        if (($d['modo'] ?? '')==='ponto') return ['modo'=>'ponto'];
        $cfg=['modo'=>'folha'];
        $d['percentual'] ??= '0';
        foreach (['salario','adicional','percentual','desconto','inss','irrf','extra','noturno'] as $k) {
            $v=str_replace(',','.',trim((string)($d[$k] ?? '')));
            if ($v==='' && in_array($k,['inss','irrf'],true) && str_starts_with($mes,'2026-')) {
                $cfg[$k]=null;
                continue;
            }
            if (!preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D',$v)) throw new DomainException('Confira os valores. Informe zero nos campos sem valor e não use pontos de milhar.');
            $cfg[$k]=(int)round((float)$v*100);
        }
        foreach (['divisor'=>744,'tolerancia'=>120,'dependentes'=>50] as $k=>$max) {
            $cfg[$k]=filter_var($d[$k] ?? '',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>$max]]);
            if ($cfg[$k]===false) throw new DomainException('Confira o divisor mensal, a tolerância e os dependentes.');
        }
        if (!$cfg['salario'] || !$cfg['divisor'] || $cfg['percentual']>50000 || $cfg['extra']>50000 || $cfg['noturno']>50000) {
            throw new DomainException('Confira o salário, o divisor e os percentuais.');
        }
        $cfg['entrada']=$d['entrada'] ?? '';
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$cfg['entrada'])) throw new DomainException('Informe o horário previsto de entrada.');
        $cfg['ausencias']=[];
        foreach ($d['ausencias'] ?? [] as $dia=>$tipo) {
            if (str_starts_with((string)$dia,$mes.'-') && in_array($tipo,['falta','abono','folga'],true)) $cfg['ausencias'][$dia]=$tipo;
        }
        $cfg['nota']=trim((string)($d['nota'] ?? ''));
        if (mb_strlen($cfg['nota'])>255) throw new DomainException('Escreva uma observação com até 255 caracteres.');
        return $cfg;
    }

    // Recorta apenas os trechos trabalhados, inclusive quando a pausa atravessa a meia-noite.
    private static function noite(int $inicio,int $fim): int
    {
        $s=0;
        for ($dia=strtotime('yesterday midnight',$inicio);$dia<$fim;$dia=strtotime('+1 day',$dia)) {
            $s+=max(0,min($fim,strtotime('+1 day 05:00',$dia))-max($inicio,strtotime('22:00',$dia)));
        }
        return $s;
    }

    public static function calcular(string $mes,array $cfg,array $escalas,array $turnos): array
    {
        $dias=$pendencias=[];
        $faltas=$atraso=$extras=$banco=$noturno=$trabalho=$pausas=$perda=0;
        $hoje=date('Y-m-d');
        $ultimo=min($hoje,date('Y-m-t',strtotime($mes.'-01')));
        $regra=null;
        for ($dia=$mes.'-01';$dia<=$ultimo;$dia=date('Y-m-d',strtotime($dia.' +1 day'))) {
            while (key($escalas)!==null && key($escalas)<=$dia) {
                $regra=current($escalas);
                next($escalas);
            }
            $lista=$turnos[$dia] ?? [];
            $eventos=$cfg['verbas'] ?? [];
            if ($dia>($eventos['saida'] ?? $ultimo) || (isset($eventos['inicio']) && $dia>=$eventos['inicio'] && $dia<=$eventos['fim'])) {
                if ($lista) $pendencias[]='Há ponto em férias ou após a saída em '.$dia;
                continue;
            }
            if (!$regra) {
                if ($lista) $pendencias[]='Defina a jornada para '.$dia;
                continue;
            }
            $previsto=$regra['semana'][date('N',strtotime($dia))]*60;
            if (!$lista && !$previsto) continue;
            $liquido=$noite=$extra=$tarde=$descanso=0;
            $situacao='Presente';
            if (!$lista) {
                if ($dia===$hoje) continue;
                $situacao=$cfg['ausencias'][$dia] ?? 'revisar';
                if ($situacao==='revisar') $pendencias[]='Confira a ausência de '.$dia;
                if ($situacao==='falta') {
                    $faltas++;
                    $perda+=$previsto;
                }
            } else {
                foreach ($lista as $t) {
                    if (!$t['fim']) {
                        $situacao='Turno aberto';
                        $pendencias[]='Encerre o turno de '.$dia;
                        continue;
                    }
                    $ini=strtotime($t['inicio']);
                    $fim=strtotime($t['fim']);
                    $liquido+=$fim-$ini;
                    $noite+=self::noite($ini,$fim);
                    foreach ($t['pausas'] as $p) {
                        $a=strtotime($p['inicio']);
                        $b=strtotime($p['fim']);
                        $descanso+=$b-$a;
                        $noite-=self::noite($a,$b);
                    }
                }
                $liquido-=$descanso;
                if ($liquido<0 || $noite<0) $pendencias[]='Confira os horários de '.$dia;
                $trabalho+=$liquido;
                $pausas+=$descanso;
                $noturno+=$noite;
                if ($previsto) {
                    $tarde=max(0,strtotime($lista[0]['inicio'])-strtotime($dia.' '.$cfg['entrada']));
                    if ($tarde<=$cfg['tolerancia']*60) $tarde=0;
                    $atraso+=$tarde;
                }
                if ($situacao==='Presente') {
                    $extra=max(0,$liquido-$previsto);
                    if ($regra['destino']==='banco') $banco+=$extra;
                    else $extras+=$extra;
                }
            }
            $dias[$dia]=compact('situacao','previsto','liquido','tarde','extra','noite','descanso');
        }
        if (!$regra) $pendencias[]='Cadastre a jornada para este mês.';
        $hora=$cfg['salario']/$cfg['divisor'];
        $valorExtra=(int)round($hora*$extras/3600*(1+$cfg['extra']/10000));
        $valorNoite=(int)round($hora*$noturno/3150*$cfg['noturno']/10000);
        $valorFalta=(int)round($hora*$perda/3600);
        $valorPercentual=(int)round($cfg['salario']*$cfg['percentual']/10000);
        $outros=$valorPercentual+$cfg['adicional']+$valorExtra+$valorNoite;
        $verbas=VerbasFolha::calcular($cfg,$outros,$valorFalta);
        $pendencias=array_merge($pendencias,$verbas['alertas']);
        $bruto=array_sum($verbas['creditos'])+$outros;
        $base=$verbas['base'];
        [$inss,$irrf]=str_starts_with($mes,'2026-') ? self::tributos2026($base,$cfg['dependentes'],$cfg['inss']) : [0,0];
        $inss=$cfg['inss'] ?? $inss;
        $irrf=$cfg['irrf'] ?? $irrf;
        $descontos=array_sum($verbas['debitos'])+$valorFalta+$cfg['desconto']+$inss+$irrf;
        $liquido=$bruto-$descontos;
        if ($liquido<0) $pendencias[]='Confira os descontos. O valor líquido ficou negativo.';
        return compact('verbas','dias','pendencias','faltas','atraso','extras','banco','noturno','trabalho','pausas',
            'valorExtra','valorNoite','valorPercentual','valorFalta','bruto','inss','irrf','descontos','liquido');
    }
}
