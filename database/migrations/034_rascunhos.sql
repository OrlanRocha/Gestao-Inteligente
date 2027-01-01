CREATE TABLE IF NOT EXISTS cadastro_rascunhos (
    usuario_id BIGINT UNSIGNED NOT NULL,
    unidade_id BIGINT UNSIGNED NOT NULL,
    cadastro VARCHAR(80) NOT NULL,
    versao CHAR(32) NOT NULL,
    dados MEDIUMTEXT NOT NULL,
    atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id, unidade_id, cadastro),
    INDEX (atualizado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
