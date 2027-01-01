<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

abstract class Controller
{
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $viewFile = __DIR__ . '/../Views/' . $view . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException("View {$view} não encontrada");
        }

        $empresaInfo = null;
        if (Auth::check() && !Auth::plataforma()) {
            try {
                $stmt = Database::connection()->query(
                    'SELECT e.nome_fantasia, e.razao_social, e.logo, a.plano AS plano_nome
                     FROM empresa e
                     LEFT JOIN assinaturas a ON a.id = e.assinatura_id
                     ORDER BY e.id ASC LIMIT 1'
                );
                $empresaInfo = $stmt->fetch() ?: null;
            } catch (\Throwable) {
                $empresaInfo = null;
            }
        }

        $shared = [
            'authUser' => Auth::user(),
            'empresaInfo' => $empresaInfo,
            'flash' => Session::pullFlash(),
            'csrfToken' => Session::csrfToken(),
            'currentPath' => rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/',
        ];

        $payload = array_merge($shared, $data);

        if ($layout !== null) {
            $content = $this->capture($viewFile, $payload);
            $layoutFile = __DIR__ . '/../Views/' . $layout . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout {$layout} não encontrado");
            }
            echo $this->capture($layoutFile, array_merge($payload, ['content' => $content]));
            return;
        }

        echo $this->capture($viewFile, $payload);
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function concluirRascunho(): void
    {
        if (Auth::check() && !empty($_POST['_rascunho'])) {
            try {
                $q = Database::connection()->prepare('DELETE FROM cadastro_rascunhos WHERE usuario_id=? AND unidade_id=? AND cadastro=? AND versao=?');
                $q->execute([Auth::id(), Auth::unidade(), parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), $_POST['_rascunho']]);
            } catch (\Throwable) {
                error_log('Não foi possível limpar o rascunho concluído.');
            }
        }
    }

    protected function redirect(string $path, ?string $flashType = null, ?string $flashMessage = null): void
    {
        if ($flashType !== null && $flashMessage !== null) {
            if ($flashType === 'success') $this->concluirRascunho();
            Session::flash($flashType, $flashMessage);
        }
        header('Location: ' . $path, true, 302);
    }

    protected function wantsJson(): bool
    {
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        if ($accept !== '' && str_contains($accept, 'application/json')) {
            return true;
        }

        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        if ($requestedWith === 'xmlhttprequest') {
            return true;
        }

        return strtolower((string) ($_GET['format'] ?? '')) === 'json';
    }

    /**
     * Lê os dados enviados via formulário ($_POST), JSON ou x-www-form-urlencoded (PUT/PATCH/DELETE).
     */
    protected function input(): array
    {
        if (!empty($_POST)) {
            return $_POST;
        }

        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_contains($contentType, 'application/json')) {
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new InvalidArgumentException('JSON inválido: ' . $exception->getMessage(), 400, $exception);
            }

            if (!is_array($decoded)) {
                throw new InvalidArgumentException('Estrutura JSON inválida.');
            }

            return $decoded;
        }

        parse_str($raw, $parsed);
        return is_array($parsed) ? $parsed : [];
    }

    private function capture(string $file, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
