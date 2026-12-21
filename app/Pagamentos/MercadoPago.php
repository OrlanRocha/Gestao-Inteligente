<?php
declare(strict_types=1);

namespace App\Pagamentos;

use DomainException;
use RuntimeException;

final class MercadoPago implements ProvedorContinuo
{
    public function __construct(
        private array $op,
        #[\SensitiveParameter] private string $token,
        #[\SensitiveParameter] private string $segredo,
        private ?\Closure $transporte = null
    ) {}

    private function api(string $rota, ?array $dados=null, ?string $chave=null, ?string $metodo=null): array
    {
        if ($this->transporte) {
            return ($this->transporte)($rota,$dados,$chave,$metodo);
        }
        $http = curl_init('https://api.mercadopago.com'.$rota);
        $headers = ['Authorization: Bearer '.$this->token, 'Content-Type: application/json'];
        if ($chave) {
            $headers[] = 'X-Idempotency-Key: '.$chave;
        }
        curl_setopt_array($http, [
            CURLOPT_HTTPHEADER=>$headers, CURLOPT_CONNECTTIMEOUT=>3,
            CURLOPT_TIMEOUT=>$this->op['timeout'], CURLOPT_RETURNTRANSFER=>true,
        ]);
        if ($dados !== null) {
            curl_setopt($http,CURLOPT_POSTFIELDS,json_encode($dados ?: (object)[],JSON_THROW_ON_ERROR));
            if ($metodo) {
                curl_setopt($http,CURLOPT_CUSTOMREQUEST,$metodo);
            }
        }
        $raw = curl_exec($http);
        $status = curl_getinfo($http,CURLINFO_RESPONSE_CODE);
        $json = json_decode((string)$raw,true);
        if ($status<200 || $status>=300 || !is_array($json)) {
            throw new RuntimeException("Mercado Pago indisponível ou requisição recusada (HTTP $status).");
        }
        return $json;
    }

    public function diagnostico(): array
    {
        $user = $this->api('/users/me');
        if ((string)($user['id'] ?? '')!==$this->op['recebedor']) {
            throw new DomainException('O token não pertence ao recebedor configurado.');
        }
        $meios = $this->api('/v1/payment_methods');
        return array_column(array_filter($meios,fn($m)=>($m['status'] ?? '')==='active'),'id');
    }

