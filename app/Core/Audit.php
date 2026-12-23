<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Audit
{
    public static function log(string $modulo, string $acao, ?string $detalhes = null): void
    {
        try {
            $user = Auth::user();
            $stmt = Database::connection()->prepare(
                'INSERT INTO uo_logs_sistema (usuario_id, usuario_nome, acao, modulo, detalhes, ip, created_at)
                 VALUES (:usuario_id, :usuario_nome, :acao, :modulo, :detalhes, :ip, NOW())'
            );
            $uid = $user ? (int) $user['id'] : null;
            $uname = $user ? (string) $user['nome'] : 'Sistema/Visitante';
            $stmt->bindValue(':usuario_id', $uid, $uid === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':usuario_nome', $uname);
            $stmt->bindValue(':acao', $acao);
            $stmt->bindValue(':modulo', $modulo);
            $stmt->bindValue(':detalhes', $detalhes, $detalhes === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':ip', (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
            $stmt->execute();
        } catch (\Throwable) {
            // Auditoria nunca deve quebrar o fluxo principal da aplicação
        }
    }
}
