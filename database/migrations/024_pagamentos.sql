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
