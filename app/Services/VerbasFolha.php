<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;

final class VerbasFolha
{
    public const MOTIVOS=['normal'=>'Sem desligamento','dispensa'=>'Dispensa sem justa causa','acordo'=>'Acordo entre as partes',
        'pedido'=>'Pedido de demissão','termino'=>'Fim de contrato no prazo','justa'=>'Dispensa por justa causa'];
    public const PARCELAS=['nenhum'=>'Sem pagamento de 13º','adiantamento'=>'Primeira parcela','final'=>'Parcela final ou única'];

    private static function inteiro(array $d,string $k,int $max): int
    {
        $n=filter_var($d[$k] ?? 0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>$max]]);
        if ($n===false) throw new DomainException("Informe uma quantidade entre 0 e $max.");
        return $n;
    }

    private static function dinheiro(array $d,string $k): int
    {
        $valor=trim((string)($d[$k] ?? '0'));
        if (!preg_match('/^\d{1,8}([.,]\d{1,2})?$/D',$valor)) throw new DomainException('Use valores como 1250,50 ou informe zero.');
        return (int)round(100*(float)str_replace(',','.',$valor));
    }

    private static function data(array $d,string $k,string $mes): string
    {
        $dia=$d[$k] ?? '';
        $data=\DateTimeImmutable::createFromFormat('!Y-m-d',$dia);
        if (!$data || !str_starts_with($dia,$mes.'-') || $data->format('Y-m-d')!==$dia) {
            throw new DomainException('Escolha datas dentro do mês da folha.');
        }
        return $dia;
    }

    public static function validar(string $mes,array $d): array
    {
        $motivo=$d['motivo'] ?? 'normal';
        $parcela=$d['parcela'] ?? 'nenhum';
        $taxa=self::inteiro($d,'taxa',8);
        if (!isset(self::MOTIVOS[$motivo],self::PARCELAS[$parcela]) || !in_array($taxa,[2,8],true)) {
            throw new DomainException('Confira o tipo de contrato e o pagamento selecionado.');
        }
        $v=compact('taxa','motivo');
        if ($motivo!=='normal') {
            $v['saida']=self::data($d,'saida',$mes);
            $v['diasSaldo']=self::inteiro($d,'diasSaldo',30);
            $v['adquiridas']=self::inteiro($d,'adquiridas',360);
            $v['avosFerias']=$motivo==='justa'?0:self::inteiro($d,'avosFerias',12);
            if (in_array($motivo,['dispensa','acordo'],true)) {
                $v['baseMulta']=self::dinheiro($d,'baseMulta');
                $v['aviso']=self::inteiro($d,'aviso',90);
            }
            if ($motivo==='pedido') $v['avisoDesconto']=self::inteiro($d,'avisoDesconto',30);
            $parcela=$motivo==='justa'?'nenhum':'final';
        } elseif (!empty($d['gozo'])) {
            $v['inicio']=self::data($d,'inicio',$mes);
            $v['fim']=self::data($d,'fim',$mes);
            if ($v['fim']<$v['inicio']) throw new DomainException('O último dia de férias deve vir depois do início ou ser o mesmo dia.');
            $v['gozo']=(int)substr($v['fim'],8)-(int)substr($v['inicio'],8)+1;
            if ($v['gozo']>30) throw new DomainException('Confira o período de férias. O máximo é 30 dias.');
            $v['pagoFerias']=self::dinheiro($d,'pagoFerias');
        }
        $v['parcela']=$parcela;
        if ($parcela==='adiantamento') {
            $v['anterior']=self::dinheiro($d,'anterior');
            if (!$v['anterior']) throw new DomainException('Informe o salário do mês anterior.');
        }
        if ($parcela==='final') {
            $v['avos']=self::inteiro($d,'avos',12);
            foreach (['adiantado','inss13','irrf13'] as $k) $v[$k]=self::dinheiro($d,$k);
        }
        return $v;
    }

    public static function calcular(array $cfg,int $outros,int $faltas): array
    {
        $v=$cfg['verbas'] ?? [];
        $sal=$cfg['salario'];
        $gozo=$v['gozo'] ?? 0;
        $ferias=(int)round($sal*$gozo/30);
        $salarioMes=isset($v['saida'])?(int)round($sal*$v['diasSaldo']/30):$sal-$ferias;
        $indenizadas=(int)round($sal*(($v['adquiridas'] ?? 0)/30+($v['avosFerias'] ?? 0)/12));
        $terco=(int)round(($ferias+$indenizadas)/3);
        $decimo=isset($v['anterior'])?(int)round($v['anterior']/2):(int)round($sal*($v['avos'] ?? 0)/12);
        $adiantado=$v['adiantado'] ?? 0;
        $acordo=($v['motivo'] ?? '')==='acordo';
        $aviso=(int)round($sal*($v['aviso'] ?? 0)/($acordo?60:30));
        $descontoAviso=(int)round($sal*($v['avisoDesconto'] ?? 0)/30);
        $multa=(int)round(($v['baseMulta'] ?? 0)*($acordo?0.2:0.4));
        $base=max(0,$salarioMes+$outros+$ferias+($gozo?$terco:0)-$faltas);
        $baseFgts=$base+$aviso+max(0,$decimo-$adiantado);
        $taxa=$v['taxa'] ?? 8;
        $fgts=(int)round($baseFgts*$taxa/100);
        $creditos=['Salário ou saldo de salário'=>$salarioMes,'Férias gozadas'=>$ferias,'Férias indenizadas'=>$indenizadas,
            'Terço de férias'=>$terco,'13º salário'=>$decimo,'Aviso prévio indenizado'=>$aviso];
        $debitos=['Férias já pagas'=>$v['pagoFerias'] ?? 0,'13º adiantado'=>$adiantado,'INSS do 13º'=>$v['inss13'] ?? 0,
            'IRRF do 13º'=>$v['irrf13'] ?? 0,'Aviso prévio descontado'=>$descontoAviso];
        $alertas=[];
        if (($v['pagoFerias'] ?? 0)>$ferias+$terco) $alertas[]='Confira o adiantamento de férias.';
        if ($adiantado+($v['inss13'] ?? 0)+($v['irrf13'] ?? 0)>$decimo) $alertas[]='Confira os descontos do 13º.';
        if (($gozo || isset($v['saida'])) && ($cfg['inss']===null || $cfg['irrf']===null)) {
            $alertas[]='Informe na aba Equipe o INSS e o IRRF conferidos do mês, incluindo férias e sem o 13º.';
        }
        return compact('creditos','debitos','base','baseFgts','taxa','fgts','multa','alertas');
    }

    public static function linhas(array $r): array
    {
        $c=$r['cfg'];
        $mais=($r['verbas']['creditos'] ?? ['Salário'=>$c['salario']])+['Horas extras'=>$r['valorExtra'],
            'Adicional noturno'=>$r['valorNoite'],'Adicional percentual'=>$r['valorPercentual'],'Outros adicionais'=>$c['adicional']];
        $menos=($r['verbas']['debitos'] ?? [])+['Faltas'=>$r['valorFalta'],'INSS'.($c['inss']===null?' estimado':'')=>$r['inss'],
            'IRRF'.($c['irrf']===null?' estimado':'')=>$r['irrf'],'Outros descontos'=>$c['desconto']];
        return [array_filter($mais),array_filter($menos)];
    }
}
