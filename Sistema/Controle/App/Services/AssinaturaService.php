<?php

namespace Sistema\Controle\App\Services;

use Sistema\Controle\App\Core\BaseService;
use Sistema\Controle\App\Exceptions\ValidationException;
use Sistema\Controle\App\Repositories\AssinaturaRepository;
use Sistema\Controle\App\Repositories\ClienteRepository;

class AssinaturaService extends BaseService
{
    public function __construct(
        private readonly AssinaturaRepository $repository,
        private readonly ClienteRepository $clienteRepository = new ClienteRepository()
    ) {
    }

    public function criarAssinatura(object $payload): array
    {
        $dados = $this->normalizarAssinatura($payload);
        $this->validarAssinatura($dados);
        $this->assegurarCliente($dados['CLI_ID']);

        $assinaturaId = $this->repository->criar($dados);

        return $this->success('Assinatura criada com sucesso.', [
            'assinaturaId' => $assinaturaId,
        ]);
    }

    public function atualizarAssinatura(object $payload): array
    {
        if (empty($payload->assinaturaId)) {
            throw new ValidationException('Identificador da assinatura não informado.');
        }

        $assinaturaId = (int) $payload->assinaturaId;
        $assinaturaAtual = $this->repository->buscarPorId($assinaturaId);
        if (!$assinaturaAtual) {
            throw new ValidationException('Assinatura informada não foi encontrada.');
        }

        $dados = $this->normalizarAssinatura($payload, $assinaturaAtual);
        $this->validarAssinatura($dados);
        $this->assegurarCliente($dados['CLI_ID']);

        $this->repository->atualizar($assinaturaId, $dados);

        return $this->success('Assinatura atualizada com sucesso.', [
            'assinaturaId' => $assinaturaId,
        ]);
    }

    public function atualizarStatus(object $payload): array
    {
        if (empty($payload->assinaturaId)) {
            throw new ValidationException('Identificador da assinatura não informado.');
        }

        $assinaturaId = (int) $payload->assinaturaId;
        $assinaturaAtual = $this->repository->buscarPorId($assinaturaId);
        if (!$assinaturaAtual) {
            throw new ValidationException('Assinatura informada não foi encontrada.');
        }

        $status = isset($payload->status) ? strtolower(trim((string) $payload->status)) : '';
        $this->validarStatus($status);

        $assinaturaAtual['ASSI_Status'] = $status;
        if (isset($payload->dataFim) && trim((string) $payload->dataFim) !== '') {
            $assinaturaAtual['ASSI_DataFim'] = $this->validarData((string) $payload->dataFim, 'Data de término inválida.');
        }

        $dadosAtualizados = [
            'CLI_ID' => (int) $assinaturaAtual['CLI_ID'],
            'ASSI_Plano' => $assinaturaAtual['ASSI_Plano'],
            'ASSI_Status' => $assinaturaAtual['ASSI_Status'],
            'ASSI_DataInicio' => $assinaturaAtual['ASSI_DataInicio'],
            'ASSI_DataFim' => $assinaturaAtual['ASSI_DataFim'] ?? null,
            'ASSI_Valor' => $assinaturaAtual['ASSI_Valor'],
            'ASSI_Observacoes' => $assinaturaAtual['ASSI_Observacoes'],
        ];

        $this->repository->atualizar($assinaturaId, $dadosAtualizados);

        return $this->success('Status da assinatura atualizado com sucesso.', [
            'assinaturaId' => $assinaturaId,
            'status' => $status,
            'dataFim' => $dadosAtualizados['ASSI_DataFim'],
        ]);
    }

    public function listarAssinaturas(object $payload): array
    {
        $filtros = $this->normalizarFiltros($payload);
        $assinaturas = $this->repository->listar($filtros);

        return $this->success('Assinaturas recuperadas com sucesso.', [
            'dados' => $assinaturas,
        ]);
    }

    public function detalharAssinatura(object $payload): array
    {
        if (empty($payload->assinaturaId)) {
            throw new ValidationException('Identificador da assinatura não informado.');
        }

        $assinatura = $this->repository->buscarPorId((int) $payload->assinaturaId);
        if (!$assinatura) {
            throw new ValidationException('Assinatura informada não foi encontrada.');
        }

        return $this->success('Assinatura recuperada com sucesso.', [
            'dados' => $assinatura,
        ]);
    }

