<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class NotificacaoModel extends Model
{
    public function criar(string $tipo, string $titulo, string $mensagem, ?string $link = null, ?int $usuarioId = null): int
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO uo_notificacoes (usuario_id, tipo, titulo, mensagem, link, lida, created_at)
                 VALUES (:uid, :tipo, :titulo, :mensagem, :link, 0, NOW())'
            );
            $stmt->bindValue(':uid', $usuarioId, $usuarioId ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':tipo', trim($tipo) ?: 'sistema');
            $stmt->bindValue(':titulo', mb_substr(trim($titulo), 0, 160));
            $stmt->bindValue(':mensagem', trim($mensagem));
            $stmt->bindValue(':link', $link ? trim($link) : null);
            $stmt->execute();
            return (int) $this->db->lastInsertId();
        } catch (PDOException) {
            return 0;
        }
    }

    private const string VISIVEIS = '
        FROM uo_notificacoes n LEFT JOIN uo_notificacao_usuario nu
          ON nu.notificacao_id = n.id AND nu.usuario_id = ?
        WHERE (n.usuario_id IS NULL OR n.usuario_id = ?) AND COALESCE(nu.removida, 0) = 0';

    private const string PENDENTES = ' AND n.lida = 0 AND nu.lida_em IS NULL';

    public function listar(int $usuarioId, bool $apenasNaoLidas = false, int $limit = 40): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.id, n.usuario_id, n.tipo, n.titulo, n.mensagem, n.link, n.created_at,
                    (n.lida OR nu.lida_em IS NOT NULL) AS lida, COALESCE(nu.lida_em, n.lida_em) AS lida_em'
            . self::VISIVEIS . ($apenasNaoLidas ? self::PENDENTES : '')
            . ' ORDER BY lida ASC, n.id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(2, $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarNaoLidas(int $usuarioId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*)' . self::VISIVEIS . self::PENDENTES);
        $stmt->execute([$usuarioId, $usuarioId]);
        return (int) $stmt->fetchColumn();
    }

    public function marcarComoLida(int $id, int $usuarioId): void
    {
        $this->registrarLeitura($usuarioId, $id);
    }

    public function marcarTodasComoLidas(int $usuarioId): void
    {
        $this->registrarLeitura($usuarioId, null);
    }

    private function registrarLeitura(int $usuarioId, ?int $id): void
    {
        $sql = 'INSERT INTO uo_notificacao_usuario (notificacao_id, usuario_id, lida_em)
                SELECT id, ?, NOW() FROM uo_notificacoes WHERE (usuario_id IS NULL OR usuario_id = ?) AND lida = 0'
            . ($id === null ? '' : ' AND id = ?')
            . ' ON DUPLICATE KEY UPDATE lida_em = COALESCE(uo_notificacao_usuario.lida_em, NOW())';
        $this->db->prepare($sql)->execute($id === null ? [$usuarioId, $usuarioId] : [$usuarioId, $usuarioId, $id]);
    }

    public function excluir(int $id, int $usuarioId): void
    {
        $this->db->prepare(
            'INSERT INTO uo_notificacao_usuario (notificacao_id, usuario_id, removida)
             SELECT id, ?, 1 FROM uo_notificacoes WHERE id = ? AND (usuario_id IS NULL OR usuario_id = ?)
             ON DUPLICATE KEY UPDATE removida = 1'
        )->execute([$usuarioId, $id, $usuarioId]);
    }
}
