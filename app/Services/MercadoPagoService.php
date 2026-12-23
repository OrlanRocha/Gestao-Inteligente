<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;

final class MercadoPagoService
{
    public static function habilitado(): bool
    {
        return function_exists('curl_init') && trim((string)getenv(\App\Core\Empresas::prefixo().'GEIN_MP_ACCESS_TOKEN')) !== '';
    }

    public function consultar(array $c, string $email): array
    {
        if (!self::habilitado()) {
            throw new DomainException('Configure o Pix no servidor.');
        }
        $url = 'https://api.mercadopago.com/v1/payments';
        $headers = ['Authorization: Bearer '.trim(getenv(\App\Core\Empresas::prefixo().'GEIN_MP_ACCESS_TOKEN')), 'Content-Type: application/json'];
        $opcoes = [CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>12];
        if ($c['provedor_id']) {
            $url .= '/'.rawurlencode($c['provedor_id']);
        } else {
            $headers[] = 'X-Idempotency-Key: '.$c['chave'];
            $opcoes[CURLOPT_POSTFIELDS] = json_encode([
                'transaction_amount'=>(float)$c['valor'], 'payment_method_id'=>'pix',
                'description'=>'Pedido GEIN #'.$c['pedido_id'], 'external_reference'=>$c['chave'],
                'payer'=>['email'=>$email],
            ], JSON_THROW_ON_ERROR);
        }
        $http = curl_init($url);
        curl_setopt_array($http, $opcoes + [CURLOPT_HTTPHEADER=>$headers]);
        $body = curl_exec($http);
        $status = curl_getinfo($http,CURLINFO_RESPONSE_CODE);
        $dados = json_decode((string)$body,true);
        if (!$c['provedor_id'] && in_array($status, [400,401,403,422], true) && isset($dados['error']) && !isset($dados['id'])) {
            return ['recusa_http'=>$status];
        }
        if ($status < 200 || $status >= 300 || !is_array($dados)) {
            throw new DomainException("Pix sem confirmação (HTTP $status). Verifique a configuração e retome a mesma cobrança.");
        }
        return $dados;
    }
}
