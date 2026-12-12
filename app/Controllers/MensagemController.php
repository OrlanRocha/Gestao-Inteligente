<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Models\MensagemModel;
use InvalidArgumentException;

class MensagemController extends Controller
{
    public function __construct(private readonly MensagemModel $mensagens = new MensagemModel())
    {
    }

    public function index(): void
    {
        $filtro = isset($_GET['filtro']) ? trim((string) $_GET['filtro']) : null;
        $lista = $this->mensagens->all($filtro);
        $naoLidas = $this->mensagens->countNaoLidas();

        if ($this->wantsJson()) {
            $this->json(['data' => $lista, 'nao_lidas' => $naoLidas]);
            return;
        }

        $this->render('mensagens/index', [
            'title' => 'Mensagens e Contato',
            'mensagens' => $lista,
            'naoLidas' => $naoLidas,
            'filtro' => $filtro ?? 'todas',
        ]);
    }

    /** Endpoint público para o formulário de contato da Home */
    public function enviarContato(): void
    {
        $input = $this->input();
        $assunto = trim((string) ($input['assunto'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $mensagem = trim((string) ($input['mensagem'] ?? ''));
        $nome = trim((string) ($input['nome'] ?? '')) ?: 'Visitante';

        if ($assunto === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $mensagem === '') {
            throw new InvalidArgumentException('Preencha assunto, e-mail válido e mensagem.');
        }

        $id = $this->mensagens->create([
            'remetente_nome' => $nome,
            'remetente_email' => $email,
            'assunto' => $assunto,
            'mensagem' => $mensagem,
        ]);

        Audit::log('mensagens', 'nova_mensagem_contato', "Mensagem #{$id} recebida de {$email}");

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Mensagem enviada com sucesso! Em breve nossa equipe entrará em contato.',
                'id' => $id,
            ], 201);
            return;
        }

        $this->redirect('/#contato', 'success', 'Mensagem enviada com sucesso!');
    }

    public function marcarLida(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Mensagem inválida.');
        }

        $input = $this->input();
        $lida = ($input['lida'] ?? '1') === '1';
        $this->mensagens->marcarLida($id, $lida);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Status de leitura atualizado.']);
            return;
        }

        $this->redirect('/mensagens', 'success', $lida ? 'Mensagem marcada como lida.' : 'Mensagem marcada como não lida.');
    }

    public function responder(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $input = $this->input();
        $resposta = trim((string) ($input['resposta'] ?? ''));

        if ($id <= 0 || $resposta === '') {
            throw new InvalidArgumentException('Informe uma resposta válida.');
        }

        $this->mensagens->responder($id, $resposta);
        Audit::log('mensagens', 'responder_mensagem', "Resposta registrada na mensagem #{$id}");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Resposta registrada com sucesso.']);
            return;
        }

        $this->redirect('/mensagens', 'success', 'Resposta registrada com sucesso!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Mensagem inválida.');
        }

        $this->mensagens->delete($id);
        Audit::log('mensagens', 'excluir_mensagem', "Mensagem #{$id} excluída");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Mensagem excluída.']);
            return;
        }

        $this->redirect('/mensagens', 'success', 'Mensagem excluída.');
    }
}
