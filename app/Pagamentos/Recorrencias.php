<?php
declare(strict_types=1);

namespace App\Pagamentos;

use DomainException;
use PDO;

trait Recorrencias
{
    private function continuo(array $o): ProvedorContinuo
    {
        $api = $this->api($o);
        if (!$api instanceof ProvedorContinuo) {
            throw new DomainException('O provedor não oferece esta operação.');
        }
        return $api;
    }

    public function recorrencia(int $loja): ?array
    {
        return $this->linha('SELECT * FROM gateway_recorrencias WHERE ativo=?',[$loja]);
    }

    public function contratar(int $loja, string $email): void
    {
        $o = Configuracao::obter($this->db,'plataforma');
        if (!$o['ativo'] || !$o['recorrencia'] || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Confira o e-mail e a habilitação da recorrência.');
        }
        $api = $this->continuo($o);
        $r = $this->transacao(function () use ($loja,$o) {
            $l = $this->linha('SELECT * FROM lojistas WHERE id=? FOR UPDATE',[$loja]);
            $a = $this->linha('SELECT a.* FROM empresa e JOIN assinaturas a ON a.id=e.assinatura_id WHERE e.lojista_id=? FOR UPDATE',[$loja]);
            if (!$l || !$a || $l['status']==='cancelado' || $a['status']==='cancelada' || !$a['plano_id'] || $a['valor_mensal']<=0) {
                throw new DomainException('Confira a loja e seu plano atual.');
            }
            if (!empty($this->ciclo($loja)['acao']) || $this->recorrencia($loja) || $this->linha('SELECT chave FROM gateway_cobrancas WHERE reserva=? FOR UPDATE',['plano-'.$loja])) {
                throw new DomainException('Já existe uma assinatura ou mensalidade em andamento.');
            }
            $chave = bin2hex(random_bytes(16));
            $this->executar('INSERT INTO gateway_recorrencias
                (chave,lojista_id,assinatura_id,plano_id,valor,ambiente,recebedor,proxima) VALUES (?,?,?,?,?,?,?,?)',
                [$chave,$loja,$a['id'],$a['plano_id'],$a['valor_mensal'],$o['ambiente'],$o['recebedor'],time()+600]);
            $r = $this->recorrencia($loja);
            $inicio = strtotime(max($a['fim_vigencia'] ?? '',$l['vencimento'] ?? '').' 23:59:59');
            if ($inicio>time()+300) {
                $r['inicio'] = date('Y-m-d\TH:i:s.000P',$inicio);
            }
            return $r;
        });
        // Preserva a referência após timeout. Uma nova criação poderia duplicar débitos.
        $res = $api->assinar($r,$email);
        $this->gravarContrato($r,$res);
    }

    private function gravarContrato(array $r, array $res): void
    {
        $ciclo = $res['auto_recurring'] ?? [];
        $status = $res['status'] ?? '';
        $link = (string)($res['init_point'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_-]{1,80}$/D',(string)($res['id'] ?? ''))
            || ($r['contrato'] && $r['contrato']!==$res['id'])
            || ($res['external_reference'] ?? '')!==$r['chave'] || (string)($res['collector_id'] ?? '')!==$r['recebedor']
            || (float)($ciclo['transaction_amount'] ?? 0)!==(float)$r['valor'] || ($ciclo['currency_id'] ?? '')!=='BRL'
            || (int)($ciclo['frequency'] ?? 0)!==1 || ($ciclo['frequency_type'] ?? '')!=='months'
            || !in_array($status,['pending','authorized','paused','cancelled'],true)
            || ($status==='pending' && !preg_match('~^https://(?:[a-z0-9-]+\.)*mercadopago\.com(?:\.br)?/~iD',$link))) {
            throw new DomainException('Confira o contrato no Mercado Pago antes de continuar.');
        }
        $this->executar("UPDATE gateway_recorrencias SET contrato=?,estado=?,link=?,proximo_debito=?,proxima=?
            WHERE chave=? AND (contrato IS NULL OR contrato=?) AND estado<>'cancelled'",
            [$res['id'],$status,$status==='pending'?$link:null,$res['next_payment_date'] ?? null,time()+3600,$r['chave'],$res['id']]);
    }

    public function alterarContrato(int $loja, string $chave, string $acao): void
    {
        $r = $this->recorrencia($loja);
        if (!$r || $r['chave']!==$chave || !$r['contrato'] || !in_array($acao,match ($r['estado']) {
            'authorized'=>['paused','cancelled'], 'paused'=>['authorized','cancelled'], 'pending'=>['cancelled'], default=>[],
        },true)) {
            throw new DomainException('Operação indisponível. Atualize a assinatura.');
        }
        $o = Configuracao::obter($this->db,'plataforma',$r['ambiente']);
        if ($o['recebedor']!==$r['recebedor']) {
            throw new DomainException('Recebedor divergente.');
        }
        $api = $this->continuo($o);
        $api->contrato($r['contrato'],$acao);
        $this->gravarContrato($r,$api->contrato($r['contrato']));
    }

