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