    public function criar(array $c, string $email): array
    {
        $o = $this->op;
        $data = static fn($ts)=>gmdate('Y-m-d\TH:i:s.000+00:00',(int)$ts);
        $body = ['external_reference'=>$c['chave'],'notification_url'=>$o['webhook'].'?source_news=webhooks',
            'date_of_expiration'=>$data($c['vencimento'])];
        if ($email!=='') {
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Confira o e-mail do pagador.');
            }
            $body['payer'] = ['email'=>$email];
        }
        if ($c['canal']==='pix') {
            if ($email==='') {
                throw new DomainException('Informe o e-mail do pagador para gerar o Pix.');
            }
            $r = $this->api('/v1/payments',$body+['transaction_amount'=>(float)$c['valor'],
                'description'=>$c['descricao'],'payment_method_id'=>'pix'],$c['chave']);
            $pg = $this->normalizar($r);
            if ($pg['referencia']!==$c['chave'] || $pg['meio']!=='pix' || $pg['recebedor']!==$c['recebedor']
                || $pg['ambiente']!==$c['ambiente'] || $pg['moeda']!=='BRL' || $pg['centavos']!==(int)round($c['valor']*100)) {
                throw new DomainException('Dados da cobrança Pix divergentes.');
            }
            $qr = $r['point_of_interaction']['transaction_data'] ?? [];
            return ['id'=>$pg['id'],'codigo'=>$qr['qr_code'] ?? null,'imagem'=>$qr['qr_code_base64'] ?? null];
        }
        $retorno = $o['base'].'/pagar/'.$c['chave'];
        $metodos = ['installments'=>$o['parcelas']];
        foreach (['excluir_tipos'=>'excluded_payment_types','excluir_meios'=>'excluded_payment_methods'] as $k=>$campo) {
            foreach (array_filter(array_map('trim',explode(',',$o[$k]))) as $id) {
                $metodos[$campo][] = ['id'=>$id];
            }
        }
        $body += [
            'items'=>[['id'=>$c['chave'],'title'=>$c['descricao'],'currency_id'=>'BRL','quantity'=>1,'unit_price'=>(float)$c['valor']]],
            'back_urls'=>array_fill_keys(['success','pending','failure'],$retorno),
            'expires'=>true, 'expiration_date_from'=>$data($c['criado']), 'expiration_date_to'=>$data($c['limite']),
            'payment_methods'=>$metodos,'binary_mode'=>$o['binario'],'statement_descriptor'=>$o['descricao'],
        ];
        if ($o['retorno']) {
            $body['auto_return'] = 'approved';
        }
        $r = $this->api('/checkout/preferences',$body,$c['chave']);
        $url = $r[$c['ambiente']==='teste'?'sandbox_init_point':'init_point'] ?? '';
        if (empty($r['id']) || (string)($r['collector_id'] ?? '')!==$c['recebedor']
            || !preg_match('~^https://(?:[a-z0-9-]+\.)*mercadopago\.com(?:\.br)?/~iD',$url)) {
            throw new DomainException('Verifique a conta e a preferência do Mercado Pago.');
        }
        return ['id'=>(string)$r['id'],'link'=>$url];
    }

    private function normalizar(array $r): array
    {
        $id = (string)($r['id'] ?? '');
        $v = (string)($r['transaction_amount'] ?? '');
        if (!ctype_digit($id) || !is_bool($r['live_mode'] ?? null) || !preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$v)) {
            throw new DomainException('Pagamento incompleto no provedor.');
        }
        $meio = match ($r['payment_type_id'] ?? '') {
            'credit_card'=>'cartao_credito','debit_card'=>'cartao_debito','ticket'=>'boleto',default=>'online',
        };
        $taxas = null;
        if (is_array($r['fee_details'] ?? null)) {
            $taxas = 0;
            foreach ($r['fee_details'] as $fee) {
                if (($fee['fee_payer'] ?? '')==='payer') continue;
                if (($fee['fee_payer'] ?? '')!=='collector' || !is_numeric($fee['amount'] ?? null)) {
                    $taxas = null;
                    break;
                }
                $taxas += (int)round($fee['amount']*100);
            }
        }
        $net = $r['transaction_details']['net_received_amount'] ?? null;
        return ['taxas'=>$taxas===null ? null : $taxas/100,'liquido'=>is_numeric($net) ? round((float)$net,2) : null,
            'id'=>$id,'referencia'=>(string)($r['external_reference'] ?? ''),
            'recebedor'=>(string)($r['collector_id'] ?? ''),'ambiente'=>$r['live_mode']?'producao':'teste',
            'moeda'=>$r['currency_id'] ?? '', 'centavos'=>(int)round((float)$v*100),
            'meio'=>($r['payment_method_id'] ?? '')==='pix'?'pix':$meio,
            'status'=>$r['status'] ?? '', 'devolvido'=>(float)($r['transaction_amount_refunded'] ?? 0)>0,
            'reembolsado'=>(int)round((float)($r['transaction_amount_refunded'] ?? 0)*100),
            'aprovado'=>strtotime($r['date_approved'] ?? '') ?: 0,
            'vence'=>strtotime($r['date_of_expiration'] ?? '') ?: 0];
    }

    public function disputa(string $tipo, string $id): array
    {
        $charge = $tipo==='chargebacks';
        $d = $this->api(($charge ? '/v1/chargebacks/' : '/post-purchase/v1/claims/').rawurlencode($id));
        if ((string)($d['id'] ?? '')!==$id || ($charge && ($d['currency'] ?? 'BRL')!=='BRL')) {
            throw new DomainException('Contestação divergente.');
        }
        $ids = $charge ? ($d['payments'] ?? []) : (($d['resource'] ?? '')==='payment' ? [$d['resource_id']] : []);
        $status = $d['status'] ?? 'em análise';
        if ($charge && is_bool($d['coverage_applied'] ?? null)) {
            $status = $d['coverage_applied'] ? 'com cobertura' : 'sem cobertura';
        }
        return [$ids,$status,$d['reason'] ?? $d['reason_id'] ?? null,$d['date_documentation_deadline'] ?? null];
    }

    public function pagamento(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new DomainException('Pagamento inválido.');
        }
        $p = $this->normalizar($this->api('/v1/payments/'.$id));
        if ($p['id']!==$id) {
            throw new DomainException('Identificador de pagamento divergente.');
        }
        return $p;
    }

    public function consultar(array $c): array
    {
        if ($c['canal']==='pix' && $c['identificador']) {
            return [$this->pagamento($c['identificador'])];
        }
        $r = $this->api('/v1/payments/search?sort=date_created&criteria=desc&limit=50&external_reference='.rawurlencode($c['chave']));
        if (!is_array($r['results'] ?? null) || ($r['paging']['total'] ?? 0)>count($r['results'])) {
            throw new DomainException('Consulta de pagamentos incompleta.');
        }
        return array_map($this->normalizar(...),$r['results']);
    }

    public function devolver(string $pagamento, string $operacao, int $centavos): string
    {
        if (!ctype_digit($pagamento)) {
            throw new DomainException('Pagamento inválido.');
        }
        $r = $this->api("/v1/payments/$pagamento/refunds",['amount'=>$centavos/100],$operacao);
        if ((string)($r['payment_id'] ?? '')!==$pagamento || empty($r['id'])) {
            throw new DomainException('Confira a identificação do reembolso.');
        }
        return (string)$r['id'];
    }

    public function assinar(array $contrato, string $email): array
    {
        $ciclo = ['frequency'=>1,'frequency_type'=>'months','transaction_amount'=>(float)$contrato['valor'],'currency_id'=>'BRL'];
        if (!empty($contrato['inicio'])) {
            $ciclo['start_date'] = $contrato['inicio'];
        }
        return $this->api('/preapproval',[
            'status'=>'pending','external_reference'=>$contrato['chave'],'reason'=>'GEIN mensal · loja '.$contrato['lojista_id'],
            'payer_email'=>$email,'auto_recurring'=>$ciclo,'back_url'=>$this->op['base'].'/meu-plano',
        ],$contrato['chave']);
    }

    public function contrato(string $id, ?string $status=null): array
    {
        $rota = '/preapproval/'.rawurlencode($id);
        return $status===null ? $this->api($rota) : $this->api($rota,['status'=>$status],null,'PUT');
    }

    public function fatura(string $id): array
    {
        $f = $this->api('/authorized_payments/'.rawurlencode($id));
        if ((string)($f['id'] ?? '')!==$id || empty($f['preapproval_id'])) {
            throw new DomainException('Fatura divergente.');
        }
        return $f;
    }

    public function faturas(string $contrato): array
    {
        $lista = [];
        for ($offset=0; $offset<150; $offset+=15) {
            $r = $this->api('/authorized_payments/search?preapproval_id='.rawurlencode($contrato).'&limit=15&offset='.$offset);
            if (!is_array($r['results'] ?? null)) {
                throw new DomainException('Falha ao consultar as faturas.');
            }
            array_push($lista,...$r['results']);
            if (count($r['results'])<15 || count($lista)>=($r['paging']['total'] ?? PHP_INT_MAX)) {
                break;
            }
        }
        return $lista;
    }

    public function autenticar(array $servidor, string $id, int $agora): string
    {
        $campos = [];
        foreach (explode(',', $servidor['HTTP_X_SIGNATURE'] ?? '') as $parte) {
            [$k,$v] = array_pad(explode('=',trim($parte),2),2,'');
            $campos[$k] = $v;
        }
        $ts = $campos['ts'] ?? '';
        $req = $servidor['HTTP_X_REQUEST_ID'] ?? '';
        if (!$this->segredo || !preg_match('/^[a-zA-Z0-9_-]{1,80}$/D',$id) || !preg_match('/^[a-zA-Z0-9_-]{1,150}$/D',$req)
            || !preg_match('/^\d{10}(\d{3})?$/D',$ts)
            || abs($agora - (strlen($ts)===13 ? intdiv((int)$ts,1000) : (int)$ts))>$this->op['tolerancia']) {
            throw new DomainException('Notificação inválida ou vencida.');
        }
        $id = strtolower($id);
        $manifest = "id:$id;request-id:$req;ts:$ts;";
        if (!hash_equals(hash_hmac('sha256',$manifest,$this->segredo),$campos['v1'] ?? '')) {
            throw new DomainException('Assinatura inválida.');
        }
        return hash('sha256',$this->op['webhook'].'|'.$manifest);
    }
}
