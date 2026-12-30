<?php
declare(strict_types=1);
use App\Services\{EmissaoFiscal,NotaFiscal};

require __DIR__.'/../vendor/autoload.php';

function negarFiscal(callable $teste): void
{
    try { $teste(); } catch (DomainException) { return; }
    throw new RuntimeException('XML deveria ser recusado.');
}

$cnpj='00000000000000';
$cfg=['cnpj'=>$cnpj,'siglaUF'=>'ES','tpAmb'=>2,'CSC'=>'teste','CSCid'=>'1'];
$chave='322604'.$cnpj.'65'.str_repeat('0',22);
$xml=<<<XML
<NFe xmlns="http://www.portalfiscal.inf.br/nfe"><infNFe Id="NFe$chave">
<ide><mod>65</mod><tpAmb>2</tpAmb><tpNF>1</tpNF><indFinal>1</indFinal><finNFe>1</finNFe></ide>
<emit><CNPJ>$cnpj</CNPJ><enderEmit><UF>ES</UF></enderEmit></emit>
<total><ICMSTot><vNF>23.01</vNF></ICMSTot></total></infNFe></NFe>
XML;
if (EmissaoFiscal::validar($xml,$cfg,$cnpj,2301)['modelo']!==65) throw new RuntimeException('Modelo incorreto.');
negarFiscal(fn()=>EmissaoFiscal::validar($xml,$cfg,$cnpj,2300));
negarFiscal(fn()=>EmissaoFiscal::validar($xml,['tpAmb'=>1]+$cfg,$cnpj,2301));
negarFiscal(fn()=>EmissaoFiscal::validar($xml,$cfg,'11111111111111',2301));
negarFiscal(fn()=>NotaFiscal::conferir($xml,$cnpj,2301));
negarFiscal(fn()=>NotaFiscal::ler('<!DOCTYPE NFe>'.$xml,false));
negarFiscal(fn()=>NotaFiscal::ler('<nfeProc/>'));
if (isset($argv[1])) {
    $x=file_get_contents($argv[1]);
    $i=NotaFiscal::ler($x)->NFe->infNFe;
    $valor=(int)round((float)$i->total->ICMSTot->vNF*100);
    NotaFiscal::conferir($x,(string)$i->emit->CNPJ,$valor);
    negarFiscal(fn()=>NotaFiscal::conferir($x,(string)$i->emit->CNPJ,$valor+1));
    if (!str_starts_with(NotaFiscal::pdf($x),'%PDF-')) throw new RuntimeException('PDF indisponível.');
}
echo "OK controles fiscais locais sem transmissão\n";
