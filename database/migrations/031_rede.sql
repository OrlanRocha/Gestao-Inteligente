CREATE OR REPLACE FUNCTION gein_unidade() RETURNS BIGINT UNSIGNED NOT DETERMINISTIC NO SQL SQL SECURITY INVOKER RETURN COALESCE(@gein_uo,0);

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE gateway_cobrancas ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE filiais ADD COLUMN IF NOT EXISTS ativa TINYINT NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS rede_transferencias (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    operacao CHAR(32) NOT NULL UNIQUE,
    loja INT UNSIGNED NOT NULL,
    origem BIGINT UNSIGNED NOT NULL,
    destino BIGINT UNSIGNED NOT NULL,
    sku VARCHAR(60) NOT NULL,
    quantidade DECIMAL(18,6) NOT NULL,
    custo DECIMAL(16,6) NOT NULL,
    usuario BIGINT UNSIGNED NOT NULL,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rede_acessos (
    usuario BIGINT UNSIGNED NOT NULL,
    unidade BIGINT UNSIGNED NOT NULL,
    modulos TEXT NOT NULL,
    PRIMARY KEY(usuario,unidade),
    FOREIGN KEY(usuario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rede_chamados (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loja INT UNSIGNED NOT NULL,
    unidade BIGINT UNSIGNED NOT NULL,
    texto VARCHAR(1200) NOT NULL,
    resposta VARCHAR(1200) NULL,
    atendente BIGINT UNSIGNED NULL,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    respondido DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE caixa_movimentacoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_caixa_movimentacoes BEFORE INSERT ON caixa_movimentacoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_caixa_movimentacoes AS SELECT * FROM caixa_movimentacoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE caixa_sessoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_caixa_sessoes BEFORE INSERT ON caixa_sessoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_caixa_sessoes AS SELECT * FROM caixa_sessoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE caixas_terminais ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uq_caixas_terminais_codigo,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,codigo);
CREATE OR REPLACE TRIGGER gein_caixas_terminais BEFORE INSERT ON caixas_terminais FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_caixas_terminais AS SELECT * FROM caixas_terminais WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE clientes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uk_clientes_documento,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,documento);
CREATE OR REPLACE TRIGGER gein_clientes BEFORE INSERT ON clientes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_clientes AS SELECT * FROM clientes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE compra_itens ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_compra_itens BEFORE INSERT ON compra_itens FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_compra_itens AS SELECT * FROM compra_itens WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE compras ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_compras BEFORE INSERT ON compras FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_compras AS SELECT * FROM compras WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE cupons_desconto ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS codigo,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,codigo);
CREATE OR REPLACE TRIGGER gein_cupons_desconto BEFORE INSERT ON cupons_desconto FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_cupons_desconto AS SELECT * FROM cupons_desconto WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE estoque ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uk_estoque_sku,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,sku);
CREATE OR REPLACE TRIGGER gein_estoque BEFORE INSERT ON estoque FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_estoque AS SELECT * FROM estoque WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE estoque_lotes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_estoque_lotes BEFORE INSERT ON estoque_lotes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_estoque_lotes AS SELECT * FROM estoque_lotes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE estoque_movimentacoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_estoque_movimentacoes BEFORE INSERT ON estoque_movimentacoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_estoque_movimentacoes AS SELECT * FROM estoque_movimentacoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE financeiro_baixas ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_financeiro_baixas BEFORE INSERT ON financeiro_baixas FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_financeiro_baixas AS SELECT * FROM financeiro_baixas WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE financeiro_conciliacoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS referencia,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,referencia);
CREATE OR REPLACE TRIGGER gein_financeiro_conciliacoes BEFORE INSERT ON financeiro_conciliacoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_financeiro_conciliacoes AS SELECT * FROM financeiro_conciliacoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE financeiro_contas ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_financeiro_contas BEFORE INSERT ON financeiro_contas FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_financeiro_contas AS SELECT * FROM financeiro_contas WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE fornecedores ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uq_fornecedores_cnpj,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,cnpj);
CREATE OR REPLACE TRIGGER gein_fornecedores BEFORE INSERT ON fornecedores FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_fornecedores AS SELECT * FROM fornecedores WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE logs_sistema ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_logs_sistema BEFORE INSERT ON logs_sistema FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_logs_sistema AS SELECT * FROM logs_sistema WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE mensagens ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_mensagens BEFORE INSERT ON mensagens FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_mensagens AS SELECT * FROM mensagens WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE motoboys ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_motoboys BEFORE INSERT ON motoboys FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_motoboys AS SELECT * FROM motoboys WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE notificacao_disparos ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_notificacao_disparos BEFORE INSERT ON notificacao_disparos FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_notificacao_disparos AS SELECT * FROM notificacao_disparos WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE notificacao_usuario ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_notificacao_usuario BEFORE INSERT ON notificacao_usuario FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_notificacao_usuario AS SELECT * FROM notificacao_usuario WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE notificacoes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_notificacoes BEFORE INSERT ON notificacoes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_notificacoes AS SELECT * FROM notificacoes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE pedido_itens ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_pedido_itens BEFORE INSERT ON pedido_itens FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_pedido_itens AS SELECT * FROM pedido_itens WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE pedido_pagamentos ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_pedido_pagamentos BEFORE INSERT ON pedido_pagamentos FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_pedido_pagamentos AS SELECT * FROM pedido_pagamentos WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE pedidoloja ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_pedidoloja BEFORE INSERT ON pedidoloja FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_pedidoloja AS SELECT * FROM pedidoloja WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE pix_cobrancas ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_pix_cobrancas BEFORE INSERT ON pix_cobrancas FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_pix_cobrancas AS SELECT * FROM pix_cobrancas WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE produto_componentes ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_produto_componentes BEFORE INSERT ON produto_componentes FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_produto_componentes AS SELECT * FROM produto_componentes WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE produtos ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id), DROP INDEX IF EXISTS uq_produtos_sku,
    ADD UNIQUE INDEX IF NOT EXISTS uq_unidade (unidade_id,sku);
