-- Migration 009: Integrações E-mail SMTP + WhatsApp Evolution API + Central de Notificações
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `integracoes_config` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `escopo` ENUM('plataforma', 'loja') NOT NULL,
    `usar_config_propria` TINYINT(1) NOT NULL DEFAULT 0,
    -- WhatsApp Evolution API
    `whatsapp_ativo` TINYINT(1) NOT NULL DEFAULT 0,
    `evolution_url` VARCHAR(255) NULL,
    `evolution_apikey` VARCHAR(255) NULL,
    `evolution_instance` VARCHAR(120) NULL,
    -- E-mail SMTP
    `email_ativo` TINYINT(1) NOT NULL DEFAULT 0,
    `smtp_host` VARCHAR(180) NULL,
    `smtp_port` INT NOT NULL DEFAULT 587,
    `smtp_seguranca` ENUM('tls', 'ssl', 'none') NOT NULL DEFAULT 'tls',
    `smtp_usuario` VARCHAR(180) NULL,
    `smtp_senha` VARCHAR(255) NULL,
    `smtp_remetente_email` VARCHAR(180) NULL,
    `smtp_remetente_nome` VARCHAR(140) NULL,
    -- Gatilhos de Automação
    `auto_novo_pedido` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_status_pedido` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_delivery_motoboy` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_kds_pronto` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_estoque_baixo` TINYINT(1) NOT NULL DEFAULT 1,
    -- Templates de Mensagens
    `tpl_novo_pedido` TEXT NULL,
    `tpl_status_pedido` TEXT NULL,
    `tpl_delivery_rota` TEXT NULL,
    `tpl_pedido_pronto` TEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_integracoes_escopo` (`escopo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notificacoes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NULL,
    `tipo` VARCHAR(32) NOT NULL DEFAULT 'sistema',
    `titulo` VARCHAR(160) NOT NULL,
    `mensagem` TEXT NOT NULL,
    `link` VARCHAR(255) NULL,
    `lida` TINYINT(1) NOT NULL DEFAULT 0,
    `lida_em` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notif_lida` (`lida`, `created_at`),
    KEY `idx_notif_usuario` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notificacao_disparos` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `canal` ENUM('email', 'whatsapp') NOT NULL,
    `escopo` ENUM('plataforma', 'loja') NOT NULL DEFAULT 'loja',
    `evento` VARCHAR(64) NOT NULL,
    `destinatario` VARCHAR(180) NOT NULL,
    `assunto` VARCHAR(180) NULL,
    `conteudo` TEXT NOT NULL,
    `status` ENUM('enviado', 'erro', 'simulado') NOT NULL DEFAULT 'enviado',
    `resposta_api` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_disp_canal` (`canal`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registros iniciais: Plataforma (Super Admin) e Loja (Lojista individual)
INSERT INTO `integracoes_config` (
    `escopo`, `usar_config_propria`,
    `smtp_remetente_nome`,
    `tpl_novo_pedido`, `tpl_status_pedido`, `tpl_delivery_rota`, `tpl_pedido_pronto`
) VALUES (
    'plataforma', 1,
    'Gestão Inteligente (GEIN)',
    'Olá {cliente}! Recebemos seu pedido *{numero_pedido}* na *{loja}* no valor de *R$ {total}*. Acompanhe as atualizações por aqui!',
    'Olá {cliente}! O status do seu pedido *{numero_pedido}* na *{loja}* foi atualizado para: *{status}*.',
    'Olá {cliente}! Seu pedido *{numero_pedido}* saiu para entrega com *{motoboy}* para o endereço: {endereco}.',
    'Olá {cliente}! Seu pedido *{numero_pedido}* na *{loja}* está *PRONTO*! Bom apetite!'
), (
    'loja', 0,
    'Minha Loja',
    'Olá {cliente}! Recebemos seu pedido *{numero_pedido}* na *{loja}* no valor de *R$ {total}*. Obrigado pela preferência!',
    'Olá {cliente}! Seu pedido *{numero_pedido}* na *{loja}* mudou para: *{status}*.',
    'Olá {cliente}! Seu pedido *{numero_pedido}* saiu para entrega com *{motoboy}* ({endereco}).',
    'Olá {cliente}! Seu pedido *{numero_pedido}* na *{loja}* acabou de ficar *PRONTO*!'
)
ON DUPLICATE KEY UPDATE `escopo` = VALUES(`escopo`);

-- Notificação inicial de boas-vindas na Central
INSERT INTO `notificacoes` (`tipo`, `titulo`, `mensagem`, `link`, `lida`)
SELECT 'sistema', 'Central de Notificações e Integrações ativa', 'Configure seu SMTP de E-mail e WhatsApp Evolution API em Integrações para automatizar avisos de pedidos.', '/integracoes', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `notificacoes` LIMIT 1);
