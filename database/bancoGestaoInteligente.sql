-- GestÃ£o Inteligente - Schema Oficial (MySQL 8+ / MariaDB 10.4+)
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
-- GestÃ£o Inteligente - Dados iniciais (Seed)
-- Credenciais padrÃ£o de administrador:
--   E-mail: admin@gestaointeligente.com
--   Senha:  admin123

USE `gestao_inteligente`;

INSERT IGNORE INTO `usuarios` (`id`, `nome`, `cpf`, `email`, `senha`, `perfil`, `ativo`) VALUES
(1, 'Administrador GEIN', '00000000001', 'admin@gestaointeligente.com', SHA1('admin123'), 'admin', 1),
(2, 'Mariana Silva', '11122233344', 'mariana@gestaointeligente.com', SHA1('operador123'), 'operador', 1),
(3, 'Carlos Eduardo', '55566677788', 'carlos@gestaointeligente.com', SHA1('entregador123'), 'entregador', 1);

INSERT IGNORE INTO `planos` (`id`, `nome`, `descricao`, `valor_mensal`, `recursos`, `ativo`) VALUES
(1, 'Essencial', 'Ideal para operaÃ§Ãµes iniciais com controle de estoque, clientes e marcaÃ§Ã£o de ponto.', 79.90, 'Controle de estoque, MarcaÃ§Ã£o de ponto, Cadastro de clientes, AtÃ© 3 usuÃ¡rios', 1),
(2, 'Profissional', 'Inclui PDV completo, delivery, dashboards em tempo real e suporte prioritÃ¡rio.', 149.90, 'Tudo do Essencial, PDV e Delivery integrados, Dashboard operacional, UsuÃ¡rios ilimitados', 1),
(3, 'Enterprise', 'SoluÃ§Ã£o completa para mÃºltiplas filiais com gestÃ£o de assinaturas e integraÃ§Ãµes.', 249.90, 'Tudo do Profissional, MÃºltiplas filiais, RelatÃ³rios avanÃ§ados, Suporte dedicado', 1);

INSERT IGNORE INTO `clientes` (`id`, `razao_social`, `documento`, `email`, `telefone`, `endereco`, `ativo`) VALUES
(1, 'Padaria PÃ£o Dourado Ltda', '12345678000190', 'contato@paodourado.com.br', '(11) 98765-4321', 'Av. Paulista, 1000 - SÃ£o Paulo/SP', 1),
(2, 'Mercado Bom PreÃ§o ME', '98765432000110', 'financeiro@bompreco.com.br', '(11) 97654-3210', 'Rua das Flores, 250 - Campinas/SP', 1),
(3, 'Hortifruti Vida SaudÃ¡vel', '45678912000155', 'compras@vidasaudavel.com.br', '(21) 99876-5432', 'Rua Visconde de PirajÃ¡, 400 - Rio de Janeiro/RJ', 1);

INSERT IGNORE INTO `estoque` (`id`, `sku`, `descricao`, `categoria`, `quantidade`, `estoque_minimo`, `custo_medio`, `preco_venda`, `ativo`) VALUES
(1, 'BEB-001', 'Refrigerante Cola 2L', 'Bebidas', 48, 10, 5.50, 9.90, 1),
(2, 'LAN-001', 'HambÃºrguer Artesanal ClÃ¡ssico', 'Lanches', 30, 8, 12.00, 28.90, 1),
(3, 'LAN-002', 'Combo FamÃ­lia (2 Burgers + Fritas + Refri)', 'Combos', 15, 5, 32.00, 69.90, 1),
(4, 'PAD-001', 'PÃ£o FrancÃªs (Kg)', 'Padaria', 25, 10, 7.20, 14.50, 1),
(5, 'SOB-001', 'Brownie de Chocolate Belga', 'Sobremesas', 4, 6, 4.80, 12.00, 1);

INSERT IGNORE INTO `estoque_movimentacoes` (`id`, `produto_id`, `usuario_id`, `tipo`, `quantidade`, `valor_unitario`, `observacao`) VALUES
(1, 1, 1, 'entrada', 48, 5.50, 'Carga inicial de estoque'),
(2, 2, 1, 'entrada', 30, 12.00, 'Carga inicial de estoque'),
(3, 3, 1, 'entrada', 15, 32.00, 'Carga inicial de estoque'),
(4, 4, 1, 'entrada', 25, 7.20, 'Carga inicial de estoque'),
(5, 5, 1, 'entrada', 4, 4.80, 'Carga inicial de estoque');

INSERT IGNORE INTO `assinaturas` (`id`, `cliente_id`, `plano_id`, `plano`, `valor_mensal`, `status`, `inicio_vigencia`, `fim_vigencia`) VALUES
(1, 1, 2, 'Profissional', 149.90, 'ativa', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR)),
(2, 2, 1, 'Essencial', 79.90, 'ativa', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR));

INSERT IGNORE INTO `registros_ponto` (`id`, `colaborador_id`, `inicio`, `fim`, `observacao`, `status`) VALUES
(1, 2, CONCAT(CURDATE(), ' 08:00:00'), NULL, 'Turno manhÃ£/tarde', 'aberto');

INSERT IGNORE INTO `pedidoloja` (`id`, `numero_pedido`, `cliente_id`, `usuario_id`, `motoboy_id`, `status_motoboy`, `cliente_nome`, `cliente_telefone`, `tipo`, `endereco_entrega`, `forma_pagamento`, `subtotal`, `taxa_entrega`, `desconto`, `total`, `observacao`, `status`) VALUES
(1, 'PDV-0001', 1, 1, 3, 'em_retirada', 'Padaria PÃ£o Dourado Ltda', '(11) 98765-4321', 'delivery', 'Av. Paulista, 1000 - SÃ£o Paulo/SP', 'pix', 79.80, 8.00, 0.00, 87.80, 'Entregar na recepÃ§Ã£o', 'em_retirada'),
(2, 'PDV-0002', NULL, 2, NULL, 'aguardando', 'Consumidor Final', NULL, 'balcao', NULL, 'cartao_debito', 38.80, 0.00, 0.00, 38.80, NULL, 'concluido'),
(3, 'PDV-0003', 2, 1, NULL, 'aguardando', 'Mercado Bom PreÃ§o ME', '(11) 97654-3210', 'delivery', 'Rua das Flores, 250 - Campinas/SP', 'cartao_credito', 57.80, 8.00, 0.00, 65.80, 'Tocar interfone 12', 'aberto'),
(4, 'PDV-0004', 3, 1, 3, 'em_rota', 'Hortifruti Vida SaudÃ¡vel', '(21) 99876-5432', 'delivery', 'Rua Visconde de PirajÃ¡, 400 - Rio de Janeiro/RJ', 'pix', 38.80, 10.00, 0.00, 48.80, 'Sem cebola no lanche', 'saiu_entrega');

INSERT IGNORE INTO `pedido_itens` (`id`, `pedido_id`, `produto_id`, `descricao`, `quantidade`, `preco_unitario`, `subtotal`) VALUES
(1, 1, 3, 'Combo FamÃ­lia (2 Burgers + Fritas + Refri)', 1, 69.90, 69.90),
(2, 1, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90),
(3, 2, 2, 'HambÃºrguer Artesanal ClÃ¡ssico', 1, 28.90, 28.90),
(4, 2, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90),
(5, 3, 2, 'HambÃºrguer Artesanal ClÃ¡ssico', 2, 28.90, 57.80),
(6, 4, 2, 'HambÃºrguer Artesanal ClÃ¡ssico', 1, 28.90, 28.90),
(7, 4, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90);
