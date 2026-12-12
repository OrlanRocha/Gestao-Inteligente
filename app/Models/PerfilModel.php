<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class PerfilModel extends Model
{
    /** @var array<string, array{label: string, grupo: string}> */
    public const array CATALOGO_PERMISSOES = [
        'dashboard'     => ['label' => 'Dashboard Operacional', 'grupo' => 'Operação'],
        'pos'           => ['label' => 'POS (Ponto de Venda / Comandas)', 'grupo' => 'Operação'],
        'caixa'         => ['label' => 'Abertura e Fechamento de Caixa', 'grupo' => 'Operação'],
        'delivery'      => ['label' => 'Delivery Kanban', 'grupo' => 'Operação'],
        'kds'           => ['label' => 'KDS (Monitor de Cozinha)', 'grupo' => 'Operação'],
        'estoque'       => ['label' => 'Controle de Estoque', 'grupo' => 'Operação'],
        'fornecedores'  => ['label' => 'Gestão de Fornecedores', 'grupo' => 'Operação'],
        'ponto'         => ['label' => 'Marcação de Ponto', 'grupo' => 'Operação'],
        'clientes'      => ['label' => 'Gestão de Clientes', 'grupo' => 'Operação'],
        'relatorios'    => ['label' => 'Relatórios e Exportação CSV', 'grupo' => 'Gestão do Comércio'],
        'mensagens'     => ['label' => 'Caixa de Mensagens', 'grupo' => 'Gestão do Comércio'],
        'meu_plano'     => ['label' => 'Meu Plano / Pagamentos / Empresa', 'grupo' => 'Gestão do Comércio'],
        'usuarios'      => ['label' => 'Equipe e Licenças', 'grupo' => 'Gestão do Comércio'],
        'logs'          => ['label' => 'Auditoria / Logs', 'grupo' => 'Gestão do Comércio'],
        'assinaturas'   => ['label' => 'Assinaturas da Plataforma', 'grupo' => 'Super Admin'],
        'configuracoes' => ['label' => 'Configurações da Página Inicial', 'grupo' => 'Super Admin'],
        'perfis'        => ['label' => 'Perfis e Permissões (Hierarquia)', 'grupo' => 'Super Admin'],
    ];

    /** @var array<string, array>|null */
    private static ?array $cache = null;

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    public static function getByCodigoCached(string $codigo): ?array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                $rows = Database::connection()
                    ->query('SELECT codigo, nome, descricao, nivel, atribuivel_lojista, permissoes FROM perfis_permissoes ORDER BY nivel DESC')
                    ->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($rows as $row) {
                    $perms = json_decode((string) ($row['permissoes'] ?? '[]'), true);
                    $row['permissoes_lista'] = is_array($perms) ? $perms : [];
                    self::$cache[(string) $row['codigo']] = $row;
                }
            } catch (PDOException) {
                return null;
            }
        }

        return self::$cache[$codigo] ?? null;
    }

    public function all(): array
    {
        $rows = $this->db->query(
            'SELECT codigo, nome, descricao, nivel, atribuivel_lojista, permissoes, updated_at
             FROM perfis_permissoes
             ORDER BY nivel DESC'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $perms = json_decode((string) ($row['permissoes'] ?? '[]'), true);
            $row['permissoes_lista'] = is_array($perms) ? $perms : [];
        }
        unset($row);

        return $rows;
    }

    public function atribuiveisParaLojista(): array
    {
        $rows = $this->db->query(
            'SELECT codigo, nome, descricao, nivel, permissoes
             FROM perfis_permissoes
             WHERE atribuivel_lojista = 1 AND nivel < 80
             ORDER BY nivel DESC'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $perms = json_decode((string) ($row['permissoes'] ?? '[]'), true);
            $row['permissoes_lista'] = is_array($perms) ? $perms : [];
        }
        unset($row);

        return $rows;
    }

    public function codigosValidos(): array
    {
        return $this->db->query('SELECT codigo FROM perfis_permissoes')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function atualizarPermissoes(string $codigo, array $permissoes, bool $atribuivelLojista): void
    {
        if ($codigo === 'admin') {
            throw new DomainException('O perfil Super Admin sempre possui controle total e não pode ter permissões restringidas.');
        }

        $validas = array_values(array_intersect(array_keys(self::CATALOGO_PERMISSOES), $permissoes));
        // Garante que telas exclusivas de Super Admin nunca sejam atribuídas fora do admin
        $exclusivasSuperAdmin = ['assinaturas', 'configuracoes', 'perfis'];
        $validas = array_values(array_diff($validas, $exclusivasSuperAdmin));

        $stmt = $this->db->prepare(
            'UPDATE perfis_permissoes
             SET permissoes = :permissoes,
                 atribuivel_lojista = :atribuivel_lojista,
                 updated_at = NOW()
             WHERE codigo = :codigo'
        );
        $stmt->bindValue(':permissoes', json_encode($validas, JSON_UNESCAPED_UNICODE));
        $stmt->bindValue(':atribuivel_lojista', ($codigo === 'dono' ? 0 : ($atribuivelLojista ? 1 : 0)), PDO::PARAM_INT);
        $stmt->bindValue(':codigo', $codigo);
        $stmt->execute();

        self::clearCache();
    }
}
