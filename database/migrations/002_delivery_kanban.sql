-- Migration 002: Suporte a Kanban Delivery (status em_retirada, motoboy_id, status_motoboy e telefone do cliente)
USE `gestao_inteligente`;

ALTER TABLE `pedidoloja`
    MODIFY COLUMN `status` ENUM('aberto', 'em_andamento', 'em_retirada', 'saiu_entrega', 'concluido', 'cancelado') NOT NULL DEFAULT 'aberto',
    ADD COLUMN IF NOT EXISTS `motoboy_id` BIGINT UNSIGNED NULL AFTER `usuario_id`,
    ADD COLUMN IF NOT EXISTS `status_motoboy` ENUM('aguardando', 'aceito', 'em_retirada', 'em_rota', 'entregue') NOT NULL DEFAULT 'aguardando' AFTER `motoboy_id`,
    ADD COLUMN IF NOT EXISTS `cliente_telefone` VARCHAR(30) NULL AFTER `cliente_nome`;
