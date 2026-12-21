<?php
declare(strict_types=1);

namespace App\Pagamentos;

use DomainException;

trait Central
{
    private function extrato(string $chave, array $p): void
    {
        $this->executar("UPDATE gateway_cobrancas SET taxas=COALESCE(?,taxas),liquido=COALESCE(?,liquido),
            situacao_mp=?,conciliar_em=?,motivo=IF(?='approved' AND motivo='Reembolso ou contestação. Conferir extrato',NULL,motivo)
            WHERE chave=? AND pagamento=?",[$p['taxas'] ?? null,$p['liquido'] ?? null,$p['status'],time()+3600,$p['status'],$chave,$p['id']]);
    }

    private function disputa(array $e, array $o): ?string
    {
        $api = $this->api($o);
        if (!$api instanceof MercadoPago) throw new DomainException('Provedor incompatível.');
        [$ids,$estado,$motivo,$prazo] = $api->disputa($e['topico'],$e['pagamento']);
        $ref = null;
        foreach ($ids as $id) {
            if (!ctype_digit((string)$id)) continue;
            $c = $this->linha('SELECT * FROM gateway_cobrancas WHERE conta=? AND ambiente=? AND provedor=? AND pagamento=?',
                [$e['conta'],$e['ambiente'],$e['provedor'],$id]);
            if (!$c) continue;
            $p = $api->pagamento((string)$id);
            if (!$this->conferirPagamento($c,$p)) throw new DomainException('Pagamento divergente.');
            $ref = $c['chave'];
            $this->executar('INSERT INTO gateway_disputas(chave,tipo,caso,situacao,motivo,prazo) VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE situacao=VALUES(situacao),motivo=VALUES(motivo),prazo=VALUES(prazo)',
                [$ref,$e['topico'],$e['pagamento'],mb_substr($estado,0,60),mb_substr((string)$motivo,0,200),$prazo]);
            $this->aplicar($ref,[$p],false);
        }
        return $ref;
    }

    private function registrarAtraso(array $r, array $f): void
    {
        $status = $f['payment']['status'] ?? '';
        if ($status!=='rejected' && ($f['status'] ?? '')!=='recycling') return;
        if (($f['preapproval_id'] ?? '')!==$r['contrato'] || ($f['currency_id'] ?? '')!=='BRL'
            || (float)($f['transaction_amount'] ?? 0)!==(float)$r['valor']) {
            throw new DomainException('Cobrança divergente.');
        }
        $this->transacao(function () use ($r,$f) {
            $this->linha('SELECT chave FROM gateway_recorrencias WHERE chave=? FOR UPDATE',[$r['chave']]);
            if ($this->linha('SELECT chave FROM gateway_cobrancas WHERE recorrencia=? AND fatura=?',[$r['chave'],$f['id']])) return;
            $this->executar('INSERT INTO gateway_atrasos(recorrencia,fatura,motivo,tentativa,tentativas,situacao) VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE motivo=VALUES(motivo),tentativa=VALUES(tentativa),tentativas=VALUES(tentativas),situacao=VALUES(situacao)',
                [$r['chave'],$f['id'],$f['payment']['status_detail'] ?? 'Pagamento recusado',$f['debit_date'] ?? null,
                    $f['retry_attempt'] ?? null,$f['status'] ?? 'rejected']);
        });
    }

    private function avisarAtrasos(): void
    {
        $this->transacao(function () {
            $lista = $this->executar("SELECT a.*,u.id AS destinatario FROM gateway_atrasos a
                JOIN gateway_recorrencias r ON r.chave=a.recorrencia
                JOIN usuarios u ON u.lojista_id=r.lojista_id AND u.perfil='dono' AND u.ativo=1
                WHERE a.recuperado IS NULL AND a.avisos<3 AND a.proxima<=? AND r.ambiente='producao'
                AND r.estado='authorized' AND a.situacao<>'cancelled' ORDER BY a.proxima LIMIT 100 FOR UPDATE",[time()])->fetchAll();
            $avisados = [];
            foreach ($lista as $a) {
                $this->executar("INSERT INTO notificacoes(usuario_id,tipo,titulo,mensagem,link,lida,created_at)
                    VALUES (?,'sistema','Mensalidade pendente','Confira a assinatura e atualize a forma de pagamento no Mercado Pago.','/meu-plano',0,NOW())",
                    [$a['destinatario']]);
                $avisados[$a['recorrencia'].'/'.$a['fatura']] = $a;
            }
            foreach ($avisados as $a) {
                $this->executar('UPDATE gateway_atrasos SET avisos=avisos+1,proxima=? WHERE recorrencia=? AND fatura=?',
                    [time()+86400,$a['recorrencia'],$a['fatura']]);
            }
        });
    }

    public function central(string $conta, string $ambiente, string $inicio, string $fim): array
    {
        foreach ([$inicio,$fim] as $data) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$data) || date('Y-m-d',strtotime($data) ?: 0)!==$data) {
                throw new DomainException('Data inválida.');
            }
        }
        if ($inicio>$fim) throw new DomainException('Período inválido.');
        $args = [$conta,$ambiente,$inicio,$fim];
        $base = " FROM gateway_cobrancas c WHERE conta=? AND ambiente=? AND provedor='mercadopago'
            AND estado IN ('pago','simulado') AND liquidado_em>=? AND liquidado_em<DATE_ADD(?,INTERVAL 1 DAY)";
        $resumo = $this->linha("SELECT COUNT(*) quantidade,SUM(valor) bruto,SUM(taxas) taxas,SUM(liquido) liquido,
            COUNT(*)-COUNT(taxas) sem_taxas,COUNT(*)-COUNT(liquido) sem_liquido,
            SUM((SELECT SUM(valor) FROM gateway_reembolsos WHERE chave=c.chave AND estado='confirmado')) devolvido".$base,$args);
        $pagamentos = $this->executar('SELECT pagamento,liquidado_em,valor,taxas,liquido,situacao_mp,descricao'.$base.
            ' ORDER BY liquidado_em DESC LIMIT 100',$args)->fetchAll();
        $casos = $this->executar("SELECT pagamento,situacao_mp,valor,d.* FROM gateway_cobrancas c LEFT JOIN gateway_disputas d ON d.chave=c.chave
            WHERE conta=? AND ambiente=? AND (d.caso IS NOT NULL OR situacao_mp IN ('charged_back','in_mediation'))
            ORDER BY d.atualizado DESC LIMIT 100",[$conta,$ambiente])->fetchAll();
        $atrasos = $conta==='plataforma' ? $this->executar("SELECT a.*,r.valor,r.lojista_id,r.estado FROM gateway_atrasos a
            JOIN gateway_recorrencias r ON r.chave=a.recorrencia WHERE r.ambiente=?
            ORDER BY recuperado IS NULL DESC,inicio DESC LIMIT 100",[$ambiente])->fetchAll() : [];
        $vencidas = $this->executar("SELECT alvo,descricao,valor,vencimento,estado FROM gateway_cobrancas WHERE conta=? AND ambiente=?
            AND vencimento<? AND estado IN ('pendente','analise','expirado') ORDER BY vencimento DESC LIMIT 100",
            [$conta,$ambiente,time()])->fetchAll();
        return compact('resumo','pagamentos','casos','atrasos','vencidas');
    }
}
