<?php
declare(strict_types=1);

namespace App\Pagamentos;

use DomainException;
use PDO;

final class Configuracao
{
    public const LIMITES = [
        'pix_minutos'=>[31,43199,60], 'checkout_minutos'=>[5,1440,30],
        'vencimento_dias'=>[3,30,3], 'parcelas'=>[1,36,12], 'timeout'=>[3,15,8],
        'consulta_segundos'=>[10,300,20], 'tolerancia'=>[60,1800,300],
    ];

    public static function validar(array $dados): array
    {
        $o = ['ambiente'=>($dados['ambiente'] ?? '')==='producao' ? 'producao' : 'teste'];
        foreach (['ativo','pix','checkout','recorrencia','binario','retorno','loja_online'] as $k) {
            $o[$k] = !empty($dados[$k]);
        }
        foreach (self::LIMITES as $k=>[$min,$max,$padrao]) {
            $v = filter_var($dados[$k] ?? $padrao, FILTER_VALIDATE_INT);
            if ($v === false || $v<$min || $v>$max) {
                throw new DomainException("Confira $k. Use entre $min e $max.");
            }
            $o[$k] = $v;
        }
        foreach (['excluir_tipos','excluir_meios'] as $k) {
            $lista = strtolower(trim((string)($dados[$k] ?? '')));
            if (strlen($lista)>250 || !preg_match('/^[a-z0-9_, -]*$/D',$lista)) {
                throw new DomainException('Lista de meios inválida.');
            }
            $o[$k] = $lista;
        }
        $o['descricao'] = strtoupper(trim((string)($dados['descricao'] ?? 'GEIN')));
        if (!preg_match('/^[A-Z0-9 ]{1,13}$/D',$o['descricao'])) {
            throw new DomainException('Use de 1 a 13 letras ou números no descritor.');
        }
        if ($o['ativo'] && !$o['checkout'] && !$o['pix'] && !$o['recorrencia']) {
            throw new DomainException('Selecione um canal de pagamento.');
        }
        return $o;
    }

    public static function obter(PDO $db, string $conta, ?string $ambiente=null): array
    {
        if (!preg_match('/^(plataforma|loja_[1-9]\d*)$/D',$conta)) {
            throw new DomainException('Conta de recebimento inválida.');
        }
        $stmt = $db->prepare('SELECT opcoes FROM gateway_config WHERE conta=?');
        $stmt->execute([$conta]);
        $json = $stmt->fetchColumn();
        $o = self::validar($json ? json_decode($json,true,flags:JSON_THROW_ON_ERROR) : ['pix'=>1,'checkout'=>1,'retorno'=>1]);
        if ($ambiente !== null) {
            if (!in_array($ambiente,['producao','teste'],true)) {
                throw new DomainException('Ambiente inválido.');
            }
            $o['ambiente'] = $ambiente;
        }
        $prefixo = \App\Core\Empresas::prefixo().'GEIN_MP_'.strtoupper($conta.'_'.$o['ambiente']).'_';
        $o['conta'] = $conta;
        $o['prefixo'] = $prefixo;
        $o['recebedor'] = trim((string)getenv($prefixo.'USER_ID'));
        $o['base'] = rtrim(trim((string)\App\Core\Empresas::url('GEIN_PUBLIC_URL')),'/');
        $o['webhook'] = $o['base'].'/webhooks/mercadopago/'.$conta.'/'.$o['ambiente'];
        $o['pronto'] = function_exists('curl_init') && ctype_digit($o['recebedor'])
            && trim((string)getenv($prefixo.'ACCESS_TOKEN')) !== '' && trim((string)getenv($prefixo.'WEBHOOK_SECRET')) !== ''
            && preg_match('~^https://[a-z0-9.-]+(:[0-9]+)?$~iD',$o['base']);
        return $o;
    }

    public static function canais(PDO $db, string $conta, bool $online=false): array
    {
        if ($conta==='loja_0') return [];
        $o = self::obter($db,$conta);
        if (!$o['ativo'] || !$o['pronto'] || ($online && !$o['loja_online'])) return [];
        $canais = [];
        if ($o['checkout']) $canais['checkout'] = 'Checkout Pro';
        if ($o['pix']) $canais['pix'] = 'Pix com QR Code';
        return $canais;
    }

    public static function provedor(array $o, string $codigo='mercadopago'): Provedor
    {
        if (!$o['pronto']) {
            throw new DomainException('Configure credenciais, recebedor e URL HTTPS do servidor.');
        }
        return match ($codigo) {
            'mercadopago' => new MercadoPago($o,trim(getenv($o['prefixo'].'ACCESS_TOKEN')),trim(getenv($o['prefixo'].'WEBHOOK_SECRET'))),
            default => throw new DomainException('Provedor indisponível.'),
        };
    }
}
