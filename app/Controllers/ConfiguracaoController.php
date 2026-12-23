<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\SiteConfigModel;
use InvalidArgumentException;

class ConfiguracaoController extends Controller
{
    private const array EXTENSOES_PERMITIDAS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'];
    private const int MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5 MB

    public function __construct(private readonly SiteConfigModel $config = new SiteConfigModel())
    {
    }

    public function index(): void
    {
        $siteConfig = $this->config->all();

        if ($this->wantsJson()) {
            $this->json(['data' => $siteConfig]);
            return;
        }

        $this->render('configuracoes/index', [
            'title' => 'Configurações da Página Inicial',
            'siteConfig' => $siteConfig,
        ]);
    }

    public function update(): void
    {
        $input = $this->input();
        $atual = $this->config->all();
        $toSave = [];

        // 1. Opções booleanas (habilitar / desativar)
        foreach (SiteConfigModel::BOOLEAN_KEYS as $boolKey) {
            if ($this->wantsJson() && !array_key_exists($boolKey, $input)) {
                continue;
            }
            $val = $input[$boolKey] ?? '0';
            $toSave[$boolKey] = ($val === '1' || $val === 1 || $val === true || $val === 'on') ? '1' : '0';
        }

        // 2. Textos configuráveis
        foreach (SiteConfigModel::DEFAULTS as $key => $default) {
            if (in_array($key, SiteConfigModel::BOOLEAN_KEYS, true) || in_array($key, SiteConfigModel::IMAGE_KEYS, true)) {
                continue;
            }
            if (array_key_exists($key, $input)) {
                $toSave[$key] = trim((string) $input[$key]);
            }
        }

        // 3. Imagens (upload de arquivo tem prioridade sobre URL digitada)
        foreach (SiteConfigModel::IMAGE_KEYS as $imgKey) {
            $uploadField = $imgKey . '_file';
            if (!empty($_FILES[$uploadField]['name']) && (int) ($_FILES[$uploadField]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $toSave[$imgKey] = $this->salvarUpload($_FILES[$uploadField], $imgKey);
            } elseif (array_key_exists($imgKey, $input) && trim((string) $input[$imgKey]) !== '') {
                $toSave[$imgKey] = trim((string) $input[$imgKey]);
            } else {
                $toSave[$imgKey] = $atual[$imgKey] ?? SiteConfigModel::DEFAULTS[$imgKey];
            }
        }

        $this->config->saveMany($toSave);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Configurações salvas com sucesso.',
                'data' => $this->config->all(),
            ]);
            return;
        }

        $this->redirect('/configuracoes', 'success', 'Configurações da página inicial salvas com sucesso!');
    }

    public function reset(): void
    {
        $this->config->resetDefaults();

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Configurações restauradas para o padrão original.',
                'data' => $this->config->all(),
            ]);
            return;
        }

        $this->redirect('/configuracoes', 'success', 'Configurações restauradas para o padrão original do GEIN!');
    }

    private function salvarUpload(array $file, string $prefixo): string
    {
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES) {
            throw new InvalidArgumentException('A imagem enviada excede o limite de 5 MB.');
        }

        $originalName = (string) ($file['name'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::EXTENSOES_PERMITIDAS, true)) {
            throw new InvalidArgumentException('Formato de imagem inválido. Use PNG, JPG, WEBP, GIF ou SVG.');
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/assets/uploads';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new InvalidArgumentException('Não foi possível criar o diretório de uploads.');
        }

        $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefixo) ?: 'img';
        $fileName = sprintf('%s_%s.%s', $safePrefix, bin2hex(random_bytes(6)), $ext);
        $destPath = $uploadDir . '/' . $fileName;

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpName) && !is_file($tmpName)) {
            throw new InvalidArgumentException('Arquivo temporário de upload inválido.');
        }

        if (!(new \App\Models\RecursosModel())->upload($tmpName, $destPath)) {
            if (!copy($tmpName, $destPath)) {
                throw new InvalidArgumentException('Falha ao salvar a imagem enviada.');
            }
        }

        return '/assets/uploads/' . $fileName;
    }
}
