-- Gestão Inteligente - Schema Oficial (MySQL 8+ / MariaDB 10.4+)
-- Charset: utf8mb4

CREATE DATABASE IF NOT EXISTS `gestao_inteligente`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gestao_inteligente`;

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(150) NOT NULL,
    `cpf` VARCHAR(14) NULL,
    `email` VARCHAR(180) NOT NULL,
    `senha` VARCHAR(255) NOT NULL,
    `perfil` ENUM('admin', 'gerente', 'operador', 'entregador') NOT NULL DEFAULT 'operador',
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_usuarios_email` (`email`),
    UNIQUE KEY `uk_usuarios_cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(180) NOT NULL,
    `token` VARCHAR(100) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_password_resets_token` (`token`),
    KEY `idx_password_resets_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clientes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `razao_social` VARCHAR(180) NOT NULL,
    `documento` VARCHAR(20) NOT NULL,
    `email` VARCHAR(180) NULL,
    `telefone` VARCHAR(30) NULL,
    `endereco` VARCHAR(255) NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_clientes_documento` (`documento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `estoque` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sku` VARCHAR(60) NOT NULL,
    `descricao` VARCHAR(200) NOT NULL,
    `categoria` VARCHAR(100) NOT NULL DEFAULT 'Geral',
    `quantidade` INT NOT NULL DEFAULT 0,
    `estoque_minimo` INT NOT NULL DEFAULT 5,
    `custo_medio` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `preco_venda` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_estoque_sku` (`sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `estoque_movimentacoes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `produto_id` BIGINT UNSIGNED NOT NULL,
    `usuario_id` BIGINT UNSIGNED NULL,
    `tipo` ENUM('entrada', 'saida', 'ajuste') NOT NULL,
    `quantidade` INT NOT NULL,
    `valor_unitario` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `observacao` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mov_produto` (`produto_id`),
    KEY `idx_mov_usuario` (`usuario_id`),
    CONSTRAINT `fk_mov_produto` FOREIGN KEY (`produto_id`) REFERENCES `estoque` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `registros_ponto` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `colaborador_id` BIGINT UNSIGNED NOT NULL,
    `inicio` DATETIME NOT NULL,
    `fim` DATETIME NULL,
    `observacao` VARCHAR(255) NULL,
    `status` ENUM('aberto', 'encerrado') NOT NULL DEFAULT 'aberto',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ponto_colaborador` (`colaborador_id`),
    KEY `idx_ponto_status` (`status`),
    CONSTRAINT `fk_ponto_colaborador` FOREIGN KEY (`colaborador_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `planos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(100) NOT NULL,
    `descricao` TEXT NULL,
    `valor_mensal` DECIMAL(10,2) NOT NULL,
    `recursos` TEXT NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_planos_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assinaturas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cliente_id` BIGINT UNSIGNED NOT NULL,
    `plano_id` BIGINT UNSIGNED NULL,
    `plano` VARCHAR(100) NOT NULL,
    `valor_mensal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('ativa', 'suspensa', 'cancelada') NOT NULL DEFAULT 'ativa',
    `inicio_vigencia` DATE NOT NULL,
    `fim_vigencia` DATE NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_assinaturas_cliente` (`cliente_id`),
    KEY `idx_assinaturas_plano` (`plano_id`),
    CONSTRAINT `fk_assinaturas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_assinaturas_plano` FOREIGN KEY (`plano_id`) REFERENCES `planos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pedidoloja` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `numero_pedido` VARCHAR(30) NOT NULL,
    `cliente_id` BIGINT UNSIGNED NULL,
    `usuario_id` BIGINT UNSIGNED NULL,
    `motoboy_id` BIGINT UNSIGNED NULL,
    `status_motoboy` ENUM('aguardando', 'aceito', 'em_retirada', 'em_rota', 'entregue') NOT NULL DEFAULT 'aguardando',
    `cliente_nome` VARCHAR(180) NOT NULL DEFAULT 'Consumidor Final',
    `cliente_telefone` VARCHAR(30) NULL,
    `tipo` ENUM('balcao', 'delivery', 'mesa', 'comanda') NOT NULL DEFAULT 'balcao',
    `mesa_comanda` VARCHAR(40) NULL,
    `endereco_entrega` VARCHAR(255) NULL,
    `forma_pagamento` ENUM('dinheiro', 'pix', 'cartao_credito', 'cartao_debito') NOT NULL DEFAULT 'pix',
    `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `taxa_entrega` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `desconto` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `observacao` VARCHAR(255) NULL,
    `status` ENUM('aberto', 'em_andamento', 'em_retirada', 'saiu_entrega', 'concluido', 'cancelado') NOT NULL DEFAULT 'aberto',
    `kds_status` ENUM('nao_enviado', 'pendente', 'em_preparo', 'pronto', 'entregue') NOT NULL DEFAULT 'nao_enviado',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_pedidoloja_numero` (`numero_pedido`),
    KEY `idx_pedidoloja_cliente` (`cliente_id`),
    KEY `idx_pedidoloja_motoboy` (`motoboy_id`),
    KEY `idx_pedidoloja_status` (`status`),
    CONSTRAINT `fk_pedidoloja_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_pedidoloja_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_pedidoloja_motoboy` FOREIGN KEY (`motoboy_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pedido_itens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `pedido_id` BIGINT UNSIGNED NOT NULL,
    `produto_id` BIGINT UNSIGNED NULL,
    `descricao` VARCHAR(200) NOT NULL,
    `quantidade` INT NOT NULL,
    `preco_unitario` DECIMAL(10,2) NOT NULL,
    `acrescimo` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `observacao` VARCHAR(255) NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_pedido_itens_pedido` (`pedido_id`),
    KEY `idx_pedido_itens_produto` (`produto_id`),
    CONSTRAINT `fk_pedido_itens_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidoloja` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pedido_itens_produto` FOREIGN KEY (`produto_id`) REFERENCES `estoque` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_config` (
    `chave` VARCHAR(100) NOT NULL,
    `valor` TEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
