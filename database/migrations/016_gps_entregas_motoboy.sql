-- Migration 016: Registro de localização GPS do celular do motoboy ao iniciar rota e ao concluir entrega
USE `gestao_inteligente`;

ALTER TABLE `pedidoloja`
    ADD COLUMN IF NOT EXISTS `inicio_rota_lat` DECIMAL(10,7) NULL,
    ADD COLUMN IF NOT EXISTS `inicio_rota_lng` DECIMAL(10,7) NULL,
    ADD COLUMN IF NOT EXISTS `inicio_rota_em` DATETIME NULL,
    ADD COLUMN IF NOT EXISTS `entrega_lat` DECIMAL(10,7) NULL,
    ADD COLUMN IF NOT EXISTS `entrega_lng` DECIMAL(10,7) NULL,
    ADD COLUMN IF NOT EXISTS `entrega_em` DATETIME NULL;

ALTER TABLE `motoboys`
    ADD COLUMN IF NOT EXISTS `ultima_lat` DECIMAL(10,7) NULL,
    ADD COLUMN IF NOT EXISTS `ultima_lng` DECIMAL(10,7) NULL,
    ADD COLUMN IF NOT EXISTS `ultima_loc_em` DATETIME NULL;
