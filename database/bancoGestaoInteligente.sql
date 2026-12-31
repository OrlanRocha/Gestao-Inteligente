-- Gerado por php database/consolidar.php

-- 001_create_schema.sql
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

-- 001_initial_seed.sql
-- Gestão Inteligente - Dados iniciais (Seed)
-- Credenciais padrão de administrador:
--   E-mail: admin@gestaointeligente.com
--   Senha:  admin123

USE `gestao_inteligente`;

INSERT IGNORE INTO `usuarios` (`id`, `nome`, `cpf`, `email`, `senha`, `perfil`, `ativo`) VALUES
(1, 'Administrador GEIN', '00000000001', 'admin@gestaointeligente.com', SHA1('admin123'), 'admin', 1),
(2, 'Mariana Silva', '11122233344', 'mariana@gestaointeligente.com', SHA1('operador123'), 'operador', 1),
(3, 'Carlos Eduardo', '55566677788', 'carlos@gestaointeligente.com', SHA1('entregador123'), 'entregador', 1);

INSERT IGNORE INTO `planos` (`id`, `nome`, `descricao`, `valor_mensal`, `recursos`, `ativo`) VALUES
(1, 'Essencial', 'Ideal para operações iniciais com controle de estoque, clientes e marcação de ponto.', 79.90, 'Controle de estoque, Marcação de ponto, Cadastro de clientes, Até 3 usuários', 1),
(2, 'Profissional', 'Inclui PDV completo, delivery, dashboards em tempo real e suporte prioritário.', 149.90, 'Tudo do Essencial, PDV e Delivery integrados, Dashboard operacional, Usuários ilimitados', 1),
(3, 'Enterprise', 'Solução completa para múltiplas filiais com gestão de assinaturas e integrações.', 249.90, 'Tudo do Profissional, Múltiplas filiais, Relatórios avançados, Suporte dedicado', 1);

INSERT IGNORE INTO `clientes` (`id`, `razao_social`, `documento`, `email`, `telefone`, `endereco`, `ativo`) VALUES
(1, 'Padaria Pão Dourado Ltda', '12345678000190', 'contato@paodourado.com.br', '(11) 98765-4321', 'Av. Paulista, 1000 - São Paulo/SP', 1),
(2, 'Mercado Bom Preço ME', '98765432000110', 'financeiro@bompreco.com.br', '(11) 97654-3210', 'Rua das Flores, 250 - Campinas/SP', 1),
(3, 'Hortifruti Vida Saudável', '45678912000155', 'compras@vidasaudavel.com.br', '(21) 99876-5432', 'Rua Visconde de Pirajá, 400 - Rio de Janeiro/RJ', 1);

INSERT IGNORE INTO `estoque` (`id`, `sku`, `descricao`, `categoria`, `quantidade`, `estoque_minimo`, `custo_medio`, `preco_venda`, `ativo`) VALUES
(1, 'BEB-001', 'Refrigerante Cola 2L', 'Bebidas', 48, 10, 5.50, 9.90, 1),
(2, 'LAN-001', 'Hambúrguer Artesanal Clássico', 'Lanches', 30, 8, 12.00, 28.90, 1),
(3, 'LAN-002', 'Combo Família (2 Burgers + Fritas + Refri)', 'Combos', 15, 5, 32.00, 69.90, 1),
(4, 'PAD-001', 'Pão Francês (Kg)', 'Padaria', 25, 10, 7.20, 14.50, 1),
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
(1, 2, CONCAT(CURDATE(), ' 08:00:00'), NULL, 'Turno manhã/tarde', 'aberto');

INSERT IGNORE INTO `pedidoloja` (`id`, `numero_pedido`, `cliente_id`, `usuario_id`, `motoboy_id`, `status_motoboy`, `cliente_nome`, `cliente_telefone`, `tipo`, `endereco_entrega`, `forma_pagamento`, `subtotal`, `taxa_entrega`, `desconto`, `total`, `observacao`, `status`) VALUES
(1, 'PDV-0001', 1, 1, 3, 'em_retirada', 'Padaria Pão Dourado Ltda', '(11) 98765-4321', 'delivery', 'Av. Paulista, 1000 - São Paulo/SP', 'pix', 79.80, 8.00, 0.00, 87.80, 'Entregar na recepção', 'em_retirada'),
(2, 'PDV-0002', NULL, 2, NULL, 'aguardando', 'Consumidor Final', NULL, 'balcao', NULL, 'cartao_debito', 38.80, 0.00, 0.00, 38.80, NULL, 'concluido'),
(3, 'PDV-0003', 2, 1, NULL, 'aguardando', 'Mercado Bom Preço ME', '(11) 97654-3210', 'delivery', 'Rua das Flores, 250 - Campinas/SP', 'cartao_credito', 57.80, 8.00, 0.00, 65.80, 'Tocar interfone 12', 'aberto'),
(4, 'PDV-0004', 3, 1, 3, 'em_rota', 'Hortifruti Vida Saudável', '(21) 99876-5432', 'delivery', 'Rua Visconde de Pirajá, 400 - Rio de Janeiro/RJ', 'pix', 38.80, 10.00, 0.00, 48.80, 'Sem cebola no lanche', 'saiu_entrega');

INSERT IGNORE INTO `pedido_itens` (`id`, `pedido_id`, `produto_id`, `descricao`, `quantidade`, `preco_unitario`, `subtotal`) VALUES
(1, 1, 3, 'Combo Família (2 Burgers + Fritas + Refri)', 1, 69.90, 69.90),
(2, 1, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90),
(3, 2, 2, 'Hambúrguer Artesanal Clássico', 1, 28.90, 28.90),
(4, 2, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90),
(5, 3, 2, 'Hambúrguer Artesanal Clássico', 2, 28.90, 57.80),
(6, 4, 2, 'Hambúrguer Artesanal Clássico', 1, 28.90, 28.90),
(7, 4, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90);

-- 002_delivery_kanban.sql
-- Migration 002: Suporte a Kanban Delivery (status em_retirada, motoboy_id, status_motoboy e telefone do cliente)
USE `gestao_inteligente`;

ALTER TABLE `pedidoloja`
    MODIFY COLUMN `status` ENUM('aberto', 'em_andamento', 'em_retirada', 'saiu_entrega', 'concluido', 'cancelado') NOT NULL DEFAULT 'aberto',
    ADD COLUMN IF NOT EXISTS `motoboy_id` BIGINT UNSIGNED NULL AFTER `usuario_id`,
    ADD COLUMN IF NOT EXISTS `status_motoboy` ENUM('aguardando', 'aceito', 'em_retirada', 'em_rota', 'entregue') NOT NULL DEFAULT 'aguardando' AFTER `motoboy_id`,
    ADD COLUMN IF NOT EXISTS `cliente_telefone` VARCHAR(30) NULL AFTER `cliente_nome`;

-- 003_comandas_kds.sql
-- Migration 003: Suporte a Mesa/Comanda, acréscimos por item e KDS (Cozinha)
USE `gestao_inteligente`;

ALTER TABLE `pedidoloja`
    MODIFY COLUMN `tipo` ENUM('balcao', 'delivery', 'mesa', 'comanda') NOT NULL DEFAULT 'balcao',
    ADD COLUMN IF NOT EXISTS `mesa_comanda` VARCHAR(40) NULL AFTER `tipo`,
    ADD COLUMN IF NOT EXISTS `kds_status` ENUM('nao_enviado', 'pendente', 'em_preparo', 'pronto', 'entregue') NOT NULL DEFAULT 'nao_enviado' AFTER `status`;

ALTER TABLE `pedido_itens`
    ADD COLUMN IF NOT EXISTS `acrescimo` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `preco_unitario`,
    ADD COLUMN IF NOT EXISTS `observacao` VARCHAR(255) NULL AFTER `acrescimo`;

