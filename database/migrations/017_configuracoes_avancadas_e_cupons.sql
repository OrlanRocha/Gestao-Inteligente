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
