<?php
declare(strict_types=1);

namespace App\Services;

final class HierarquiaEquipe
{
    private array $perfis;

    public function __construct(private int $id, private string $perfil, array $perfis, private int $lojaId)
    {
        $this->perfis = array_column($perfis, null, 'codigo');
    }

    private function inferior(string $codigo): bool
    {
        return !in_array($codigo, ['admin', 'dono','suporte_gein'], true)
            && isset($this->perfis[$codigo], $this->perfis[$this->perfil])
            && (int) $this->perfis[$codigo]['nivel'] < min(80, (int) $this->perfis[$this->perfil]['nivel']);
    }

    public function visivel(array $alvo): bool
    {
        return $this->perfil === 'admin' || $this->id === (int) $alvo['id']
            || ($this->lojaId > 0 && (int) ($alvo['lojista_id'] ?? 0) === $this->lojaId
                && $this->inferior((string) $alvo['perfil']));
    }

    public function atribuivel(string $codigo): bool
    {
        return isset($this->perfis[$codigo]) && ($this->perfil === 'admin'
            || ($this->inferior($codigo) && !empty($this->perfis[$codigo]['atribuivel_lojista'])));
    }

    public function opcoes(): array
    {
        return array_values(array_filter($this->perfis, fn(array $p) => $this->atribuivel($p['codigo'])));
    }
}
