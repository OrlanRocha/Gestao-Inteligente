<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Models\MeuPlanoModel;
use InvalidArgumentException;

class MeuPlanoController extends Controller
{
    private const array EXTENSOES_PERMITIDAS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'];
    private const int MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    public function __construct(private readonly MeuPlanoModel $meuPlano = new MeuPlanoModel())
    {
    }

    public function index(): void
    {
        $empresa = $this->meuPlano->empresa();
        $assinatura = $this->meuPlano->assinaturaAtiva();
        $planos = $this->meuPlano->planosDisponiveis();
        $licencas = $this->meuPlano->resumoLicencas();
        $pagamentos = $assinatura ? $this->meuPlano->pagamentos((int) $assinatura['id']) : [];

        if ($this->wantsJson()) {
            $this->json([
                'data' => [
                    'empresa' => $empresa,
                    'assinatura' => $assinatura,
                    'licencas' => $licencas,
                    'pagamentos' => $pagamentos,
                    'planos' => $planos,
                ],
            ]);
            return;
        }

        $this->render('meuplano/index', [
            'title' => 'Meu Plano e Empresa',
            'empresa' => $empresa,
            'assinatura' => $assinatura,
            'licencas' => $licencas,
            'pagamentos' => $pagamentos,
            'planos' => $planos,
        ]);
    }

    public function atualizarEmpresa(): void
    {
        $input = $this->input();

        if (!empty($_FILES['logo_file']['name']) && (int) ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $input['logo'] = $this->salvarLogo($_FILES['logo_file']);
        }

        $this->meuPlano->salvarEmpresa($input);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Dados da empresa/pessoa e logo atualizados com sucesso.',
                'empresa' => $this->meuPlano->empresa(),
            ]);
            return;
        }

        $this->redirect('/meu-plano', 'success', 'Informações da empresa e logo atualizadas com sucesso!');
    }

    public function atualizarLoja(): void
    {
        $input = $this->input();

        if (!empty($_FILES['loja_hero_bg_file']['name']) && (int) ($_FILES['loja_hero_bg_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $input['loja_hero_bg'] = $this->salvarLogo($_FILES['loja_hero_bg_file']);
            unset($input['remover_hero_bg']);
        }

        $this->meuPlano->salvarConfigLoja($input);
        Audit::log('meu_plano', 'config_loja_online', 'Atualizou configurações visuais, Pagamento, Frete e Distância Máxima do Cardápio Online');

        if ($this->wantsJson()) {
            $this->json(['message' => 'Configurações da Loja Online atualizadas com sucesso.']);
            return;
        }

        $this->redirect('/meu-plano', 'success', 'Aparência, Horários, Pagamentos e Frete da Loja Online salvos com sucesso!');
    }

    public function atualizarOperacao(): void
    {
        $input = $this->input();
        $this->meuPlano->salvarConfigOperacao($input);
        Audit::log('meu_plano', 'config_operacao', 'Atualizou configurações de Cupom Térmico (58/80mm), POS e Alertas do KDS');

        if ($this->wantsJson()) {
            $this->json(['message' => 'Configurações operacionais salvas com sucesso.']);
            return;
        }

        $this->redirect('/meu-plano', 'success', 'Configurações de POS, Cupom Térmico e KDS salvas com sucesso!');
    }

    public function pagar(): void
    {
        $input = $this->input();
        $forma = trim((string) ($input['forma_pagamento'] ?? 'pix'));
        $recibo = $this->meuPlano->pagarAgora($forma);
        Audit::log('meu_plano', 'pagamento_plano', 'Fatura ' . $recibo['referencia'] . ' paga via ' . $forma);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Pagamento confirmado! Vencimento renovado por +30 dias.',
                'recibo' => $recibo,
            ]);
            return;
        }

        $this->redirect(
            '/meu-plano',
            'success',
            sprintf('Pagamento %s confirmado (Ref.: %s)! Vencimento renovado em +30 dias.', strtoupper(str_replace('_', ' ', $forma)), $recibo['referencia'])
        );
    }

    public function upgrade(): void
    {
        $input = $this->input();
        $planoId = (int) ($input['plano_id'] ?? 0);
        if ($planoId <= 0) {
            throw new InvalidArgumentException('Selecione um plano válido para upgrade.');
        }

        $plano = $this->meuPlano->fazerUpgrade($planoId);
        Audit::log('meu_plano', 'upgrade_plano', 'Alteração para plano ' . $plano['nome']);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Upgrade realizado para o plano ' . $plano['nome'] . '.',
                'plano' => $plano,
            ]);
            return;
        }

        $this->redirect('/meu-plano', 'success', 'Upgrade realizado com sucesso para o plano ' . $plano['nome'] . '!');
    }

    private function salvarLogo(array $file): string
    {
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES) {
            throw new InvalidArgumentException('A logo enviada excede o limite de 5 MB.');
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, self::EXTENSOES_PERMITIDAS, true)) {
            throw new InvalidArgumentException('Formato de logo inválido. Use PNG, JPG, WEBP, GIF ou SVG.');
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/assets/uploads';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new InvalidArgumentException('Não foi possível criar diretório de uploads.');
        }

        $fileName = sprintf('logo_%s.%s', bin2hex(random_bytes(6)), $ext);
        $dest = $uploadDir . '/' . $fileName;
        $tmp = (string) ($file['tmp_name'] ?? '');

        if (!move_uploaded_file($tmp, $dest)) {
            if (!copy($tmp, $dest)) {
                throw new InvalidArgumentException('Falha ao salvar a logo.');
            }
        }

        return '/assets/uploads/' . $fileName;
    }
}
