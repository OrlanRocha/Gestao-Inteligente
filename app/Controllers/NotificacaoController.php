<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\NotificacaoModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class NotificacaoController extends Controller
{
    public function __construct(
        private readonly NotificacaoModel $notificacoes = new NotificacaoModel(),
        private readonly NotificacaoService $service = new NotificacaoService()
    ) {
    }

    public function index(): void
    {
        $uid = Auth::id();
        $naoLidas = $this->notificacoes->listar($uid, true, 50);
        $todas = $this->notificacoes->listar($uid, false, 80);

        if ($this->wantsJson()) {
            $this->json([
                'unread_count' => count($naoLidas),
                'nao_lidas' => $naoLidas,
                'todas' => $todas,
            ]);
            return;
        }

        $this->render('notificacoes/index', [
            'title' => 'Central de Notificações',
            'naoLidas' => $naoLidas,
            'todas' => $todas,
        ]);
    }

    /** Endpoint leve de polling em tempo real para o sininho da Navbar */
    public function poll(): void
    {
        $uid = Auth::id();
        $unread = $this->notificacoes->contarNaoLidas($uid);
        $itens = $this->notificacoes->listar($uid, false, 12);

        $this->json([
            'unread' => $unread,
            'items' => $itens,
        ]);
    }

    public function marcarLida(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Notificação inválida.');
        }

        $this->notificacoes->marcarComoLida($id, Auth::id());

        if ($this->wantsJson()) {
            $this->json(['ok' => true, 'unread' => $this->notificacoes->contarNaoLidas(Auth::id())]);
            return;
        }

        $this->redirect('/notificacoes', 'success', 'Notificação marcada como lida.');
    }

    public function marcarTodasLidas(): void
    {
        $this->notificacoes->marcarTodasComoLidas(Auth::id());

        if ($this->wantsJson()) {
            $this->json(['ok' => true, 'unread' => 0]);
            return;
        }

        $this->redirect('/notificacoes', 'success', 'Todas as notificações foram marcadas como lidas.');
    }

    public function criarInterna(): void
    {
        $input = $this->input();
        $titulo = trim((string) ($input['titulo'] ?? ''));
        $mensagem = trim((string) ($input['mensagem'] ?? ''));
        $tipo = trim((string) ($input['tipo'] ?? 'sistema'));
        $link = trim((string) ($input['link'] ?? ''));

        if ($titulo === '' || $mensagem === '') {
            throw new InvalidArgumentException('Informe o título e a mensagem da notificação.');
        }

        if ($link !== '' && !preg_match('~^/[a-zA-Z0-9/_-]+$~D', $link)) {
            throw new InvalidArgumentException('Use um caminho interno do painel.');
        }

        $id = $this->service->notificarPainel($tipo, $titulo, $mensagem, $link !== '' ? $link : null, null);

        if ($this->wantsJson()) {
            $this->json(['ok' => true, 'id' => $id], 201);
            return;
        }

        $this->redirect('/notificacoes', 'success', 'Aviso interno publicado na Central de Notificações!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Notificação inválida.');
        }

        $this->notificacoes->excluir($id, Auth::id());

        if ($this->wantsJson()) {
            $this->json(['ok' => true]);
            return;
        }

        $this->redirect('/notificacoes', 'success', 'Notificação removida.');
    }
}
