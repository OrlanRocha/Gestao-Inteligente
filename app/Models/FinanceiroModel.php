<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

final class FinanceiroModel extends Model
{
    public const FORMAS = ['pix','boleto','transferencia','dinheiro','cartao'];

    private function consultar(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function data(string $data): string
    {
        if (!preg_match('/^([1-9]\d{3})-(\d\d)-(\d\d)$/D', $data, $p) || !checkdate((int)$p[2], (int)$p[3], (int)$p[1])) {
            throw new DomainException('Confira a data informada.');
        }
        return $data;
    }

    private static function centavos(string $valor): int
    {
        if (!preg_match('/^(\d{1,12})(?:[.,](\d{1,2}))?$/D', trim($valor), $p)) {
            throw new DomainException('Informe um valor positivo com até dois decimais.');
        }
        $n = (int)$p[1] * 100 + (int)str_pad($p[2] ?? '', 2, '0');
        if (!$n) {
            throw new DomainException('O valor deve ser maior que zero.');
        }
        return $n;
    }

    // Chamado na transação do recebimento, logo após inserir a movimentação de estoque.
    public function registrarCompra(int $item): void
    {
        $movimento = (int)$this->db->lastInsertId();
        $stmt = $this->db->prepare(
            "INSERT INTO uo_financeiro_contas (tipo,descricao,valor,vencimento,movimento_id,usuario_id)
             SELECT 'compra', CONCAT('Compra #',c.id,' · ',f.razao_social), ROUND(m.quantidade*m.valor_unitario,2),
                    CURDATE(),m.id,m.usuario_id
             FROM uo_estoque_movimentacoes m JOIN uo_compra_itens i ON i.id=m.compra_item_id
             JOIN uo_compras c ON c.id=i.compra_id JOIN uo_fornecedores f ON f.id=c.fornecedor_id
             WHERE m.id=? AND i.id=? AND m.tipo='entrada' AND ROUND(m.quantidade*m.valor_unitario,2)>0"
        );
        $stmt->execute([$movimento,$item]);
        if (!$stmt->rowCount()) {
            throw new DomainException('O recebimento precisa gerar uma conta de pelo menos um centavo.');
        }
    }

    public function registrar(array $dados, int $usuario): void
    {
        $this->db->beginTransaction();
        try {
            (new RecebimentoModel($this->db))->reservarOperacao((string)($dados['operacao'] ?? ''));
            match ($dados['acao'] ?? '') {
                'criar' => $this->criar($dados, $usuario),
                'baixar','cancelar','reagendar' => $this->alterar($dados, $usuario),
                'conciliar' => $this->conciliar($dados, $usuario),
                default => throw new DomainException('Ação financeira inválida.'),
            };
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            if ($e instanceof \PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Movimento ou referência já conciliado.');
            }
            throw $e;
        }
    }

    private function criar(array $d, int $usuario): void
    {
        $tipo = $d['tipo'] ?? '';
        $descricao = trim((string)($d['descricao'] ?? ''));
        if (!in_array($tipo, ['receita','fixa','variavel'], true) || $descricao === '' || mb_strlen($descricao)>200) {
            throw new DomainException('Confira a descrição e a categoria da conta.');
        }
        $this->db->prepare('INSERT INTO uo_financeiro_contas (tipo,descricao,valor,vencimento,usuario_id) VALUES (?,?,?,?,?)')
            ->execute([$tipo,$descricao,self::centavos((string)($d['valor'] ?? ''))/100,self::data($d['vencimento'] ?? ''),$usuario]);
    }

    private function alterar(array $d, int $usuario): void
    {
        $id = (int)($d['id'] ?? 0);
        $conta = $this->consultar('SELECT tipo,valor FROM uo_financeiro_contas WHERE id=? AND cancelado_em IS NULL FOR UPDATE', [$id])[0] ?? null;
        if (!$conta) {
            throw new DomainException('Conta indisponível.');
        }
        $pago = (int)$this->consultar('SELECT COALESCE(SUM(valor)*100,0) AS pago FROM uo_financeiro_baixas WHERE conta_id=?', [$id])[0]['pago'];
        $saldo = self::centavos($conta['valor']) - $pago;
        if ($saldo <= 0) {
            throw new DomainException('Conta já quitada.');
        }
        if ($d['acao'] === 'cancelar') {
            if ($pago || $conta['tipo'] === 'compra') {
                throw new DomainException('Somente contas manuais sem baixas podem ser canceladas.');
            }
            $this->db->prepare('UPDATE uo_financeiro_contas SET cancelado_em=NOW(),cancelado_por=? WHERE id=?')->execute([$usuario,$id]);
        } elseif ($d['acao'] === 'reagendar') {
            $this->db->prepare('UPDATE uo_financeiro_contas SET vencimento=? WHERE id=?')->execute([self::data($d['vencimento'] ?? ''),$id]);
        } else {
            $valor = self::centavos((string)($d['valor'] ?? ''));
            if ($valor > $saldo || !in_array($d['forma'] ?? '', self::FORMAS, true)) {
                throw new DomainException('Confira a forma e o saldo pendente.');
            }
            $this->db->prepare('INSERT INTO uo_financeiro_baixas (conta_id,valor,forma,usuario_id) VALUES (?,?,?,?)')
                ->execute([$id,$valor/100,$d['forma'],$usuario]);
        }
    }

    private function conciliar(array $d, int $usuario): void
    {
        $origem = $d['origem'] ?? '';
        $id = (int)($d['id'] ?? 0);
        $ref = trim((string)($d['referencia'] ?? ''));
        $sql = match ($origem) {
            'conta' => 'SELECT valor FROM uo_financeiro_baixas WHERE id=?',
            'pedido' => 'SELECT ABS(valor) AS valor FROM uo_pedido_pagamentos WHERE id=?',
            default => throw new DomainException('Origem inválida.'),
        };
        $valor = $this->consultar($sql,[$id])[0]['valor'] ?? null;
        if (!$valor || $ref === '' || mb_strlen($ref)>100 || self::centavos($valor) !== self::centavos((string)($d['valor'] ?? ''))) {
            throw new DomainException('Confira a referência e o valor absoluto do extrato.');
        }
        $this->db->prepare('INSERT INTO uo_financeiro_conciliacoes (origem,movimento_id,referencia,usuario_id) VALUES (?,?,?,?)')
            ->execute([$origem,$id,$ref,$usuario]);
    }

    public function painel(string $inicio, string $fim): array
    {
        if (self::data($inicio) > self::data($fim)) {
            throw new DomainException('Período invertido.');
        }
        $this->db->beginTransaction();
        try {
            $dados = $this->resumo($inicio, $fim);
            $this->db->commit();
            return $dados;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function resumo(string $inicio, string $fim): array
    {
        $contas = $this->consultar(
            "SELECT a.*, a.valor-COALESCE(b.pago,0) AS saldo FROM uo_financeiro_contas a
             LEFT JOIN (SELECT conta_id,SUM(valor) pago FROM uo_financeiro_baixas GROUP BY conta_id) b ON b.conta_id=a.id
             WHERE a.cancelado_em IS NULL HAVING saldo>0 ORDER BY a.vencimento,a.id"
        );
        $pedidos = (new RecebimentoModel($this->db))->pendentes();
        $extrato = $this->consultar(
            "SELECT x.*,c.referencia FROM (
                SELECT 'pedido' origem,r.id,r.criado_em,CONVERT(r.forma_pagamento USING utf8mb4) COLLATE utf8mb4_unicode_ci forma,r.valor,CONVERT(CONCAT('Pedido ',p.numero_pedido) USING utf8mb4) COLLATE utf8mb4_unicode_ci descricao
                FROM uo_pedido_pagamentos r JOIN uo_pedidoloja p ON p.id=r.pedido_id WHERE DATE(r.criado_em) BETWEEN ? AND ?
                UNION ALL
                SELECT 'conta',b.id,b.criado_em,b.forma,IF(a.tipo='receita',b.valor,-b.valor),a.descricao
                FROM uo_financeiro_baixas b JOIN uo_financeiro_contas a ON a.id=b.conta_id WHERE DATE(b.criado_em) BETWEEN ? AND ?
             ) x LEFT JOIN uo_financeiro_conciliacoes c ON c.origem=x.origem AND c.movimento_id=x.id
             ORDER BY x.criado_em DESC,x.id DESC", [$inicio,$fim,$inicio,$fim]
        );
        $entradas = $saidas = $pagar = $receber = 0;
        $projecao = [];
        foreach ($extrato as $linha) {
            $v = (int)round($linha['valor']*100);
            $entradas += max(0,$v);
            $saidas += max(0,-$v);
        }
        $fluxo = $entradas - $saidas;
        foreach ($contas as $a) {
            $v = self::centavos($a['saldo']);
            $dia = $a['vencimento'];
            $projecao[$dia] ??= ['entrada'=>0,'saida'=>0];
            if ($a['tipo'] === 'receita') {
                $receber += $v;
                $projecao[$dia]['entrada'] += $v;
            } else {
                $pagar += $v;
                $projecao[$dia]['saida'] += $v;
            }
        }
        $semData = 0;
        foreach ($pedidos as $p) {
            $semData += (int)round(($p['total']-$p['valor_pago'])*100);
        }
        $receber += $semData;
        $vendas = $this->consultar(
            "SELECT COALESCE(SUM(total-reembolsado)*100,0) total FROM uo_pedidoloja WHERE pagamento_status='pago' AND DATE(pago_em) BETWEEN ? AND ?", [$inicio,$fim]
        )[0]['total'];
        $custos = $this->consultar(
            "SELECT ROUND(COALESCE(SUM(m.quantidade*m.valor_unitario),0)*100) total
             FROM uo_estoque_movimentacoes m JOIN uo_pedido_itens i ON i.id=m.pedido_item_id
             JOIN uo_pedidoloja p ON p.id=i.pedido_id WHERE m.tipo='saida' AND p.pagamento_status='pago' AND DATE(p.pago_em) BETWEEN ? AND ?", [$inicio,$fim]
        )[0]['total'];
        $perdas = $this->consultar(
            "SELECT ROUND(COALESCE(SUM(quantidade*valor_unitario),0)*100) total FROM uo_estoque_movimentacoes
             WHERE tipo='perda' AND DATE(created_at) BETWEEN ? AND ?", [$inicio,$fim]
        )[0]['total'];
        $despesas = $this->consultar(
            "SELECT a.tipo,SUM(b.valor)*100 total FROM uo_financeiro_baixas b JOIN uo_financeiro_contas a ON a.id=b.conta_id
             WHERE DATE(b.criado_em) BETWEEN ? AND ? GROUP BY a.tipo", [$inicio,$fim]
        );
        $totais = array_column($despesas,'total','tipo');
        $fixas = $totais['fixa'] ?? 0;
        $variaveis = $totais['variavel'] ?? 0;
        $outras = $totais['receita'] ?? 0;
        $resultado = $vendas + $outras - $custos - $perdas - $fixas - $variaveis;
        return compact('inicio','fim','contas','pedidos','extrato','entradas','saidas','fluxo','pagar','receber','projecao',
            'semData','vendas','custos','perdas','fixas','variaveis','outras','resultado');
    }
}
