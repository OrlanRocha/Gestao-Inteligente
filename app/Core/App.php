<?php

declare(strict_types=1);

namespace App\Core;

use DomainException;
use InvalidArgumentException;
use Throwable;

class App
{
    private array $config;

    public function __construct(private readonly Router $router)
    {
        $this->config = require __DIR__ . '/../Config/config.php';
        date_default_timezone_set((string) ($this->config['app']['timezone'] ?? 'America/Sao_Paulo'));
        Session::start();
    }

    public function run(): void
    {
        try {
            Auth::revalidar();
            $this->router->dispatch(
                $_SERVER['REQUEST_METHOD'] ?? 'GET',
                $_SERVER['REQUEST_URI'] ?? '/'
            );
        } catch (InvalidArgumentException $exception) {
            $this->handleException($exception, 400);
        } catch (DomainException $exception) {
            $this->handleException($exception, 422);
        } catch (Throwable $exception) {
            $this->handleException($exception, 500);
        }
    }

    private function handleException(Throwable $exception, int $status): void
    {
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $wantsJson = str_contains($accept, 'application/json')
            || $requestedWith === 'xmlhttprequest'
            || strtolower((string) ($_GET['format'] ?? '')) === 'json';

        $debug = (bool) ($this->config['app']['debug'] ?? false);
        $message = ($status < 500 || $debug)
            ? $exception->getMessage()
            : 'Ocorreu um erro interno inesperado. Tente novamente.';

        if ($wantsJson) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'erro' => $message,
                'status' => $status,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // Para erros de validação em formulários HTML, redireciona de volta com flash se houver Referer
        if ($status < 500 && !empty($_SERVER['HTTP_REFERER'])) {
            Session::flash('error', $message);
            header('Location: ' . $_SERVER['HTTP_REFERER'], true, 302);
            return;
        }

        http_response_code($status);
        $uriPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        if (str_starts_with($uriPath, '/loja')) {
            echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ops! — Loja</title><link rel="stylesheet" href="/assets/css/estilo.css"></head><body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem;background:var(--gein-bg);"><div class="gein-card" style="max-width:460px;width:100%;text-align:center;padding:2rem 1.5rem;"><div style="font-size:2.4rem;margin-bottom:0.5rem;">😕</div><h2 style="margin:0 0 0.5rem;">Ops! Algo não saiu como esperado</h2><p class="gein-muted" style="margin:0 0 1.25rem;font-size:0.9rem;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><a href="/loja" class="gein-btn" style="justify-content:center;">← Voltar ao Cardápio</a></div></body></html>';
            return;
        }

        $errorView = __DIR__ . '/../Views/errors/error.php';
        $layoutFile = __DIR__ . '/../Views/layouts/main.php';
        if (is_file($errorView) && is_file($layoutFile)) {
            $title = 'Erro ' . $status;
            $errorStatus = $status;
            $errorMessage = $message;
            $authUser = Auth::user();
            $flash = null;
            $csrfToken = Session::csrfToken();
            $currentPath = '/';
            ob_start();
            require $errorView;
            $content = (string) ob_get_clean();
            require $layoutFile;
            return;
        }

        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }
}
