<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Models\IntegracaoModel;
use App\Services\EvolutionApiService;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class IntegracaoController extends Controller
{
    public function __construct(
        private readonly IntegracaoModel $integracoes = new IntegracaoModel(),
        private readonly EvolutionApiService $evolution = new EvolutionApiService(),
        private readonly NotificacaoService $notifService = new NotificacaoService()
    ) {
    }

    public function index(): void
    {
        $isSuper = Auth::isSuperAdmin();
        $escopoReq = isset($_GET['escopo']) ? trim((string) $_GET['escopo']) : ($isSuper ? 'plataforma' : 'loja');
        $escopo = ($isSuper && $escopoReq === 'plataforma') ? 'plataforma' : 'loja';

        $cfgPlataforma = $this->integracoes->getByEscopo('plataforma');
        $cfgLoja = $this->integracoes->getByEscopo('loja');
        $cfgAtual = $escopo === 'plataforma' ? $cfgPlataforma : $cfgLoja;
        $disparos = $this->integracoes->historicoDisparos(40);

        if ($this->wantsJson()) {
            $this->json([
                'escopo' => $escopo,
                'config' => $cfgAtual,
                'disparos' => $disparos,
            ]);
            return;
        }

        $this->render('integracoes/index', [
            'title' => 'Integrações — E-mail & WhatsApp Evolution',
            'escopo' => $escopo,
            'isSuperAdmin' => $isSuper,
            'cfg' => $cfgAtual,
            'cfgPlataforma' => $cfgPlataforma,
            'cfgLoja' => $cfgLoja,
            'disparos' => $disparos,
        ]);
    }

    public function salvar(): void
    {
        $input = $this->input();
        $isSuper = Auth::isSuperAdmin();
        $escopoReq = trim((string) ($input['escopo'] ?? ($isSuper ? 'plataforma' : 'loja')));
        $escopo = ($isSuper && $escopoReq === 'plataforma') ? 'plataforma' : 'loja';

        $this->integracoes->salvar($escopo, $input);
        Audit::log('integracoes', 'salvar_config', "Atualizou configurações de E-mail/WhatsApp ({$escopo})");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Configurações de integração salvas com sucesso.']);
            return;
        }

        $this->redirect('/integracoes?escopo=' . urlencode($escopo), 'success', 'Configurações de integração salvas com sucesso!');
    }

    public function testarEvolution(): void
    {
        $input = $this->input();
        $isSuper = Auth::isSuperAdmin();
        $escopoReq = trim((string) ($input['escopo'] ?? ($isSuper ? 'plataforma' : 'loja')));
        $escopo = ($isSuper && $escopoReq === 'plataforma') ? 'plataforma' : 'loja';

        $cfg = $this->integracoes->getByEscopo($escopo);
        $res = $this->evolution->testarConexao($cfg);

        if ($this->wantsJson()) {
            $this->json($res, $res['ok'] ? 200 : 422);
            return;
        }

        $this->redirect(
            '/integracoes?escopo=' . urlencode($escopo),
            $res['ok'] ? 'success' : 'warning',
            ($res['ok'] ? 'Evolution API conectada! ' : 'Falha na Evolution API: ') . $res['detalhe']
        );
    }

    public function enviarTeste(): void
    {
        $input = $this->input();
        $canal = trim((string) ($input['canal'] ?? 'whatsapp'));
        $destinatario = trim((string) ($input['destinatario'] ?? ''));
        $assunto = trim((string) ($input['assunto'] ?? 'Teste de Integração — GEIN'));
        $mensagem = trim((string) ($input['mensagem'] ?? ''));
        $isSuper = Auth::isSuperAdmin();
        $escopoReq = trim((string) ($input['escopo'] ?? ($isSuper ? 'plataforma' : 'loja')));
        $escopo = ($isSuper && $escopoReq === 'plataforma') ? 'plataforma' : 'loja';

        if ($destinatario === '' || $mensagem === '') {
            throw new InvalidArgumentException('Informe o destinatário e a mensagem.');
        }

        $res = $this->notifService->enviarManual($canal, $destinatario, $assunto, $mensagem, $escopo);
        Audit::log('integracoes', 'envio_' . $canal, "Disparo manual via {$canal} para {$destinatario}: {$res['status']}");

        if ($this->wantsJson()) {
            $this->json($res, $res['ok'] ? 200 : 422);
            return;
        }

        $redirectTo = !empty($input['redirect']) ? (string) $input['redirect'] : ('/integracoes?escopo=' . urlencode($escopo));
        $this->redirect(
            $redirectTo,
            $res['ok'] ? 'success' : 'warning',
            ($res['ok'] ? 'Mensagem enviada com sucesso! ' : 'Não foi possível enviar: ') . $res['detalhe']
        );
    }
}
