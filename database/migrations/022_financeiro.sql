CREATE TABLE IF NOT EXISTS financeiro_contas (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    tipo ENUM('receita','fixa','variavel','compra') NOT NULL,
    descricao VARCHAR(200) NOT NULL,
    valor DECIMAL(14,2) NOT NULL CHECK (valor > 0),
    vencimento DATE NOT NULL,
    movimento_id BIGINT UNSIGNED UNIQUE,
    usuario_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelado_por BIGINT UNSIGNED NULL,
    cancelado_em DATETIME NULL,
    INDEX idx_vencimento (vencimento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS financeiro_baixas (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    valor DECIMAL(14,2) NOT NULL CHECK (valor > 0),
    forma VARCHAR(30) NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conta_id) REFERENCES financeiro_contas(id),
    INDEX idx_baixa_data (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS financeiro_conciliacoes (
    origem ENUM('pedido','conta') NOT NULL,
    movimento_id BIGINT UNSIGNED NOT NULL,
    referencia VARCHAR(100) NOT NULL UNIQUE,
    usuario_id BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (origem,movimento_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO financeiro_contas (tipo,descricao,valor,vencimento,movimento_id,usuario_id,criado_em)
SELECT 'compra', CONCAT('Compra #',c.id,' · ',f.razao_social), ROUND(m.quantidade*m.valor_unitario,2),
       DATE(m.created_at),m.id,m.usuario_id,m.created_at
FROM estoque_movimentacoes m JOIN compra_itens i ON i.id=m.compra_item_id
JOIN compras c ON c.id=i.compra_id JOIN fornecedores f ON f.id=c.fornecedor_id
LEFT JOIN financeiro_contas a ON a.movimento_id=m.id
WHERE a.id IS NULL AND m.tipo='entrada' AND ROUND(m.quantidade*m.valor_unitario,2)>0;

UPDATE perfis_permissoes SET permissoes=JSON_ARRAY_APPEND(permissoes,'$','financeiro')
WHERE codigo='dono' AND JSON_TYPE(permissoes)='ARRAY' AND JSON_CONTAINS(permissoes,'"financeiro"')=0;
