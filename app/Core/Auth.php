<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const string SESSION_KEY = '_auth_user';

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set(self::SESSION_KEY, [
            'id' => (int) $user['id'],
            'nome' => (string) ($user['nome'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'perfil' => (string) ($user['perfil'] ?? 'operador'),
        ]);
    }

    public static function logout(): void
    {
        Session::remove(self::SESSION_KEY);
        Session::destroy();
    }

    public static function user(): ?array
    {
        $user = Session::get(self::SESSION_KEY);
        return is_array($user) ? $user : null;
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

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isDono(): bool
    {
        return self::role() === 'dono';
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
