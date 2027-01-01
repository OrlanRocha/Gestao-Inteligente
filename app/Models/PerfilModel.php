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
        'pessoal' => ['label'=>'Departamento pessoal','grupo'=>'Operação'],
        'dp_admissao' => ['label'=>'Admissão','grupo'=>'Operação'],
        'dp_contratos' => ['label'=>'Contratos','grupo'=>'Operação'],
        'dp_ferias' => ['label'=>'Férias','grupo'=>'Operação'],
        'dp_afastamentos' => ['label'=>'Afastamentos','grupo'=>'Operação'],
        'dp_beneficios' => ['label'=>'Benefícios','grupo'=>'Operação'],
        'dp_cursos' => ['label'=>'Cursos e certificados','grupo'=>'Operação'],
        'meus_cursos' => ['label'=>'Meus certificados','grupo'=>'Operação'],
        'dp_documentos' => ['label'=>'Documentos','grupo'=>'Operação'],
        'portal' => ['label'=>'Meu portal e ponto','grupo'=>'Operação'],
        'meu_holerite' => ['label'=>'Meu holerite','grupo'=>'Operação'],
        'folha' => ['label'=>'Folha de pagamento','grupo'=>'Operação'],
        'mapas' => ['label'=>'Mapas de entrega','grupo'=>'Operação'],
        'rastreamento' => ['label'=>'GPS de entrega','grupo'=>'Operação'],
        'mesa' => ['label'=>'Pedidos por mesa','grupo'=>'Operação'],
        'comanda' => ['label'=>'Pedidos por comanda','grupo'=>'Operação'],
        'emitir_fiscal' => ['label'=>'Transmissão à SEFAZ (dono)','grupo'=>'Operação'],
        'fiscal' => ['label'=>'NF-e e NFC-e','grupo'=>'Operação'],
        'dashboard'     => ['label' => 'Dashboard Operacional', 'grupo' => 'Operação'],
        'pos'           => ['label' => 'POS (Ponto de Venda / Comandas)', 'grupo' => 'Operação'],
        'caixa'         => ['label' => 'Abertura e Fechamento de Caixa', 'grupo' => 'Operação'],
        'delivery'      => ['label' => 'Delivery Kanban', 'grupo' => 'Operação'],
        'minhas_entregas' => ['label' => 'Portal do Motoboy (Entregas & Rotas)', 'grupo' => 'Operação'],
        'kds'           => ['label' => 'KDS (Monitor de Cozinha)', 'grupo' => 'Operação'],
        'estoque'       => ['label' => 'Controle de Estoque', 'grupo' => 'Operação'],
        'fornecedores'  => ['label' => 'Gestão de Fornecedores', 'grupo' => 'Operação'],
        'ponto'         => ['label' => 'Marcação de Ponto', 'grupo' => 'Operação'],
        'clientes'      => ['label' => 'Gestão de Clientes (Loja)', 'grupo' => 'Operação'],
        'motoboys'      => ['label' => 'Gestão de Motoboys (Loja)', 'grupo' => 'Gestão do Comércio'],
        'financeiro'    => ['label' => 'Financeiro e conciliação', 'grupo' => 'Gestão do Comércio'],
        'relatorios'    => ['label' => 'Relatórios e Exportação CSV', 'grupo' => 'Gestão do Comércio'],
        'mensagens'     => ['label' => 'Caixa de Mensagens', 'grupo' => 'Gestão do Comércio'],
        'integracoes'   => ['label' => 'Integrações (E-mail & WhatsApp)', 'grupo' => 'Gestão do Comércio'],
        'meu_plano'     => ['label' => 'Meu Plano / Pagamentos / Empresa', 'grupo' => 'Gestão do Comércio'],
        'usuarios'      => ['label' => 'Equipe e Licenças', 'grupo' => 'Gestão do Comércio'],
        'logs'          => ['label' => 'Auditoria / Logs', 'grupo' => 'Gestão do Comércio'],
        'lojistas'      => ['label' => 'Gestão de Lojistas (Comércios)', 'grupo' => 'Super Admin'],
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

    /**
     * Normaliza permissões tanto do formato legado (lista de strings)
     * quanto do formato granular (mapa com ver, editar, excluir, desabilitado).
     *
     * @return array<string, array{ver: bool, editar: bool, excluir: bool, desabilitado: bool}>
     */
    public static function normalizarMatriz(mixed $raw, bool $isSuperAdmin = false): array
    {
        $matriz = [];
        $chaves = array_keys(self::CATALOGO_PERMISSOES);

        if ($isSuperAdmin) {
            foreach ($chaves as $k) {
                $matriz[$k] = ['ver' => true, 'editar' => true, 'excluir' => true, 'desabilitado' => false];
            }
            return $matriz;
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($decoded)) {
            $decoded = [];
        }

        // Preserva o acesso anterior até que o administrador defina a permissão específica.
        foreach (['portal'=>'ponto','meu_holerite'=>'ponto','meus_cursos'=>'portal','mapas'=>'minhas_entregas','rastreamento'=>'minhas_entregas',
            'mesa'=>'pos','comanda'=>'pos'] as $novo=>$pai) {
            if (array_is_list($decoded)) {
                if (in_array($pai,$decoded,true) && !in_array($novo,$decoded,true)) $decoded[]=$novo;
            } elseif (!array_key_exists($novo,$decoded) && isset($decoded[$pai])) $decoded[$novo]=$decoded[$pai];
        }

        // Formato legado: ["dashboard", "pos", ...]
        if (array_is_list($decoded)) {
            $ativos = array_flip(array_map('strval', $decoded));
            foreach ($chaves as $k) {
                $tem = isset($ativos[$k]);
                $matriz[$k] = [
                    'ver' => $tem,
                    'editar' => $tem,
                    'excluir' => $tem,
                    'desabilitado' => !$tem,
                ];
            }
            return $matriz;
        }

        // Formato granular: {"pos": {"ver": true, "editar": true, "excluir": false, "desabilitado": false}}
        foreach ($chaves as $k) {
            $item = is_array($decoded[$k] ?? null) ? $decoded[$k] : [];
            $desabilitado = !empty($item['desabilitado']);
            if ($desabilitado) {
                $matriz[$k] = ['ver' => false, 'editar' => false, 'excluir' => false, 'desabilitado' => true];
                continue;
            }

            $editar = !empty($item['editar']);
            $excluir = !empty($item['excluir']);
            $ver = !empty($item['ver']) || $editar || $excluir;

            $matriz[$k] = [
                'ver' => $ver,
                'editar' => $editar,
                'excluir' => $excluir,
                'desabilitado' => !$ver,
            ];
        }

        return $matriz;
    }

    /** @param array<string, array{ver: bool, editar: bool, excluir: bool, desabilitado: bool}> $matriz */
    public static function extrairVisiveis(array $matriz): array
    {
        $lista = [];
        foreach ($matriz as $modulo => $flags) {
            if (!empty($flags['ver']) && empty($flags['desabilitado'])) {
                $lista[] = $modulo;
            }
        }
        return $lista;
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
                    $cod = (string) $row['codigo'];
                    $matriz = self::normalizarMatriz($row['permissoes'] ?? '[]', $cod === 'admin');
                    $row['permissoes_matriz'] = $matriz;
                    $row['permissoes_lista'] = self::extrairVisiveis($matriz);
                    self::$cache[$cod] = $row;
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
            $cod = (string) $row['codigo'];
            $matriz = self::normalizarMatriz($row['permissoes'] ?? '[]', $cod === 'admin');
            $row['permissoes_matriz'] = $matriz;
            $row['permissoes_lista'] = self::extrairVisiveis($matriz);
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
            $matriz = self::normalizarMatriz($row['permissoes'] ?? '[]', false);
            $row['permissoes_matriz'] = $matriz;
            $row['permissoes_lista'] = self::extrairVisiveis($matriz);
        }
        unset($row);

        return $rows;
    }

    public function codigosValidos(): array
    {
        return $this->db->query('SELECT codigo FROM perfis_permissoes')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function criarPerfil(string $codigo, string $nome, string $descricao, int $nivel, bool $atribuivelLojista): void
    {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $codigo) ?? ''));
        $nomeLimpo = trim($nome);

        if ($slug === '' || strlen($slug) < 2 || strlen($slug) > 40) {
            throw new DomainException('Informe um código válido para o perfil (2 a 40 letras/números sem espaços).');
        }
        if (in_array($slug, ['admin', 'dono'], true)) {
            throw new DomainException('Os códigos "admin" e "dono" são reservados pelo sistema.');
        }
        if ($nomeLimpo === '') {
            throw new DomainException('Informe o nome do perfil.');
        }

        $nivelSeguro = max(1, min(79, $nivel));
        $matrizInicial = self::normalizarMatriz(['dashboard', 'ponto'], false);

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO perfis_permissoes (codigo, nome, descricao, nivel, atribuivel_lojista, permissoes, updated_at)
                 VALUES (:codigo, :nome, :descricao, :nivel, :atribuivel, :permissoes, NOW())'
            );
            $stmt->bindValue(':codigo', $slug);
            $stmt->bindValue(':nome', $nomeLimpo);
            $stmt->bindValue(':descricao', trim($descricao) ?: null);
            $stmt->bindValue(':nivel', $nivelSeguro, PDO::PARAM_INT);
            $stmt->bindValue(':atribuivel', $atribuivelLojista ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':permissoes', json_encode($matrizInicial, JSON_UNESCAPED_UNICODE));
            $stmt->execute();
            self::clearCache();
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Já existe um perfil cadastrado com este código.', 422, $e);
            }
            throw $e;
        }
    }

    public function atualizarPermissoes(string $codigo, array $permissoesInput, bool $atribuivelLojista): void
    {
        if ($codigo === 'admin') {
            throw new DomainException('O perfil Super Admin sempre possui controle total e não pode ter permissões restringidas.');
        }

        $matriz = self::normalizarMatriz($permissoesInput, false);

        // Garante que telas exclusivas de Super Admin nunca sejam habilitadas fora do admin
        $exclusivasSuperAdmin = ['lojistas', 'assinaturas', 'configuracoes', 'perfis'];
        foreach ($exclusivasSuperAdmin as $exc) {
            $matriz[$exc] = ['ver' => false, 'editar' => false, 'excluir' => false, 'desabilitado' => true];
        }

        $stmt = $this->db->prepare(
            'UPDATE perfis_permissoes
             SET permissoes = :permissoes,
                 atribuivel_lojista = :atribuivel_lojista,
                 updated_at = NOW()
             WHERE codigo = :codigo'
        );
        $stmt->bindValue(':permissoes', json_encode($matriz, JSON_UNESCAPED_UNICODE));
        $stmt->bindValue(':atribuivel_lojista', $codigo === 'dono' ? 0 : ($atribuivelLojista ? 1 : 0), PDO::PARAM_INT);
        $stmt->bindValue(':codigo', $codigo);
        $stmt->execute();

        self::clearCache();
    }
}
