-- Migration 014: Personalização visual exclusiva da /loja (Background do Hero + 2 Cores / Paleta)
USE `gestao_inteligente`;

ALTER TABLE `empresa`
    ADD COLUMN IF NOT EXISTS `loja_hero_bg` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `loja_paleta` VARCHAR(40) NOT NULL DEFAULT 'gein_verde',
    ADD COLUMN IF NOT EXISTS `loja_cor_primaria` VARCHAR(16) NOT NULL DEFAULT '#3DBFA7',
    ADD COLUMN IF NOT EXISTS `loja_cor_secundaria` VARCHAR(16) NOT NULL DEFAULT '#2ca992';
