<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\PerfilModel;
use App\Models\UserModel;

final class Auth
{
    private const string SESSION_KEY = '_auth_user';

    public static function login(array $user, ?UserModel $users = null): bool
    {
        $conta = ($users ?? new UserModel())->contaDaInstalacao((int) $user['id']);
        if (!$conta || $conta['perfil'] !== $user['perfil']) {
            return false;
        }
        Session::regenerate();
        Session::set('uo',(int)$conta['unidade_id']);
        Session::set(self::SESSION_KEY, $conta);
        return true;
    }

    public static function revalidar(?UserModel $users = null): void
    {
        $anterior = Session::get(self::SESSION_KEY);
        if (!is_array($anterior)) {
            return;
        }
        $atual = ($users ?? new UserModel())->contaDaInstalacao((int) ($anterior['id'] ?? 0));
        if (!$atual || !hash_equals($atual['assinatura'], (string) ($anterior['assinatura'] ?? ''))) {
            self::logout();
            return;
        }
        Session::set(self::SESSION_KEY, $atual);
    }

    public static function logout(): void
    {
        Session::remove(self::SESSION_KEY);
        Session::destroy();
    }

    public static function user(): ?array
    {
        $user = Session::get(self::SESSION_KEY);
        if (!is_array($user)) {
            return null;
        }
        unset($user['assinatura']);
        return $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function role(): string
    {
        $user = self::user();
        return (string) ($user['perfil'] ?? '');
    }

    public static function plataforma(): bool
    {
        return in_array(self::role(),['admin','suporte_gein'],true);
    }

    public static function unidade(): int
    {
        return (int)Session::get('uo',0);
    }

    public static ?array $ferramentas=null;

    public static function isSuperAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isAdmin(): bool
    {
        return self::isSuperAdmin();
    }

    public static function isLojista(): bool
    {
        return self::role() === 'dono';
    }

    public static function isDono(): bool
    {
        return self::isLojista();
    }

    public static function level(): int
    {
        if (!self::check()) {
            return 0;
        }
        $perfil = PerfilModel::getByCodigoCached(self::role());
        return (int) ($perfil['nivel'] ?? 10);
    }

    private static ?array $plano=null;

    public static function definirPlano(array $plano): void
    {
        self::$plano=$plano;
    }

    public static function can(string $permission, string $action = 'ver'): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::plataforma()) return in_array($permission,['dashboard','perfil'],true)
            || (self::isSuperAdmin() && in_array($permission,['integracoes','logs'],true));
        if (!self::isDono() && in_array($permission,['meu_plano','integracoes'],true)) return false;
        if (self::$ferramentas!==null && isset(\App\Models\RecursosModel::MODULOS[$permission])
            && !in_array($permission,self::$ferramentas,true)) return false;
        if (self::$plano && !\App\Models\RecursosModel::permite(self::$plano,$permission)) return false;
        if (self::isDono()) return true;

        $perfil = PerfilModel::getByCodigoCached(self::role());
        if ($perfil === null) {
            return false;
        }

        $matriz = $perfil['permissoes_matriz'] ?? null;
        if (is_array($matriz) && isset($matriz[$permission])) {
            $entry = $matriz[$permission];
            if (!empty($entry['desabilitado'])) {
                return false;
            }
            return !empty($entry[$action]);
        }

        return in_array($permission, $perfil['permissoes_lista'] ?? [], true);
    }

    public static function canView(string $permission): bool
    {
        return self::can($permission, 'ver');
    }

    public static function canEdit(string $permission): bool
    {
        return self::can($permission, 'editar');
    }

    public static function canDelete(string $permission): bool
    {
        return self::can($permission, 'excluir');
    }

    /** @param array<int, string> $roles */
    public static function hasRole(array $roles): bool
    {
        if (empty($roles)) {
            return true;
        }
        return in_array(self::role(), $roles, true);
    }
}
