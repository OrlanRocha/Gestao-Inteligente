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