    /**
     * @param array<string,mixed>|null $assinaturaAtual
     * @return array<string,mixed>
     */
    private function normalizarAssinatura(object $payload, ?array $assinaturaAtual = null): array
    {
        $clienteId = isset($payload->clienteId) ? (int) $payload->clienteId : ($assinaturaAtual['CLI_ID'] ?? null);
        $plano = isset($payload->plano) ? trim((string) $payload->plano) : ($assinaturaAtual['ASSI_Plano'] ?? '');
        $status = isset($payload->status) ? strtolower(trim((string) $payload->status)) : ($assinaturaAtual['ASSI_Status'] ?? 'ativa');
        $dataInicio = isset($payload->dataInicio)
            ? $this->validarData((string) $payload->dataInicio, 'Data de início inválida.')
            : ($assinaturaAtual['ASSI_DataInicio'] ?? null);
        $dataFim = isset($payload->dataFim)
            ? $this->validarData((string) $payload->dataFim, 'Data de término inválida.')
            : ($assinaturaAtual['ASSI_DataFim'] ?? null);
        $valor = isset($payload->valor) ? $this->normalizarValor($payload->valor) : ($assinaturaAtual['ASSI_Valor'] ?? null);
        $observacoes = isset($payload->observacoes) ? $this->normalizarObservacoes($payload->observacoes) : ($assinaturaAtual['ASSI_Observacoes'] ?? null);

        return [
            'CLI_ID' => $clienteId,
            'ASSI_Plano' => $plano,
            'ASSI_Status' => $status,
            'ASSI_DataInicio' => $dataInicio,
            'ASSI_DataFim' => $dataFim,
            'ASSI_Valor' => $valor,
            'ASSI_Observacoes' => $observacoes,
        ];
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function validarAssinatura(array $dados): void
    {
        if ($dados['CLI_ID'] === null || $dados['CLI_ID'] <= 0) {
            throw new ValidationException('Informe o cliente vinculado à assinatura.');
        }

        if ($dados['ASSI_Plano'] === '') {
            throw new ValidationException('Informe o plano da assinatura.');
        }

        $this->validarStatus($dados['ASSI_Status']);

        if (!$dados['ASSI_DataInicio']) {
            throw new ValidationException('Informe a data de início da assinatura.');
        }

        if ($dados['ASSI_DataFim'] !== null && $dados['ASSI_DataFim'] < $dados['ASSI_DataInicio']) {
            throw new ValidationException('A data de término não pode ser anterior à data de início.');
        }

        if ($dados['ASSI_Valor'] !== null && $dados['ASSI_Valor'] < 0) {
            throw new ValidationException('O valor da assinatura não pode ser negativo.');
        }
    }

    private function assegurarCliente(int $clienteId): void
    {
        if (!$this->clienteRepository->buscarPorId($clienteId)) {
            throw new ValidationException('Cliente vinculado à assinatura não foi encontrado.');
        }
    }

    private function validarStatus(string $status): void
    {
        $statusPermitidos = ['ativa', 'suspensa', 'cancelada', 'expirada'];
        if (!in_array($status, $statusPermitidos, true)) {
            throw new ValidationException('Status da assinatura inválido.');
        }
    }

    private function validarData(string $data, string $mensagemErro): string
    {
        $dateTime = date_create($data);
        if (!$dateTime) {
            throw new ValidationException($mensagemErro);
        }

        return $dateTime->format('Y-m-d');
    }

    private function normalizarValor(mixed $valor): ?float
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_string($valor)) {
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }

        return (float) $valor;
    }

    private function normalizarObservacoes(mixed $observacoes): ?string
    {
        $texto = trim((string) $observacoes);
        return $texto !== '' ? $texto : null;
    }

    /**
     * @return array<string,mixed>
     */
    private function normalizarFiltros(object $payload): array
    {
        return [
            'cliente' => isset($payload->clienteId) ? (int) $payload->clienteId : null,
            'status' => isset($payload->status) ? strtolower(trim((string) $payload->status)) : null,
            'plano' => isset($payload->plano) ? trim((string) $payload->plano) : null,
        ];
    }
}
