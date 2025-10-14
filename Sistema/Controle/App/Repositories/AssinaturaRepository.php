<?php

namespace Sistema\Controle\App\Repositories;

use PDO;
use Sistema\Controle\App\Core\BaseModel;

class AssinaturaRepository extends BaseModel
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
            'INSERT INTO assinaturas (
                CLI_ID,
                ASSI_Plano,
                ASSI_Status,
                ASSI_DataInicio,
                ASSI_DataFim,
                ASSI_Valor,
                ASSI_Observacoes
            ) VALUES (
                :cliente,
                :plano,
                :status,
                :dataInicio,
                :dataFim,
                :valor,
                :observacoes
            )'
        );

        $stmt->execute([
            ':cliente' => $dados['CLI_ID'],
            ':plano' => $dados['ASSI_Plano'],
            ':status' => $dados['ASSI_Status'],
            ':dataInicio' => $dados['ASSI_DataInicio'],
            ':dataFim' => $dados['ASSI_DataFim'],
            ':valor' => $dados['ASSI_Valor'],
            ':observacoes' => $dados['ASSI_Observacoes'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string,mixed> $dados
     */
    public function atualizar(int $assinaturaId, array $dados): void
    {
        $stmt = $this->db->prepare(
            'UPDATE assinaturas SET
                CLI_ID = :cliente,
                ASSI_Plano = :plano,
                ASSI_Status = :status,
                ASSI_DataInicio = :dataInicio,
                ASSI_DataFim = :dataFim,
                ASSI_Valor = :valor,
                ASSI_Observacoes = :observacoes,
                ASSI_AtualizadoEm = CURRENT_TIMESTAMP
             WHERE ASSI_ID = :assinatura'
        );

        $stmt->execute([
            ':cliente' => $dados['CLI_ID'],
            ':plano' => $dados['ASSI_Plano'],
            ':status' => $dados['ASSI_Status'],
            ':dataInicio' => $dados['ASSI_DataInicio'],
            ':dataFim' => $dados['ASSI_DataFim'],
            ':valor' => $dados['ASSI_Valor'],
            ':observacoes' => $dados['ASSI_Observacoes'],
            ':assinatura' => $assinaturaId,
        ]);
    }

    /**
     * @param array<string,mixed> $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        $sql = [
            'SELECT a.*, c.CLI_Nome, c.CLI_Email',
            '  FROM assinaturas a',
            '  INNER JOIN clientes c ON c.CLI_ID = a.CLI_ID',
        ];

        $where = [];
        $params = [];

        if ($filtros['cliente'] !== null) {
            $where[] = 'a.CLI_ID = :cliente';
            $params[':cliente'] = $filtros['cliente'];
        }

        if ($filtros['status'] !== null) {
            $where[] = 'a.ASSI_Status = :status';
            $params[':status'] = $filtros['status'];
        }

        if ($filtros['plano'] !== null) {
            $where[] = 'a.ASSI_Plano LIKE :plano';
            $params[':plano'] = '%' . $filtros['plano'] . '%';
        }

        if ($where) {
            $sql[] = ' WHERE ' . implode(' AND ', $where);
        }

        $sql[] = ' ORDER BY a.ASSI_DataInicio DESC';

        $stmt = $this->db->prepare(implode(PHP_EOL, $sql));
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function buscarPorId(int $assinaturaId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, c.CLI_Nome, c.CLI_Email
               FROM assinaturas a
               INNER JOIN clientes c ON c.CLI_ID = a.CLI_ID
              WHERE ASSI_ID = :assinatura
              LIMIT 1'
        );
        $stmt->execute([':assinatura' => $assinaturaId]);
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);

        return $registro ?: null;
    }

    private function ensureStructure(): void
    {
        $sql = 'CREATE TABLE IF NOT EXISTS assinaturas (
            ASSI_ID INT AUTO_INCREMENT PRIMARY KEY,
            CLI_ID INT NOT NULL,
            ASSI_Plano VARCHAR(100) NOT NULL,
            ASSI_Status VARCHAR(20) NOT NULL DEFAULT "ativa",
            ASSI_DataInicio DATE NOT NULL,
            ASSI_DataFim DATE NULL,
            ASSI_Valor DECIMAL(10,2) NULL,
            ASSI_Observacoes VARCHAR(255) NULL,
            ASSI_CriadoEm DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ASSI_AtualizadoEm DATETIME NULL,
            CONSTRAINT FK_ASSINATURA_CLIENTE FOREIGN KEY (CLI_ID) REFERENCES clientes (CLI_ID)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

        $this->db->exec($sql);
    }
}
