<?php
declare(strict_types=1);

namespace App\Pagamentos;

use App\Models\PdvModel;
use DomainException;

trait Reembolsos
{
    public function solicitarReembolso(string $chave, string $conta, int $usuario): string
    {
        $this->transacao(function () use ($chave,$conta,$usuario) {
            $c = $this->obter($chave,true);
            if ($c['conta']!==$conta || !$c['pagamento'] || $c['estado']!=='pago' || $c['ambiente']!=='producao') {
                throw new DomainException('Cobrança indisponível para reembolso.');
            }
            if ($this->linha('SELECT chave FROM gateway_reembolsos WHERE chave=?',[$chave])) return;
            if ($c['motivo']) {
                throw new DomainException('Confira a divergência antes de reembolsar.');
            }
            $this->executar('INSERT INTO gateway_reembolsos(chave,operacao,usuario_id,valor) VALUES (?,?,?,?)',
                [$chave,bin2hex(random_bytes(16)),$usuario,$c['valor']]);
        });
        try {
            $this->processarReembolso($chave);
        } catch (\Throwable $e) {
            error_log('Reembolso em fila: '.get_class($e));
        }
        return $this->linha('SELECT estado FROM gateway_reembolsos WHERE chave=?',[$chave])['estado'];
    }

    private function conferirPagamento(array $c, array $pg): bool
    {
        return $pg['id']===$c['pagamento'] && $pg['ambiente']===$c['ambiente'] && $pg['recebedor']===$c['recebedor']
            && $pg['moeda']==='BRL' && $pg['centavos']===(int)round($c['valor']*100)
            && ($c['recorrencia'] || $pg['referencia']===$c['chave']);
    }

    public function processarReembolso(string $chave): void
    {
        if (!$this->executar("UPDATE gateway_reembolsos SET proxima=?,tentativas=tentativas+1
            WHERE chave=? AND estado IN ('solicitado','aguardando') AND proxima<=?",[time()+90,$chave,time()])->rowCount()) return;
        $r = $this->linha('SELECT * FROM gateway_reembolsos WHERE chave=?',[$chave]);
        $c = $this->obter($chave);
        $o = Configuracao::obter($this->db,$c['conta'],$c['ambiente']);
        if ($o['recebedor']!==$c['recebedor'] || $r['tentativas']>12) {
            $this->revisarReembolso($chave);
            return;
        }
        $api = $this->continuo($o);
        $pg = $api->pagamento($c['pagamento']);
        if (!$this->conferirPagamento($c,$pg) || !in_array($pg['status'],['approved','refunded'],true)
            || ($pg['devolvido'] && $pg['reembolsado']!==$pg['centavos'])) {
            $this->revisarReembolso($chave);
            return;
        }
        if ($pg['status']==='approved' && !$pg['devolvido'] && !$r['externo']) {
            $externo = $api->devolver($c['pagamento'],$r['operacao']);
            $this->executar("UPDATE gateway_reembolsos SET estado='aguardando',externo=? WHERE chave=? AND estado='solicitado'",[$externo,$chave]);
            $pg = $api->pagamento($c['pagamento']);
        }
        $this->transacao(fn()=>$this->confirmarReembolso($this->obter($chave,true),$pg));
    }

    private function revisarReembolso(string $chave): void
    {
        $this->executar("UPDATE gateway_reembolsos SET estado='revisao' WHERE chave=? AND estado<>'confirmado'",[$chave]);
    }

    private function confirmarReembolso(array $c, array $pg): bool
    {
        if (!$this->conferirPagamento($c,$pg) || $pg['status']!=='refunded' || $pg['reembolsado']!==$pg['centavos']) return false;
        $r = $this->linha('SELECT * FROM gateway_reembolsos WHERE chave=? FOR UPDATE',[$c['chave']]);
        if (!$r) {
            if ($c['estado']!=='pago' || $c['ambiente']!=='producao') return false;
            $this->executar("INSERT INTO gateway_reembolsos(chave,operacao,valor,estado) VALUES (?,?,?,'aguardando')",
                [$c['chave'],bin2hex(random_bytes(16)),$c['valor']]);
            $r = ['estado'=>'aguardando','usuario_id'=>null];
        }
        if ($r['estado']==='confirmado') return true;
        $motivo = 'Reembolso integral confirmado';
        if ($c['finalidade']==='venda') {
            (new PdvModel($this->db))->reembolsarOnline($c,$r['usuario_id']===null ? null : (int)$r['usuario_id']);
        } else {
            $this->executar("UPDATE pagamentos_plano SET status='cancelado' WHERE referencia=?",[$c['chave']]);
            if (!$this->restaurarPeriodo($c)) {
                $motivo .= ' · revisar vigência do plano';
            }
        }
        $this->executar("UPDATE gateway_reembolsos SET estado='confirmado',confirmado_em=NOW() WHERE chave=?",[$c['chave']]);
        $this->executar('UPDATE gateway_cobrancas SET motivo=? WHERE chave=?',[$motivo,$c['chave']]);
        return true;
    }

    private function restaurarPeriodo(array $c): bool
    {
        $periodo = json_decode($c['periodo_anterior'] ?? '',true);
        if (!$periodo) return false;
        $l = $this->linha('SELECT plano_id,vencimento FROM lojistas WHERE id=? FOR UPDATE',[$c['lojista_id']]);
        if (!$l || $l['vencimento']!==$periodo['novo'] || (int)$l['plano_id']!==(int)$c['plano_id']) return false;
        if ($c['assinatura_id']) {
            $a = $this->linha('SELECT plano_id,fim_vigencia FROM assinaturas WHERE id=? FOR UPDATE',[$c['assinatura_id']]);
            if (!$a || $a['fim_vigencia']!==$periodo['fim'] || (int)$a['plano_id']!==(int)$c['plano_id']) return false;
            $this->executar('UPDATE assinaturas SET fim_vigencia=? WHERE id=?',[$periodo['assinatura'],$c['assinatura_id']]);
        }
        $this->executar('UPDATE lojistas SET vencimento=? WHERE id=?',[$periodo['loja'],$c['lojista_id']]);
        return true;
    }
}
