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
        } catch (LimitePlano $exception) {
            $this->handleException($exception, 403);
        } catch (DomainException $exception) {
            $this->handleException($exception, 422);
        } catch (Throwable $exception) {
            error_log('GEIN '.get_class($exception).' em '.basename($exception->getFile()).' linha '.$exception->getLine());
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

        if ($exception instanceof LimitePlano && preg_match('~^/loja(?:/|$)~',$_SERVER['REQUEST_URI'] ?? '')) {
            $message='A loja não pode receber este pedido agora. Fale com o estabelecimento.';
        }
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
        if (!($exception instanceof LimitePlano) && $status < 500 && !empty($_SERVER['HTTP_REFERER'])) {
            Session::flash('error', $message);
            header('Location: ' . $_SERVER['HTTP_REFERER'], true, 302);
            return;
        }

        http_response_code($status);

        $errorStatus=$status;
        $errorMessage=$message;
        $limite=$exception instanceof LimitePlano;
        require __DIR__.'/../Views/errors/error.php';
    }
}
