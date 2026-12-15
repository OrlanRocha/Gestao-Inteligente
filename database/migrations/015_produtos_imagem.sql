-- Migration 015: Adiciona coluna imagem na tabela produtos
USE `gestao_inteligente`;

ALTER TABLE `produtos`
    ADD COLUMN IF NOT EXISTS `imagem` VARCHAR(255) NULL AFTER `preco_venda`;
