<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class LogController extends Controller
{
    public function index(): void
    {
        $modulo = trim((string) ($_GET['modulo'] ?? ''));
        $db = Database::connection();

        if ($modulo !== '') {
            $stmt = $db->prepare(
                'SELECT id, usuario_id, usuario_nome, acao, modulo, detalhes, ip, created_at
                 FROM uo_logs_sistema
                 WHERE modulo = :modulo
                 ORDER BY created_at DESC, id DESC
                 LIMIT 100'
            );
            $stmt->bindValue(':modulo', $modulo);
            $stmt->execute();
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } else {
            $logs = $db->query(
                'SELECT id, usuario_id, usuario_nome, acao, modulo, detalhes, ip, created_at
                 FROM uo_logs_sistema
                 ORDER BY created_at DESC, id DESC
                 LIMIT 100'
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $modulos = $db->query('SELECT DISTINCT modulo FROM uo_logs_sistema ORDER BY modulo ASC')
            ->fetchAll(PDO::FETCH_COLUMN) ?: [];

        if ($this->wantsJson()) {
            $this->json(['data' => $logs]);
            return;
        }

        $this->render('logs/index', [
            'title' => 'Logs de Auditoria',
            'logs' => $logs,
            'modulos' => $modulos,
            'moduloAtual' => $modulo,
        ]);
    }
}
