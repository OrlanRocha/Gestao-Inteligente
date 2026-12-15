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
