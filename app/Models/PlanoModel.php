<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class PlanoModel extends Model
{
    public function all(): array
    {
        try {
            $sql = 'SELECT id, nome, descricao, valor_mensal, recursos, ativo
                    FROM planos
                    WHERE ativo = 1
                    ORDER BY valor_mensal ASC';
            $planos = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            if ($planos) {
                return array_map([$this, 'normalizarPlano'], $planos);
            }
        } catch (PDOException) {
            // fallback estático se a tabela não estiver populada
        }

        return [
            [
                'id' => 1,
                'nome' => 'Essencial',
                'descricao' => 'Ideal para operações iniciais com controle de estoque e ponto.',
                'valor_mensal' => 79.90,
                'recursos' => ['Controle de estoque', 'Marcação de ponto', 'Até 3 usuários'],
            ],
            [
                'id' => 2,
                'nome' => 'Profissional',
                'descricao' => 'Inclui dashboards, PDV, delivery e suporte prioritário.',
                'valor_mensal' => 149.90,
                'recursos' => ['Tudo do Essencial', 'PDV e Delivery integrados', 'Dashboard operacional'],
            ],
            [
                'id' => 3,
                'nome' => 'Enterprise',
                'descricao' => 'Versão completa para múltiplas filiais com integrações personalizadas.',
                'valor_mensal' => 249.90,
                'recursos' => ['Treinamento dedicado', 'Integrações avançadas', 'Múltiplas filiais'],
            ],
        ];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, nome, descricao, valor_mensal, recursos FROM planos WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->normalizarPlano($row) : null;
    }

    private function normalizarPlano(array $plano): array
    {
        $recursos = $plano['recursos'] ?? '';
        if (is_string($recursos)) {
            $recursos = array_values(array_filter(array_map('trim', explode(',', $recursos))));
        }

        return [
            'id' => isset($plano['id']) ? (int) $plano['id'] : null,
            'nome' => (string) ($plano['nome'] ?? 'Plano'),
            'descricao' => (string) ($plano['descricao'] ?? ''),
            'valor_mensal' => (float) ($plano['valor_mensal'] ?? 0),
            'recursos' => is_array($recursos) ? $recursos : [],
        ];
    }
}
