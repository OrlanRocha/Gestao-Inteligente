<?php

namespace Sistema\Controle\Requisicoes;

use Exception;
use Sistema\Controle\App\Core\ControllerFactory;
use Throwable;

require_once __DIR__ . '/../App/autoload.php';

class RequestHandler
{
    private const ALLOWED_FILE_TYPES = [
        'application/x-zip-compressed',
        'application/octet-stream',
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/msword',
        'text/plain',
        'image/png',
        'image/jpeg',
    ];

    private ControllerFactory $factory;

    public function __construct(?ControllerFactory $factory = null)
    {
        $this->factory = $factory ?? new ControllerFactory();
    }

    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            if (!empty($_FILES)) {
                $this->handleUpload($_FILES);
                return;
            }

            $payload = $this->parseBody();
            $this->dispatch($payload);
        } catch (Throwable $throwable) {
            echo $this->normalizeThrowable($throwable);
        }
    }

    private function handleUpload(array $files): void
    {
        if (!$this->isValidUpload($files)) {
            throw new Exception(json_encode([
                'tipo' => 'erro',
                'msg' => 'Extensão de arquivo não permitida. Cod. 16',
            ], JSON_UNESCAPED_UNICODE));
        }

        echo json_encode([
            'tipo' => 'success',
            'msg' => 'Arquivo válido.',
        ], JSON_UNESCAPED_UNICODE);
    }

    private function parseBody(): object
    {
        $rawBody = file_get_contents('php://input');
        if ($rawBody === false || $rawBody === '') {
            throw new Exception(json_encode([
                'tipo' => 'erro',
                'msg' => 'Problema na solicitação. Cod. 13',
            ], JSON_UNESCAPED_UNICODE));
        }

        $payload = json_decode($rawBody);
        if (!is_object($payload)) {
            throw new Exception(json_encode([
                'tipo' => 'erro',
                'msg' => 'Formato de payload inválido.',
            ], JSON_UNESCAPED_UNICODE));
        }

        if (empty($payload->token)) {
            throw new Exception(json_encode([
                'tipo' => 'erro',
                'msg' => 'Token nulo. Cod. 15',
            ], JSON_UNESCAPED_UNICODE));
        }

        if (empty($payload->key)) {
            throw new Exception(json_encode([
                'tipo' => 'erro',
                'msg' => 'Chave de operação não informada.',
            ], JSON_UNESCAPED_UNICODE));
        }

        return $payload;
    }

    private function dispatch(object $payload): void
    {
        $token = $this->sanitizeIdentifier($payload->token);
        $method = 'fs_' . $this->sanitizeIdentifier($payload->key);

        $controller = $this->factory->make($token);
        if ($controller !== null && method_exists($controller, $method)) {
            $controller->{$method}($payload);
            return;
        }

        $this->dispatchLegacy($token, $method, $payload);
    }

    private function dispatchLegacy(string $token, string $method, object $payload): void
    {
        $classFile = __DIR__ . '/Classes/' . $token . _INDEX;

        if (!is_file($classFile)) {
            throw new Exception(json_encode([
                'tipo' => 'erro',
                'msg' => 'Classe de requisição não encontrada. Cod. 17',
            ], JSON_UNESCAPED_UNICODE));
        }

        require_once $classFile;

        $className = '\\' . $token;
        if (!class_exists($className)) {
            throw new Exception(json_encode([
                'tipo' => 'erro',
                'msg' => 'Classe ou método não definido. Cod. 18',
            ], JSON_UNESCAPED_UNICODE));
        }

        $instance = new $className();

        if (!method_exists($instance, $method)) {
            throw new Exception(json_encode([
                'tipo' => 'erro',
                'msg' => 'Classe ou método não definido. Cod. 18',
            ], JSON_UNESCAPED_UNICODE));
        }

        $result = $instance->{$method}($payload);
        if ($result !== null) {
            if (is_array($result) || is_object($result)) {
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
            } else {
                echo (string) $result;
            }
        }
    }

    private function isValidUpload(array $files): bool
    {
        if (!isset($files['userfile']['type'])) {
            return false;
        }

        return in_array($files['userfile']['type'], self::ALLOWED_FILE_TYPES, true);
    }

    private function sanitizeIdentifier(string $identifier): string
    {
        return preg_replace('/[^A-Za-z0-9_]/', '', $identifier) ?? '';
    }

    private function normalizeThrowable(Throwable $throwable): string
    {
        $message = $throwable->getMessage();
        if ($this->isJson($message)) {
            return $message;
        }

        return json_encode([
            'tipo' => 'erro',
            'msg' => 'Falha ao processar a solicitação.',
            'detalhe' => $message,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function isJson(string $value): bool
    {
        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }
}

(new RequestHandler())->handle();
