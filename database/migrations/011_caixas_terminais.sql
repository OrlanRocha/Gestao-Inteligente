-- Migration 011: Cadastro de Terminais de Caixa (Caixas) e vínculo nas sessões
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `caixas_terminais` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(24) NOT NULL,
    `nome` VARCHAR(120) NOT NULL,
    `localizacao` VARCHAR(120) NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_caixas_terminais_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `caixa_sessoes`
    ADD COLUMN IF NOT EXISTS `terminal_id` INT UNSIGNED NULL AFTER `id`,
    ADD COLUMN IF NOT EXISTS `terminal_nome` VARCHAR(120) NULL AFTER `terminal_id`;

INSERT INTO `caixas_terminais` (`codigo`, `nome`, `localizacao`, `ativo`) VALUES
('CX-01', 'Caixa 01 — Balcão Principal', 'Frente de Loja', 1),
('CX-02', 'Caixa 02 — Delivery & Retirada', 'Expedição / Balcão 2', 1),
('CX-03', 'Caixa 03 — Salão / Mesas', 'Área Interna', 1)
ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`);
