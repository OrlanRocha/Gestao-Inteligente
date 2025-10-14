<?php

namespace Sistema\Controle\App\Services;

use Sistema\Controle\App\Core\BaseService;
use Sistema\Controle\App\Exceptions\ValidationException;
use Sistema\Controle\App\Repositories\ClienteRepository;

class ClienteService extends BaseService
{
    public function __construct(private readonly ClienteRepository $repository)
    {
    }

    public function criarCliente(object $payload): array
    {
        $dados = $this->normalizarCliente($payload);
        $this->validarCliente($dados);

        $clienteId = $this->repository->criar($dados);

        return $this->success('Cliente cadastrado com sucesso.', [
            'clienteId' => $clienteId,
        ]);
    }

    public function atualizarCliente(object $payload): array
    {
        if (empty($payload->clienteId)) {
            throw new ValidationException('Identificador do cliente não informado.');
        }

        $clienteId = (int) $payload->clienteId;
        $clienteAtual = $this->repository->buscarPorId($clienteId);
        if (!$clienteAtual) {
            throw new ValidationException('Cliente informado não foi encontrado.');
        }

        $dados = $this->normalizarCliente($payload, $clienteAtual);
        $this->validarCliente($dados);

        $this->repository->atualizar($clienteId, $dados);

        return $this->success('Cliente atualizado com sucesso.', [
            'clienteId' => $clienteId,
        ]);
    }

    public function listarClientes(object $payload): array
    {
        $filtros = $this->normalizarFiltros($payload);
        $clientes = $this->repository->listar($filtros);

        return $this->success('Clientes recuperados com sucesso.', [
            'dados' => $clientes,
        ]);
    }

    public function detalharCliente(object $payload): array
    {
        if (empty($payload->clienteId)) {
            throw new ValidationException('Identificador do cliente não informado.');
        }

        $cliente = $this->repository->buscarPorId((int) $payload->clienteId);
        if (!$cliente) {
            throw new ValidationException('Cliente informado não foi encontrado.');
        }

        return $this->success('Cliente recuperado com sucesso.', [
            'dados' => $cliente,
        ]);
    }

    /**
     * @param array<string,mixed>|null $clienteAtual
     * @return array<string,mixed>
     */
    private function normalizarCliente(object $payload, ?array $clienteAtual = null): array
    {
        $nome = isset($payload->nome) ? trim((string) $payload->nome) : ($clienteAtual['CLI_Nome'] ?? '');
        $email = isset($payload->email) ? strtolower(trim((string) $payload->email)) : ($clienteAtual['CLI_Email'] ?? null);
        $telefone = isset($payload->telefone) ? trim((string) $payload->telefone) : ($clienteAtual['CLI_Telefone'] ?? null);
        $status = isset($payload->status) ? strtolower(trim((string) $payload->status)) : ($clienteAtual['CLI_Status'] ?? 'ativo');
        $documento = isset($payload->documento) ? trim((string) $payload->documento) : ($clienteAtual['CLI_Documento'] ?? null);

        return [
            'CLI_Nome' => $nome,
            'CLI_Email' => $email ?: null,
            'CLI_Telefone' => $telefone ?: null,
            'CLI_Status' => $status ?: 'ativo',
            'CLI_Documento' => $documento ?: null,
        ];
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function validarCliente(array $dados): void
    {
        if ($dados['CLI_Nome'] === '') {
            throw new ValidationException('Informe o nome do cliente.');
        }

        if ($dados['CLI_Email'] !== null && !filter_var($dados['CLI_Email'], FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('E-mail do cliente inválido.');
        }

        $statusPermitidos = ['ativo', 'inativo', 'suspenso'];
        if (!in_array($dados['CLI_Status'], $statusPermitidos, true)) {
            throw new ValidationException('Status do cliente inválido.');
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function normalizarFiltros(object $payload): array
    {
        return [
            'status' => isset($payload->status) ? strtolower(trim((string) $payload->status)) : null,
            'busca' => isset($payload->busca) ? trim((string) $payload->busca) : null,
        ];
    }
}