    public function sincronizarContrato(string $chave): void
    {
        $r = $this->linha('SELECT * FROM gateway_recorrencias WHERE chave=?',[$chave]);
        if (!$r || !$r['contrato']) {
            throw new DomainException('Contrato ainda não localizado.');
        }
        $this->executar('UPDATE gateway_recorrencias SET proxima=? WHERE chave=?',[time()+300,$chave]);
        $api = $this->continuo(Configuracao::obter($this->db,'plataforma',$r['ambiente']));
        $this->gravarContrato($r,$api->contrato($r['contrato']));
        foreach ($api->faturas($r['contrato']) as $f) {
            if (($f['preapproval_id'] ?? '')===$r['contrato'] && !empty($f['id']) && (!empty($f['payment']['id']) || in_array($f['status'] ?? '',['recycling','cancelled'],true))
                && !$this->linha('SELECT chave FROM gateway_cobrancas WHERE recorrencia=? AND fatura=?',[$chave,$f['id']])) {
                $this->faturar($r,$api->fatura((string)$f['id']),$api);
            }
        }
    }

    private function eventoRecorrente(array $e, array $o): ?string
    {
        $api = $this->continuo($o);
        if ($e['topico']==='subscription_preapproval') {
            $res = $api->contrato($e['pagamento']);
            $r = $this->linha('SELECT * FROM gateway_recorrencias WHERE chave=? AND ambiente=?',[$res['external_reference'] ?? '',$e['ambiente']]);
            if (!$r || ($res['id'] ?? '')!==$e['pagamento']) return null;
            $this->gravarContrato($r,$res);
        } else {
            $f = $api->fatura($e['pagamento']);
            $r = $this->linha('SELECT * FROM gateway_recorrencias WHERE contrato=? AND ambiente=?',[$f['preapproval_id'],$e['ambiente']]);
            if (!$r) return null;
            $this->faturar($r,$f,$api);
        }
        return $r['chave'];
    }

    private function faturar(array $r, array $f, ProvedorContinuo $api): void
    {
        $id = (string)($f['payment']['id'] ?? '');
        if (!$id || ($f['payment']['status'] ?? '')!=='approved') {
            $this->registrarAtraso($r,$f);
            return;
        }
        $p = $api->pagamento($id);
        if ($p['status']!=='approved' || $p['devolvido']) return;
        if ((string)$f['preapproval_id']!==$r['contrato'] || $p['recebedor']!==$r['recebedor']
            || $p['ambiente']!==$r['ambiente'] || $p['moeda']!=='BRL' || !$p['aprovado']
            || $p['centavos']!==(int)round($r['valor']*100) || (float)($f['transaction_amount'] ?? 0)!==(float)$r['valor']
            || ($f['currency_id'] ?? '')!=='BRL') {
            throw new DomainException('Fatura divergente do contrato.');
        }
        $this->transacao(function () use ($r,$f,$p) {
            $atual = $this->linha('SELECT * FROM gateway_recorrencias WHERE chave=? FOR UPDATE',[$r['chave']]);
            if ($this->linha("SELECT chave FROM gateway_cobrancas WHERE (recorrencia=? AND fatura=?)
                OR (conta='plataforma' AND ambiente=? AND pagamento=?) FOR UPDATE",[$r['chave'],$f['id'],$r['ambiente'],$p['id']])) return;
            $chave = bin2hex(random_bytes(16));
            $teste = $r['ambiente']==='teste';
            $this->executar("INSERT INTO gateway_cobrancas
                (chave,provedor,conta,ambiente,recebedor,finalidade,alvo,lojista_id,plano_id,assinatura_id,canal,valor,descricao,estado,
                 pagamento,meio,criado,limite,vencimento,proxima,liquidado_em,recorrencia,fatura)
                VALUES (?,'mercadopago','plataforma',?,?,'plano',?,?,?,?,'recorrente',?,'Mensalidade automática',?,?,?,?,?,?,0,NOW(),?,?)",
                [$chave,$r['ambiente'],$r['recebedor'],$r['lojista_id'],$r['lojista_id'],$r['plano_id'],$r['assinatura_id'],$r['valor'],
                 $teste?'simulado':'pago',$p['id'],$p['meio'],$p['aprovado'],$p['aprovado'],$p['aprovado'],$r['chave'],$f['id']]);
            $this->extrato($chave,$p);
            $this->executar('UPDATE gateway_atrasos SET recuperado=NOW() WHERE recorrencia=? AND fatura=?',[$r['chave'],$f['id']]);
            if (!$teste && ($atual['estado']==='cancelled' || !$this->plano($this->obter($chave),$p))) {
                $this->executar("UPDATE gateway_cobrancas SET motivo='Conferir ciclo e plano antes de liberar' WHERE chave=?",[$chave]);
            }
        });
    }
}
