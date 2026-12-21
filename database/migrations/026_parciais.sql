ALTER TABLE gateway_reembolsos
    ADD INDEX IF NOT EXISTS idx_reembolso_chave(chave),
    DROP PRIMARY KEY, ADD PRIMARY KEY(operacao);

ALTER TABLE pedido_pagamentos
    ADD INDEX IF NOT EXISTS idx_origem(estorno_de),
    DROP INDEX IF EXISTS estorno_de,
    ADD COLUMN IF NOT EXISTS reembolso CHAR(32) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_devolucao(reembolso),
    ADD COLUMN IF NOT EXISTS origem_manual BIGINT UNSIGNED AS (IF(reembolso IS NULL,estorno_de,NULL)) PERSISTENT,
    ADD UNIQUE INDEX IF NOT EXISTS uq_manual(origem_manual);

ALTER TABLE pedidoloja ADD COLUMN IF NOT EXISTS reembolsado DECIMAL(12,2) NOT NULL DEFAULT 0;
