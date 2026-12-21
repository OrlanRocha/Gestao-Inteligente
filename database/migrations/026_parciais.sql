ALTER TABLE gateway_reembolsos
    ADD INDEX IF NOT EXISTS idx_reembolso_chave(chave),
    DROP PRIMARY KEY, ADD PRIMARY KEY(operacao);

ALTER TABLE pedido_pagamentos
    ADD INDEX IF NOT EXISTS idx_origem(estorno_de),
    DROP INDEX IF EXISTS estorno_de,
    ADD COLUMN IF NOT EXISTS reembolso CHAR(32) NOT NULL DEFAULT '',
    ADD UNIQUE INDEX IF NOT EXISTS uq_estorno_origem(estorno_de,reembolso);

ALTER TABLE pedidoloja ADD COLUMN IF NOT EXISTS reembolsado DECIMAL(12,2) NOT NULL DEFAULT 0;
