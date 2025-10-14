<?php

namespace Sistema\Controle\App\Repositories;

use PDO;
use Sistema\Controle\App\Core\BaseModel;

class PontoRepository extends BaseModel
{
    public function __construct(?PDO $connection = null)
    {
        parent::__construct($connection);
        $this->ensureStructure();
    }

    public function abrirRegistro(int $usuarioId, int $lojaId, string $entrada, ?string $observacao): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO ponto_registros (
                USER_ID,
                LOJA_ID,
                PONT_ENTRADA,
                PONT_STATUS,
                PONT_OBSERVACAO
            ) VALUES (
                :usuario,
                :loja,
                :entrada,
                :status,
                :observacao
            )'
        );

        $stmt->execute([
            ':usuario' => $usuarioId,
            ':loja' => $lojaId,
            ':entrada' => $entrada,
            ':status' => 'aberto',
            ':observacao' => $observacao,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function finalizarRegistro(int $registroId, string $saida, ?string $observacao): void
    {
        $stmt = $this->db->prepare(
            'UPDATE ponto_registros
                SET PONT_SAIDA = :saida,
                    PONT_STATUS = :status,
                    PONT_OBSERVACAO = COALESCE(:observacao, PONT_OBSERVACAO)
              WHERE PONT_ID = :registro'
        );

        $stmt->execute([
            ':saida' => $saida,
            ':status' => 'fechado',
            ':observacao' => $observacao,
            ':registro' => $registroId,
        ]);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function buscarRegistroAberto(int $usuarioId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM ponto_registros
              WHERE USER_ID = :usuario AND PONT_SAIDA IS NULL
              ORDER BY PONT_ENTRADA DESC
              LIMIT 1'
        );
        $stmt->execute([':usuario' => $usuarioId]);
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);

        return $registro ?: null;
    }

    /**
     * @param array<string,mixed> $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listarRegistros(array $filtros): array
    {
        $sql = [
            'SELECT p.*, u.USER_Nome, l.LOJA_nome',
            '  FROM ponto_registros p',
            '  INNER JOIN users u ON u.USER_ID = p.USER_ID',
            '  INNER JOIN loja l ON l.LOJA_ID = p.LOJA_ID',
        ];

        $where = [];
        $params = [];

        if ($filtros['usuario'] !== null) {
            $where[] = 'p.USER_ID = :usuario';
            $params[':usuario'] = $filtros['usuario'];
        }

        if ($filtros['loja'] !== null) {
            $where[] = 'p.LOJA_ID = :loja';
            $params[':loja'] = $filtros['loja'];
        }

        if ($filtros['status'] !== null) {
            $where[] = 'p.PONT_STATUS = :status';
            $params[':status'] = $filtros['status'];
        }

        if ($filtros['dataInicial'] !== null) {
            $where[] = 'p.PONT_ENTRADA >= :dataInicial';
            $params[':dataInicial'] = $filtros['dataInicial'] . ' 00:00:00';
        }

        if ($filtros['dataFinal'] !== null) {
            $where[] = 'p.PONT_ENTRADA <= :dataFinal';
            $params[':dataFinal'] = $filtros['dataFinal'] . ' 23:59:59';
        }

        if ($where) {
            $sql[] = ' WHERE ' . implode(' AND ', $where);
        }

        $sql[] = ' ORDER BY p.PONT_ENTRADA DESC';

        $stmt = $this->db->prepare(implode(PHP_EOL, $sql));
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function buscarRegistroPorId(int $registroId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM ponto_registros WHERE PONT_ID = :registro LIMIT 1');
        $stmt->execute([':registro' => $registroId]);
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);

        return $registro ?: null;
    }

    private function ensureStructure(): void
    {
        $sql = 'CREATE TABLE IF NOT EXISTS ponto_registros (
            PONT_ID INT AUTO_INCREMENT PRIMARY KEY,
            USER_ID INT NOT NULL,
            LOJA_ID INT NOT NULL,
            PONT_ENTRADA DATETIME NOT NULL,
            PONT_SAIDA DATETIME NULL,
            PONT_STATUS VARCHAR(15) NOT NULL DEFAULT "aberto",
            PONT_OBSERVACAO VARCHAR(255) NULL,
            PONT_CRIADO_EM DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT FK_PONTO_USER FOREIGN KEY (USER_ID) REFERENCES users (USER_ID),
            CONSTRAINT FK_PONTO_LOJA FOREIGN KEY (LOJA_ID) REFERENCES loja (LOJA_ID)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

        $this->db->exec($sql);
    }
}
