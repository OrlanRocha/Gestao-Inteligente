<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth,Empresas};
use DomainException;
use NFePHP\Common\Certificate;
use NFePHP\NFe\{Tools,Complements};
use PDO;

final class EmissaoFiscal
{
    public static function configuracao(): ?array
    {
        $dir=getenv('GEIN_FISCAL_DIR');
        if (!$dir || !is_dir($dir)) return null;
        $path=$dir.'/'.Empresas::id().'-'.Auth::unidade().'.json';
        if (!is_file($path)) return null;
        $config=json_decode(file_get_contents($path),true,flags:JSON_THROW_ON_ERROR);
        $amb=$config['nfe']['tpAmb'] ?? 0;
        if (!in_array($amb,[1,2],true) || ($amb===1 && ($config['producao'] ?? false)!==true)) return null;
        return $config;
    }

    public static function validar(string $xml,array $cfg,string $cnpj,int $valor): array
    {
        $r=NotaFiscal::ler($xml,false);
        $i=$r->infNFe;
        $modelo=(int)$i->ide->mod;
        $amb=(int)$i->ide->tpAmb;
        $chave=substr((string)$i['Id'],3);
        if (!preg_match('/^\d{44}$/D',$chave) || substr($chave,6,14)!==$cnpj || substr($chave,20,2)!==(string)$modelo ||
            (string)$i->emit->CNPJ!==$cnpj || $cfg['cnpj']!==$cnpj || (string)$i->emit->enderEmit->UF!==$cfg['siglaUF'] ||
            $amb!==$cfg['tpAmb'] || !in_array($modelo,[55,65],true) || (string)$i->ide->tpNF!=='1' ||
            (string)$i->ide->finNFe!=='1' || isset($r->Signature) || (int)round((float)$i->total->ICMSTot->vNF*100)!==$valor) {
            throw new DomainException('Confira a venda, o emitente, o ambiente e a chave do XML sem assinatura.');
        }
        if ($modelo===65 && (isset($i->dest->CNPJ) || (string)$i->ide->indFinal!=='1' || empty($cfg['CSC']) || empty($cfg['CSCid']))) {
            throw new DomainException('Confira o consumidor final e o CSC da NFC-e.');
        }
        return compact('chave','modelo','amb');
    }

    // A reserva é confirmada antes da chamada externa. Timeout não libera outro envio.
    public static function enviar(PDO $db,int $pedido,string $xml,string $cnpj,int $valor,array $config): string
    {
        $cfg=$config['nfe'];
        ['chave'=>$chave,'modelo'=>$modelo,'amb'=>$amb]=self::validar($xml,$cfg,$cnpj,$valor);
        $q=$db->prepare('SELECT id FROM fiscal_notas WHERE chave=? OR (unidade_id=gein_unidade() AND pedido=? AND ambiente=?)');
        $q->execute([$chave,$pedido,$amb]);
        if ($q->fetchColumn()) throw new DomainException('Venda ou chave já vinculada.');
        try {
            $cert=Certificate::readPfx(file_get_contents($config['pfx']),$config['senha']);
            $tools=new Tools(json_encode($cfg,JSON_THROW_ON_ERROR),$cert);
            $tools->model($modelo);
            $assinado=$tools->signNFe($xml);
        } catch (\Throwable) {
            throw new DomainException('Não foi possível assinar. Confira o XML, o certificado e as configurações fiscais.');
        }
        $db->prepare('INSERT INTO fiscal_envios(unidade_id,pedido,chave,ambiente,assinado,autor) VALUES(gein_unidade(),?,?,?,?,?)')
            ->execute([$pedido,$chave,$amb,$assinado,Auth::id()]);
        $db->commit();
        try {
            $resposta=$tools->sefazEnviaLote([$assinado],(string)$pedido,1);
            $db->prepare('UPDATE fiscal_envios SET resposta=? WHERE chave=? AND unidade_id=gein_unidade()')->execute([$resposta,$chave]);
            $proc=Complements::toAuthorize($assinado,$resposta);
        } catch (\Throwable) {
            throw new DomainException('Sem autorização confirmada. Confira o retorno e consulte a chave na SEFAZ antes de qualquer nova tentativa.');
        }
        $db->beginTransaction();
        return $proc;
    }
}
