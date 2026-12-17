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
