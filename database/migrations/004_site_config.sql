-- Migration 004: Configurações dinâmicas da Página Inicial (textos, imagens e seções habilitadas)
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `site_config` (
    `chave` VARCHAR(100) NOT NULL,
    `valor` TEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
