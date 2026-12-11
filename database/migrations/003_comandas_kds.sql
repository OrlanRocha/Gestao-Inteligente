-- Migration 003: Suporte a Mesa/Comanda, acréscimos por item e KDS (Cozinha)
USE `gestao_inteligente`;

ALTER TABLE `pedidoloja`
    MODIFY COLUMN `tipo` ENUM('balcao', 'delivery', 'mesa', 'comanda') NOT NULL DEFAULT 'balcao',
    ADD COLUMN IF NOT EXISTS `mesa_comanda` VARCHAR(40) NULL AFTER `tipo`,
    ADD COLUMN IF NOT EXISTS `kds_status` ENUM('nao_enviado', 'pendente', 'em_preparo', 'pronto', 'entregue') NOT NULL DEFAULT 'nao_enviado' AFTER `status`;

ALTER TABLE `pedido_itens`
    ADD COLUMN IF NOT EXISTS `acrescimo` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `preco_unitario`,
    ADD COLUMN IF NOT EXISTS `observacao` VARCHAR(255) NULL AFTER `acrescimo`;
