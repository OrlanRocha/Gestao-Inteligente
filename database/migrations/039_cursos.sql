ALTER TABLE pessoal_eventos
    ADD COLUMN IF NOT EXISTS instituicao VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS minutos INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS competencias VARCHAR(500) NULL,
    ADD COLUMN IF NOT EXISTS codigo_certificado VARCHAR(180) NULL,
    ADD COLUMN IF NOT EXISTS renovado_de BIGINT UNSIGNED NULL,
    ADD INDEX IF NOT EXISTS cursos_validade (unidade_id,tipo,cancelado,fim),
    ADD INDEX IF NOT EXISTS cursos_renovacao (renovado_de);
