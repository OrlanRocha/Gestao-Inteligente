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
