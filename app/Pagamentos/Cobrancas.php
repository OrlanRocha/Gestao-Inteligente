<?php
declare(strict_types=1);

namespace App\Pagamentos;

use App\Models\{PdvModel,PixModel};
use DomainException;
use PDO;

final class Cobrancas
{
    use Recorrencias, Reembolsos, Central, Saas;

    public function __construct(private PDO $db, private ?\Closure $factory=null) {}

    private function executar(string $sql, array $args=[]): \PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s;
    }

    private function linha(string $sql, array $args=[]): ?array
    {
        return $this->executar($sql,$args)->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function transacao(callable $fn): mixed
    {
        if ($this->db->inTransaction()) {
            return $fn();
        }
        $this->db->beginTransaction();
        try {
            $v = $fn();
            $this->db->commit();
            return $v;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function api(array $o, string $codigo='mercadopago'): Provedor
    {
        return $this->factory ? ($this->factory)($o,$codigo) : Configuracao::provedor($o,$codigo);
    }

    public function obter(string $chave, bool $lock=false): array
    {
        if (!preg_match('/^[0-9a-f]{32}$/D',$chave)) {
            throw new DomainException('Link inválido.');
        }
        return $this->linha('SELECT * FROM gateway_cobrancas WHERE chave=?'.($lock?' FOR UPDATE':''),[$chave])
            ?? throw new DomainException('Cobrança inexistente.');
    }

    public function reservar(string $tipo, int $id, string $canal='', int $plano=0, string $cupom=''): string
    {
        return $this->transacao(function () use ($tipo,$id,$canal,$plano,$cupom) {
            $cupom=$tipo==='plano' ? strtoupper(trim($cupom)) : '';
            $emp = $this->linha('SELECT lojista_id,assinatura_id FROM empresa ORDER BY id LIMIT 1');
            $assinatura = null;
            if ($tipo==='venda') {
                $loja = (int)$emp['lojista_id'];
                $p = $this->linha('SELECT *,total-valor_pago saldo FROM uo_pedidoloja WHERE id=? FOR UPDATE',[$id]);
                if (!$loja || !$p || $p['status']==='cancelado' || $p['saldo']<=0 || !in_array($p['pagamento_status'],['pendente','parcial'],true)) {
                    throw new DomainException('Pedido indisponível.');
                }
                $valor = $p['saldo'];
                $descricao = 'Pedido '.$p['numero_pedido'];
                $conta = 'loja_'.$loja;
                $plano = 0;
            } elseif ($tipo==='plano') {
                $loja = $id;
                $l = $this->linha('SELECT * FROM lojistas WHERE id=? FOR UPDATE',[$id]);
                if (!$l || $l['status']==='cancelado') {
                    throw new DomainException('Lojista indisponível.');
                }
                if ($this->recorrencia($loja)) {
                    throw new DomainException('Gerencie ou cancele a recorrência antes de emitir uma mensalidade avulsa.');
                }
                $conta = 'plataforma';
                if ($id===(int)$emp['lojista_id']) {
                    $a = $this->linha('SELECT * FROM assinaturas WHERE id=? FOR UPDATE',[$emp['assinatura_id']]);
                    if (!$a || $a['status']==='cancelada' || ($a['status']==='suspensa' && !$a['suspensa_regua'])) {
                        throw new DomainException('Confira a assinatura vinculada à instalação.');
                    }
                    $assinatura = $a['id'];
                    $plano = $plano ?: (int)$a['plano_id'];
                }
                $plano = $plano ?: (int)$l['plano_id'];
                $pl = $this->linha('SELECT * FROM planos WHERE id=? AND ativo=1',[$plano]);
                if (!$pl) {
                    throw new DomainException('Plano indisponível.');
                }
                if (!empty($this->ciclo($loja)['acao'])) throw new DomainException('Há uma alteração agendada para este plano.');
                [$valor,$mensal,$ate,$origem,$desconto]=$this->precoPlano($l,$a ?? null,$pl,$cupom);
                $descricao = 'GEIN · '.$pl['nome'].($ate ? ' · proporcional até '.$ate : ' · 30 dias');
                if ($desconto>0) $descricao.=' · desconto R$ '.number_format($desconto,2,',','.');
            } else {
                throw new DomainException('Finalidade inválida.');
            }
            $atual = $this->linha('SELECT * FROM gateway_cobrancas WHERE reserva=? FOR UPDATE',["$tipo-$id"]);
            if ($atual) {
                if (($atual['promocao'] ?? '')!==$cupom || $atual['conta']!==$conta || (int)$atual['plano_id']!==$plano || $atual['estado']==='revisao') {
                    throw new DomainException('Confira a cobrança já aberta antes de alterar o plano ou o pedido.');
                }
                return $atual['chave'];
            }
            if ($tipo==='venda') {
                (new PixModel($this->db))->verificarLivre($id);
            }
            $o = Configuracao::obter($this->db,$conta);
            $canal = $canal ?: ($o['checkout']?'checkout':'pix');
            if (!$o['ativo'] || !in_array($canal,['checkout','pix'],true) || !$o[$canal] || $valor<=0) {
                throw new DomainException('Canal de pagamento desativado ou valor inválido.');
            }
            $this->api($o);
            $chave = bin2hex(random_bytes(16));
            $agora = time();
            $limite = $agora + $o[$canal.'_minutos']*60;
            $vence = $canal==='pix' ? $limite : $agora + $o['vencimento_dias']*86400;
            $this->executar("INSERT INTO gateway_cobrancas
                (chave,provedor,conta,ambiente,recebedor,finalidade,alvo,lojista_id,plano_id,assinatura_id,canal,valor,descricao,estado,criado,limite,vencimento,proxima)
                VALUES (?,'mercadopago',?,?,?,?,?,?,?,?,?,?,?,'criando',?,?,?,?)",
                [$chave,$conta,$o['ambiente'],$o['recebedor'],$tipo,$id,$loja,$plano ?: null,$assinatura,$canal,$valor,$descricao,$agora,$limite,$vence,$limite]);
            if ($tipo==='venda') {
                $this->executar('UPDATE gateway_cobrancas SET unidade_id=gein_unidade() WHERE chave=?',[$chave]);
            }
            if ($tipo==='plano') {
                $this->executar('UPDATE gateway_cobrancas SET mensalidade=?,proporcional_ate=?,plano_origem=?,promocao=?,desconto_plano=? WHERE chave=?',
                    [$mensal,$ate,$origem ?: null,$cupom ?: null,$desconto,$chave]);
            }
            return $chave;
        });
    }

    public function iniciar(string $chave, string $email): void
    {
        $email = strtolower(trim($email));
        $c = $this->transacao(function () use ($chave,$email) {
            $c = $this->obter($chave,true);
            if ($c['estado']!=='criando' || $c['limite']<=time()) {
                return null;
            }
            if ($c['iniciado'] && $c['iniciado']>time()-25) {
                throw new DomainException('Criação em andamento. Aguarde a atualização.');
            }
            if ($c['canal']==='pix' && !filter_var($email,FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Informe o e-mail do pagador.');
            }
            $hash = hash('sha256',$email);
            if ($c['pagador_hash'] && $hash!==$c['pagador_hash']) {
                throw new DomainException('Retome com o mesmo e-mail.');
            }
            if ($c['canal']==='pix' && !$c['iniciado']) {
                $c['limite'] = $c['vencimento'] = time()+($c['limite']-$c['criado']);
            }
            $this->executar('UPDATE gateway_cobrancas SET iniciado=?,pagador_hash=?,limite=?,vencimento=?,proxima=? WHERE chave=?',
                [time(),$hash,$c['limite'],$c['vencimento'],time()+30,$chave]);
            return $c;
        });
        if (!$c) {
            return;
        }
        $o = Configuracao::obter($this->db,$c['conta'],$c['ambiente']);
        if (!$o['ativo'] || $o['recebedor']!==$c['recebedor']) {
            throw new DomainException('A configuração do recebedor mudou.');
        }
        $r = $this->api($o,$c['provedor'])->criar($c,$email);
        $this->executar("UPDATE gateway_cobrancas SET identificador=?,link=?,codigo=?,imagem=?,estado='pendente',proxima=?
            WHERE chave=? AND estado='criando'",[$r['id'],$r['link'] ?? null,$r['codigo'] ?? null,$r['imagem'] ?? null,time()+5,$chave]);
    }

    public function notificar(string $conta, string $ambiente, string $id, array $headers, string $topico="payment"): string
    {
        $topico = match ($topico) {
            'topic_chargebacks_wh','chargeback'=>'chargebacks',
            'topic_claims_integration_wh','claim'=>'claims',
            default=>$topico,
        };
        if (!in_array($topico,['payment','claims','chargebacks','subscription_preapproval','subscription_authorized_payment'],true)
            || (str_starts_with($topico,'subscription_') && $conta!=='plataforma') || ($topico!=='subscription_preapproval' && !ctype_digit($id))) {
            throw new DomainException('Evento inválido.');
        }
        $o = Configuracao::obter($this->db,$conta,$ambiente);
        $key = $this->api($o)->autenticar($headers,$id,time());
        $this->executar("INSERT INTO gateway_eventos(chave,provedor,conta,ambiente,pagamento,proxima,topico)
            VALUES (?,'mercadopago',?,?,?,0,?) ON DUPLICATE KEY UPDATE chave=chave",[$key,$conta,$ambiente,$id,$topico]);
        return $key;
    }

    public function evento(string $key): void
    {
        if (!$this->executar("UPDATE gateway_eventos SET tentativas=tentativas+1,proxima=? WHERE chave=? AND estado='recebido' AND proxima<=?",
            [time()+60,$key,time()])->rowCount()) {
            return;
        }
        $e = $this->linha('SELECT * FROM gateway_eventos WHERE chave=?',[$key]);
        $o = Configuracao::obter($this->db,$e['conta'],$e['ambiente']);
        if ($e['topico']!=='payment') {
            $ref = in_array($e['topico'],['claims','chargebacks'],true) ? $this->disputa($e,$o) : $this->eventoRecorrente($e,$o);
            $this->executar('UPDATE gateway_eventos SET estado=?,referencia=? WHERE chave=?',
                [$ref?'processado':'ignorado',$ref,$key]);
            return;
        }
        $pg = $this->api($o,$e['provedor'])->pagamento($e['pagamento']);
        $c = $this->linha('SELECT chave FROM gateway_cobrancas WHERE conta=? AND ambiente=? AND provedor=?
            AND (pagamento=? OR chave=?) ORDER BY pagamento=? DESC LIMIT 1',
            [$e['conta'],$e['ambiente'],$e['provedor'],$pg['id'],$pg['referencia'],$pg['id']]);
        if ($c) {
            $this->aplicar($c['chave'],[$pg],false);
        }
        $this->executar('UPDATE gateway_eventos SET estado=?,referencia=? WHERE chave=?',
            [$c?'processado':'ignorado',$c['chave'] ?? null,$key]);
    }

    public function consultar(string $chave): void
    {
        $c = $this->obter($chave);
        if (!$c['reserva'] || $c['estado']==='revisao' || $c['proxima']>time()) {
            return;
        }
        $o = Configuracao::obter($this->db,$c['conta'],$c['ambiente']);
        if (!$this->executar('UPDATE gateway_cobrancas SET proxima=?,tentativas=tentativas+1 WHERE chave=? AND proxima<=?',
            [time()+$o['consulta_segundos'],$chave,time()])->rowCount()) {
            return;
        }
        if ($c['recebedor']!==$o['recebedor']) {
            throw new DomainException('Verifique a conta da cobrança antes da consulta.');
        }
        $lista = $c['iniciado'] ? $this->api($o,$c['provedor'])->consultar($c) : [];
        $this->aplicar($chave,$lista,true);
    }

    private function aplicar(string $chave, array $lista, bool $completa): void
    {
        $this->transacao(function () use ($chave,$lista,$completa) {
            $c = $this->obter($chave,true);
            if ($c['finalidade']==='venda') $this->executar('SET @gein_uo=?',[$c['unidade_id']]);
            $aprovados = [];
            $pendente = false;
            $revisao = function ($motivo) use ($chave,$c) {
                if (!$c['reserva']) {
                    // Não reabrir uma cobrança antiga sobre uma nova reserva.
                    $this->executar('UPDATE gateway_cobrancas SET motivo=? WHERE chave=?',[$motivo,$chave]);
                    return;
                }
                $this->executar("UPDATE gateway_cobrancas SET estado='revisao',motivo=? WHERE chave=?",[$motivo,$chave]);
            };
            foreach ($lista as $p) {
                if ($this->conferirPagamento($c,$p)) {
                    $this->extrato($chave,$p);
                    if ($this->confirmarReembolso($c,$p)) return;
                }
                if ($c['recorrencia'] && $this->conferirPagamento($c,$p)) {
                    $p['referencia'] = $chave;
                }
                if ($p['referencia']!==$chave || $p['recebedor']!==$c['recebedor'] || $p['ambiente']!==$c['ambiente']
                    || $p['moeda']!=='BRL' || $p['centavos']!==(int)round($c['valor']*100)
                    || ($c['canal']==='pix' && ($p['meio']!=='pix' || ($c['identificador'] && $p['id']!==$c['identificador'])))) {
                    $revisao('Dados divergentes do provedor');
                    return;
                }
                if ($p['devolvido'] || in_array($p['status'],['refunded','charged_back','in_mediation'],true)) {
                    $revisao('Reembolso ou contestação. Conferir extrato');
                    return;
                }
                if ($p['status']==='approved') {
                    $aprovados[$p['id']] = $p;
                } elseif (!in_array($p['status'],['cancelled','rejected','expired'],true)) {
                    $pendente = true;
                    if ($p['vence'] && $p['vence']!==$c['vencimento']) {
                        $this->executar('UPDATE gateway_cobrancas SET vencimento=? WHERE chave=?',[$p['vence'],$chave]);
                    }
                }
            }
            if (count($aprovados)>1) {
                $revisao('Mais de um pagamento aprovado');
                return;
            }
            if ($c['estado']==='revisao') {
                return;
            }
            if ($aprovados) {
                $p = reset($aprovados);
                if ($c['pagamento']===$p['id']) {
                    return;
                }
                if (!$c['iniciado'] || !$c['reserva'] || !$p['aprovado'] || $p['aprovado']>$c['vencimento'] || $p['aprovado']<$c['criado']-60) {
                    $revisao('Pagamento duplicado ou fora do prazo');
                    return;
                }
                $teste = $c['ambiente']==='teste';
                if (!$teste && !($c['finalidade']==='venda' ? $this->venda($c,$p) : $this->plano($c,$p))) {
                    $revisao('Vínculo ou saldo mudou. Conferir antes da baixa');
                    return;
                }
                $this->executar('UPDATE gateway_cobrancas SET estado=?,pagamento=?,meio=?,liquidado_em=NOW(),codigo=NULL,imagem=NULL WHERE chave=?',
                    [$teste?'simulado':'pago',$p['id'],$p['meio'],$chave]);
                $this->extrato($chave,$p);
                if ($teste) {
                    $this->liberar($c);
                }
                return;
            }
            if (!$c['reserva']) {
                return;
            }
            if ($pendente) {
                if ($c['canal']==='pix' && $c['vencimento']<=time()) {
                    // Nunca confundir um Pix ainda pendente com uma recusa definitiva.
                    $this->executar('UPDATE gateway_cobrancas SET proxima=? WHERE chave=?',[time()+300,$chave]);
                }
                $this->executar("UPDATE gateway_cobrancas SET estado='analise' WHERE chave=?",[$chave]);
                return;
            }
            if ($completa && !$lista && $c['estado']==='analise') {
                return;
            }
            if (!$completa) {
                $this->executar('UPDATE gateway_cobrancas SET proxima=0 WHERE chave=?',[$chave]);
                return;
            }
            if (($c['canal']==='pix' && $lista) || ($c['limite']<=time() && (!$c['iniciado'] || time()>$c['limite']+60))) {
                $this->executar("UPDATE gateway_cobrancas SET estado=?,codigo=NULL,imagem=NULL WHERE chave=?",
                    [$c['limite']<=time()?'expirado':'cancelado',$chave]);
                $this->liberar($c);
            }
        });
    }

    private function liberar(array $c): void
    {
        if ($c['finalidade']==='venda') {
            $this->executar('SET @gein_uo=?',[$c['unidade_id']]);
            (new PdvModel($this->db))->cancelarReservaOnline((int)$c['alvo']);
        }
    }

    private function venda(array $c, array $p): bool
    {
        $v = $this->linha('SELECT *,total-valor_pago saldo FROM uo_pedidoloja WHERE id=? FOR UPDATE',[$c['alvo']]);
        if (!$v || $v['status']==='cancelado' || $v['saldo']!==$c['valor']
            || (int)$this->linha('SELECT lojista_id FROM empresa ORDER BY id LIMIT 1')['lojista_id']!==(int)$c['lojista_id']) {
            return false;
        }
        $this->executar('INSERT INTO uo_pedido_pagamentos(pedido_id,forma_pagamento,valor,cobranca) VALUES (?,?,?,?)',
            [$c['alvo'],$p['meio'],$c['valor'],$c['chave']]);
        $this->executar("UPDATE uo_pedidoloja SET pagamento_status='pago',valor_pago=total,pago_em=NOW(),forma_pagamento=?,
            kds_status=IF(aguarda_gateway=1 AND ?=1,'pendente',kds_status),aguarda_gateway=0 WHERE id=?",
            [$p['meio'],(int)\App\Models\RecursosModel::permite((new \App\Models\RecursosModel($this->db))->plano(),'kds'),$c['alvo']]);
        return true;
    }

    private function plano(array $c, array $p): bool
    {
        $l = $this->linha('SELECT * FROM lojistas WHERE id=? FOR UPDATE',[$c['lojista_id']]);
        $pl = $this->linha('SELECT * FROM planos WHERE id=? AND ativo=1',[$c['plano_id']]);
        if (!$l || !$pl || $l['status']==='cancelado' || ($l['status']==='suspenso' && !$l['suspenso_regua'])) {
            return false;
        }
        $intervalo = $c['proporcional_ate'] ? '0 DAY' : ($c['recorrencia'] ? '1 MONTH' : '30 DAY');
        $origem=$c['assinatura_id'] ? $this->assinaturaLoja((int)$l['id']) : null;
        if ($c['plano_origem'] && (int)$c['plano_origem']!==(int)($origem['plano_id'] ?? $l['plano_id'])) return false;
        if ($c['proporcional_ate'] && ($c['proporcional_ate']<date('Y-m-d')
            || max($l['vencimento'] ?? '',$origem['fim_vigencia'] ?? '')!==$c['proporcional_ate'])) return false;
        if ($c['assinatura_id']) {
            $a = $this->linha('SELECT a.* FROM assinaturas a JOIN empresa e ON e.assinatura_id=a.id
                WHERE a.id=? AND e.lojista_id=? FOR UPDATE',[$c['assinatura_id'],$c['lojista_id']]);
            if (!$a || $a['status']==='cancelada' || ($a['status']==='suspensa' && !$a['suspensa_regua'])) {
                return false;
            }
            $this->executar("INSERT INTO pagamentos_plano(assinatura_id,valor,forma_pagamento,status,referencia,pago_em)
                VALUES (?,?,?,'pago',?,NOW())",[$a['id'],$c['valor'],$p['meio'],$c['chave']]);
            $this->executar("UPDATE assinaturas SET status='ativa',suspensa_regua=0,plano_id=?,plano=?,valor_mensal=?,
                fim_vigencia=DATE_ADD(GREATEST(COALESCE(fim_vigencia,CURDATE()),CURDATE()),INTERVAL {$intervalo}) WHERE id=?",
                [$pl['id'],$pl['nome'],$c['mensalidade'] ?? $c['valor'],$a['id']]);
        }
        $this->executar("UPDATE lojistas SET status='ativo',suspenso_regua=0,plano_id=?,limite_usuarios=?,
            vencimento=DATE_ADD(GREATEST(COALESCE(vencimento,CURDATE()),CURDATE()),INTERVAL {$intervalo}) WHERE id=?",
            [$pl['id'],$pl['limite_usuarios'],$l['id']]);
        if ($c['proporcional_ate']) {
            $this->executar('UPDATE lojistas SET vencimento=? WHERE id=?',[$c['proporcional_ate'],$l['id']]);
            if ($c['assinatura_id']) $this->executar('UPDATE assinaturas SET fim_vigencia=? WHERE id=?',[$c['proporcional_ate'],$a['id']]);
        } elseif (!$c['assinatura_id'] || (int)$a['plano_id']===(int)$pl['id']) {
            $periodo = ['loja'=>$l['vencimento'],'assinatura'=>$a['fim_vigencia'] ?? null,
                'novo'=>$this->linha('SELECT vencimento FROM lojistas WHERE id=?',[$l['id']])['vencimento'],
                'fim'=>$c['assinatura_id'] ? $this->linha('SELECT fim_vigencia FROM assinaturas WHERE id=?',[$a['id']])['fim_vigencia'] : null];
            $this->executar('UPDATE gateway_cobrancas SET periodo_anterior=? WHERE chave=?',[json_encode($periodo,JSON_THROW_ON_ERROR),$c['chave']]);
        }
        return true;
    }

    public function processarFila(): int
    {
        $falhas = 0;
        foreach (['processarReembolso'=>"SELECT chave FROM gateway_reembolsos WHERE estado IN ('solicitado','aguardando')",
                  'sincronizarContrato'=>"SELECT chave FROM gateway_recorrencias WHERE contrato IS NOT NULL AND estado<>'cancelled'",
                  'evento'=>"SELECT chave FROM gateway_eventos WHERE estado='recebido'",
                  'consultar'=>"SELECT chave FROM gateway_cobrancas WHERE estado IN ('criando','pendente','analise')"] as $fn=>$sql) {
            $ids = $this->executar($sql.' AND proxima<=? ORDER BY proxima LIMIT 100',[time()])->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $id) {
                try {
                    $this->$fn($id);
                } catch (\Throwable $e) {
                    error_log('Falha ao processar pagamento: '.get_class($e));
                    $falhas++;
                }
            }
        }
        $this->executar('SET @gein_uo=0');
        $this->processarCiclos();
        $this->avisarAtrasos();
        $pendentes = $this->executar("SELECT chave FROM gateway_cobrancas WHERE estado='pago' AND pagamento IS NOT NULL
            AND conciliar_em<=? AND (situacao_mp IS NULL OR situacao_mp IN ('in_mediation','charged_back'))
            ORDER BY conciliar_em LIMIT 10",[time()])->fetchAll(PDO::FETCH_COLUMN);
        foreach ($pendentes as $id) {
            try {
                $this->executar('UPDATE gateway_cobrancas SET conciliar_em=? WHERE chave=?',[time()+3600,$id]);
                $c = $this->obter($id);
                $o = Configuracao::obter($this->db,$c['conta'],$c['ambiente']);
                if (!$o['pronto'] || $o['recebedor']!==$c['recebedor']) continue;
                $this->aplicar($id,[$this->api($o)->pagamento($c['pagamento'])],false);
            } catch (\Throwable $erro) {
                $falhas++;
            }
        }
        return $falhas + (new Regua($this->db))->processar();
    }
}
