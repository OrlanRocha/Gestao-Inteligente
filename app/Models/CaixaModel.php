<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class CaixaModel extends Model
{
    public function listarTerminais(bool $apenasAtivos = false): array
    {
        try {
            $sql = $apenasAtivos
                ? 'SELECT * FROM uo_caixas_terminais WHERE ativo = 1 AND NOT EXISTS (SELECT 1 FROM uo_caixa_sessoes c WHERE c.terminal_aberto = uo_caixas_terminais.id) ORDER BY codigo ASC, nome ASC'
                : 'SELECT * FROM uo_caixas_terminais ORDER BY ativo DESC, codigo ASC, nome ASC';
            return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function criarTerminal(string $codigo, string $nome, ?string $localizacao = null): int
    {
        $cod = strtoupper(trim($codigo));
        $nom = trim($nome);
        if ($cod === '' || $nom === '') {
            throw new DomainException('Informe o código e o nome do caixa.');
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO uo_caixas_terminais (codigo, nome, localizacao, ativo, created_at)
                 VALUES (:codigo, :nome, :loc, 1, NOW())'
            );
            $stmt->bindValue(':codigo', $cod);
            $stmt->bindValue(':nome', $nom);
            $stmt->bindValue(':loc', $localizacao !== null && trim($localizacao) !== '' ? trim($localizacao) : null);
            $stmt->execute();
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Já existe um caixa cadastrado com este código.', 422, $e);
            }
            throw $e;
        }
    }

    public function excluirTerminal(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE uo_caixas_terminais SET ativo = 0 WHERE id = :id AND NOT EXISTS (SELECT 1 FROM uo_caixa_sessoes c WHERE c.terminal_aberto = uo_caixas_terminais.id)');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if (!$stmt->rowCount()) {
            throw new DomainException('Terminal em uso ou indisponível.');
        }
    }

    public function findSessao(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM uo_caixa_sessoes WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function sessaoAberta(int $usuarioId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM uo_caixa_sessoes WHERE operador_aberto = ?");
        $stmt->execute([$usuarioId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->enriquecerResumoSessao($row) : null;
    }

    public function bloquearAberta(int $usuarioId): array
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('O bloqueio do caixa exige uma transação.');
        }
        $stmt = $this->db->prepare('SELECT * FROM uo_caixa_sessoes WHERE operador_aberto = ? FOR UPDATE');
        $stmt->execute([$usuarioId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: throw new DomainException('Abra um caixa no seu usuário antes de continuar.');
    }

    private function transacao(callable $acao): mixed
    {
        $this->db->beginTransaction();
        try {
            $resultado = $acao();
            $this->db->commit();
            return $resultado;
        } catch (\Throwable $erro) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($erro instanceof PDOException && ($erro->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('O terminal ou o operador já possui um caixa aberto.');
            }
            throw $erro;
        }
    }

    public function historico(int $limit = 15): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM uo_caixa_sessoes WHERE status = 'fechado' ORDER BY fechado_em DESC LIMIT :limit"
            );
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function movimentacoes(int $caixaId): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT m.*, u.nome AS usuario_nome
                 FROM uo_caixa_movimentacoes m
                 LEFT JOIN uo_usuarios u ON u.id = m.usuario_id
                 WHERE m.caixa_id = :caixa_id
                 ORDER BY m.created_at DESC'
            );
            $stmt->bindValue(':caixa_id', $caixaId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function abrir(
        float $valorAbertura,
        string $operadorNome,
        ?int $usuarioId,
        ?string $observacao = null,
        ?int $terminalId = null
    ): int {
        return $this->transacao(function () use ($valorAbertura, $operadorNome, $usuarioId, $observacao, $terminalId): int {
            if (!$usuarioId || !$terminalId || $valorAbertura < 0) {
                throw new DomainException('Selecione um terminal e informe um valor de abertura válido.');
            }
            $terminal = $this->db->prepare('SELECT nome FROM uo_caixas_terminais WHERE id = ? AND ativo = 1 FOR UPDATE');
            $terminal->execute([$terminalId]);
            $terminalNome = $terminal->fetchColumn() ?: throw new DomainException('Terminal indisponível.');

            $stmt = $this->db->prepare(
                'INSERT INTO uo_caixa_sessoes
                    (terminal_id, terminal_nome, usuario_abertura_id, operador_nome, status, valor_abertura, valor_esperado_gaveta, observacao_abertura, aberto_em)
                 VALUES
                    (:tid, :tnome, :uid, :operador, "aberto", :abertura, :abertura2, :obs, NOW())'
            );
            $stmt->bindValue(':tid', $terminalId && $terminalId > 0 ? $terminalId : null, $terminalId && $terminalId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':tnome', $terminalNome);
            $stmt->bindValue(':uid', $usuarioId, $usuarioId ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':operador', trim($operadorNome) ?: 'Operador');
            $stmt->bindValue(':abertura', round($valorAbertura, 2));
            $stmt->bindValue(':abertura2', round($valorAbertura, 2));
            $stmt->bindValue(':obs', $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null);
            $stmt->execute();

            return (int) $this->db->lastInsertId();
        });
    }

    public function registrarMovimentacao(int $caixaId, string $tipo, float $valor, string $motivo, ?int $usuarioId): void
    {
        $this->transacao(function () use ($caixaId, $tipo, $valor, $motivo, $usuarioId): void {
            if (!in_array($tipo, ['suprimento', 'sangria'], true)) {
                throw new DomainException('Tipo de movimentação inválido. Use suprimento ou sangria.');
            }
            if ($valor <= 0) {
                throw new DomainException('Informe um valor maior que zero.');
            }
            $motivoLimpo = trim($motivo);
            if ($motivoLimpo === '') {
                throw new DomainException('Informe o motivo da movimentação.');
            }

            $sessao = $this->bloquearAberta((int) $usuarioId);
            if ((int) $sessao['id'] !== $caixaId) {
                throw new DomainException('Não há caixa aberto correspondente para lançar esta movimentação.');
            }

            $stmt = $this->db->prepare(
                'INSERT INTO uo_caixa_movimentacoes (caixa_id, usuario_id, tipo, valor, motivo, created_at)
                 VALUES (:caixa_id, :uid, :tipo, :valor, :motivo, NOW())'
            );
            $stmt->bindValue(':caixa_id', $caixaId, PDO::PARAM_INT);
            $stmt->bindValue(':uid', $usuarioId, $usuarioId ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':tipo', $tipo);
            $stmt->bindValue(':valor', round($valor, 2));
            $stmt->bindValue(':motivo', $motivoLimpo);
            $stmt->execute();
        });
    }

    public function fechar(int $caixaId, float $valorInformadoGaveta, ?int $usuarioId, ?string $observacao = null): array
    {
        return $this->transacao(function () use ($caixaId, $valorInformadoGaveta, $usuarioId, $observacao): array {
            $sessao = $this->bloquearAberta((int) $usuarioId);
            if ((int) $sessao['id'] !== $caixaId) {
                throw new DomainException('Caixa não encontrado ou já fechado.');
            }
            if ($valorInformadoGaveta < 0) {
                throw new DomainException('O valor conferido em gaveta não pode ser negativo.');
            }

            $resumo = $this->enriquecerResumoSessao($sessao)['resumo'];
            $esperadoGaveta = (float) $resumo['esperado_gaveta'];
            $diferenca = round($valorInformadoGaveta - $esperadoGaveta, 2);

            $stmt = $this->db->prepare(
                "UPDATE uo_caixa_sessoes
                 SET status = 'fechado',
                     usuario_fechamento_id = :uid,
                     total_vendas_dinheiro = :dinheiro,
                     total_vendas_pix = :pix,
                     total_vendas_debito = :debito,
                     total_vendas_credito = :credito,
                     total_vendas_vale = :vale,
                     total_suprimentos = :suprimentos,
                     total_sangrias = :sangrias,
                     valor_esperado_gaveta = :esperado,
                     valor_fechamento_informado = :informado,
                     diferenca = :diferenca,
                     observacao_fechamento = :obs,
                     fechado_em = NOW()
                 WHERE id = :id"
            );
            $stmt->bindValue(':uid', $usuarioId, $usuarioId ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':dinheiro', $resumo['vendas_dinheiro']);
            $stmt->bindValue(':pix', $resumo['vendas_pix']);
            $stmt->bindValue(':debito', $resumo['vendas_debito']);
            $stmt->bindValue(':vale', $resumo['vendas_vale']);
            $stmt->bindValue(':credito', $resumo['vendas_credito']);
            $stmt->bindValue(':suprimentos', $resumo['suprimentos']);
            $stmt->bindValue(':sangrias', $resumo['sangrias']);
            $stmt->bindValue(':esperado', $esperadoGaveta);
            $stmt->bindValue(':informado', round($valorInformadoGaveta, 2));
            $stmt->bindValue(':diferenca', $diferenca);
            $stmt->bindValue(':obs', $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null);
            $stmt->bindValue(':id', $caixaId, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'id' => $caixaId,
                'esperado_gaveta' => $esperadoGaveta,
                'informado_gaveta' => round($valorInformadoGaveta, 2),
                'diferenca' => $diferenca,
                'total_geral' => $resumo['total_vendas'],
            ];
        });
    }

    private function enriquecerResumoSessao(array $sessao): array
    {
        $caixaId = (int) $sessao['id'];
        $vendasStmt = $this->db->prepare(
            'SELECT forma_pagamento, SUM(valor) AS total, COUNT(*) AS qtd
             FROM uo_pedido_pagamentos WHERE caixa_id = ? GROUP BY forma_pagamento'
        );
        $vendasStmt->execute([$caixaId]);
        $vendasPorForma = $vendasStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $dinheiro = 0.0;
        $pix = 0.0;
        $debito = 0.0;
        $credito = 0.0;
        $vale = 0.0;
        $qtdVendas = 0;

        foreach ($vendasPorForma as $row) {
            $forma = (string) ($row['forma_pagamento'] ?? '');
            $val = (float) ($row['total'] ?? 0);
            $qtdVendas += (int) ($row['qtd'] ?? 0);
            match ($forma) {
                'dinheiro' => $dinheiro = $val,
                'pix' => $pix = $val,
                'cartao_debito' => $debito = $val,
                'cartao_credito' => $credito = $val,
                'vale_refeicao' => $vale = $val,
                default => null,
            };
        }

        $movStmt = $this->db->prepare(
            'SELECT tipo, COALESCE(SUM(valor), 0) AS total
             FROM uo_caixa_movimentacoes
             WHERE caixa_id = :caixa_id
             GROUP BY tipo'
        );
        $movStmt->bindValue(':caixa_id', $caixaId, PDO::PARAM_INT);
        $movStmt->execute();
        $movs = $movStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $suprimentos = 0.0;
        $sangrias = 0.0;
        foreach ($movs as $m) {
            if (($m['tipo'] ?? '') === 'suprimento') {
                $suprimentos = (float) $m['total'];
            } elseif (($m['tipo'] ?? '') === 'sangria') {
                $sangrias = (float) $m['total'];
            }
        }

        $abertura = (float) ($sessao['valor_abertura'] ?? 0);
        $esperadoGaveta = round($abertura + $dinheiro + $suprimentos - $sangrias, 2);
        $totalVendas = round($dinheiro + $pix + $debito + $credito + $vale, 2);

        $sessao['resumo'] = [
            'abertura' => $abertura,
            'vendas_dinheiro' => $dinheiro,
            'vendas_pix' => $pix,
            'vendas_debito' => $debito,
            'vendas_credito' => $credito,
            'vendas_vale' => $vale,
            'total_vendas' => $totalVendas,
            'qtd_lancamentos' => $qtdVendas,
            'qtd_vendas' => $qtdVendas,
            'suprimentos' => $suprimentos,
            'sangrias' => $sangrias,
            'esperado_gaveta' => $esperadoGaveta,
        ];

        return $sessao;
    }
}
