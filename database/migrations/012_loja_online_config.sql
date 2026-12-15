-- Migration 012: Configurações da Loja Online (Pagamento Online/Recebimento, Frete, Distância Máxima em KM e OTP WhatsApp)
USE `gestao_inteligente`;

ALTER TABLE `empresa`
    ADD COLUMN IF NOT EXISTS `loja_horario` VARCHAR(120) NOT NULL DEFAULT 'Seg–Dom: 10h às 23h',
    ADD COLUMN IF NOT EXISTS `loja_exigir_otp_whatsapp` TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `pagamento_online_ativo` TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `pagamento_entrega_ativo` TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `pix_chave_online` VARCHAR(160) NULL,
    ADD COLUMN IF NOT EXISTS `aceita_retirada` TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `frete_tipo` ENUM('fixo', 'por_km') NOT NULL DEFAULT 'por_km',
    ADD COLUMN IF NOT EXISTS `frete_taxa_fixa` DECIMAL(10,2) NOT NULL DEFAULT 5.00,
    ADD COLUMN IF NOT EXISTS `frete_valor_km` DECIMAL(10,2) NOT NULL DEFAULT 2.00,
    ADD COLUMN IF NOT EXISTS `frete_distancia_max_km` DECIMAL(6,2) NOT NULL DEFAULT 12.00,
    ADD COLUMN IF NOT EXISTS `frete_gratis_acima` DECIMAL(10,2) NOT NULL DEFAULT 0.00;
