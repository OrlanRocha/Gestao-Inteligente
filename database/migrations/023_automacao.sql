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
