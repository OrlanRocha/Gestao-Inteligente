-- Migration 006: Mensagens (Inbox de Contato) e Logs de Auditoria do Sistema
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `mensagens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `remetente_nome` VARCHAR(150) NOT NULL DEFAULT 'Visitante',
    `remetente_email` VARCHAR(180) NOT NULL,
    `assunto` VARCHAR(200) NOT NULL,
    `mensagem` TEXT NOT NULL,
    `lida` TINYINT(1) NOT NULL DEFAULT 0,
    `resposta` TEXT NULL,
    `respondida_em` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mensagens_lida` (`lida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `logs_sistema` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` BIGINT UNSIGNED NULL,
    `usuario_nome` VARCHAR(150) NULL,
    `acao` VARCHAR(80) NOT NULL,
    `modulo` VARCHAR(60) NOT NULL,
    `detalhes` VARCHAR(255) NULL,
    `ip` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_logs_modulo` (`modulo`),
    KEY `idx_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `mensagens` (`id`, `remetente_nome`, `remetente_email`, `assunto`, `mensagem`, `lida`) VALUES
(1, 'Fernanda Lima', 'fernanda@padariacentral.com.br', 'Dúvida sobre Plano Profissional', 'Olá! Gostaria de saber se o plano Profissional inclui KDS e Delivery Kanban para minha lanchonete.', 0);
