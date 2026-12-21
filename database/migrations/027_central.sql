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
