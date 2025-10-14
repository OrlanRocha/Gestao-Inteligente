<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class PlanoModel extends Model
{
    public function all(): array
    {
        try {
            $sql = 'SELECT id, nome, descricao, valor_mensal, recursos FROM planos ORDER BY valor_mensal';
            $statement = $this->db->query($sql);
            $planos = $statement->fetchAll(PDO::FETCH_ASSOC);

            if ($planos) {
                return array_map([$this, 'normalizarPlano'], $planos);
            }
        } catch (PDOException) {
            // ignora e usa fallback
        }

        return [
            [
                'nome' => 'Essencial',
                'descricao' => 'Ideal para operações iniciais com controle de estoque e ponto.',
                'valor_mensal' => 79.9,
                'recursos' => ['Controle de estoque', 'Marcação de ponto', '2 usuários'],
            ],
            [
                'nome' => 'Profissional',
                'descricao' => 'Inclui dashboards, PDV e suporte prioritário para equipes maiores.',
                'valor_mensal' => 149.9,
                'recursos' => ['Tudo do Essencial', 'Dashboard em tempo real', 'PDV integrado', 'Suporte prioritário'],
            ],
            [
                'nome' => 'Enterprise',
                'descricao' => 'Versão completa para múltiplas filiais com integrações personalizadas.',
                'valor_mensal' => 249.9,
                'recursos' => ['Treinamento dedicado', 'Integrações avançadas', 'Gestão de múltiplas filiais'],
            ],
        ];
    }

    private function normalizarPlano(array $plano): array
    {
        $recursos = $plano['recursos'] ?? '';
        if (is_string($recursos)) {
            $recursos = array_filter(array_map('trim', explode(',', $recursos)));
        }

        return [
            'id' => $plano['id'] ?? null,
            'nome' => $plano['nome'] ?? 'Plano',
            'descricao' => $plano['descricao'] ?? '',
            'valor_mensal' => (float) ($plano['valor_mensal'] ?? 0),
            'recursos' => $recursos ?: [],
        ];
    }
}
