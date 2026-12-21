<?php
declare(strict_types=1);

namespace App\Pagamentos;

interface Provedor
{
    /** Cria e devolve identificador, link ou QR. Nenhum retorno do navegador liquida cobranças. */
    public function criar(array $cobranca, string $email): array;
    /** Retorna transações verificadas no servidor, normalizadas em centavos. */
    public function consultar(array $cobranca): array;
    public function pagamento(string $id): array;
    public function autenticar(array $servidor, string $id, int $agora): string;
    public function diagnostico(): array;
}