-- 004_site_config.sql
-- Migration 004: Configurações dinâmicas da Página Inicial (textos, imagens e seções habilitadas)
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `site_config` (
    `chave` VARCHAR(100) NOT NULL,
    `valor` TEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 005_meu_plano_e_perfis.sql
-- Migration 005: Perfis separados (admin, dono, funcionarios), dados da empresa/logo, limite de licenças e pagamentos de plano
USE `gestao_inteligente`;

ALTER TABLE `usuarios`
    MODIFY COLUMN `perfil` ENUM('admin', 'dono', 'gerente', 'operador', 'entregador') NOT NULL DEFAULT 'operador';

ALTER TABLE `planos`
    ADD COLUMN IF NOT EXISTS `limite_usuarios` INT NOT NULL DEFAULT 3 AFTER `recursos`;

UPDATE `planos` SET `limite_usuarios` = 3 WHERE `nome` = 'Essencial';
UPDATE `planos` SET `limite_usuarios` = 10 WHERE `nome` = 'Profissional';
UPDATE `planos` SET `limite_usuarios` = 999 WHERE `nome` = 'Enterprise';

CREATE TABLE IF NOT EXISTS `empresa` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tipo_pessoa` ENUM('pf', 'pj') NOT NULL DEFAULT 'pj',
    `razao_social` VARCHAR(180) NOT NULL,
    `nome_fantasia` VARCHAR(180) NULL,
    `documento` VARCHAR(20) NOT NULL,
    `email` VARCHAR(180) NULL,
    `telefone` VARCHAR(30) NULL,
    `endereco` VARCHAR(255) NULL,
    `logo` VARCHAR(255) NOT NULL DEFAULT '/assets/images/defaultLoja.png',
    `assinatura_id` BIGINT UNSIGNED NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_empresa_assinatura` FOREIGN KEY (`assinatura_id`) REFERENCES `assinaturas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pagamentos_plano` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assinatura_id` BIGINT UNSIGNED NOT NULL,
    `valor` DECIMAL(10,2) NOT NULL,
    `forma_pagamento` ENUM('pix', 'cartao_credito', 'cartao_debito', 'boleto') NOT NULL DEFAULT 'pix',
    `status` ENUM('pago', 'pendente', 'cancelado') NOT NULL DEFAULT 'pago',
    `referencia` VARCHAR(60) NOT NULL,
    `pago_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pag_assinatura` (`assinatura_id`),
    CONSTRAINT `fk_pag_assinatura` FOREIGN KEY (`assinatura_id`) REFERENCES `assinaturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `usuarios` (`id`, `nome`, `cpf`, `email`, `senha`, `perfil`, `ativo`) VALUES
(4, 'João Comerciante (Dono)', '22233344455', 'dono@gestaointeligente.com', SHA1('dono123'), 'dono', 1);

INSERT IGNORE INTO `empresa` (`id`, `tipo_pessoa`, `razao_social`, `nome_fantasia`, `documento`, `email`, `telefone`, `endereco`, `logo`, `assinatura_id`) VALUES
(1, 'pj', 'Comércio Modelo Gestão Inteligente Ltda', 'Loja GEIN', '12345678000190', 'dono@gestaointeligente.com', '(11) 98765-4321', 'Av. Paulista, 1000 - São Paulo/SP', '/assets/images/defaultLoja.png', 1);

-- 006_mensagens_e_logs.sql
-- Migration 006: Mensagens (Inbox de Contato) e Logs de Auditoria do Sistema
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `mensagens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `remetente_nome` VARCHAR(150) NOT NULL DEFAULT 'Visitante',
    `remetente_email` VARCHAR(180) NOT NULL,
    `assunto` VARCHAR(200) NOT NULL,
    `mensagem` TEXT NOT NULL,
    `lida` TINYINT(1) NOT NULL DEFAULT 0,
    `resposta` TEXT NULL,
    `respondida_em` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mensagens_lida` (`lida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `logs_sistema` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` BIGINT UNSIGNED NULL,
    `usuario_nome` VARCHAR(150) NULL,
    `acao` VARCHAR(80) NOT NULL,
    `modulo` VARCHAR(60) NOT NULL,
    `detalhes` VARCHAR(255) NULL,
    `ip` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_logs_modulo` (`modulo`),
    KEY `idx_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `mensagens` (`id`, `remetente_nome`, `remetente_email`, `assunto`, `mensagem`, `lida`) VALUES
(1, 'Fernanda Lima', 'fernanda@padariacentral.com.br', 'Dúvida sobre Plano Profissional', 'Olá! Gostaria de saber se o plano Profissional inclui KDS e Delivery Kanban para minha lanchonete.', 0);

-- 007_perfis_e_permissoes.sql
-- Migration 007: Sistema de Perfis com Hierarquia e Permissões Pré-Configuradas pelo Super Admin
USE `gestao_inteligente`;

ALTER TABLE `usuarios`
    MODIFY COLUMN `perfil` VARCHAR(40) NOT NULL DEFAULT 'operador';

CREATE TABLE IF NOT EXISTS `perfis_permissoes` (
    `codigo` VARCHAR(40) NOT NULL,
    `nome` VARCHAR(100) NOT NULL,
    `descricao` VARCHAR(255) NULL,
    `nivel` INT NOT NULL DEFAULT 10,
    `atribuivel_lojista` TINYINT(1) NOT NULL DEFAULT 0,
    `permissoes` TEXT NOT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `perfis_permissoes` (`codigo`, `nome`, `descricao`, `nivel`, `atribuivel_lojista`, `permissoes`) VALUES
('admin', 'Super Admin (Plataforma)', 'Controle total sobre a plataforma, perfis, assinaturas, configurações da Home e operação.', 100, 0, '["dashboard","pos","delivery","kds","estoque","ponto","clientes","relatorios","mensagens","meu_plano","usuarios","logs","assinaturas","configuracoes","perfis"]'),
('dono', 'Lojista (Dono do Comércio)', 'Gerencia seu comércio, plano, faturamento e equipe com perfis inferiores definidos pelo Super Admin.', 80, 0, '["dashboard","pos","delivery","kds","estoque","ponto","clientes","relatorios","mensagens","meu_plano","usuarios","logs"]'),
('gerente', 'Gerente de Loja', 'Supervisiona operação completa da loja, estoque, entregas e relatórios.', 50, 1, '["dashboard","pos","delivery","kds","estoque","ponto","clientes","relatorios"]'),
('operador', 'Operador de Caixa (POS)', 'Atua no ponto de venda, atendimento de clientes, consulta de estoque e ponto.', 30, 1, '["dashboard","pos","estoque","ponto","clientes"]'),
('cozinha', 'Cozinha (KDS)', 'Visualiza e gerencia a fila de preparo no monitor KDS e registra ponto.', 25, 1, '["dashboard","kds","ponto"]'),
('entregador', 'Entregador / Motoboy', 'Acompanha entregas no quadro Delivery Kanban e registra ponto.', 20, 1, '["dashboard","delivery","ponto"]')
ON DUPLICATE KEY UPDATE
    `nome` = VALUES(`nome`),
    `descricao` = VALUES(`descricao`),
    `nivel` = VALUES(`nivel`),
    `atribuivel_lojista` = VALUES(`atribuivel_lojista`);

-- 008_caixa_e_fornecedores.sql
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

-- 009_notificacoes_e_integracoes.sql
-- Migration 009: Integrações E-mail SMTP + WhatsApp Evolution API + Central de Notificações
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `integracoes_config` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `escopo` ENUM('plataforma', 'loja') NOT NULL,
    `usar_config_propria` TINYINT(1) NOT NULL DEFAULT 0,
    -- WhatsApp Evolution API
    `whatsapp_ativo` TINYINT(1) NOT NULL DEFAULT 0,
    `evolution_url` VARCHAR(255) NULL,
    `evolution_apikey` VARCHAR(255) NULL,
    `evolution_instance` VARCHAR(120) NULL,
    -- E-mail SMTP
    `email_ativo` TINYINT(1) NOT NULL DEFAULT 0,
    `smtp_host` VARCHAR(180) NULL,
    `smtp_port` INT NOT NULL DEFAULT 587,
    `smtp_seguranca` ENUM('tls', 'ssl', 'none') NOT NULL DEFAULT 'tls',
    `smtp_usuario` VARCHAR(180) NULL,
    `smtp_senha` VARCHAR(255) NULL,
    `smtp_remetente_email` VARCHAR(180) NULL,
    `smtp_remetente_nome` VARCHAR(140) NULL,
    -- Gatilhos de Automação
    `auto_novo_pedido` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_status_pedido` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_delivery_motoboy` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_kds_pronto` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_estoque_baixo` TINYINT(1) NOT NULL DEFAULT 1,
    -- Templates de Mensagens
    `tpl_novo_pedido` TEXT NULL,
    `tpl_status_pedido` TEXT NULL,
    `tpl_delivery_rota` TEXT NULL,
    `tpl_pedido_pronto` TEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_integracoes_escopo` (`escopo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notificacoes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NULL,
    `tipo` VARCHAR(32) NOT NULL DEFAULT 'sistema',
    `titulo` VARCHAR(160) NOT NULL,
    `mensagem` TEXT NOT NULL,
    `link` VARCHAR(255) NULL,
    `lida` TINYINT(1) NOT NULL DEFAULT 0,
    `lida_em` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notif_lida` (`lida`, `created_at`),
    KEY `idx_notif_usuario` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notificacao_disparos` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `canal` ENUM('email', 'whatsapp') NOT NULL,
    `escopo` ENUM('plataforma', 'loja') NOT NULL DEFAULT 'loja',
    `evento` VARCHAR(64) NOT NULL,
    `destinatario` VARCHAR(180) NOT NULL,
    `assunto` VARCHAR(180) NULL,
    `conteudo` TEXT NOT NULL,
    `status` ENUM('enviado', 'erro', 'simulado') NOT NULL DEFAULT 'enviado',
    `resposta_api` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_disp_canal` (`canal`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registros iniciais: Plataforma (Super Admin) e Loja (Lojista individual)
INSERT INTO `integracoes_config` (
    `escopo`, `usar_config_propria`,
    `smtp_remetente_nome`,
    `tpl_novo_pedido`, `tpl_status_pedido`, `tpl_delivery_rota`, `tpl_pedido_pronto`
) VALUES (
    'plataforma', 1,
    'Gestão Inteligente (GEIN)',
    'Olá {cliente}! Recebemos seu pedido *{numero_pedido}* na *{loja}* no valor de *R$ {total}*. Acompanhe as atualizações por aqui!',
    'Olá {cliente}! O status do seu pedido *{numero_pedido}* na *{loja}* foi atualizado para: *{status}*.',
    'Olá {cliente}! Seu pedido *{numero_pedido}* saiu para entrega com *{motoboy}* para o endereço: {endereco}.',
    'Olá {cliente}! Seu pedido *{numero_pedido}* na *{loja}* está *PRONTO*! Bom apetite!'
), (
    'loja', 0,
    'Minha Loja',
    'Olá {cliente}! Recebemos seu pedido *{numero_pedido}* na *{loja}* no valor de *R$ {total}*. Obrigado pela preferência!',
    'Olá {cliente}! Seu pedido *{numero_pedido}* na *{loja}* mudou para: *{status}*.',
    'Olá {cliente}! Seu pedido *{numero_pedido}* saiu para entrega com *{motoboy}* ({endereco}).',
    'Olá {cliente}! Seu pedido *{numero_pedido}* na *{loja}* acabou de ficar *PRONTO*!'
)
ON DUPLICATE KEY UPDATE `escopo` = VALUES(`escopo`);

-- Notificação inicial de boas-vindas na Central
INSERT INTO `notificacoes` (`tipo`, `titulo`, `mensagem`, `link`, `lida`)
SELECT 'sistema', 'Central de Notificações e Integrações ativa', 'Configure seu SMTP de E-mail e WhatsApp Evolution API em Integrações para automatizar avisos de pedidos.', '/integracoes', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `notificacoes` LIMIT 1);

-- 010_lojistas_e_motoboys.sql
-- Migration 010: Gestão Separada de Lojistas, Motoboys e Portal de Entregas/Rotas
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `lojistas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NULL,
    `plano_id` INT UNSIGNED NULL,
    `nome_fantasia` VARCHAR(140) NOT NULL,
    `razao_social` VARCHAR(160) NOT NULL,
    `documento` VARCHAR(24) NOT NULL,
    `responsavel_nome` VARCHAR(120) NOT NULL,
    `email` VARCHAR(140) NOT NULL,
    `telefone` VARCHAR(30) NULL,
    `endereco` VARCHAR(255) NULL,
    `limite_usuarios` INT NOT NULL DEFAULT 10,
    `status` ENUM('ativo', 'trial', 'suspenso', 'cancelado') NOT NULL DEFAULT 'ativo',
    `vencimento` DATE NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lojistas_documento` (`documento`),
    KEY `idx_lojistas_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `motoboys` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NULL,
    `lojista_id` INT UNSIGNED NULL,
    `nome` VARCHAR(120) NOT NULL,
    `cpf` VARCHAR(20) NULL,
    `telefone` VARCHAR(30) NULL,
    `whatsapp` VARCHAR(30) NULL,
    `veiculo` ENUM('moto', 'bicicleta', 'carro', 'a_pe') NOT NULL DEFAULT 'moto',
    `placa` VARCHAR(16) NULL,
    `cnh` VARCHAR(24) NULL,
    `status_disponibilidade` ENUM('disponivel', 'em_rota', 'offline') NOT NULL DEFAULT 'disponivel',
    `taxa_padrao` DECIMAL(10,2) NOT NULL DEFAULT 6.00,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_motoboys_usuario` (`usuario_id`),
    KEY `idx_motoboys_disp` (`status_disponibilidade`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed inicial do Lojista padrão (vinculado ao usuário dono@gestaointeligente.com se existir)
INSERT INTO `lojistas` (`usuario_id`, `plano_id`, `nome_fantasia`, `razao_social`, `documento`, `responsavel_nome`, `email`, `telefone`, `endereco`, `limite_usuarios`, `status`, `vencimento`)
SELECT
    (SELECT id FROM usuarios WHERE perfil = 'dono' ORDER BY id ASC LIMIT 1),
    (SELECT id FROM planos ORDER BY id ASC LIMIT 1),
    'Loja GEIN Matriz',
    'Comércio Inteligente Ltda',
    '11.222.333/0001-81',
    'João Comerciante',
    'dono@gestaointeligente.com',
    '(11) 98888-1010',
    'Av. Paulista, 1000 — Bela Vista, São Paulo/SP',
    10,
    'ativo',
    DATE_ADD(CURDATE(), INTERVAL 30 DAY)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `lojistas` LIMIT 1);

-- Seed inicial do Motoboy padrão (vinculado ao usuário carlos@gestaointeligente.com se existir)
INSERT INTO `motoboys` (`usuario_id`, `lojista_id`, `nome`, `cpf`, `telefone`, `whatsapp`, `veiculo`, `placa`, `status_disponibilidade`, `taxa_padrao`, `ativo`)
SELECT
    u.id,
    (SELECT id FROM lojistas ORDER BY id ASC LIMIT 1),
    u.nome,
    u.cpf,
    '(11) 97777-2233',
    '11977772233',
    'moto',
    'ABC-1D23',
    'disponivel',
    6.00,
    1
FROM usuarios u
WHERE u.perfil = 'entregador'
  AND NOT EXISTS (SELECT 1 FROM motoboys m WHERE m.usuario_id = u.id);

-- 011_caixas_terminais.sql
-- Migration 011: Cadastro de Terminais de Caixa (Caixas) e vínculo nas sessões
USE `gestao_inteligente`;

CREATE TABLE IF NOT EXISTS `caixas_terminais` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(24) NOT NULL,
    `nome` VARCHAR(120) NOT NULL,
    `localizacao` VARCHAR(120) NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_caixas_terminais_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `caixa_sessoes`
    ADD COLUMN IF NOT EXISTS `terminal_id` INT UNSIGNED NULL AFTER `id`,
    ADD COLUMN IF NOT EXISTS `terminal_nome` VARCHAR(120) NULL AFTER `terminal_id`;

INSERT INTO `caixas_terminais` (`codigo`, `nome`, `localizacao`, `ativo`) VALUES
('CX-01', 'Caixa 01 — Balcão Principal', 'Frente de Loja', 1),
('CX-02', 'Caixa 02 — Delivery & Retirada', 'Expedição / Balcão 2', 1),
('CX-03', 'Caixa 03 — Salão / Mesas', 'Área Interna', 1)
ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`);

-- 012_loja_online_config.sql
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

-- 013_produtos_ficha_tecnica.sql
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

-- 014_loja_tema_hero.sql
-- Migration 014: Personalização visual exclusiva da /loja (Background do Hero + 2 Cores / Paleta)
USE `gestao_inteligente`;

ALTER TABLE `empresa`
    ADD COLUMN IF NOT EXISTS `loja_hero_bg` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `loja_paleta` VARCHAR(40) NOT NULL DEFAULT 'gein_verde',
    ADD COLUMN IF NOT EXISTS `loja_cor_primaria` VARCHAR(16) NOT NULL DEFAULT '#3DBFA7',
    ADD COLUMN IF NOT EXISTS `loja_cor_secundaria` VARCHAR(16) NOT NULL DEFAULT '#2ca992';

-- 015_produtos_imagem.sql
-- Migration 015: Adiciona coluna imagem na tabela produtos
USE `gestao_inteligente`;

ALTER TABLE `produtos`
    ADD COLUMN IF NOT EXISTS `imagem` VARCHAR(255) NULL AFTER `preco_venda`;

-- 016_gps_entregas_motoboy.sql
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

-- 017_configuracoes_avancadas_e_cupons.sql
-- 017_configuracoes_avancadas_e_cupons.sql
-- Configurações operacionais avançadas (Horários, Pausa da Loja, Pedido Mínimo, Faixas de Frete,
-- Cupom 58/80mm, Alertas KDS, Pagamentos, Templates) e módulo de Cupons de Desconto.

ALTER TABLE empresa
    ADD COLUMN IF NOT EXISTS loja_pausada TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS loja_horarios_json TEXT NULL,
    ADD COLUMN IF NOT EXISTS loja_pedido_minimo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS loja_tempo_estimado VARCHAR(40) NOT NULL DEFAULT '30–45 min',
    ADD COLUMN IF NOT EXISTS cupom_largura_mm SMALLINT NOT NULL DEFAULT 80,
    ADD COLUMN IF NOT EXISTS cupom_rodape VARCHAR(255) NOT NULL DEFAULT 'Obrigado pela preferência! Volte sempre.',
    ADD COLUMN IF NOT EXISTS cupom_exibir_cnpj TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS pos_imprimir_auto TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS pos_taxa_servico_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS kds_alerta_amarelo_min SMALLINT NOT NULL DEFAULT 15,
    ADD COLUMN IF NOT EXISTS kds_alerta_vermelho_min SMALLINT NOT NULL DEFAULT 30,
    ADD COLUMN IF NOT EXISTS kds_auto_refresh_seg SMALLINT NOT NULL DEFAULT 15,
    ADD COLUMN IF NOT EXISTS pagamentos_habilitados_json TEXT NULL,
    ADD COLUMN IF NOT EXISTS frete_faixas_json TEXT NULL;

ALTER TABLE integracoes_config
    ADD COLUMN IF NOT EXISTS templates_json TEXT NULL;

CREATE TABLE IF NOT EXISTS cupons_desconto (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    descricao VARCHAR(140) NOT NULL,
    tipo ENUM('percentual', 'fixo', 'frete_gratis') NOT NULL DEFAULT 'percentual',
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    pedido_minimo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    limite_usos INT NOT NULL DEFAULT 0 COMMENT '0 = ilimitado',
    usos_atuais INT NOT NULL DEFAULT 0,
    validade DATE NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO cupons_desconto (codigo, descricao, tipo, valor, pedido_minimo, limite_usos, ativo)
VALUES
    ('BEMVINDO10', '10% de desconto na primeira compra online', 'percentual', 10.00, 20.00, 0, 1),
    ('FRETEGRATIS', 'Frete grátis para pedidos acima de R$ 40,00', 'frete_gratis', 0.00, 40.00, 0, 1);

-- 018_consumo_pedidos.sql
-- NULL identifica itens antigos, sem histórico individual de consumo.
ALTER TABLE pedido_itens ADD COLUMN IF NOT EXISTS consumo_json TEXT NULL;
ALTER TABLE pedidoloja ADD COLUMN IF NOT EXISTS cupom_id INT UNSIGNED NULL;

-- 019_acessos.sql
-- Altera apenas o conjunto original de permissões do entregador.
UPDATE perfis_permissoes SET permissoes = '["minhas_entregas","ponto"]'
WHERE codigo = 'entregador' AND permissoes = '["dashboard","delivery","ponto"]';

CREATE TABLE IF NOT EXISTS notificacao_usuario (
    notificacao_id INT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    lida_em DATETIME NULL,
    removida TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (notificacao_id, usuario_id),
    CONSTRAINT fk_nu_notificacao FOREIGN KEY (notificacao_id) REFERENCES notificacoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_nu_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uma loja operacional por base. Não inferir vínculos em bases ambíguas.
ALTER TABLE empresa ADD COLUMN IF NOT EXISTS lojista_id INT UNSIGNED NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS lojista_id INT UNSIGNED NULL;

UPDATE empresa SET lojista_id = (SELECT MIN(id) FROM lojistas)
WHERE lojista_id IS NULL AND (SELECT COUNT(*) FROM lojistas) = 1;

UPDATE usuarios u JOIN lojistas l ON l.usuario_id = u.id
SET u.lojista_id = l.id
WHERE u.perfil = 'dono' AND u.lojista_id IS NULL
AND (SELECT COUNT(*) FROM lojistas x WHERE x.usuario_id = u.id) = 1;

UPDATE usuarios SET lojista_id = (SELECT MIN(id) FROM lojistas)
WHERE lojista_id IS NULL AND perfil NOT IN ('admin','dono')
AND (SELECT COUNT(*) FROM lojistas) = 1;

UPDATE motoboys SET lojista_id = (SELECT MIN(id) FROM lojistas)
WHERE lojista_id IS NULL AND (SELECT COUNT(*) FROM lojistas) = 1;

-- 020_recebimentos.sql
-- Os pedidos anteriores ficam pendentes de conferência. Não inferir pagamentos pelo status da entrega.
ALTER TABLE caixa_sessoes
    ADD COLUMN IF NOT EXISTS total_vendas_vale DECIMAL(12,2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS terminal_aberto INT UNSIGNED AS (IF(status='aberto',terminal_id,NULL)) PERSISTENT,
    ADD COLUMN IF NOT EXISTS operador_aberto INT UNSIGNED AS (IF(status='aberto',usuario_abertura_id,NULL)) PERSISTENT,
    ADD UNIQUE INDEX IF NOT EXISTS uq_terminal_aberto (terminal_aberto),
    ADD UNIQUE INDEX IF NOT EXISTS uq_operador_aberto (operador_aberto);

ALTER TABLE pedidoloja
    MODIFY COLUMN forma_pagamento ENUM('dinheiro','pix','cartao_credito','cartao_debito','vale_refeicao','boleto','online') NOT NULL DEFAULT 'pix',
    ADD COLUMN IF NOT EXISTS caixa_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS pagamento_status ENUM('pendente','parcial','pago','estornado') NOT NULL DEFAULT 'pendente',
    ADD COLUMN IF NOT EXISTS valor_pago DECIMAL(12,2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS pago_em DATETIME NULL,
    ADD INDEX IF NOT EXISTS idx_quitacao (pagamento_status, pago_em);

ALTER TABLE estoque ADD COLUMN IF NOT EXISTS venda_direta TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS pedido_pagamentos (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    pedido_id BIGINT UNSIGNED NOT NULL,
    caixa_id INT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    forma_pagamento ENUM('dinheiro','pix','cartao_credito','cartao_debito','vale_refeicao') NOT NULL,
    valor DECIMAL(12,2) NOT NULL,
    estorno_de BIGINT UNSIGNED NULL UNIQUE,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pg_pedido FOREIGN KEY (pedido_id) REFERENCES pedidoloja(id),
    CONSTRAINT fk_pg_caixa FOREIGN KEY (caixa_id) REFERENCES caixa_sessoes(id),
    CONSTRAINT fk_pg_origem FOREIGN KEY (estorno_de) REFERENCES pedido_pagamentos(id),
    CONSTRAINT chk_pg_sinal CHECK ((valor > 0 AND estorno_de IS NULL) OR (valor < 0 AND estorno_de IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS operacoes_pdv (
    chave CHAR(64) PRIMARY KEY,
    criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 021_estoque.sql
-- A quantidade existente permanece na unidade original, sem atribuição artificial de lote.
ALTER TABLE estoque
    ADD COLUMN IF NOT EXISTS unidade VARCHAR(12) NOT NULL DEFAULT 'un',
    MODIFY quantidade DECIMAL(18,6) NOT NULL DEFAULT 0,
    MODIFY estoque_minimo DECIMAL(18,6) NOT NULL DEFAULT 5,
    MODIFY custo_medio DECIMAL(16,6) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS estoque_lotes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    produto_id BIGINT UNSIGNED NOT NULL,
    codigo VARCHAR(64) NOT NULL,
    validade DATE NULL,
    quantidade DECIMAL(18,6) NOT NULL DEFAULT 0 CHECK (quantidade >= 0),
    UNIQUE KEY uq_lote_produto (produto_id,codigo),
    KEY idx_validade (validade),
    FOREIGN KEY (produto_id) REFERENCES estoque(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS compras (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fornecedor_id INT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    status ENUM('aberta','parcial','recebida','cancelada') NOT NULL DEFAULT 'aberta',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS compra_itens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    compra_id BIGINT UNSIGNED NOT NULL,
    produto_id BIGINT UNSIGNED NOT NULL,
    quantidade DECIMAL(18,6) NOT NULL,
    recebido DECIMAL(18,6) NOT NULL DEFAULT 0,
    custo DECIMAL(16,6) NOT NULL,
    FOREIGN KEY (compra_id) REFERENCES compras(id),
    FOREIGN KEY (produto_id) REFERENCES estoque(id),
    CHECK (quantidade > 0 AND recebido BETWEEN 0 AND quantidade AND custo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE estoque_movimentacoes
    MODIFY tipo ENUM('entrada','saida','ajuste','perda') NOT NULL,
    MODIFY quantidade DECIMAL(18,6) NOT NULL,
    MODIFY valor_unitario DECIMAL(16,6) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS lote_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS pedido_item_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS compra_item_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS saldo_anterior DECIMAL(18,6) NULL,
    ADD COLUMN IF NOT EXISTS saldo_final DECIMAL(18,6) NULL,
    ADD INDEX IF NOT EXISTS idx_consumo_item (pedido_item_id, produto_id);

-- 022_financeiro.sql
CREATE TABLE IF NOT EXISTS financeiro_contas (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    tipo ENUM('receita','fixa','variavel','compra') NOT NULL,
    descricao VARCHAR(200) NOT NULL,
    valor DECIMAL(14,2) NOT NULL CHECK (valor > 0),
    vencimento DATE NOT NULL,
    movimento_id BIGINT UNSIGNED UNIQUE,
    usuario_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelado_por BIGINT UNSIGNED NULL,
    cancelado_em DATETIME NULL,
    INDEX idx_vencimento (vencimento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS financeiro_baixas (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    valor DECIMAL(14,2) NOT NULL CHECK (valor > 0),
    forma VARCHAR(30) NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conta_id) REFERENCES financeiro_contas(id),
    INDEX idx_baixa_data (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS financeiro_conciliacoes (
    origem ENUM('pedido','conta') NOT NULL,
    movimento_id BIGINT UNSIGNED NOT NULL,
    referencia VARCHAR(100) NOT NULL UNIQUE,
    usuario_id BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (origem,movimento_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO financeiro_contas (tipo,descricao,valor,vencimento,movimento_id,usuario_id,criado_em)
SELECT 'compra', CONCAT('Compra #',c.id,' · ',f.razao_social), ROUND(m.quantidade*m.valor_unitario,2),
       DATE(m.created_at),m.id,m.usuario_id,m.created_at
FROM estoque_movimentacoes m JOIN compra_itens i ON i.id=m.compra_item_id
JOIN compras c ON c.id=i.compra_id JOIN fornecedores f ON f.id=c.fornecedor_id
LEFT JOIN financeiro_contas a ON a.movimento_id=m.id
WHERE a.id IS NULL AND m.tipo='entrada' AND ROUND(m.quantidade*m.valor_unitario,2)>0;

UPDATE perfis_permissoes SET permissoes=JSON_ARRAY_APPEND(permissoes,'$','financeiro')
WHERE codigo='dono' AND JSON_TYPE(permissoes)='ARRAY' AND JSON_CONTAINS(permissoes,'"financeiro"')=0;

-- 023_automacao.sql
CREATE TABLE IF NOT EXISTS pix_cobrancas (
    chave CHAR(32) PRIMARY KEY,
    pedido_id BIGINT UNSIGNED NOT NULL,
    operador_id BIGINT UNSIGNED NOT NULL,
    email_hash CHAR(64) NOT NULL,
    valor DECIMAL(12,2) NOT NULL CHECK (valor > 0),
    provedor_id VARCHAR(50) UNIQUE,
    estado ENUM('criando','pendente','pago','cancelado') NOT NULL,
    ativo BIGINT UNSIGNED AS (IF(estado IN ('criando','pendente'),pedido_id,NULL)) PERSISTENT,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pix_ativo (ativo),
    FOREIGN KEY (pedido_id) REFERENCES pedidoloja(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 024_pagamentos.sql
CREATE TABLE IF NOT EXISTS gateway_config (
    conta VARCHAR(60) PRIMARY KEY,
    opcoes TEXT NOT NULL,
    alterado_por BIGINT UNSIGNED NOT NULL,
    atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gateway_cobrancas (
    chave CHAR(32) PRIMARY KEY,
    provedor VARCHAR(32) NOT NULL,
    conta VARCHAR(60) NOT NULL,
    ambiente ENUM('teste','producao') NOT NULL,
    recebedor VARCHAR(64) NOT NULL,
    finalidade ENUM('venda','plano') NOT NULL,
    alvo BIGINT UNSIGNED NOT NULL,
    lojista_id INT UNSIGNED NOT NULL,
    plano_id BIGINT UNSIGNED NULL,
    assinatura_id BIGINT UNSIGNED NULL,
    pagador_hash CHAR(64) NULL,
    iniciado BIGINT NULL,
    canal ENUM('pix','checkout','recorrente') NOT NULL,
    valor DECIMAL(12,2) NOT NULL CHECK (valor > 0),
    descricao VARCHAR(180) NOT NULL,
    estado ENUM('criando','pendente','analise','pago','expirado','cancelado','revisao','simulado') NOT NULL,
    reserva VARCHAR(90) AS (IF(estado IN ('criando','pendente','analise','revisao'),CONCAT(finalidade,'-',alvo),NULL)) PERSISTENT,
    identificador VARCHAR(120) NULL,
    pagamento VARCHAR(80) NULL,
    meio VARCHAR(50) NULL,
    link TEXT NULL,
    codigo TEXT NULL,
    imagem MEDIUMTEXT NULL,
    criado BIGINT NOT NULL,
    limite BIGINT NOT NULL,
    vencimento BIGINT NOT NULL,
    proxima BIGINT NOT NULL,
    tentativas INT NOT NULL DEFAULT 0,
    motivo VARCHAR(120) NULL,
    liquidado_em DATETIME NULL,
    UNIQUE KEY uq_reserva (reserva),
    UNIQUE KEY uq_pg (provedor,conta,ambiente,pagamento),
    KEY idx_processar (estado,proxima)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gateway_eventos (
    chave CHAR(64) PRIMARY KEY,
    provedor VARCHAR(32) NOT NULL,
    conta VARCHAR(60) NOT NULL,
    ambiente VARCHAR(12) NOT NULL,
    pagamento VARCHAR(80) NOT NULL,
    estado VARCHAR(24) NOT NULL DEFAULT 'recebido',
    referencia CHAR(32) NULL,
    tentativas INT NOT NULL DEFAULT 0,
    proxima BIGINT NOT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_eventos (estado,proxima)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pedido_pagamentos
    MODIFY caixa_id INT UNSIGNED NULL,
    MODIFY usuario_id BIGINT UNSIGNED NULL,
    MODIFY forma_pagamento ENUM('dinheiro','pix','cartao_credito','cartao_debito','vale_refeicao','boleto','online') NOT NULL,
    ADD COLUMN IF NOT EXISTS cobranca CHAR(32) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_cobranca (cobranca);

ALTER TABLE pedidoloja
    MODIFY forma_pagamento ENUM('dinheiro','pix','cartao_credito','cartao_debito','vale_refeicao','boleto','online') NOT NULL DEFAULT 'pix',
    ADD COLUMN IF NOT EXISTS aguarda_gateway TINYINT NOT NULL DEFAULT 0;

ALTER TABLE pagamentos_plano
    MODIFY forma_pagamento ENUM('pix','cartao_credito','cartao_debito','boleto','online') NOT NULL DEFAULT 'pix';

-- 025_recorrencia.sql
ALTER TABLE gateway_eventos
    ADD COLUMN IF NOT EXISTS topico VARCHAR(40) NOT NULL DEFAULT 'payment';

CREATE TABLE IF NOT EXISTS gateway_recorrencias (
    chave CHAR(32) PRIMARY KEY,
    lojista_id INT UNSIGNED NOT NULL,
    assinatura_id BIGINT UNSIGNED NULL,
    plano_id BIGINT UNSIGNED NOT NULL,
    valor DECIMAL(12,2) NOT NULL CHECK (valor>0),
    ambiente ENUM('teste','producao') NOT NULL,
    recebedor VARCHAR(64) NOT NULL,
    contrato VARCHAR(80) NULL UNIQUE,
    estado VARCHAR(24) NOT NULL DEFAULT 'criando',
    ativo INT UNSIGNED AS (IF(estado='cancelled',NULL,lojista_id)) PERSISTENT,
    link TEXT NULL,
    proximo_debito VARCHAR(48) NULL,
    proxima BIGINT NOT NULL DEFAULT 0,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_assinante (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE gateway_cobrancas
    MODIFY canal ENUM('pix','checkout','recorrente') NOT NULL,
    ADD COLUMN IF NOT EXISTS recorrencia CHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS fatura VARCHAR(80) NULL,
    ADD COLUMN IF NOT EXISTS periodo_anterior TEXT NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_fatura (recorrencia,fatura);

CREATE TABLE IF NOT EXISTS gateway_reembolsos (
    chave CHAR(32) PRIMARY KEY,
    operacao CHAR(32) NOT NULL UNIQUE,
    usuario_id BIGINT UNSIGNED NULL,
    valor DECIMAL(12,2) NOT NULL CHECK (valor>0),
    externo VARCHAR(80) NULL,
    estado ENUM('solicitado','aguardando','confirmado','revisao') NOT NULL DEFAULT 'solicitado',
    proxima BIGINT NOT NULL DEFAULT 0,
    tentativas INT NOT NULL DEFAULT 0,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    confirmado_em DATETIME NULL,
    INDEX idx_reembolso (estado,proxima),
    FOREIGN KEY (chave) REFERENCES gateway_cobrancas(chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 026_parciais.sql
ALTER TABLE gateway_reembolsos
    ADD INDEX IF NOT EXISTS idx_reembolso_chave(chave),
    DROP PRIMARY KEY, ADD PRIMARY KEY(operacao);

ALTER TABLE pedido_pagamentos
    ADD INDEX IF NOT EXISTS idx_origem(estorno_de),
    DROP INDEX IF EXISTS estorno_de,
    ADD COLUMN IF NOT EXISTS reembolso CHAR(32) NOT NULL DEFAULT '',
    ADD UNIQUE INDEX IF NOT EXISTS uq_estorno_origem(estorno_de,reembolso);

ALTER TABLE pedidoloja ADD COLUMN IF NOT EXISTS reembolsado DECIMAL(12,2) NOT NULL DEFAULT 0;

-- 027_central.sql
ALTER TABLE gateway_cobrancas
    ADD COLUMN IF NOT EXISTS taxas DECIMAL(12,2) NULL,
    ADD COLUMN IF NOT EXISTS liquido DECIMAL(12,2) NULL,
    ADD COLUMN IF NOT EXISTS situacao_mp VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS conciliar_em BIGINT NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_extrato(conta,ambiente,liquidado_em);

CREATE TABLE IF NOT EXISTS gateway_disputas (
    chave CHAR(32) NOT NULL,
    tipo VARCHAR(20) NOT NULL,
    caso VARCHAR(64) NOT NULL,
    situacao VARCHAR(60) NOT NULL,
    motivo VARCHAR(200) NULL,
    prazo VARCHAR(50) NULL,
    atualizado DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY(chave,tipo,caso),
    FOREIGN KEY(chave) REFERENCES gateway_cobrancas(chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gateway_atrasos (
    recorrencia CHAR(32) NOT NULL,
    fatura VARCHAR(64) NOT NULL,
    motivo VARCHAR(100) NOT NULL,
    tentativa VARCHAR(50) NULL,
    inicio DATETIME DEFAULT CURRENT_TIMESTAMP,
    recuperado DATETIME NULL,
    avisos INT NOT NULL DEFAULT 0,
    proxima BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY(recorrencia,fatura),
    FOREIGN KEY(recorrencia) REFERENCES gateway_recorrencias(chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE gateway_atrasos
    ADD COLUMN IF NOT EXISTS tentativas INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS situacao VARCHAR(40) NULL;

-- 028_regua.sql
ALTER TABLE lojistas ADD COLUMN IF NOT EXISTS suspenso_regua TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE assinaturas ADD COLUMN IF NOT EXISTS suspensa_regua TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS gateway_regua (
    id TINYINT PRIMARY KEY,
    email TINYINT NOT NULL DEFAULT 0,
    whatsapp TINYINT NOT NULL DEFAULT 0,
    suspender TINYINT NOT NULL DEFAULT 0,
    tolerancia TINYINT UNSIGNED NOT NULL DEFAULT 5,
    antecedencia TINYINT UNSIGNED NOT NULL DEFAULT 3
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO gateway_regua(id) VALUES (1);

CREATE TABLE IF NOT EXISTS gateway_lembretes (
    loja INT UNSIGNED NOT NULL,
    vencimento DATE NOT NULL,
    etapa VARCHAR(20) NOT NULL,
    canal VARCHAR(15) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'pendente',
    tentativas INT NOT NULL DEFAULT 0,
    proxima BIGINT NOT NULL DEFAULT 0,
    atualizado DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY(loja,vencimento,etapa,canal),
    INDEX fila(estado,proxima)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 029_saas.sql
ALTER TABLE gateway_cobrancas
    ADD COLUMN IF NOT EXISTS mensalidade DECIMAL(12,2) NULL,
    ADD COLUMN IF NOT EXISTS proporcional_ate DATE NULL,
    ADD COLUMN IF NOT EXISTS plano_origem BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS promocao VARCHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS desconto_plano DECIMAL(12,2) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS saas_cupons (
    codigo VARCHAR(32) PRIMARY KEY,
    percentual INT NOT NULL CHECK (percentual BETWEEN 1 AND 99),
    validade DATE NOT NULL,
    ativo TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_ciclos (
    loja INT UNSIGNED PRIMARY KEY,
    teste_ate DATE NULL,
    acao VARCHAR(20) NULL,
    destino BIGINT UNSIGNED NULL,
    efetivar DATE NULL,
    encerrado DATE NULL,
    INDEX agenda(efetivar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_base (
    mes DATE NOT NULL,
    loja INT UNSIGNED NOT NULL,
    valor DECIMAL(12,2) NOT NULL,
    cancelou DATE NULL,
    PRIMARY KEY(mes,loja)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS saas_meses (
    mes DATE PRIMARY KEY,
    capturado DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 030_recursos.sql
ALTER TABLE planos
    ADD COLUMN IF NOT EXISTS limite_produtos INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS limite_pedidos INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS limite_filiais INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS limite_armazenamento INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS modulos TEXT NULL;

CREATE TABLE IF NOT EXISTS filiais (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lojista_id INT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    endereco VARCHAR(240) NOT NULL,
    UNIQUE KEY unidade(lojista_id,nome),
    FOREIGN KEY(lojista_id) REFERENCES lojistas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 031_rede.sql
CREATE OR REPLACE FUNCTION gein_unidade() RETURNS BIGINT UNSIGNED NOT DETERMINISTIC NO SQL SQL SECURITY INVOKER RETURN COALESCE(@gein_uo,0);

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE gateway_cobrancas ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE filiais ADD COLUMN IF NOT EXISTS ativa TINYINT NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS rede_transferencias (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    operacao CHAR(32) NOT NULL UNIQUE,
    loja INT UNSIGNED NOT NULL,
    origem BIGINT UNSIGNED NOT NULL,
    destino BIGINT UNSIGNED NOT NULL,
    sku VARCHAR(60) NOT NULL,
    quantidade DECIMAL(18,6) NOT NULL,
    custo DECIMAL(16,6) NOT NULL,
    usuario BIGINT UNSIGNED NOT NULL,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rede_acessos (
    usuario BIGINT UNSIGNED NOT NULL,
    unidade BIGINT UNSIGNED NOT NULL,
    modulos TEXT NOT NULL,
    PRIMARY KEY(usuario,unidade),
    FOREIGN KEY(usuario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rede_chamados (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loja INT UNSIGNED NOT NULL,
    unidade BIGINT UNSIGNED NOT NULL,
    texto VARCHAR(1200) NOT NULL,
    resposta VARCHAR(1200) NULL,
    atendente BIGINT UNSIGNED NULL,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    respondido DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE caixa_movimentacoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_caixa_movimentacoes BEFORE INSERT ON caixa_movimentacoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_caixa_movimentacoes AS SELECT * FROM caixa_movimentacoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE caixa_sessoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_caixa_sessoes BEFORE INSERT ON caixa_sessoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_caixa_sessoes AS SELECT * FROM caixa_sessoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE caixas_terminais ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uq_caixas_terminais_codigo,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,codigo);
CREATE OR REPLACE TRIGGER gein_caixas_terminais BEFORE INSERT ON caixas_terminais FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_caixas_terminais AS SELECT * FROM caixas_terminais WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE clientes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uk_clientes_documento,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,documento);
CREATE OR REPLACE TRIGGER gein_clientes BEFORE INSERT ON clientes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_clientes AS SELECT * FROM clientes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE compra_itens ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_compra_itens BEFORE INSERT ON compra_itens FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_compra_itens AS SELECT * FROM compra_itens WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE compras ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_compras BEFORE INSERT ON compras FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_compras AS SELECT * FROM compras WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE cupons_desconto ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS codigo,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,codigo);
CREATE OR REPLACE TRIGGER gein_cupons_desconto BEFORE INSERT ON cupons_desconto FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_cupons_desconto AS SELECT * FROM cupons_desconto WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE estoque ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uk_estoque_sku,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,sku);
CREATE OR REPLACE TRIGGER gein_estoque BEFORE INSERT ON estoque FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_estoque AS SELECT * FROM estoque WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE estoque_lotes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_estoque_lotes BEFORE INSERT ON estoque_lotes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_estoque_lotes AS SELECT * FROM estoque_lotes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE estoque_movimentacoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_estoque_movimentacoes BEFORE INSERT ON estoque_movimentacoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_estoque_movimentacoes AS SELECT * FROM estoque_movimentacoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE financeiro_baixas ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_financeiro_baixas BEFORE INSERT ON financeiro_baixas FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_financeiro_baixas AS SELECT * FROM financeiro_baixas WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE financeiro_conciliacoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS referencia,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,referencia);
CREATE OR REPLACE TRIGGER gein_financeiro_conciliacoes BEFORE INSERT ON financeiro_conciliacoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_financeiro_conciliacoes AS SELECT * FROM financeiro_conciliacoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE financeiro_contas ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_financeiro_contas BEFORE INSERT ON financeiro_contas FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_financeiro_contas AS SELECT * FROM financeiro_contas WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE fornecedores ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uq_fornecedores_cnpj,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,cnpj);
CREATE OR REPLACE TRIGGER gein_fornecedores BEFORE INSERT ON fornecedores FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_fornecedores AS SELECT * FROM fornecedores WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE logs_sistema ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_logs_sistema BEFORE INSERT ON logs_sistema FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_logs_sistema AS SELECT * FROM logs_sistema WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE mensagens ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_mensagens BEFORE INSERT ON mensagens FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_mensagens AS SELECT * FROM mensagens WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE motoboys ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_motoboys BEFORE INSERT ON motoboys FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_motoboys AS SELECT * FROM motoboys WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE notificacao_disparos ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_notificacao_disparos BEFORE INSERT ON notificacao_disparos FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_notificacao_disparos AS SELECT * FROM notificacao_disparos WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE notificacao_usuario ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_notificacao_usuario BEFORE INSERT ON notificacao_usuario FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_notificacao_usuario AS SELECT * FROM notificacao_usuario WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE notificacoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_notificacoes BEFORE INSERT ON notificacoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_notificacoes AS SELECT * FROM notificacoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE pedido_itens ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_pedido_itens BEFORE INSERT ON pedido_itens FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_pedido_itens AS SELECT * FROM pedido_itens WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE pedido_pagamentos ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_pedido_pagamentos BEFORE INSERT ON pedido_pagamentos FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_pedido_pagamentos AS SELECT * FROM pedido_pagamentos WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE pedidoloja ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_pedidoloja BEFORE INSERT ON pedidoloja FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_pedidoloja AS SELECT * FROM pedidoloja WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE pix_cobrancas ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_pix_cobrancas BEFORE INSERT ON pix_cobrancas FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_pix_cobrancas AS SELECT * FROM pix_cobrancas WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE produto_componentes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_produto_componentes BEFORE INSERT ON produto_componentes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_produto_componentes AS SELECT * FROM produto_componentes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE produtos ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uq_produtos_sku,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,sku);
CREATE OR REPLACE TRIGGER gein_produtos BEFORE INSERT ON produtos FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_produtos AS SELECT * FROM produtos WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE registros_ponto ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_registros_ponto BEFORE INSERT ON registros_ponto FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_registros_ponto AS SELECT * FROM registros_ponto WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

INSERT IGNORE INTO perfis_permissoes(codigo,nome,nivel,atribuivel_lojista,permissoes)
VALUES ('suporte_gein','Suporte da plataforma',90,0,'[]');

CREATE OR REPLACE SQL SECURITY INVOKER VIEW uo_usuarios AS SELECT * FROM usuarios u
WHERE u.perfil NOT IN ('admin','suporte_gein') AND u.lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)
AND (u.perfil='dono' OR u.unidade_id=gein_unidade() OR EXISTS
(SELECT 1 FROM rede_acessos r WHERE r.usuario=u.id AND r.unidade=gein_unidade()));
ALTER TABLE assinaturas MODIFY cliente_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS lojista_id INT UNSIGNED NULL,
    ADD INDEX IF NOT EXISTS idx_contrato_lojista(lojista_id);
UPDATE assinaturas a JOIN empresa e ON e.assinatura_id=a.id
    SET a.lojista_id=e.lojista_id,a.cliente_id=NULL
    WHERE a.lojista_id IS NULL AND e.lojista_id IS NOT NULL;

-- 032_painel_saas.sql
CREATE TABLE IF NOT EXISTS painel_fila (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa VARCHAR(32) NOT NULL,
    url VARCHAR(255) NOT NULL,
    dados TEXT NULL,
    estado ENUM('pendente','processando','concluido','falhou') NOT NULL DEFAULT 'pendente',
    autor BIGINT UNSIGNED NOT NULL,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX(estado,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS painel_suporte (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa VARCHAR(32) NOT NULL,
    atendente BIGINT UNSIGNED NOT NULL,
    autor BIGINT UNSIGNED NOT NULL,
    motivo VARCHAR(240) NOT NULL,
    expira DATETIME NOT NULL,
    revogado DATETIME NULL,
    INDEX(atendente,expira)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS painel_eventos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa VARCHAR(32) NOT NULL,
    autor BIGINT UNSIGNED NOT NULL,
    evento VARCHAR(300) NOT NULL,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 033_guia.sql
CREATE TABLE IF NOT EXISTS guia_progresso (
    usuario_id BIGINT UNSIGNED NOT NULL,
    unidade_id BIGINT UNSIGNED NOT NULL,
    etapa VARCHAR(20) NOT NULL,
    estado ENUM('feito','pulado','conferido','pendente','aberto','fechado') NOT NULL,
    atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id,unidade_id,etapa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 034_rascunhos.sql
CREATE TABLE IF NOT EXISTS cadastro_rascunhos (
    usuario_id BIGINT UNSIGNED NOT NULL,
    unidade_id BIGINT UNSIGNED NOT NULL,
    cadastro VARCHAR(80) NOT NULL,
    versao CHAR(32) NOT NULL,
    dados MEDIUMTEXT NOT NULL,
    atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id, unidade_id, cadastro),
    INDEX (atualizado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 035_lembretes.sql
ALTER TABLE cadastro_rascunhos ADD COLUMN IF NOT EXISTS lembrar_em DATETIME NULL;

-- 036_jornada.sql
CREATE TABLE IF NOT EXISTS ponto_pausas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    turno BIGINT UNSIGNED NOT NULL,
    tipo ENUM('intervalo','pausa') NOT NULL,
    inicio DATETIME NOT NULL,
    fim DATETIME NULL,
    aberto_por BIGINT UNSIGNED NOT NULL,
    fechado_por BIGINT UNSIGNED NULL,
    INDEX (turno,fim),
    FOREIGN KEY (turno) REFERENCES registros_ponto(id) ON DELETE CASCADE,
    CHECK (fim IS NULL OR fim>=inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ponto_jornadas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unidade_id BIGINT UNSIGNED NOT NULL,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    desde DATE NOT NULL,
    semana TEXT NOT NULL,
    destino ENUM('banco','separado') NOT NULL,
    autor BIGINT UNSIGNED NOT NULL,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (unidade_id,colaborador_id,desde,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ponto_ajustes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unidade_id BIGINT UNSIGNED NOT NULL,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    dia DATE NOT NULL,
    minutos INT NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    autor BIGINT UNSIGNED NOT NULL,
    operacao CHAR(32) NOT NULL UNIQUE,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (unidade_id,colaborador_id,dia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 037_folha.sql
CREATE TABLE IF NOT EXISTS folha_parametros (
    unidade_id BIGINT UNSIGNED NOT NULL,
    mes CHAR(7) NOT NULL,
    pessoa BIGINT UNSIGNED NOT NULL,
    dados MEDIUMTEXT NOT NULL,
    autor BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (unidade_id,mes,pessoa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS folha_fechamentos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unidade_id BIGINT UNSIGNED NOT NULL,
    mes CHAR(7) NOT NULL,
    resumo LONGTEXT NOT NULL,
    autor BIGINT UNSIGNED NOT NULL,
    fechado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reaberto_em DATETIME NULL,
    reaberto_por BIGINT UNSIGNED NULL,
    motivo VARCHAR(255) NULL,
    INDEX (unidade_id,mes,reaberto_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 038_pessoal.sql
CREATE TABLE IF NOT EXISTS pessoal_eventos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 unidade_id INT UNSIGNED NOT NULL, pessoa INT UNSIGNED NOT NULL,
 tipo VARCHAR(30) NOT NULL, descricao VARCHAR(180) NOT NULL,
 inicio DATE NOT NULL, fim DATE NULL, valor DECIMAL(12,2) NULL,
 arquivo MEDIUMBLOB NULL, autor INT UNSIGNED NOT NULL,
 criado DATETIME DEFAULT CURRENT_TIMESTAMP, cancelado DATETIME NULL, cancelador INT UNSIGNED NULL,
 INDEX pessoa_eventos(unidade_id,pessoa,tipo,cancelado)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS fiscal_notas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 unidade_id INT UNSIGNED NOT NULL, pedido INT UNSIGNED NOT NULL,
 chave CHAR(44) NOT NULL UNIQUE, ambiente TINYINT NOT NULL,
 xml MEDIUMBLOB NOT NULL, autor INT UNSIGNED NOT NULL, criado DATETIME DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY venda(unidade_id,pedido,ambiente)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fiscal_envios (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 unidade_id INT UNSIGNED NOT NULL, pedido INT UNSIGNED NOT NULL,
 chave CHAR(44) NOT NULL UNIQUE, ambiente TINYINT NOT NULL,
 assinado MEDIUMBLOB NOT NULL, resposta MEDIUMBLOB NULL,
 autor INT UNSIGNED NOT NULL, criado DATETIME DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY envio(unidade_id,pedido,ambiente)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS entrega_posicao (
 pedido INT UNSIGNED PRIMARY KEY, unidade_id INT UNSIGNED NOT NULL,
 usuario INT UNSIGNED NOT NULL, lat DECIMAL(9,6) NOT NULL, lng DECIMAL(9,6) NOT NULL,
 atualizado DATETIME NOT NULL, INDEX unidade_posicao(unidade_id,atualizado)
) ENGINE=InnoDB;

-- 039_cursos.sql
ALTER TABLE pessoal_eventos
    ADD COLUMN IF NOT EXISTS instituicao VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS minutos INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS competencias VARCHAR(500) NULL,
    ADD COLUMN IF NOT EXISTS codigo_certificado VARCHAR(180) NULL,
    ADD COLUMN IF NOT EXISTS renovado_de BIGINT UNSIGNED NULL,
    ADD INDEX IF NOT EXISTS cursos_validade (unidade_id,tipo,cancelado,fim),
    ADD INDEX IF NOT EXISTS cursos_renovacao (renovado_de);

-- 040_avisos_cursos.sql
CREATE TABLE IF NOT EXISTS cursos_avisos (
 unidade_id BIGINT UNSIGNED PRIMARY KEY,
 dados TEXT NOT NULL,
 autor INT UNSIGNED NOT NULL,
 atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cursos_disparos (
 unidade_id BIGINT UNSIGNED NOT NULL,
 curso BIGINT UNSIGNED NOT NULL,
 usuario INT UNSIGNED NOT NULL,
 canal VARCHAR(10) NOT NULL,
 etapa INT NOT NULL,
 estado VARCHAR(20) NOT NULL,
 tentativas INT NOT NULL DEFAULT 1,
 atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (unidade_id,curso,usuario,canal,etapa),
 INDEX recentes(unidade_id,atualizado)
) ENGINE=InnoDB;

-- 041_acessos.sql
CREATE TABLE IF NOT EXISTS rede_historico (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 loja BIGINT UNSIGNED NOT NULL, unidade BIGINT UNSIGNED NOT NULL,
 usuario BIGINT UNSIGNED NOT NULL, autor BIGINT UNSIGNED NOT NULL,
 acao VARCHAR(16) NOT NULL, antes TEXT NOT NULL, depois TEXT NOT NULL,
 criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX historico_loja(loja,id)
) ENGINE=InnoDB;

-- 042_cargos.sql
CREATE TABLE IF NOT EXISTS rede_cargos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, loja BIGINT UNSIGNED NOT NULL,
 unidade BIGINT UNSIGNED NOT NULL, nome VARCHAR(80) NOT NULL, modulos TEXT NOT NULL,
 UNIQUE KEY cargo_local(loja,unidade,nome)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rede_temporarios (
 usuario BIGINT UNSIGNED NOT NULL, unidade BIGINT UNSIGNED NOT NULL,
 modulos TEXT NOT NULL, ate DATE NOT NULL, PRIMARY KEY(usuario,unidade),
 FOREIGN KEY(usuario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE OR REPLACE SQL SECURITY INVOKER VIEW rede_efetivos AS
 SELECT usuario,unidade,CONVERT(modulos USING utf8mb4) COLLATE utf8mb4_unicode_ci AS modulos,ate FROM rede_temporarios WHERE ate>=CURDATE()
 UNION ALL
 SELECT a.usuario,a.unidade,CONVERT(a.modulos USING utf8mb4) COLLATE utf8mb4_unicode_ci,NULL FROM rede_acessos a WHERE NOT EXISTS
 (SELECT 1 FROM rede_temporarios t WHERE t.usuario=a.usuario AND t.unidade=a.unidade AND t.ate>=CURDATE());
CREATE OR REPLACE SQL SECURITY INVOKER VIEW uo_usuarios AS SELECT * FROM usuarios u
WHERE u.perfil NOT IN ('admin','suporte_gein') AND u.lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)
AND (u.perfil='dono' OR u.unidade_id=gein_unidade() OR EXISTS
(SELECT 1 FROM rede_efetivos r WHERE r.usuario=u.id AND r.unidade=gein_unidade()));
