<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class IntegracaoModel extends Model
{
    public function getByEscopo(string $escopo): array
    {
        $escopoSeguro = $escopo === 'plataforma' ? 'plataforma' : 'loja';
        try {
            $stmt = $this->db->prepare('SELECT * FROM integracoes_config WHERE escopo = :escopo LIMIT 1');
            $stmt->bindValue(':escopo', $escopoSeguro);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        } catch (PDOException) {
            // fallback default
        }

        return [
            'escopo' => $escopoSeguro,
            'usar_config_propria' => $escopoSeguro === 'plataforma' ? 1 : 0,
            'whatsapp_ativo' => 0,
            'evolution_url' => '',
            'evolution_apikey' => '',
            'evolution_instance' => '',
            'email_ativo' => 0,
            'smtp_host' => '',
            'smtp_port' => 587,
            'smtp_seguranca' => 'tls',
            'smtp_usuario' => '',
            'smtp_senha' => '',
            'smtp_remetente_email' => '',
            'smtp_remetente_nome' => 'Gestão Inteligente',
            'auto_novo_pedido' => 1,
            'auto_status_pedido' => 1,
            'auto_delivery_motoboy' => 1,
            'auto_kds_pronto' => 1,
            'auto_estoque_baixo' => 1,
            'tpl_novo_pedido' => 'Olá {cliente}! Recebemos seu pedido *{numero_pedido}* na *{loja}* no valor de *R$ {total}*.',
            'tpl_status_pedido' => 'Olá {cliente}! O status do seu pedido *{numero_pedido}* na *{loja}* foi atualizado para: *{status}*.',
            'tpl_delivery_rota' => 'Olá {cliente}! Seu pedido *{numero_pedido}* saiu para entrega com *{motoboy}* ({endereco}).',
            'tpl_pedido_pronto' => 'Olá {cliente}! Seu pedido *{numero_pedido}* na *{loja}* está *PRONTO*!',
        ];
    }

    /**
     * Retorna a configuração efetiva para disparos:
     * se o Lojista habilitou `usar_config_propria = 1`, usa a config da loja; caso contrário herda da plataforma.
     */
    public function getEfetiva(): array
    {
        $loja = $this->getByEscopo('loja');
        if (!empty($loja['usar_config_propria'])) {
            return $loja;
        }
        return $this->getByEscopo('plataforma');
    }

    public function salvar(string $escopo, array $input): void
    {
        $escopoSeguro = $escopo === 'plataforma' ? 'plataforma' : 'loja';
        $atual = $this->getByEscopo($escopoSeguro);

        // Mantém senha/apikey anterior caso venha em branco no form
        $novaApiKey = trim((string) ($input['evolution_apikey'] ?? ''));
        $apiKeyFinal = $novaApiKey !== '' ? $novaApiKey : (string) ($atual['evolution_apikey'] ?? '');

        $novaSmtpSenha = (string) ($input['smtp_senha'] ?? '');
        $smtpSenhaFinal = trim($novaSmtpSenha) !== '' ? $novaSmtpSenha : (string) ($atual['smtp_senha'] ?? '');

        $seg = strtolower(trim((string) ($input['smtp_seguranca'] ?? ($atual['smtp_seguranca'] ?? 'tls'))));
        if (!in_array($seg, ['tls', 'ssl', 'none'], true)) {
            $seg = 'tls';
        }

        $sql = 'INSERT INTO integracoes_config (
                    escopo, usar_config_propria,
                    whatsapp_ativo, evolution_url, evolution_apikey, evolution_instance,
                    email_ativo, smtp_host, smtp_port, smtp_seguranca, smtp_usuario, smtp_senha, smtp_remetente_email, smtp_remetente_nome,
                    auto_novo_pedido, auto_status_pedido, auto_delivery_motoboy, auto_kds_pronto, auto_estoque_baixo,
                    tpl_novo_pedido, tpl_status_pedido, tpl_delivery_rota, tpl_pedido_pronto, updated_at
                ) VALUES (
                    :escopo, :usar_propria,
                    :wa_ativo, :evo_url, :evo_key, :evo_inst,
                    :em_ativo, :smtp_host, :smtp_port, :smtp_seg, :smtp_user, :smtp_pass, :smtp_from_email, :smtp_from_name,
                    :auto_novo, :auto_status, :auto_deliv, :auto_kds, :auto_est,
                    :tpl_novo, :tpl_status, :tpl_deliv, :tpl_pronto, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    usar_config_propria = VALUES(usar_config_propria),
                    whatsapp_ativo = VALUES(whatsapp_ativo),
                    evolution_url = VALUES(evolution_url),
                    evolution_apikey = VALUES(evolution_apikey),
                    evolution_instance = VALUES(evolution_instance),
                    email_ativo = VALUES(email_ativo),
                    smtp_host = VALUES(smtp_host),
                    smtp_port = VALUES(smtp_port),
                    smtp_seguranca = VALUES(smtp_seguranca),
                    smtp_usuario = VALUES(smtp_usuario),
                    smtp_senha = VALUES(smtp_senha),
                    smtp_remetente_email = VALUES(smtp_remetente_email),
                    smtp_remetente_nome = VALUES(smtp_remetente_nome),
                    auto_novo_pedido = VALUES(auto_novo_pedido),
                    auto_status_pedido = VALUES(auto_status_pedido),
                    auto_delivery_motoboy = VALUES(auto_delivery_motoboy),
                    auto_kds_pronto = VALUES(auto_kds_pronto),
                    auto_estoque_baixo = VALUES(auto_estoque_baixo),
                    tpl_novo_pedido = VALUES(tpl_novo_pedido),
                    tpl_status_pedido = VALUES(tpl_status_pedido),
                    tpl_delivery_rota = VALUES(tpl_delivery_rota),
                    tpl_pedido_pronto = VALUES(tpl_pedido_pronto),
                    updated_at = NOW()';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':escopo', $escopoSeguro);
        $stmt->bindValue(':usar_propria', $escopoSeguro === 'plataforma' ? 1 : (!empty($input['usar_config_propria']) ? 1 : 0), PDO::PARAM_INT);
        $stmt->bindValue(':wa_ativo', !empty($input['whatsapp_ativo']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':evo_url', trim((string) ($input['evolution_url'] ?? ($atual['evolution_url'] ?? ''))) ?: null);
        $stmt->bindValue(':evo_key', $apiKeyFinal !== '' ? $apiKeyFinal : null);
        $stmt->bindValue(':evo_inst', trim((string) ($input['evolution_instance'] ?? ($atual['evolution_instance'] ?? ''))) ?: null);

        $stmt->bindValue(':em_ativo', !empty($input['email_ativo']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':smtp_host', trim((string) ($input['smtp_host'] ?? ($atual['smtp_host'] ?? ''))) ?: null);
        $stmt->bindValue(':smtp_port', max(1, (int) ($input['smtp_port'] ?? ($atual['smtp_port'] ?? 587))), PDO::PARAM_INT);
        $stmt->bindValue(':smtp_seg', $seg);
        $stmt->bindValue(':smtp_user', trim((string) ($input['smtp_usuario'] ?? ($atual['smtp_usuario'] ?? ''))) ?: null);
        $stmt->bindValue(':smtp_pass', $smtpSenhaFinal !== '' ? $smtpSenhaFinal : null);
        $stmt->bindValue(':smtp_from_email', trim((string) ($input['smtp_remetente_email'] ?? ($atual['smtp_remetente_email'] ?? ''))) ?: null);
        $stmt->bindValue(':smtp_from_name', trim((string) ($input['smtp_remetente_nome'] ?? ($atual['smtp_remetente_nome'] ?? ''))) ?: null);

        $stmt->bindValue(':auto_novo', !empty($input['auto_novo_pedido']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':auto_status', !empty($input['auto_status_pedido']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':auto_deliv', !empty($input['auto_delivery_motoboy']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':auto_kds', !empty($input['auto_kds_pronto']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':auto_est', !empty($input['auto_estoque_baixo']) ? 1 : 0, PDO::PARAM_INT);

        $stmt->bindValue(':tpl_novo', trim((string) ($input['tpl_novo_pedido'] ?? ($atual['tpl_novo_pedido'] ?? ''))) ?: null);
        $stmt->bindValue(':tpl_status', trim((string) ($input['tpl_status_pedido'] ?? ($atual['tpl_status_pedido'] ?? ''))) ?: null);
        $stmt->bindValue(':tpl_deliv', trim((string) ($input['tpl_delivery_rota'] ?? ($atual['tpl_delivery_rota'] ?? ''))) ?: null);
        $stmt->bindValue(':tpl_pronto', trim((string) ($input['tpl_pedido_pronto'] ?? ($atual['tpl_pedido_pronto'] ?? ''))) ?: null);
        $stmt->execute();
    }

    public function registrarDisparo(
        string $canal,
        string $escopo,
        string $evento,
        string $destinatario,
        ?string $assunto,
        string $conteudo,
        string $status,
        ?string $respostaApi = null
    ): void {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO uo_notificacao_disparos (canal, escopo, evento, destinatario, assunto, conteudo, status, resposta_api, created_at)
                 VALUES (:canal, :escopo, :evento, :dest, :assunto, :conteudo, :status, :resp, NOW())'
            );
            $stmt->bindValue(':canal', $canal === 'email' ? 'email' : 'whatsapp');
            $stmt->bindValue(':escopo', $escopo === 'plataforma' ? 'plataforma' : 'loja');
            $stmt->bindValue(':evento', $evento);
            $stmt->bindValue(':dest', $destinatario);
            $stmt->bindValue(':assunto', $assunto);
            $stmt->bindValue(':conteudo', $conteudo);
            $stmt->bindValue(':status', in_array($status, ['enviado', 'erro', 'simulado'], true) ? $status : 'enviado');
            $stmt->bindValue(':resp', $respostaApi);
            $stmt->execute();
        } catch (PDOException) {
            // Não interrompe operação principal por falha de log de disparo
        }
    }

    public function historicoDisparos(int $limit = 40): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM uo_notificacao_disparos ORDER BY id DESC LIMIT :limit'
            );
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }
}
