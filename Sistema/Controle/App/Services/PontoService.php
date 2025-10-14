<?php

namespace Sistema\Controle\App\Services;

use DateTime;
use Sistema\Controle\App\Core\BaseService;
use Sistema\Controle\App\Exceptions\ValidationException;
use Sistema\Controle\App\Repositories\PontoRepository;

class PontoService extends BaseService
{
    public function __construct(private readonly PontoRepository $repository)
    {
    }

    public function registrarPonto(object $payload): array
    {
        $dados = $this->normalizarDadosPonto($payload);
        $this->validarDadosBase($dados);

        $registroAberto = $this->repository->buscarRegistroAberto($dados['usuario']);
        if ($registroAberto) {
            throw new ValidationException('Já existe um ponto em aberto para o colaborador.', [
                'registroId' => $registroAberto['PONT_ID'],
                'entrada' => $registroAberto['PONT_ENTRADA'],
            ]);
        }

        $entrada = $dados['dataHora'] ?? date('Y-m-d H:i:s');
        $registroId = $this->repository->abrirRegistro(
            $dados['usuario'],
            $dados['loja'],
            $entrada,
            $dados['observacao']
        );

        return $this->success('Ponto iniciado com sucesso.', [
            'registroId' => $registroId,
            'entrada' => $entrada,
        ]);
    }

    public function finalizarPonto(object $payload): array
    {
        $dados = $this->normalizarDadosPonto($payload);
        $this->validarDadosBase($dados);

        $registroAberto = $this->repository->buscarRegistroAberto($dados['usuario']);
        if (!$registroAberto) {
            throw new ValidationException('Nenhum ponto em aberto encontrado para finalizar.');
        }

        $saida = $dados['dataHora'] ?? date('Y-m-d H:i:s');
        if (strtotime($saida) < strtotime($registroAberto['PONT_ENTRADA'])) {
            throw new ValidationException('A hora de saída não pode ser anterior à hora de entrada.');
        }

        $this->repository->finalizarRegistro(
            (int) $registroAberto['PONT_ID'],
            $saida,
            $dados['observacao']
        );

        return $this->success('Ponto finalizado com sucesso.', [
            'registroId' => $registroAberto['PONT_ID'],
            'entrada' => $registroAberto['PONT_ENTRADA'],
            'saida' => $saida,
            'tempoTrabalhado' => $this->calcularDuracao($registroAberto['PONT_ENTRADA'], $saida),
        ]);
    }

    public function listarPontos(object $payload): array
    {
        $filtros = $this->normalizarFiltros($payload);
        $registros = $this->repository->listarRegistros($filtros);

        foreach ($registros as &$registro) {
            $registro['tempoTrabalhado'] = $this->calcularDuracao(
                $registro['PONT_ENTRADA'],
                $registro['PONT_SAIDA']
            );
        }

        return $this->success('Pontos recuperados com sucesso.', [
            'dados' => $registros,
        ]);
    }

    public function statusAtual(object $payload): array
    {
        $usuarioId = isset($payload->usuarioId) ? (int) $payload->usuarioId : null;
        if (!$usuarioId) {
            throw new ValidationException('Informe o identificador do colaborador.');
        }

        $registro = $this->repository->buscarRegistroAberto($usuarioId);
        if ($registro) {
            return $this->success('Colaborador com ponto em aberto.', [
                'registroId' => $registro['PONT_ID'],
                'entrada' => $registro['PONT_ENTRADA'],
                'lojaId' => $registro['LOJA_ID'],
            ]);
        }

        return $this->success('Nenhum ponto em aberto para o colaborador.');
    }

    /**
     * @return array<string,mixed>
     */
    private function normalizarDadosPonto(object $payload): array
    {
        return [
            'usuario' => isset($payload->usuarioId) ? (int) $payload->usuarioId : null,
            'loja' => isset($payload->lojaId) ? (int) $payload->lojaId : null,
            'observacao' => isset($payload->observacao) ? $this->normalizarObservacao($payload->observacao) : null,
            'dataHora' => isset($payload->dataHora) ? trim((string) $payload->dataHora) : null,
        ];
    }

    /**
     * @return array<string,mixed>
     */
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

    /**
     * @param array<string,mixed> $dados
     */
    private function validarDadosBase(array $dados): void
    {
        if (!$dados['usuario'] || $dados['usuario'] <= 0) {
            throw new ValidationException('Colaborador inválido.');
        }

        if (!$dados['loja'] || $dados['loja'] <= 0) {
            throw new ValidationException('Loja inválida.');
        }
    }

    private function calcularDuracao(?string $entrada, ?string $saida): ?string
    {
        if (!$entrada || !$saida) {
            return null;
        }

        $inicio = new DateTime($entrada);
        $fim = new DateTime($saida);

        $intervalo = $inicio->diff($fim);
        return $intervalo->format('%H:%I:%S');
    }

    private function normalizarObservacao(mixed $observacao): ?string
    {
        $texto = trim((string) $observacao);
        return $texto !== '' ? $texto : null;
    }
}
