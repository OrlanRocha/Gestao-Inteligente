<?php
declare(strict_types=1);

namespace App\Pagamentos;

interface ProvedorContinuo extends Provedor
{
    public function devolver(string $pagamento, string $operacao, int $centavos): string;
    public function assinar(array $contrato, string $email): array;
    public function contrato(string $id, ?string $status=null): array;
    public function fatura(string $id): array;
    public function faturas(string $contrato): array;
}
