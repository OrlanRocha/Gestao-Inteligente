<?php
declare(strict_types=1);
namespace App\Services;

use DomainException;
use NFePHP\Common\Signer;
use NFePHP\DA\NFe\{Danfe,Danfce};

final class NotaFiscal
{
    public static function ler(string $xml,bool $processado=true): \SimpleXMLElement
    {
        if (!$xml || strlen($xml)>2000000 || !preg_match('//u',$xml) || str_contains($xml,"\0") || stripos($xml,'<!DOCTYPE')!==false ||
            preg_match('/<\?xml[^>]*encoding\s*=\s*["\'](?!utf-8["\'])/i',$xml)) throw new DomainException('Use um XML UTF-8 de até 2 MB sem DTD.');
        $r=@simplexml_load_string($xml,\SimpleXMLElement::class,LIBXML_NONET);
        if (!$r || $r->getName()!==($processado?'nfeProc':'NFe') ||
            ($r->getNamespaces()[''] ?? '')!=='http://www.portalfiscal.inf.br/nfe' ||
            count($r->xpath('//*[local-name()="infNFe"]'))!==1) throw new DomainException('Confira o XML da nota.');
        return $r;
    }

    public static function conferir(string $xml,string $cnpj,int $centavos): array
    {
        $r=self::ler($xml);
        $i=$r->NFe->infNFe;
        $p=$r->protNFe->infProt;
        $chave=(string)$p->chNFe;
        $ambiente=(int)$i->ide->tpAmb;
        $modelo=(int)$i->ide->mod;
        if (count($r->NFe)!==1 || count($r->protNFe)!==1 || !preg_match('/^\d{44}$/D',$chave)
            || (string)$i['Id']!=='NFe'.$chave || !in_array($modelo,[55,65],true) || substr($chave,20,2)!==(string)$modelo
            || !in_array($ambiente,[1,2],true) || (int)$p->tpAmb!==$ambiente || (string)$p->cStat!=='100' || !(string)$p->nProt
            || (string)$i->emit->CNPJ!==$cnpj || substr($chave,6,14)!==$cnpj
            || !is_numeric((string)$i->total->ICMSTot->vNF) || (int)round((float)$i->total->ICMSTot->vNF*100)!==$centavos
            || (string)$i->ide->tpNF!=='1') throw new DomainException('Confira autorização, chave, emitente e total da venda.');
        if ($modelo===65 && isset($i->dest->CNPJ)) throw new DomainException('Selecione NFC-e de consumidor pessoa física.');
        try {
            $digest=$r->xpath('//*[local-name()="DigestValue"]');
            $ok=count($digest)===1 && (string)$digest[0]===(string)$p->digVal && Signer::isSigned($xml,'infNFe');
        } catch (\Throwable) { $ok=false; }
        if (!$ok) throw new DomainException('Não foi possível validar a assinatura e o resumo do protocolo.');
        return compact('chave','ambiente','modelo');
    }

    public static function pdf(string $xml): string
    {
        $i=self::ler($xml)->NFe->infNFe;
        $doc=match((string)$i->ide->mod){
            '55'=>new Danfe($xml),'65'=>new Danfce($xml),
            default=>throw new DomainException('Use modelo 55 ou 65.')
        };
        return $doc->render();
    }
}
