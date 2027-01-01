CREATE TABLE IF NOT EXISTS ponto_pausas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    turno BIGINT UNSIGNED NOT NULL,
    tipo ENUM('intervalo','pausa') NOT NULL,
    inicio DATETIME NOT NULL,
    fim DATETIME NULL,
    aberto_por BIGINT UNSIGNED NOT NULL,
    fechado_por BIGINT UNSIGNED NULL,
    INDEX (turno,fim),
    FOREIGN KEY (turno) REFERENCES registros_ponto(id) ON DELETE CASCADE,
    CHECK (fim IS NULL OR fim>=inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ponto_jornadas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unidade_id BIGINT UNSIGNED NOT NULL,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    desde DATE NOT NULL,
    semana TEXT NOT NULL,
    destino ENUM('banco','separado') NOT NULL,
    autor BIGINT UNSIGNED NOT NULL,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (unidade_id,colaborador_id,desde,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ponto_ajustes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unidade_id BIGINT UNSIGNED NOT NULL,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    dia DATE NOT NULL,
    minutos INT NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    autor BIGINT UNSIGNED NOT NULL,
    operacao CHAR(32) NOT NULL UNIQUE,
    criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (unidade_id,colaborador_id,dia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
