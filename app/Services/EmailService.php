<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Cliente SMTP nativo em PHP 8.4 (suporte a TLS/STARTTLS, SSL e AUTH LOGIN), sem dependências externas.
 */
final class EmailService
{
    /** @return array{ok: bool, status: string, detalhe: string} */
    public function enviar(array $cfg, string $destinatario, string $assunto, string $mensagemTexto): array
    {
        $dest = trim($destinatario);
        if ($dest === '' || !filter_var($dest, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 'erro', 'detalhe' => 'E-mail de destinatário inválido.'];
        }

        $host = trim((string) ($cfg['smtp_host'] ?? ''));
        $port = (int) ($cfg['smtp_port'] ?? 587);
        $seg = strtolower(trim((string) ($cfg['smtp_seguranca'] ?? 'tls')));
        $user = trim((string) ($cfg['smtp_usuario'] ?? ''));
        $pass = (string) ($cfg['smtp_senha'] ?? '');
        $fromEmail = trim((string) ($cfg['smtp_remetente_email'] ?? '')) ?: ($user ?: 'no-reply@gestaointeligente.com.br');
        $fromName = trim((string) ($cfg['smtp_remetente_nome'] ?? '')) ?: 'Gestão Inteligente';

        if ($host === '') {
            return [
                'ok' => false,
                'status' => 'erro',
                'detalhe' => 'Servidor SMTP não configurado. Preencha o Host SMTP em Integrações > E-mail.',
            ];
        }

        $protocol = $seg === 'ssl' ? 'ssl://' : 'tcp://';
        $errno = 0;
        $errstr = '';

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ]);

        $fp = @stream_socket_client(
            sprintf('%s%s:%d', $protocol, $host, $port),
            $errno,
            $errstr,
            10,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$fp) {
            return [
                'ok' => false,
                'status' => 'erro',
                'detalhe' => "Falha ao conectar no SMTP ({$host}:{$port}): {$errstr} ({$errno})",
            ];
        }

        stream_set_timeout($fp, 10);

        try {
            $this->expect($fp, [220]);
            $this->command($fp, 'EHLO gein.local', [250]);

            if ($seg === 'tls') {
                $this->command($fp, 'STARTTLS', [220]);
                $cryptoOk = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if (!$cryptoOk) {
                    throw new \RuntimeException('Não foi possível iniciar criptografia STARTTLS.');
                }
                $this->command($fp, 'EHLO gein.local', [250]);
            }

            if ($user !== '' && $pass !== '') {
                $this->command($fp, 'AUTH LOGIN', [334]);
                $this->command($fp, base64_encode($user), [334]);
                $this->command($fp, base64_encode($pass), [235]);
            }

            $this->command($fp, "MAIL FROM:<{$fromEmail}>", [250]);
            $this->command($fp, "RCPT TO:<{$dest}>", [250, 251]);
            $this->command($fp, 'DATA', [354]);

            $encodedSubject = '=?UTF-8?B?' . base64_encode($assunto) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $htmlBody = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:600px;margin:0 auto;padding:20px;border:1px solid #e2e8f0;border-radius:10px;">'
                . '<div style="background:#3DBFA7;color:#fff;padding:14px 18px;border-radius:8px 8px 0 0;font-weight:700;font-size:16px;">'
                . htmlspecialchars($fromName, ENT_QUOTES, 'UTF-8')
                . '</div>'
                . '<div style="padding:18px;color:#1e293b;line-height:1.6;font-size:14px;">'
                . nl2br(htmlspecialchars($mensagemTexto, ENT_QUOTES, 'UTF-8'))
                . '</div>'
                . '<div style="padding:10px 18px;font-size:11px;color:#64748b;border-top:1px solid #e2e8f0;">Enviado automaticamente pelo sistema GEIN — Gestão Inteligente</div>'
                . '</div>';

            $headers = [
                "From: {$encodedFromName} <{$fromEmail}>",
                "To: <{$dest}>",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Date: ' . date('r'),
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n.", "\n..", $htmlBody) . "\r\n.";
            $this->command($fp, $payload, [250]);
            $this->command($fp, 'QUIT', [221, 250]);

            fclose($fp);
            return ['ok' => true, 'status' => 'enviado', 'detalhe' => "E-mail enviado via SMTP ({$host}:{$port})."];
        } catch (\Throwable $e) {
            @fclose($fp);
            return ['ok' => false, 'status' => 'erro', 'detalhe' => $e->getMessage()];
        }
    }

    /** @param resource $fp @param array<int, int> $codes */
    private function command($fp, string $cmd, array $codes): string
    {
        fwrite($fp, $cmd . "\r\n");
        return $this->expect($fp, $codes);
    }

    /** @param resource $fp @param array<int, int> $codes */
    private function expect($fp, array $codes): string
    {
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new \RuntimeException('SMTP recusou comando: ' . trim($response));
        }
        return $response;
    }
}
