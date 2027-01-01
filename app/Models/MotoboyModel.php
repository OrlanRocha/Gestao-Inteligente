<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class MotoboyModel extends Model
{
    public const array VEICULOS = [
        'moto' => 'Motocicleta',
        'bicicleta' => 'Bicicleta',
        'carro' => 'Carro',
        'a_pe' => 'A pé',
    ];

    public const array DISPONIBILIDADE = [
        'disponivel' => 'Disponível',
        'em_rota' => 'Em rota',
        'offline' => 'Offline',
    ];

    public function all(?string $search = null): array
    {
        try {
            $base = "SELECT m.*, u.email AS usuario_email, u.ativo AS usuario_ativo,
                            (SELECT COUNT(*) FROM uo_pedidoloja p WHERE p.motoboy_id = m.usuario_id AND DATE(p.created_at) = CURDATE() AND p.status <> 'cancelado') AS entregas_hoje,
                            (SELECT COUNT(*) FROM uo_pedidoloja p WHERE p.motoboy_id = m.usuario_id AND p.status IN ('aberto','em_andamento','em_retirada','saiu_entrega')) AS entregas_abertas
                     FROM uo_motoboys m
                     LEFT JOIN uo_usuarios u ON u.id = m.usuario_id
                     WHERE m.lojista_id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)";

            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $stmt = $this->db->prepare(
                    $base . ' AND (m.nome LIKE :t1 OR m.cpf LIKE :t2 OR m.placa LIKE :t3 OR m.telefone LIKE :t4) ORDER BY m.ativo DESC, m.nome ASC'
                );
                for ($i = 1; $i <= 4; $i++) {
                    $stmt->bindValue(':t' . $i, $term);
                }
                $stmt->execute();
                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            return $this->db->query($base . ' ORDER BY m.ativo DESC, m.nome ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM uo_motoboys WHERE lojista_id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1) AND id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByUsuarioId(int $usuarioId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM uo_motoboys WHERE lojista_id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1) AND usuario_id = :uid LIMIT 1');
        $stmt->bindValue(':uid', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $nome = trim((string) ($data['nome'] ?? ''));
        if ($nome === '') {
            throw new DomainException('Informe o nome do motoboy.');
        }

        $usuarioId = !empty($data['usuario_id']) ? (int) $data['usuario_id'] : null;

        $usuarios = new UserModel($this->db);
        $lojaId = $usuarios->lojaAtual()['id'] ?? null;
        if (!$lojaId) {
            throw new DomainException('Defina a loja da instalação antes de cadastrar entregadores.');
        }
        if ($usuarioId) {
            $conta = $usuarios->contaDaInstalacao($usuarioId);
            if (!$conta || $this->findByUsuarioId($usuarioId) || !in_array($usuarioId,array_map('intval',array_column($usuarios->ativos(),'id')),true)) {
                throw new DomainException('Escolha um funcionário ativo sem vínculo de motoboy nesta filial.');
            }
        }

        // Se pediu para criar conta de login para o motoboy (perfil entregador)
        if ($usuarioId === null && !empty($data['email']) && !empty($data['senha_inicial'])) {
            $usuarioId = $usuarios->create([
                'nome' => $nome,
                'email' => (string) $data['email'],
                'cpf' => preg_replace('/\D+/', '', (string) ($data['cpf'] ?? '')),
                'perfil' => 'entregador',
                'senha' => (string) $data['senha_inicial'],
            ]);
        }

        $veiculo = array_key_exists((string) ($data['veiculo'] ?? 'moto'), self::VEICULOS)
            ? (string) ($data['veiculo'] ?? 'moto')
            : 'moto';
        $disp = array_key_exists((string) ($data['status_disponibilidade'] ?? 'disponivel'), self::DISPONIBILIDADE)
            ? (string) ($data['status_disponibilidade'] ?? 'disponivel')
            : 'disponivel';

        $stmt = $this->db->prepare(
            'INSERT INTO uo_motoboys
                (lojista_id, usuario_id, nome, cpf, telefone, whatsapp, veiculo, placa, cnh, status_disponibilidade, taxa_padrao, ativo, created_at, updated_at)
             VALUES
                (:loja, :uid, :nome, :cpf, :tel, :wa, :veiculo, :placa, :cnh, :disp, :taxa, 1, NOW(), NOW())'
        );
        $stmt->bindValue(':loja', $lojaId, PDO::PARAM_INT);
        $stmt->bindValue(':uid', $usuarioId, $usuarioId ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':nome', $nome);
        $stmt->bindValue(':cpf', (preg_replace('/\D+/', '', (string) ($data['cpf'] ?? '')) ?: null));
        $stmt->bindValue(':tel', (preg_replace('/\D+/', '', (string) ($data['telefone'] ?? '')) ?: null));
        $stmt->bindValue(':wa', (preg_replace('/\D+/', '', (string) ($data['whatsapp'] ?? ($data['telefone'] ?? ''))) ?: null));
        $stmt->bindValue(':veiculo', $veiculo);
        $stmt->bindValue(':placa', strtoupper(trim((string) ($data['placa'] ?? ''))) ?: null);
        $stmt->bindValue(':cnh', trim((string) ($data['cnh'] ?? '')) ?: null);
        $stmt->bindValue(':disp', $disp);
        $stmt->bindValue(':taxa', max(0.0, (float) str_replace(',', '.', (string) ($data['taxa_padrao'] ?? 6.0))));
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new DomainException('Motoboy não encontrado.');
        }

        $veiculo = array_key_exists((string) ($data['veiculo'] ?? $existing['veiculo']), self::VEICULOS)
            ? (string) ($data['veiculo'] ?? $existing['veiculo'])
            : (string) $existing['veiculo'];
        $disp = array_key_exists((string) ($data['status_disponibilidade'] ?? $existing['status_disponibilidade']), self::DISPONIBILIDADE)
            ? (string) ($data['status_disponibilidade'] ?? $existing['status_disponibilidade'])
            : (string) $existing['status_disponibilidade'];

        $stmt = $this->db->prepare(
            'UPDATE uo_motoboys
             SET nome = :nome,
                 cpf = :cpf,
                 telefone = :tel,
                 whatsapp = :wa,
                 veiculo = :veiculo,
                 placa = :placa,
                 cnh = :cnh,
                 status_disponibilidade = :disp,
                 taxa_padrao = :taxa,
                 ativo = :ativo,
                 updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->bindValue(':nome', trim((string) ($data['nome'] ?? $existing['nome'])));
        $stmt->bindValue(':cpf', (preg_replace('/\D+/', '', (string) ($data['cpf'] ?? '')) ?: null));
        $stmt->bindValue(':tel', (preg_replace('/\D+/', '', (string) ($data['telefone'] ?? '')) ?: null));
        $stmt->bindValue(':wa', (preg_replace('/\D+/', '', (string) ($data['whatsapp'] ?? ($data['telefone'] ?? ''))) ?: null));
        $stmt->bindValue(':veiculo', $veiculo);
        $stmt->bindValue(':placa', strtoupper(trim((string) ($data['placa'] ?? ''))) ?: null);
        $stmt->bindValue(':cnh', trim((string) ($data['cnh'] ?? '')) ?: null);
        $stmt->bindValue(':disp', $disp);
        $stmt->bindValue(':taxa', max(0.0, (float) str_replace(',', '.', (string) ($data['taxa_padrao'] ?? $existing['taxa_padrao']))));
        $stmt->bindValue(':ativo', isset($data['ativo']) ? (int) (bool) $data['ativo'] : (int) $existing['ativo'], PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function atualizarDisponibilidadePorUsuario(int $usuarioId, string $status): void
    {
        if (!array_key_exists($status, self::DISPONIBILIDADE)) {
            return;
        }
        $stmt = $this->db->prepare('UPDATE uo_motoboys SET status_disponibilidade = :st, updated_at = NOW() WHERE usuario_id = :uid AND lojista_id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)');
        $stmt->bindValue(':st', $status);
        $stmt->bindValue(':uid', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function registrarLocalizacaoPedido(int $pedidoId, string $etapa, ?float $lat, ?float $lng, ?int $usuarioId = null): void
    {
        $temCoords = $lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180;

        try {
            if ($etapa === 'inicio') {
                $stmt = $this->db->prepare(
                    'UPDATE uo_pedidoloja
                     SET inicio_rota_lat = :lat,
                         inicio_rota_lng = :lng,
                         inicio_rota_em = NOW()
                     WHERE id = :id AND motoboy_id = :responsavel'
                );
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE uo_pedidoloja
                     SET entrega_lat = :lat,
                         entrega_lng = :lng,
                         entrega_em = NOW()
                     WHERE id = :id AND motoboy_id = :responsavel'
                );
            }
            $stmt->bindValue(':lat', $temCoords ? round($lat, 7) : null, $temCoords ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':lng', $temCoords ? round($lng, 7) : null, $temCoords ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':responsavel', $usuarioId, PDO::PARAM_INT);
            $stmt->bindValue(':id', $pedidoId, PDO::PARAM_INT);
            $stmt->execute();

            if ($temCoords && $usuarioId !== null && $usuarioId > 0) {
                $mStmt = $this->db->prepare(
                    'UPDATE uo_motoboys
                     SET ultima_lat = :lat,
                         ultima_lng = :lng,
                         ultima_loc_em = NOW()
                     WHERE usuario_id = :uid AND lojista_id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)'
                );
                $mStmt->bindValue(':lat', round($lat, 7));
                $mStmt->bindValue(':lng', round($lng, 7));
                $mStmt->bindValue(':uid', $usuarioId, PDO::PARAM_INT);
                $mStmt->execute();
            }
        } catch (PDOException) {
            // Não interrompe fluxo de entrega
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM uo_motoboys WHERE id = :id AND lojista_id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * Pedidos de delivery do dia para o Portal do Motoboy:
     * - atribuídos a ele (ou todos os deliveries ativos se for gerente/dono/admin inspecionando)
     * - disponíveis na fila sem motoboy para ele aceitar
     * - concluídos hoje por ele
     */
    public function posicao(int $pedido,int $usuario,?float $lat,?float $lng): void
    {
        if ($lat===null || $lng===null) {
            $this->db->prepare('DELETE FROM entrega_posicao WHERE unidade_id=gein_unidade() AND pedido=? AND usuario=?')
                ->execute([$pedido,$usuario]);
            return;
        }
        if (abs($lat)>90 || abs($lng)>180) throw new DomainException('Localização inválida.');
        $q=$this->db->prepare("INSERT INTO entrega_posicao(pedido,unidade_id,usuario,lat,lng,atualizado)
            SELECT id,gein_unidade(),motoboy_id,?,?,NOW() FROM uo_pedidoloja
            WHERE id=? AND tipo='delivery' AND status='saiu_entrega' AND motoboy_id=?
            ON DUPLICATE KEY UPDATE usuario=VALUES(usuario),lat=VALUES(lat),lng=VALUES(lng),atualizado=NOW()");
        $q->execute([$lat,$lng,$pedido,$usuario]);
        if (!$q->rowCount()) throw new DomainException('Entrega indisponível para rastrear.');
    }

    public function entregasDoDiaParaUsuario(int $usuarioId, bool $verTodos = false): array
    {
        try {
            $sql = "SELECT p.id, p.numero_pedido, p.cliente_nome, p.endereco_entrega, p.forma_pagamento,
                           p.subtotal, p.taxa_entrega, p.desconto, p.total, p.observacao,
                           p.status, p.motoboy_id, p.status_motoboy, p.created_at, p.updated_at,
                           p.inicio_rota_lat, p.inicio_rota_lng, p.inicio_rota_em,
                           gps.lat AS atual_lat,gps.lng AS atual_lng,gps.atualizado AS posicao_em,
                           p.entrega_lat, p.entrega_lng, p.entrega_em,
                           c.telefone AS cliente_telefone, c.email AS cliente_email,
                           u.nome AS motoboy_nome
                    FROM uo_pedidoloja p
                    LEFT JOIN entrega_posicao gps ON gps.pedido=p.id AND gps.unidade_id=gein_unidade()
                        AND gps.usuario=p.motoboy_id AND p.status='saiu_entrega' AND gps.atualizado>=NOW()-INTERVAL 2 MINUTE
                    LEFT JOIN uo_clientes c ON c.id = p.cliente_id
                    LEFT JOIN uo_usuarios u ON u.id = p.motoboy_id
                    WHERE p.aguarda_gateway=0 AND p.tipo = 'delivery'
                      AND (DATE(p.created_at) = CURDATE() OR p.status IN ('aberto', 'em_andamento', 'em_retirada', 'saiu_entrega'))
                    " . ($verTodos ? '' : 'AND (p.motoboy_id IS NULL OR p.motoboy_id = ?)') . "
                    ORDER BY FIELD(p.status, 'saiu_entrega', 'em_retirada', 'em_andamento', 'aberto', 'concluido', 'cancelado'), p.created_at ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($verTodos ? [] : [$usuarioId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $rows = $this->anexarItens($rows);

            $minhasAtivas = [];
            $disponiveis = [];
            $concluidasHoje = [];

            foreach ($rows as $r) {
                $st = (string) ($r['status'] ?? 'aberto');
                $mbId = !empty($r['motoboy_id']) ? (int) $r['motoboy_id'] : null;

                if ($st === 'concluido') {
                    if ($verTodos || $mbId === $usuarioId) {
                        $concluidasHoje[] = $r;
                    }
                    continue;
                }
                if ($st === 'cancelado') {
                    continue;
                }

                if ($mbId === $usuarioId || ($verTodos && $mbId !== null)) {
                    $minhasAtivas[] = $r;
                } elseif ($mbId === null) {
                    $disponiveis[] = $r;
                }
            }

            return [
                'ativas' => $minhasAtivas,
                'disponiveis' => $disponiveis,
                'concluidas' => $concluidasHoje,
            ];
        } catch (PDOException) {
            return ['ativas' => [], 'disponiveis' => [], 'concluidas' => []];
        }
    }

    private function anexarItens(array $pedidos): array
    {
        if (empty($pedidos)) {
            return [];
        }
        $ids = array_map(static fn(array $p): int => (int) $p['id'], $pedidos);
        $in = implode(',', $ids);
        $itens = $this->db->query(
            "SELECT pedido_id, descricao, quantidade, preco_unitario, acrescimo, observacao, subtotal
             FROM uo_pedido_itens
             WHERE pedido_id IN ({$in})"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $porPedido = [];
        foreach ($itens as $it) {
            $porPedido[(int) $it['pedido_id']][] = $it;
        }
        foreach ($pedidos as &$p) {
            $p['itens'] = $porPedido[(int) $p['id']] ?? [];
        }
        unset($p);
        return $pedidos;
    }
}
