-- Migration 013: Produtos (Cardápio) separados do Estoque (Insumos) + Ficha Técnica + Personalização na Loja
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `produtos` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sku` VARCHAR(40) NOT NULL,
    `nome` VARCHAR(140) NOT NULL,
    `descricao` VARCHAR(255) NULL,
    `categoria` VARCHAR(80) NOT NULL DEFAULT 'Lanches',
    `preco_venda` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `permite_personalizar` TINYINT(1) NOT NULL DEFAULT 1,
    `estoque_id` INT UNSIGNED NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_produtos_sku` (`sku`),
    KEY `idx_produtos_cat` (`categoria`, `ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `produto_componentes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `produto_id` INT UNSIGNED NOT NULL,
    `insumo_id` INT UNSIGNED NOT NULL,
    `nome_exibicao` VARCHAR(120) NOT NULL,
    `quantidade_consumo` DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    `unidade` VARCHAR(20) NOT NULL DEFAULT 'un',
    `removivel` TINYINT(1) NOT NULL DEFAULT 1,
    `adicionavel` TINYINT(1) NOT NULL DEFAULT 1,
    `preco_adicional` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (`id`),
    KEY `idx_comp_produto` (`produto_id`),
    CONSTRAINT `fk_comp_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `empresa`
    ADD COLUMN IF NOT EXISTS `loja_permite_personalizar` TINYINT(1) NOT NULL DEFAULT 1;

-- Insumos de exemplo no estoque (para compor fichas técnicas)
INSERT INTO `estoque` (`sku`, `descricao`, `categoria`, `quantidade`, `estoque_minimo`, `custo_medio`, `preco_venda`, `ativo`, `created_at`, `updated_at`) VALUES
('INS-CARNE',  'Carne Moída Bovina (Porção 100g)',  'Insumos', 120, 20, 4.50, 0.00, 1, NOW(), NOW()),
('INS-QUEIJO', 'Queijo Cheddar (Fatia 24g)',        'Insumos', 150, 25, 1.40, 0.00, 1, NOW(), NOW()),
('INS-PAO',    'Pão Brioche Artesanal (Un)',        'Insumos', 100, 20, 1.80, 0.00, 1, NOW(), NOW()),
('INS-MOLHO',  'Molho Especial da Casa (1 Porção)', 'Insumos', 200, 30, 0.65, 0.00, 1, NOW(), NOW()),
('INS-BACON',  'Bacon Crocante (Porção 30g)',       'Insumos',  90, 15, 2.20, 0.00, 1, NOW(), NOW()),
('INS-SALADA', 'Alface & Tomate Frescos (Porção)',  'Insumos', 110, 15, 0.50, 0.00, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `descricao` = VALUES(`descricao`);

-- Produtos de exemplo no Cardápio
INSERT INTO `produtos` (`sku`, `nome`, `descricao`, `categoria`, `preco_venda`, `permite_personalizar`, `estoque_id`, `ativo`) VALUES
('PRD-BURGER1', 'Hambúrguer Artesanal Clássico', 'Blend 100g, queijo cheddar 24g, pão brioche, molho especial e salada.', 'Lanches', 28.90, 1, NULL, 1),
('PRD-BURGER2', 'X-Bacon Duplo Especial', 'Dois blends 100g, cheddar duplo, bacon crocante e molho da casa.', 'Lanches', 36.90, 1, NULL, 1),
('PRD-REFRI2L', 'Refrigerante Cola 2L', 'Garrafa 2 litros bem gelada.', 'Bebidas', 9.90, 0, (SELECT id FROM estoque WHERE sku = 'BEB-001' LIMIT 1), 1),
('PRD-BROWNIE', 'Brownie de Chocolate Belga', 'Fatia generosa de brownie artesanal.', 'Sobremesas', 12.00, 0, (SELECT id FROM estoque WHERE sku = 'SOB-001' LIMIT 1), 1)
ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`);

-- Ficha técnica do Hambúrguer Artesanal Clássico
INSERT INTO `produto_componentes` (`produto_id`, `insumo_id`, `nome_exibicao`, `quantidade_consumo`, `unidade`, `removivel`, `adicionavel`, `preco_adicional`)
SELECT p.id, e.id, 'Carne Bovina 100g', 1.000, 'porção (100g)', 0, 1, 7.00
FROM produtos p JOIN estoque e ON e.sku = 'INS-CARNE'
WHERE p.sku = 'PRD-BURGER1'
  AND NOT EXISTS (SELECT 1 FROM produto_componentes pc WHERE pc.produto_id = p.id AND pc.insumo_id = e.id);

INSERT INTO `produto_componentes` (`produto_id`, `insumo_id`, `nome_exibicao`, `quantidade_consumo`, `unidade`, `removivel`, `adicionavel`, `preco_adicional`)
SELECT p.id, e.id, 'Queijo Cheddar (1 fatia 24g)', 1.000, 'fatia (24g)', 1, 1, 3.00
FROM produtos p JOIN estoque e ON e.sku = 'INS-QUEIJO'
WHERE p.sku = 'PRD-BURGER1'
  AND NOT EXISTS (SELECT 1 FROM produto_componentes pc WHERE pc.produto_id = p.id AND pc.insumo_id = e.id);

INSERT INTO `produto_componentes` (`produto_id`, `insumo_id`, `nome_exibicao`, `quantidade_consumo`, `unidade`, `removivel`, `adicionavel`, `preco_adicional`)
SELECT p.id, e.id, 'Pão Brioche', 1.000, 'un', 0, 0, 0.00
FROM produtos p JOIN estoque e ON e.sku = 'INS-PAO'
WHERE p.sku = 'PRD-BURGER1'
  AND NOT EXISTS (SELECT 1 FROM produto_componentes pc WHERE pc.produto_id = p.id AND pc.insumo_id = e.id);

INSERT INTO `produto_componentes` (`produto_id`, `insumo_id`, `nome_exibicao`, `quantidade_consumo`, `unidade`, `removivel`, `adicionavel`, `preco_adicional`)
SELECT p.id, e.id, 'Molho Especial (1 porção)', 1.000, 'noz', 1, 1, 1.50
FROM produtos p JOIN estoque e ON e.sku = 'INS-MOLHO'
WHERE p.sku = 'PRD-BURGER1'
  AND NOT EXISTS (SELECT 1 FROM produto_componentes pc WHERE pc.produto_id = p.id AND pc.insumo_id = e.id);

INSERT INTO `produto_componentes` (`produto_id`, `insumo_id`, `nome_exibicao`, `quantidade_consumo`, `unidade`, `removivel`, `adicionavel`, `preco_adicional`)
SELECT p.id, e.id, 'Bacon Crocante (30g)', 1.000, 'porção (30g)', 1, 1, 4.50
FROM produtos p JOIN estoque e ON e.sku = 'INS-BACON'
WHERE p.sku = 'PRD-BURGER1'
  AND NOT EXISTS (SELECT 1 FROM produto_componentes pc WHERE pc.produto_id = p.id AND pc.insumo_id = e.id);

INSERT INTO `produto_componentes` (`produto_id`, `insumo_id`, `nome_exibicao`, `quantidade_consumo`, `unidade`, `removivel`, `adicionavel`, `preco_adicional`)
SELECT p.id, e.id, 'Alface e Tomate', 1.000, 'porção', 1, 0, 0.00
FROM produtos p JOIN estoque e ON e.sku = 'INS-SALADA'
WHERE p.sku = 'PRD-BURGER1'
  AND NOT EXISTS (SELECT 1 FROM produto_componentes pc WHERE pc.produto_id = p.id AND pc.insumo_id = e.id);
