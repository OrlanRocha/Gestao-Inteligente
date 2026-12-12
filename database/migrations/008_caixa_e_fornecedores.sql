-- Migration 008: Gestão de Fornecedores, Abertura/Fechamento de Caixa e Permissões
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `fornecedores` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `razao_social` VARCHAR(140) NOT NULL,
    `nome_fantasia` VARCHAR(140) NULL,
    `cnpj` VARCHAR(20) NOT NULL,
    `categoria` VARCHAR(80) NOT NULL DEFAULT 'Geral',
    `telefone` VARCHAR(30) NULL,
    `email` VARCHAR(140) NULL,
    `endereco` VARCHAR(255) NULL,
    `observacoes` TEXT NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_fornecedores_cnpj` (`cnpj`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `estoque_movimentacoes`
    ADD COLUMN IF NOT EXISTS `fornecedor_id` INT UNSIGNED NULL AFTER `usuario_id`;

CREATE TABLE IF NOT EXISTS `caixa_sessoes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_abertura_id` INT UNSIGNED NULL,
    `usuario_fechamento_id` INT UNSIGNED NULL,
    `operador_nome` VARCHAR(120) NOT NULL,
    `status` ENUM('aberto', 'fechado') NOT NULL DEFAULT 'aberto',
    `valor_abertura` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_vendas_dinheiro` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_vendas_pix` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_vendas_debito` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_vendas_credito` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_suprimentos` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_sangrias` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `valor_esperado_gaveta` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `valor_fechamento_informado` DECIMAL(10,2) NULL,
    `diferenca` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `observacao_abertura` VARCHAR(255) NULL,
    `observacao_fechamento` VARCHAR(255) NULL,
    `aberto_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fechado_em` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_caixa_status` (`status`),
    KEY `idx_caixa_aberto_em` (`aberto_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `caixa_movimentacoes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `caixa_id` INT UNSIGNED NOT NULL,
    `usuario_id` INT UNSIGNED NULL,
    `tipo` ENUM('suprimento', 'sangria') NOT NULL,
    `valor` DECIMAL(10,2) NOT NULL,
    `motivo` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_caixa_mov_caixa` (`caixa_id`),
    CONSTRAINT `fk_caixa_mov_sessao` FOREIGN KEY (`caixa_id`) REFERENCES `caixa_sessoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed inicial de fornecedores para demonstração
INSERT INTO `fornecedores` (`razao_social`, `nome_fantasia`, `cnpj`, `categoria`, `telefone`, `email`, `endereco`, `observacoes`) VALUES
('Distribuidora Alimentos Brasil Ltda', 'Brasil Food Distribuidora', '12.345.678/0001-90', 'Alimentos & Insumos', '(11) 3344-5566', 'comercial@brasilfood.com.br', 'Av. Industrial, 1500 - São Paulo/SP', 'Entrega às terças e sextas-feiras'),
('Bebidas Geladas Express S/A', 'Geladas Express', '98.765.432/0001-10', 'Bebidas', '(11) 3222-8899', 'pedidos@geladasexpress.com.br', 'Rua das Águas, 420 - Guarulhos/SP', 'Pedido mínimo R$ 300,00'),
('Embalagens EcoPack Ltda', 'EcoPack Embalagens', '45.678.912/0001-55', 'Embalagens & Delivery', '(11) 3555-1212', 'vendas@ecopack.com.br', 'Rod. Anhanguera, Km 22 - Osasco/SP', 'Caixas térmicas, sacolas kraft e copos')
ON DUPLICATE KEY UPDATE `nome_fantasia` = VALUES(`nome_fantasia`);

-- Atualiza permissões de caixa e fornecedores nos perfis pré-configurados
UPDATE `perfis_permissoes`
SET `permissoes` = '["dashboard","pos","caixa","delivery","kds","estoque","fornecedores","ponto","clientes","relatorios","mensagens","meu_plano","usuarios","logs","assinaturas","configuracoes","perfis"]'
WHERE `codigo` = 'admin';

UPDATE `perfis_permissoes`
SET `permissoes` = '["dashboard","pos","caixa","delivery","kds","estoque","fornecedores","ponto","clientes","relatorios","mensagens","meu_plano","usuarios","logs"]'
WHERE `codigo` = 'dono';

UPDATE `perfis_permissoes`
SET `permissoes` = '["dashboard","pos","caixa","delivery","kds","estoque","fornecedores","ponto","clientes","relatorios"]'
WHERE `codigo` = 'gerente';

UPDATE `perfis_permissoes`
SET `permissoes` = '["dashboard","pos","caixa","estoque","ponto","clientes"]'
WHERE `codigo` = 'operador';