CREATE OR REPLACE TRIGGER gein_produtos BEFORE INSERT ON produtos FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_produtos AS SELECT * FROM produtos WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

ALTER TABLE registros_ponto ADD COLUMN IF NOT EXISTS unidade_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_unidade (unidade_id);
CREATE OR REPLACE TRIGGER gein_registros_ponto BEFORE INSERT ON registros_ponto FOR EACH ROW SET NEW.unidade_id=gein_unidade();
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW uo_registros_ponto AS SELECT * FROM registros_ponto WHERE unidade_id=gein_unidade() WITH CASCADED CHECK OPTION;

INSERT IGNORE INTO perfis_permissoes(codigo,nome,nivel,atribuivel_lojista,permissoes)
VALUES ('suporte_gein','Suporte da plataforma',90,0,'[]');

CREATE OR REPLACE SQL SECURITY INVOKER VIEW uo_usuarios AS SELECT * FROM usuarios u
WHERE u.perfil NOT IN ('admin','suporte_gein') AND u.lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)
AND (u.perfil='dono' OR u.unidade_id=gein_unidade() OR EXISTS
(SELECT 1 FROM rede_acessos r WHERE r.usuario=u.id AND r.unidade=gein_unidade()));
ALTER TABLE assinaturas MODIFY cliente_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS lojista_id INT UNSIGNED NULL,
    ADD INDEX IF NOT EXISTS idx_contrato_lojista(lojista_id);
UPDATE assinaturas a JOIN empresa e ON e.assinatura_id=a.id
    SET a.lojista_id=e.lojista_id,a.cliente_id=NULL
    WHERE a.lojista_id IS NULL AND e.lojista_id IS NOT NULL;
