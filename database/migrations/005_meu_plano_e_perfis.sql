-- Migration 005: Perfis separados (admin, dono, funcionarios), dados da empresa/logo, limite de licenças e pagamentos de plano
USE `gestao_inteligente`;

ALTER TABLE `usuarios`
    MODIFY COLUMN `perfil` ENUM('admin', 'dono', 'gerente', 'operador', 'entregador') NOT NULL DEFAULT 'operador';

ALTER TABLE `planos`
    ADD COLUMN IF NOT EXISTS `limite_usuarios` INT NOT NULL DEFAULT 3 AFTER `recursos`;

UPDATE `planos` SET `limite_usuarios` = 3 WHERE `nome` = 'Essencial';
UPDATE `planos` SET `limite_usuarios` = 10 WHERE `nome` = 'Profissional';
UPDATE `planos` SET `limite_usuarios` = 999 WHERE `nome` = 'Enterprise';

CREATE TABLE IF NOT EXISTS `empresa` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tipo_pessoa` ENUM('pf', 'pj') NOT NULL DEFAULT 'pj',
    `razao_social` VARCHAR(180) NOT NULL,
    `nome_fantasia` VARCHAR(180) NULL,
    `documento` VARCHAR(20) NOT NULL,
    `email` VARCHAR(180) NULL,
    `telefone` VARCHAR(30) NULL,
    `endereco` VARCHAR(255) NULL,
    `logo` VARCHAR(255) NOT NULL DEFAULT '/assets/images/defaultLoja.png',
    `assinatura_id` BIGINT UNSIGNED NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_empresa_assinatura` FOREIGN KEY (`assinatura_id`) REFERENCES `assinaturas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pagamentos_plano` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assinatura_id` BIGINT UNSIGNED NOT NULL,
    `valor` DECIMAL(10,2) NOT NULL,
    `forma_pagamento` ENUM('pix', 'cartao_credito', 'cartao_debito', 'boleto') NOT NULL DEFAULT 'pix',
    `status` ENUM('pago', 'pendente', 'cancelado') NOT NULL DEFAULT 'pago',
    `referencia` VARCHAR(60) NOT NULL,
    `pago_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pag_assinatura` (`assinatura_id`),
    CONSTRAINT `fk_pag_assinatura` FOREIGN KEY (`assinatura_id`) REFERENCES `assinaturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `usuarios` (`id`, `nome`, `cpf`, `email`, `senha`, `perfil`, `ativo`) VALUES
(4, 'João Comerciante (Dono)', '22233344455', 'dono@gestaointeligente.com', SHA1('dono123'), 'dono', 1);

INSERT IGNORE INTO `empresa` (`id`, `tipo_pessoa`, `razao_social`, `nome_fantasia`, `documento`, `email`, `telefone`, `endereco`, `logo`, `assinatura_id`) VALUES
(1, 'pj', 'Comércio Modelo Gestão Inteligente Ltda', 'Loja GEIN', '12345678000190', 'dono@gestaointeligente.com', '(11) 98765-4321', 'Av. Paulista, 1000 - São Paulo/SP', '/assets/images/defaultLoja.png', 1);
