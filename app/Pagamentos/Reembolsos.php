<?php
declare(strict_types=1);

namespace App\Pagamentos;

use App\Models\PdvModel;
use DomainException;

trait Reembolsos
{
    public function solicitarReembolso(string $chave, string $conta, int $usuario, ?string $valor=null, ?string $op=null): string
    {
        if ($valor!==null && (!preg_match('/^[0-9]{1,10}([.,][0-9]{1,2})?$/D',$valor) || !preg_match('/^[a-f0-9]{32}$/D',$op ?? ''))) {
            throw new DomainException('Confira o valor e atualize a página.');
        }
        $op = $this->transacao(function () use ($chave,$conta,$usuario,$valor,$op) {
            $c = $this->obter($chave,true);
            if ($c['conta']!==$conta || !$c['pagamento'] || $c['estado']!=='pago' || $c['ambiente']!=='producao') {
                throw new DomainException('Cobrança indisponível para reembolso.');
            }
            $total = (int)round($c['valor']*100);
            $saldo = $total-$this->confirmado($chave);
            $centavos = $valor===null ? $saldo : (int)round(str_replace(',','.',$valor)*100);
            $op = $valor===null ? bin2hex(random_bytes(16)) : $op;
            $anterior = $this->linha('SELECT valor FROM gateway_reembolsos WHERE chave=? AND operacao=?',[$chave,$op]);
            if ($anterior && (int)round($anterior['valor']*100)===$centavos) return $op;
            if (!$saldo && $valor===null) return null;
            if ($anterior || $centavos<=0 || $centavos>$saldo || $this->pendente($chave)) {
                throw new DomainException('Confira o saldo e aguarde a conclusão de eventuais reembolsos pendentes.');
            }
            if ($c['motivo']) {
                throw new DomainException('Confira a divergência antes de reembolsar.');
            }
            $this->executar('INSERT INTO gateway_reembolsos(chave,operacao,usuario_id,valor) VALUES (?,?,?,?)',
                [$chave,$op,$usuario,$centavos/100]);
            return $op;
        });
        if ($op===null) return 'confirmado';
        try {
            $this->processarReembolso($chave);
        } catch (\Throwable $e) {
            error_log('Reembolso em fila: '.get_class($e));
        }
        return $this->linha('SELECT estado FROM gateway_reembolsos WHERE operacao=?',[$op])['estado'];
    }

    private function confirmado(string $chave): int
    {
        return (int)$this->linha("SELECT SUM(valor)*100 AS soma FROM gateway_reembolsos WHERE chave=? AND estado='confirmado'",[$chave])['soma'];
    }

    private function pendente(string $chave): ?array
    {
        return $this->linha("SELECT * FROM gateway_reembolsos WHERE chave=? AND estado<>'confirmado'",[$chave]);
    }

    private function conferirPagamento(array $c, array $pg): bool
    {
        return $pg['id']===$c['pagamento'] && $pg['ambiente']===$c['ambiente'] && $pg['recebedor']===$c['recebedor']
            && $pg['moeda']==='BRL' && $pg['centavos']===(int)round($c['valor']*100)
            && ($c['recorrencia'] || $pg['referencia']===$c['chave']);
    }

    public function processarReembolso(string $chave): void
    {
        $r = $this->pendente($chave);
        if (!$r || !$this->executar("UPDATE gateway_reembolsos SET proxima=?,tentativas=tentativas+1
            WHERE operacao=? AND estado IN ('solicitado','aguardando') AND proxima<=?",[time()+90,$r['operacao'],time()])->rowCount()) return;
        $c = $this->obter($chave);
        $o = Configuracao::obter($this->db,$c['conta'],$c['ambiente']);
        if ($o['recebedor']!==$c['recebedor'] || $r['tentativas']>12) {
            $this->revisarReembolso($r['operacao']);
            return;
        }
        $api = $this->continuo($o);
        $pg = $api->pagamento($c['pagamento']);
        if (!$this->conferirPagamento($c,$pg) || !in_array($pg['status'],['approved','refunded'],true)
            || $pg['reembolsado']<$this->confirmado($chave)) {
            $this->revisarReembolso($r['operacao']);
            return;
        }
        if ($pg['status']==='approved' && !$r['externo'] && $pg['reembolsado']===$this->confirmado($chave)
            && ($this->pendente($chave)['operacao'] ?? null)===$r['operacao']) {
            $externo = $api->devolver($c['pagamento'],$r['operacao'],(int)round($r['valor']*100));
            $this->executar("UPDATE gateway_reembolsos SET estado='aguardando',externo=? WHERE operacao=? AND estado='solicitado'",[$externo,$r['operacao']]);
            $pg = $api->pagamento($c['pagamento']);
        }
        $this->transacao(fn()=>$this->confirmarReembolso($this->obter($chave,true),$pg));
    }

    private function revisarReembolso(string $operacao): void
    {
        $this->executar("UPDATE gateway_reembolsos SET estado='revisao' WHERE operacao=? AND estado<>'confirmado'",[$operacao]);
    }

    private function confirmarReembolso(array $c, array $pg): bool
    {
        $integral = $pg['status']==='refunded';
        if (!$this->conferirPagamento($c,$pg) || (!$integral && $pg['status']!=='approved')
            || $pg['reembolsado']<=0 || $pg['reembolsado']>$pg['centavos']
            || $integral!==($pg['reembolsado']===$pg['centavos'])) return false;
        $delta = $pg['reembolsado']-$this->confirmado($c['chave']);
        if ($delta<=0) return true;
        if ($c['estado']!=='pago' || $c['ambiente']!=='producao') return false;
        $r = $this->pendente($c['chave']);
        if (!$r) {
            $r = ['operacao'=>bin2hex(random_bytes(16)),'usuario_id'=>null];
            $this->executar("INSERT INTO gateway_reembolsos(chave,operacao,valor,estado) VALUES (?,?,?,'aguardando')",
                [$c['chave'],$r['operacao'],$delta/100]);
        } elseif ((int)round($r['valor']*100)!==$delta) {
            $this->revisarReembolso($r['operacao']);
            return false;
        }
        $motivo = $integral ? 'Reembolso integral confirmado' : null;
        if ($c['finalidade']==='venda') {
            $this->executar('SET @gein_uo=?',[$c['unidade_id']]);
            (new PdvModel($this->db))->reembolsarOnline($c,$r['usuario_id']===null ? null : (int)$r['usuario_id'],$delta/100,$r['operacao'],$integral);
        } elseif ($integral) {
            $this->executar("UPDATE pagamentos_plano SET status='cancelado' WHERE referencia=?",[$c['chave']]);
            if (!$this->restaurarPeriodo($c)) {
                $motivo .= ' · revisar vigência do plano';
            }
        }
        $this->executar("UPDATE gateway_reembolsos SET estado='confirmado',confirmado_em=NOW() WHERE operacao=?",[$r['operacao']]);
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
