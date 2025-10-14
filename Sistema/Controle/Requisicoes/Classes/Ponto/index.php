<?php

use Sistema\Controle\Conexao;

class Ponto
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Conexao::conectar();
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->garantirEstrutura();
    }

    public function fs_RegistrarPonto(object $payload): void
    {
        try {
            $dados = $this->normalizarDadosPonto($payload);
            $this->validarDadosBase($dados);

            $registroAberto = $this->buscarRegistroAberto($dados['usuario']);
            if ($registroAberto) {
                $this->responder('erro', 'Já existe um ponto em aberto para o colaborador.', [
                    'registroId' => $registroAberto['PONT_ID'],
                    'entrada' => $registroAberto['PONT_ENTRADA'],
                ]);
            }

            $entrada = $dados['dataHora'] ?? date('Y-m-d H:i:s');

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
                ':usuario' => $dados['usuario'],
                ':loja' => $dados['loja'],
                ':entrada' => $entrada,
                ':status' => 'aberto',
                ':observacao' => $dados['observacao'],
            ]);

            $this->responder('success', 'Ponto iniciado com sucesso.', [
                'registroId' => (int) $this->db->lastInsertId(),
                'entrada' => $entrada,
            ]);
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível registrar o ponto.');
        }
    }

    public function fs_FinalizarPonto(object $payload): void
    {
        try {
            $dados = $this->normalizarDadosPonto($payload);
            $this->validarDadosBase($dados);

            $registroAberto = $this->buscarRegistroAberto($dados['usuario']);
            if (!$registroAberto) {
                $this->responder('erro', 'Nenhum ponto em aberto encontrado para finalizar.');
            }

            $saida = $dados['dataHora'] ?? date('Y-m-d H:i:s');
            if (strtotime($saida) < strtotime($registroAberto['PONT_ENTRADA'])) {
                $this->responder('erro', 'A hora de saída não pode ser anterior à hora de entrada.');
            }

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
                ':observacao' => $dados['observacao'],
                ':registro' => $registroAberto['PONT_ID'],
            ]);

            $tempo = $this->calcularDuracao($registroAberto['PONT_ENTRADA'], $saida);

            $this->responder('success', 'Ponto finalizado com sucesso.', [
                'registroId' => $registroAberto['PONT_ID'],
                'entrada' => $registroAberto['PONT_ENTRADA'],
                'saida' => $saida,
                'tempoTrabalhado' => $tempo,
            ]);
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível finalizar o ponto.');
        }
    }

    public function fs_ListarPontos(object $payload): void
    {
        try {
            $filtros = $this->normalizarFiltros($payload);

            $sql = [
                'SELECT p.*, u.USER_Nome, l.LOJA_nome',
                '  FROM ponto_registros p',
                '  INNER JOIN users u ON u.USER_ID = p.USER_ID',
                '  INNER JOIN loja l ON l.LOJA_ID = p.LOJA_ID'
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
            $pontos = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($pontos as &$ponto) {
                $ponto['tempoTrabalhado'] = $this->calcularDuracao(
                    $ponto['PONT_ENTRADA'],
                    $ponto['PONT_SAIDA']
                );
            }

            $this->responder('success', 'Pontos recuperados com sucesso.', [
                'dados' => $pontos,
            ]);
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível recuperar os pontos.');
        }
    }

    public function fs_StatusAtual(object $payload): void
    {
        try {
            $usuarioId = isset($payload->usuarioId) ? (int) $payload->usuarioId : null;
            if (!$usuarioId) {
                $this->responder('erro', 'Informe o identificador do colaborador.');
            }

            $registro = $this->buscarRegistroAberto($usuarioId);
            if ($registro) {
                $this->responder('success', 'Colaborador com ponto em aberto.', [
                    'registroId' => $registro['PONT_ID'],
                    'entrada' => $registro['PONT_ENTRADA'],
                    'lojaId' => $registro['LOJA_ID'],
                ]);
            }

            $this->responder('success', 'Nenhum ponto em aberto para o colaborador.');
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível verificar o status do ponto.');
        }
    }

    private function garantirEstrutura(): void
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

    private function normalizarDadosPonto(object $payload): array
    {
        return [
            'usuario' => isset($payload->usuarioId) ? (int) $payload->usuarioId : null,
            'loja' => isset($payload->lojaId) ? (int) $payload->lojaId : null,
            'observacao' => isset($payload->observacao) ? $this->normalizarObservacao($payload->observacao) : null,
            'dataHora' => isset($payload->dataHora) ? trim((string) $payload->dataHora) : null,
        ];
    }

    private function normalizarFiltros(object $payload): array
    {
        return [
            'usuario' => isset($payload->usuarioId) ? (int) $payload->usuarioId : null,
            'loja' => isset($payload->lojaId) ? (int) $payload->lojaId : null,
            'status' => isset($payload->status) ? strtolower(trim((string) $payload->status)) : null,
            'dataInicial' => isset($payload->dataInicial) ? trim((string) $payload->dataInicial) : null,
            'dataFinal' => isset($payload->dataFinal) ? trim((string) $payload->dataFinal) : null,
        ];
    }

    private function validarDadosBase(array $dados): void
    {
        if (!$dados['usuario'] || $dados['usuario'] <= 0) {
            $this->responder('erro', 'Colaborador inválido.');
        }

        if (!$dados['loja'] || $dados['loja'] <= 0) {
            $this->responder('erro', 'Loja inválida.');
        }
    }

    private function buscarRegistroAberto(int $usuarioId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM ponto_registros
              WHERE USER_ID = :usuario AND PONT_SAIDA IS NULL
              ORDER BY PONT_ENTRADA DESC
              LIMIT 1'
        );
        $stmt->execute([':usuario' => $usuarioId]);
        $registro = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $registro ?: null;
    }

    private function calcularDuracao(?string $entrada, ?string $saida): ?string
    {
        if (!$entrada || !$saida) {
            return null;
        }

        $inicio = new \DateTime($entrada);
        $fim = new \DateTime($saida);

        $intervalo = $inicio->diff($fim);
        return $intervalo->format('%H:%I:%S');
    }

    private function tratarErro(\Throwable $exception, string $mensagemPadrao): void
    {
        if ($exception instanceof \Exception && $this->isJson($exception->getMessage())) {
            throw $exception;
        }

        $this->responder('erro', $mensagemPadrao, [
            'detalhe' => $exception->getMessage(),
        ]);
    }

    private function normalizarObservacao($observacao): ?string
    {
        $texto = trim((string) $observacao);
        return $texto !== '' ? $texto : null;
    }

    private function responder(string $tipo, string $mensagem, array $dados = []): void
    {
        $payload = array_merge([
            'tipo' => $tipo,
            'msg' => $mensagem,
        ], $dados);

        throw new \Exception(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private function isJson(string $mensagem): bool
    {
        json_decode($mensagem);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
