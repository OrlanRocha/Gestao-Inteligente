<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Cliente nativo para Evolution API (WhatsApp) usando cURL do PHP 8.4.
 */
final class EvolutionApiService
{
    public function normalizarTelefone(string $telefone): string
    {
        $digits = preg_replace('/\D+/', '', $telefone) ?? '';
        if ($digits === '') {
            return '';
        }
        // Adiciona DDI Brasil (55) automaticamente se vier apenas DDD + número (10 ou 11 dígitos)
        if (strlen($digits) === 10 || strlen($digits) === 11) {
            $digits = '55' . $digits;
        }
        return $digits;
    }

    /** @return array{ok: bool, status: string, detalhe: string} */
    public function enviarTexto(array $cfg, string $telefone, string $mensagem): array
    {
        $baseUrl = rtrim(trim((string) ($cfg['evolution_url'] ?? '')), '/');
        $apiKey = trim((string) ($cfg['evolution_apikey'] ?? ''));
        $instance = trim((string) ($cfg['evolution_instance'] ?? ''));

        if ($baseUrl === '' || $apiKey === '' || $instance === '') {
            return [
                'ok' => false,
                'status' => 'erro',
                'detalhe' => 'Evolution API incompleta. Preencha URL, API Key e Instância em Integrações > WhatsApp.',
            ];
        }

        $numero = $this->normalizarTelefone($telefone);
        if ($numero === '' || strlen($numero) < 10) {
            return ['ok' => false, 'status' => 'erro', 'detalhe' => 'Número de WhatsApp inválido.'];
        }

        $endpoint = $baseUrl . '/message/sendText/' . rawurlencode($instance);
        $payload = [
            'number' => $numero,
            'text' => $mensagem,
            'textMessage' => ['text' => $mensagem], // compatibilidade Evolution v1 e v2
        ];

        return $this->request('POST', $endpoint, $apiKey, $payload);
    }

    /** @return array{ok: bool, status: string, detalhe: string} */
    public function testarConexao(array $cfg): array
    {
        $baseUrl = rtrim(trim((string) ($cfg['evolution_url'] ?? '')), '/');
        $apiKey = trim((string) ($cfg['evolution_apikey'] ?? ''));
        $instance = trim((string) ($cfg['evolution_instance'] ?? ''));

        if ($baseUrl === '' || $apiKey === '' || $instance === '') {
            return [
                'ok' => false,
                'status' => 'erro',
                'detalhe' => 'Informe URL da Evolution API, API Key e Nome da Instância para testar.',
            ];
        }

        $endpoint = $baseUrl . '/instance/connectionState/' . rawurlencode($instance);
        return $this->request('GET', $endpoint, $apiKey);
    }

    /** @return array{ok: bool, status: string, detalhe: string} */
    private function request(string $method, string $url, string $apiKey, ?array $payload = null): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'status' => 'erro', 'detalhe' => 'Extensão cURL do PHP não está habilitada.'];
        }

        $ch = curl_init($url);
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'apikey: ' . $apiKey,
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_CUSTOMREQUEST => $method,
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        }

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            return ['ok' => false, 'status' => 'erro', 'detalhe' => "Erro de rede Evolution API: {$err}"];
        }

        $ok = $httpCode >= 200 && $httpCode < 300;
        $resumo = is_string($body) && trim($body) !== '' ? mb_substr(trim($body), 0, 300) : "HTTP {$httpCode}";

        return [
            'ok' => $ok,
            'status' => $ok ? 'enviado' : 'erro',
            'detalhe' => "HTTP {$httpCode} — {$resumo}",
        ];
    }
}
