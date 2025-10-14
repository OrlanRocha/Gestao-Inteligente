<?php

namespace App\Core;

class Controller
{
    protected function render(string $view, array $data = [], ?string $layout = null): void
    {
        extract($data, EXTR_SKIP);
        $viewFile = __DIR__ . '/../Views/' . $view . '.php';

        if (!file_exists($viewFile)) {
            throw new \RuntimeException("View {$view} não encontrada");
        }

        if ($layout) {
            $content = $this->capture($viewFile, $data);
            $layoutFile = __DIR__ . '/../Views/' . $layout . '.php';
            if (!file_exists($layoutFile)) {
                throw new \RuntimeException("Layout {$layout} não encontrado");
            }
            echo $this->capture($layoutFile, array_merge($data, ['content' => $content]));
            return;
        }

        require $viewFile;
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function capture(string $file, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
