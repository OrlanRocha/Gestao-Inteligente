<?php
declare(strict_types=1);

namespace App\Pagamentos;

use DomainException;

trait Saas
{
    public function ciclo(int $loja): ?array
    {
        return $this->linha('SELECT c.*,p.nome FROM saas_ciclos c LEFT JOIN planos p ON p.id=c.destino WHERE loja=?',[$loja]);
    }

    private function assinaturaLoja(int $loja): ?array
    {
        return $this->linha('SELECT a.* FROM assinaturas a JOIN empresa e ON e.assinatura_id=a.id WHERE e.lojista_id=? FOR UPDATE',[$loja]);
    }

    private function precoPlano(array $l, ?array $a, array $pl, string $codigo): array
    {
        $origem=(int)($a['plano_id'] ?? $l['plano_id']);
        $atual=$a['valor_mensal'] ?? $this->linha('SELECT valor_mensal FROM planos WHERE id=?',[$origem])['valor_mensal'] ?? 0;
        $troca=$origem!==(int)$pl['id'];
        $mensal=$troca ? $pl['valor_mensal'] : $atual;
        $bruto=(int)round($mensal*100);
        $ate=null;
        $fim=max($l['vencimento'] ?? '',$a['fim_vigencia'] ?? '');
        if ($troca && $fim>=date('Y-m-d') && $l['status']==='ativo') {
            $diferenca=$bruto-(int)round($atual*100);
            if ($diferenca<=0) throw new DomainException('Agende a redução do plano para o próximo ciclo.');
            $dias=1+(int)(new \DateTimeImmutable('today'))->diff(new \DateTimeImmutable($fim))->days;
            $bruto=max(1,(int)round($diferenca*$dias/30));
            $ate=$fim;
        }
        $desconto=0;
        if ($codigo!=='') {
            $cupom=$this->linha('SELECT * FROM saas_cupons WHERE codigo=? AND ativo=1 AND validade>=CURDATE() FOR UPDATE',[$codigo]);
            if (!$cupom || $this->linha("SELECT chave FROM gateway_cobrancas WHERE lojista_id=? AND promocao=?
                AND ambiente='producao' AND estado='pago'",[$l['id'],$codigo])) {
                throw new DomainException('Cupom inválido, vencido ou já utilizado.');
            }
            $desconto=min($bruto-1,(int)round($bruto*$cupom['percentual']/100));
        }
        return [($bruto-$desconto)/100,$mensal,$ate,$origem,$desconto/100];
    }

    public function promocao(string $codigo,int $percentual,string $validade): void
    {
        $codigo=strtoupper(trim($codigo));
        if (!preg_match('/^[A-Z0-9_-]{3,32}$/D',$codigo) || $percentual<1 || $percentual>99
            || $validade<date('Y-m-d') || date('Y-m-d',strtotime($validade) ?: 0)!==$validade) {
            throw new DomainException('Confira código, percentual e validade do cupom.');
        }
        if (!$this->executar('INSERT IGNORE INTO saas_cupons(codigo,percentual,validade) VALUES (?,?,?)',
            [$codigo,$percentual,$validade])->rowCount()) throw new DomainException('Código já cadastrado.');
    }

    public function desativarCupom(string $codigo): void
    {
        $this->executar('UPDATE saas_cupons SET ativo=0 WHERE codigo=?',[$codigo]);
    }

    public function programarEncerramento(int $loja,string $contrato): void
    {
        $r=$this->recorrencia($loja);
        if (!$r || $r['ambiente']!=='producao' || $r['chave']!==$contrato) {
            throw new DomainException('Confira a recorrência de produção antes de cancelar.');
        }
        $this->alterarContrato($loja,$contrato,'cancelled');
        if ($this->recorrencia($loja)) throw new DomainException('Aguarde a confirmação do Mercado Pago.');
        $this->agendar($loja,'cancelar');
    }

    public function agendar(int $loja,string $acao,int $destino=0): void
    {
        $this->transacao(function () use ($loja,$acao,$destino) {
            $l=$this->linha('SELECT * FROM lojistas WHERE id=? FOR UPDATE',[$loja]);
            $a=$this->assinaturaLoja($loja);
            if (!$l || !in_array($l['status'],['ativo','trial'],true) || ($a && $a['status']!=='ativa')
                || $this->linha('SELECT chave FROM gateway_cobrancas WHERE reserva=? FOR UPDATE',["plano-$loja"])) {
                throw new DomainException('Confira o plano e as cobranças em aberto.');
            }
            if ($acao==='desfazer') {
                $this->executar('UPDATE saas_ciclos SET acao=NULL,destino=NULL,efetivar=NULL WHERE loja=?',[$loja]);
                return;
            }
            if ($this->recorrencia($loja) || !empty($this->ciclo($loja)['acao'])) {
                throw new DomainException('Encerre o débito recorrente ou desfaça o agendamento anterior.');
            }
            $fim=max($l['vencimento'] ?? '',$a['fim_vigencia'] ?? '');
            if ($acao==='teste') {
                if ($destino<1 || $destino>90 || !empty($this->ciclo($loja)['teste_ate'])) {
                    throw new DomainException('Período gratuito inválido ou já utilizado.');
                }
                if ($fim>=date('Y-m-d') || $this->linha("SELECT chave FROM gateway_cobrancas WHERE lojista_id=? AND finalidade='plano' AND estado='pago'",[$loja])
                    || ($a && $this->linha("SELECT id FROM pagamentos_plano WHERE assinatura_id=? AND status='pago'",[$a['id']]))) {
                    throw new DomainException('O teste exige loja sem vigência atual nem mensalidades pagas.');
                }
                $ate=date('Y-m-d',strtotime('+'.($destino-1).' days'));
                $this->executar("UPDATE lojistas SET status='trial',vencimento=? WHERE id=?",[$ate,$loja]);
                if ($a) $this->executar('UPDATE assinaturas SET fim_vigencia=? WHERE id=?',[$ate,$a['id']]);
                $this->executar('INSERT INTO saas_ciclos(loja,teste_ate) VALUES (?,?) ON DUPLICATE KEY UPDATE teste_ate=VALUES(teste_ate)',[$loja,$ate]);
                return;
            }
            if ($acao==='downgrade') {
                $pl=$this->linha('SELECT * FROM planos WHERE id=? AND ativo=1',[$destino]);
                $valor=$a['valor_mensal'] ?? $this->linha('SELECT valor_mensal FROM planos WHERE id=?',[$l['plano_id']])['valor_mensal'] ?? 0;
                if (!$pl || $pl['valor_mensal']>=$valor || $l['status']!=='ativo') throw new DomainException('Selecione um plano inferior.');
            } elseif ($acao!=='cancelar') {
                throw new DomainException('Ação inválida.');
            }
            $data=$fim>=date('Y-m-d') ? date('Y-m-d',strtotime($fim.' +1 day')) : date('Y-m-d');
            $this->executar('INSERT INTO saas_ciclos(loja,acao,destino,efetivar) VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE acao=VALUES(acao),destino=VALUES(destino),efetivar=VALUES(efetivar)',
                [$loja,$acao,$acao==='downgrade'?$destino:null,$data]);
        });
    }

    public function processarCiclos(): void
    {
        $mes=date('Y-m-01');
        $this->transacao(function () use ($mes) {
            if ($this->executar('INSERT IGNORE INTO saas_meses VALUES (?,CURDATE())',[$mes])->rowCount()) {
                $this->executar("INSERT INTO saas_base(mes,loja,valor)
                    SELECT ?,l.id,COALESCE(a.valor_mensal,p.valor_mensal) FROM lojistas l JOIN planos p ON p.id=l.plano_id
                    LEFT JOIN empresa e ON e.lojista_id=l.id LEFT JOIN assinaturas a ON a.id=e.assinatura_id
                    WHERE l.status='ativo' AND (a.id IS NULL OR a.status='ativa') AND COALESCE(a.valor_mensal,p.valor_mensal)>0",[$mes]);
            }
        });
        $ids=$this->executar("SELECT loja FROM saas_ciclos c JOIN lojistas l ON l.id=c.loja
            WHERE efetivar<=CURDATE() OR (teste_ate<CURDATE() AND l.status='trial')")->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            $this->transacao(function () use ($id) {
                $l=$this->linha('SELECT * FROM lojistas WHERE id=? FOR UPDATE',[$id]);
                $a=$this->assinaturaLoja((int)$id);
                $c=$this->linha('SELECT * FROM saas_ciclos WHERE loja=? FOR UPDATE',[$id]);
                if (!$c || !$l || !in_array($l['status'],['ativo','trial'],true) || ($a && $a['status']!=='ativa')) return;
                $hoje=date('Y-m-d');
                $fim=max($l['vencimento'] ?? '',$a['fim_vigencia'] ?? '');
                if ($fim>=$hoje) {
                    if ($c['acao']) $this->executar('UPDATE saas_ciclos SET efetivar=DATE_ADD(?,INTERVAL 1 DAY) WHERE loja=?',[$fim,$id]);
                    return;
                }
                if ($c['acao'] && $c['efetivar']<=$hoje && !$this->recorrencia((int)$id)) {
                    if ($c['acao']==='cancelar') {
                        $this->executar("UPDATE lojistas SET status='cancelado' WHERE id=?",[$id]);
                        if ($a) $this->executar("UPDATE assinaturas SET status='cancelada' WHERE id=?",[$a['id']]);
                        $this->executar('UPDATE saas_ciclos SET encerrado=CURDATE() WHERE loja=?',[$id]);
                    } else {
                        $p=$this->linha('SELECT * FROM planos WHERE id=? AND ativo=1',[$c['destino']]);
                        if (!$p) {
                            error_log('Plano indisponível para downgrade da loja '.(int)$id);
                            return;
                        }
                        $this->executar('UPDATE lojistas SET plano_id=?,limite_usuarios=? WHERE id=?',[$p['id'],$p['limite_usuarios'],$id]);
                        if ($a) $this->executar('UPDATE assinaturas SET plano_id=?,plano=?,valor_mensal=? WHERE id=?',
                            [$p['id'],$p['nome'],$p['valor_mensal'],$a['id']]);
                    }
                    $this->executar('UPDATE saas_ciclos SET acao=NULL,destino=NULL,efetivar=NULL WHERE loja=?',[$id]);
                } elseif ($l['status']==='trial' && $c['teste_ate'] && $c['teste_ate']<$hoje) {
                    $this->executar("UPDATE lojistas SET status='suspenso',suspenso_regua=1 WHERE id=?",[$id]);
                    if ($a) $this->executar("UPDATE assinaturas SET status='suspensa',suspensa_regua=1 WHERE id=?",[$a['id']]);
                }
            });
        }
        $this->executar("UPDATE saas_base b JOIN lojistas l ON l.id=b.loja SET b.cancelou=CURDATE()
            WHERE b.mes=? AND b.cancelou IS NULL AND l.status='cancelado'",[$mes]);
    }

    public function indicadores(): array
    {
        $mes=date('Y-m-01');
        $churn=$this->linha('SELECT COUNT(*) base,COUNT(cancelou) saidas,SUM(valor) receita,
            SUM(IF(cancelou IS NULL,0,valor)) perda FROM saas_base WHERE mes=?',[$mes]);
        $cupons=$this->executar('SELECT * FROM saas_cupons WHERE ativo=1 ORDER BY validade DESC LIMIT 50')->fetchAll();
        $captura=$this->linha('SELECT capturado FROM saas_meses WHERE mes=?',[$mes])['capturado'] ?? null;
        return compact('churn','cupons','captura');
    }
}
