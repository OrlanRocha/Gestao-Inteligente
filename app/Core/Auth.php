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
}
