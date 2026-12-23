CREATE TABLE IF NOT EXISTS guia_progresso (
    usuario_id BIGINT UNSIGNED NOT NULL,
    unidade_id BIGINT UNSIGNED NOT NULL,
    etapa VARCHAR(20) NOT NULL,
    estado ENUM('feito','pulado','conferido','pendente','aberto','fechado') NOT NULL,
    atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id,unidade_id,etapa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
