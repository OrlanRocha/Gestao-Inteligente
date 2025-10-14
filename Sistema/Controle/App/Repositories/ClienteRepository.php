<?php

namespace Sistema\Controle\App\Repositories;

use PDO;
use Sistema\Controle\App\Core\BaseModel;

class ClienteRepository extends BaseModel
{
    public function __construct(?PDO $connection = null)
    {
        parent::__construct($connection);
        $this->ensureStructure();
    }

    /**
     * @param array<string,mixed> $dados
     */
    public function criar(array $dados): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO clientes (
                CLI_Nome,
                CLI_Email,
                CLI_Telefone,
                CLI_Status,
                CLI_Documento
            ) VALUES (
                :nome,
                :email,
                :telefone,
                :status,
                :documento
            )'
        );

        $stmt->execute([
            ':nome' => $dados['CLI_Nome'],
            ':email' => $dados['CLI_Email'],
            ':telefone' => $dados['CLI_Telefone'],
            ':status' => $dados['CLI_Status'],
            ':documento' => $dados['CLI_Documento'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string,mixed> $dados
     */
    public function atualizar(int $clienteId, array $dados): void
    {
        $stmt = $this->db->prepare(
            'UPDATE clientes SET
                CLI_Nome = :nome,
                CLI_Email = :email,
                CLI_Telefone = :telefone,
                CLI_Status = :status,
                CLI_Documento = :documento,
                CLI_AtualizadoEm = CURRENT_TIMESTAMP
             WHERE CLI_ID = :cliente'
        );

        $stmt->execute([
            ':nome' => $dados['CLI_Nome'],
            ':email' => $dados['CLI_Email'],
            ':telefone' => $dados['CLI_Telefone'],
            ':status' => $dados['CLI_Status'],
            ':documento' => $dados['CLI_Documento'],
            ':cliente' => $clienteId,
        ]);
    }

    /**
     * @param array<string,mixed> $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        $sql = [
            'SELECT * FROM clientes',
        ];

        $where = [];
        $params = [];

        if ($filtros['status'] !== null) {
            $where[] = 'CLI_Status = :status';
            $params[':status'] = $filtros['status'];
        }

        if ($filtros['busca'] !== null) {
            $where[] = '(CLI_Nome LIKE :busca OR CLI_Email LIKE :busca OR CLI_Documento LIKE :busca)';
            $params[':busca'] = '%' . $filtros['busca'] . '%';
        }

        if ($where) {
            $sql[] = ' WHERE ' . implode(' AND ', $where);
        }

        $sql[] = ' ORDER BY CLI_Nome ASC';

        $stmt = $this->db->prepare(implode(PHP_EOL, $sql));
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function buscarPorId(int $clienteId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM clientes WHERE CLI_ID = :cliente LIMIT 1');
        $stmt->execute([':cliente' => $clienteId]);
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);

        return $registro ?: null;
    }

    private function ensureStructure(): void
    {
        $sql = 'CREATE TABLE IF NOT EXISTS clientes (
            CLI_ID INT AUTO_INCREMENT PRIMARY KEY,
            CLI_Nome VARCHAR(150) NOT NULL,
            CLI_Email VARCHAR(150) NULL,
            CLI_Telefone VARCHAR(30) NULL,
            CLI_Status VARCHAR(20) NOT NULL DEFAULT "ativo",
            CLI_Documento VARCHAR(50) NULL,
            CLI_CriadoEm DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CLI_AtualizadoEm DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

        $this->db->exec($sql);
    }
}
