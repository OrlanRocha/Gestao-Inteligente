<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\IntegracaoModel;
use App\Models\MeuPlanoModel;
use App\Models\NotificacaoModel;

/**
 * Orquestrador da Central de Notificações + Automações de E-mail SMTP e WhatsApp Evolution API.
 */
final class NotificacaoService
{
    public function __construct(
        private readonly NotificacaoModel $notificacoes = new NotificacaoModel(),
        private readonly IntegracaoModel $integracoes = new IntegracaoModel(),
        private readonly MeuPlanoModel $empresa = new MeuPlanoModel(),
        private readonly EmailService $email = new EmailService(),
        private readonly EvolutionApiService $evolution = new EvolutionApiService()
    ) {
    }

    public function notificarPainel(string $tipo, string $titulo, string $mensagem, ?string $link = null, ?int $usuarioId = null): int
    {
        return $this->notificacoes->criar($tipo, $titulo, $mensagem, $link, $usuarioId);
    }

    /**
     * Dispara notificação interna na Central + automações externas (WhatsApp / E-mail) conforme configuração ativa.
     */
    public function dispararEventoPedido(
        string $evento,
        array $pedido,
        ?string $telefoneCliente = null,
        ?string $emailCliente = null
    ): void {
        $emp = $this->empresa->empresa();
        $nomeLoja = (string) ($emp['nome_fantasia'] ?: ($emp['razao_social'] ?? 'Loja GEIN'));
        $numero = (string) ($pedido['numero_pedido'] ?? ('#' . ($pedido['id'] ?? '')));
        $cliente = (string) ($pedido['cliente_nome'] ?? 'Cliente');
        $totalFmt = number_format((float) ($pedido['total'] ?? 0), 2, ',', '.');
        $statusLabel = $this->traduzirStatus((string) ($pedido['status'] ?? 'aberto'));
        $statusLabel = match ($evento) {
            'pix_confirmado' => 'Pix confirmado',
            'em_preparo' => 'Em preparo',
            default => $statusLabel,
        };
        $endereco = (string) ($pedido['endereco_entrega'] ?? '');
        $motoboy = (string) ($pedido['motoboy_nome'] ?? 'nosso entregador');

        // 1. Notificação em tempo real na Central do Painel
        [$tipoNotif, $tituloPainel, $msgPainel, $link] = match ($evento) {
            'novo_pedido' => [
                'pedido',
                "Novo pedido {$numero}",
                "{$cliente} — R$ {$totalFmt} (" . strtoupper((string) ($pedido['tipo'] ?? 'balcao')) . ')',
                ($pedido['tipo'] ?? '') === 'delivery' ? '/delivery' : '/pos',
            ],
            'delivery_rota' => [
                'delivery',
                "Delivery {$numero} em rota",
                "{$cliente} • Entregador: {$motoboy}",
                '/delivery',
            ],
            'pedido_pronto' => [
                'kds',
                "Pedido {$numero} pronto na cozinha!",
                "Pedido de {$cliente} marcado como PRONTO no KDS.",
                '/kds',
            ],
            default => [
                'pedido',
                "Pedido {$numero}: {$statusLabel}",
                "{$cliente} — Status atualizado para {$statusLabel}.",
                ($pedido['tipo'] ?? '') === 'delivery' ? '/delivery' : '/pos',
            ],
        };

        $this->notificarPainel($tipoNotif, $tituloPainel, $msgPainel, $link);

        // 2. Automação externa (WhatsApp Evolution + E-mail SMTP)
        $cfg = $this->integracoes->getEfetiva();
        $escopo = (string) ($cfg['escopo'] ?? 'plataforma');

        $gatilhoAtivo = match ($evento) {
            'novo_pedido'   => !empty($cfg['auto_novo_pedido']),
            'delivery_rota' => !empty($cfg['auto_delivery_motoboy']),
            'pedido_pronto' => !empty($cfg['auto_kds_pronto']),
            default         => !empty($cfg['auto_status_pedido']),
        };

        if (!$gatilhoAtivo) {
            return;
        }

        $tpl = match ($evento) {
            'pix_confirmado' => 'Olá {cliente}! Pix confirmado para o pedido *{numero_pedido}* na *{loja}*.',
            'em_preparo' => 'Olá {cliente}! A cozinha começou a preparar seu pedido *{numero_pedido}* na *{loja}*.',
            'novo_pedido'   => (string) ($cfg['tpl_novo_pedido'] ?? ''),
            'delivery_rota' => (string) ($cfg['tpl_delivery_rota'] ?? ''),
            'pedido_pronto' => (string) ($cfg['tpl_pedido_pronto'] ?? ''),
            default         => (string) ($cfg['tpl_status_pedido'] ?? ''),
        };

        if (trim($tpl) === '') {
            $tpl = 'Olá {cliente}! Atualização do pedido *{numero_pedido}* na *{loja}*: *{status}* (Total: R$ {total}).';
        }

        $texto = strtr($tpl, [
            '{cliente}' => $cliente,
            '{numero_pedido}' => $numero,
            '{status}' => $statusLabel,
            '{total}' => $totalFmt,
            '{loja}' => $nomeLoja,
            '{endereco}' => $endereco ?: 'Retirada no local',
            '{motoboy}' => $motoboy,
            '{link_acompanhamento}' => (isset($_SERVER['HTTP_HOST']) ? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']) : '') . '/loja/pedido/' . rawurlencode(ltrim($numero, '#')),
        ]);

        // Extrai telefone/email do próprio pedido caso não informados explicitamente
        $tel = trim((string) ($telefoneCliente ?: ($pedido['cliente_telefone'] ?? '')));
        $mail = trim((string) ($emailCliente ?: ($pedido['cliente_email'] ?? '')));

        if (!empty($cfg['whatsapp_ativo']) && $tel !== '') {
            $res = $this->evolution->enviarTexto($cfg, $tel, $texto);
            $this->integracoes->registrarDisparo('whatsapp', $escopo, $evento, $tel, null, $texto, $res['status'], $res['detalhe']);
        }

        if (!empty($cfg['email_ativo']) && $mail !== '' && filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $assunto = "{$nomeLoja} — Pedido {$numero} ({$statusLabel})";
            $res = $this->email->enviar($cfg, $mail, $assunto, $texto);
            $this->integracoes->registrarDisparo('email', $escopo, $evento, $mail, $assunto, $texto, $res['status'], $res['detalhe']);
        }
    }

    /** @return array{ok: bool, status: string, detalhe: string} */
    public function enviarManual(
        string $canal,
        string $destinatario,
        string $assunto,
        string $mensagem,
        ?string $escopoForcado = null
    ): array {
        $cfg = $escopoForcado !== null
            ? $this->integracoes->getByEscopo($escopoForcado)
            : $this->integracoes->getEfetiva();
        $escopo = (string) ($cfg['escopo'] ?? 'loja');

        if ($canal === 'whatsapp') {
            $res = $this->evolution->enviarTexto($cfg, $destinatario, $mensagem);
            $this->integracoes->registrarDisparo('whatsapp', $escopo, 'envio_manual', $destinatario, null, $mensagem, $res['status'], $res['detalhe']);
            return $res;
        }

        $assuntoFinal = trim($assunto) !== '' ? trim($assunto) : 'Mensagem da Loja — Gestão Inteligente';
        $res = $this->email->enviar($cfg, $destinatario, $assuntoFinal, $mensagem);
        $this->integracoes->registrarDisparo('email', $escopo, 'envio_manual', $destinatario, $assuntoFinal, $mensagem, $res['status'], $res['detalhe']);
        return $res;
    }

    private function traduzirStatus(string $status): string
    {
        return match ($status) {
            'aberto' => 'Recebido / Em aberto',
            'em_andamento' => 'Em preparo',
            'em_retirada' => 'Pronto para retirada',
            'saiu_entrega' => 'Saiu para entrega',
            'concluido' => 'Concluído / Entregue',
            'cancelado' => 'Cancelado',
            'pendente' => 'Na fila da cozinha',
            'em_preparo' => 'Em preparo na cozinha',
            'pronto' => 'Pronto!',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}
