<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

final class PixModel extends Model
{
    public function verificarLivre(int $pedido): void
    {
        $this->verificarGateway($pedido);
        $stmt = $this->db->prepare('SELECT chave FROM uo_pix_cobrancas WHERE ativo=? FOR UPDATE');
        $stmt->execute([$pedido]);
        if ($stmt->fetchColumn()) {
            throw new DomainException('Há um Pix em andamento. Consulte a cobrança antes de alterar o pedido.');
        }
    }

    private function verificarGateway(int $pedido): void
    {
        $s = $this->db->prepare('SELECT chave FROM gateway_cobrancas WHERE reserva=? FOR UPDATE');
        $s->execute(['venda-'.$pedido]);
        if ($s->fetchColumn()) {
            throw new DomainException('Há uma cobrança online em andamento.');
        }
    }

    private function transacao(int $id, callable $acao): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT *, total-valor_pago saldo FROM uo_pedidoloja WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pedido) {
                throw new DomainException('Pedido inválido.');
            }
            $resultado = $acao($pedido);
            $this->db->commit();
            return $resultado;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function processar(int $id, int $operador, string $email, callable $provedor, bool $somenteConsulta = false): array
    {
        // Serializa tentativas de criação sem manter uma transação aberta durante o HTTP.
        $lock = 'gein_pix_' . $id;
        $stmt = $this->db->prepare('SELECT GET_LOCK(?,0)');
        $stmt->execute([$lock]);
        if ((int)$stmt->fetchColumn() !== 1) {
            throw new DomainException('Consulta em andamento. Aguarde e retome o Pix.');
        }
        try {
            return $this->executar($id,$operador,$email,$provedor,$somenteConsulta);
        } finally {
            $this->db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
        }
    }

    private function executar(int $id, int $operador, string $email, callable $provedor, bool $somenteConsulta): array
    {
        $email = strtolower(trim($email));
        $c = $this->transacao($id, function ($p) use ($id,$operador,$email,$somenteConsulta) {
            if ($p['status']==='cancelado' || $p['saldo']<=0 || !in_array($p['pagamento_status'],['pendente','parcial'],true)) {
                throw new DomainException('Pedido sem saldo disponível.');
            }
            (new CaixaModel($this->db))->bloquearAberta($operador);
            $this->verificarGateway($id);
            $stmt = $this->db->prepare('SELECT * FROM uo_pix_cobrancas WHERE ativo=? FOR UPDATE');
            $stmt->execute([$id]);
            $atual = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($atual && $atual['provedor_id']) {
                return $atual;
            }
            if (!$atual && $somenteConsulta) {
                throw new DomainException('Cobrança encerrada. Atualize o pedido.');
            }
            $hash = hash('sha256',$email);
            if (!filter_var($email,FILTER_VALIDATE_EMAIL) || ($atual && $atual['email_hash']!==$hash)) {
                throw new DomainException('Informe o e-mail do pagador usado na criação do Pix.');
            }
            if ($atual) {
                return $atual;
            }
            $chave = bin2hex(random_bytes(16));
            $this->db->prepare("INSERT INTO uo_pix_cobrancas (chave,pedido_id,operador_id,email_hash,valor,estado)
                VALUES (?,?,?,?,?,'criando')")->execute([$chave,$id,$operador,$hash,$p['saldo']]);
            return ['primeira'=>true,'chave'=>$chave,'pedido_id'=>$id,'provedor_id'=>null,'valor'=>$p['saldo']];
        });

        // A chamada externa não mantém bloqueios no pedido nem no caixa.
        $r = $provedor($c,$email);
        if (isset($r['recusa_http']) && !empty($c['primeira'])) {
            $this->db->prepare("UPDATE uo_pix_cobrancas SET estado='cancelado' WHERE chave=? AND estado='criando'")
                ->execute([$c['chave']]);
            throw new DomainException('Criação recusada pelo provedor. Confira as credenciais e os dados do pagador. Atualize o PDV.');
        }
        $externo = (string)($r['id'] ?? '');
        if (!preg_match('/^[1-9]\d{0,49}$/D',$externo) || ($c['provedor_id'] && $c['provedor_id']!==$externo)
            || ($r['external_reference'] ?? '')!==$c['chave'] || ($r['payment_method_id'] ?? '')!=='pix'
            || ($r['currency_id'] ?? '')!=='BRL' || !is_numeric($r['transaction_amount'] ?? null)
            || (float)$r['transaction_amount'] !== (float)$c['valor']) {
            throw new DomainException('Dados divergentes no Pix. Confira a cobrança no provedor.');
        }
        return $this->transacao($id, function ($pedido) use ($c,$id,$externo,$r,$operador) {
            $stmt = $this->db->prepare('SELECT * FROM uo_pix_cobrancas WHERE chave=? FOR UPDATE');
            $stmt->execute([$c['chave']]);
            $atual = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($atual['provedor_id'] && $atual['provedor_id']!==$externo) {
                throw new DomainException('Identificador externo divergente.');
            }
            if (!$atual['ativo']) {
                return ['estado'=>$atual['estado'],'novo'=>false];
            }
            $estado = match ($r['status'] ?? '') {
                'approved' => 'pago',
                'cancelled','rejected' => 'cancelado',
                default => 'pendente',
            };
            $this->db->prepare('UPDATE uo_pix_cobrancas SET estado=?,provedor_id=? WHERE chave=?')
                ->execute([$estado,$externo,$c['chave']]);
            if ($estado==='pago') {
                if ($pedido['saldo'] !== $c['valor'] || (float)($r['transaction_amount_refunded'] ?? 0)>0) {
                    throw new DomainException('Confira o saldo e eventuais devoluções no provedor.');
                }
                (new RecebimentoModel($this->db))->lancar($id,$operador,['pix'=>$c['valor']],false);
            }
            $qr = $r['point_of_interaction']['transaction_data'] ?? [];
            return ['estado'=>$estado,'novo'=>$estado==='pago','codigo'=>$qr['qr_code'] ?? '', 'imagem'=>$qr['qr_code_base64'] ?? ''];
        });
    }
}
