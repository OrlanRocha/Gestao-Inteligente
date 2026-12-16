-- Altera apenas o conjunto original de permissões do entregador.
UPDATE perfis_permissoes SET permissoes = '["minhas_entregas","ponto"]'
WHERE codigo = 'entregador' AND permissoes = '["dashboard","delivery","ponto"]';

CREATE TABLE IF NOT EXISTS notificacao_usuario (
    notificacao_id INT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    lida_em DATETIME NULL,
    removida TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (notificacao_id, usuario_id),
    CONSTRAINT fk_nu_notificacao FOREIGN KEY (notificacao_id) REFERENCES notificacoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_nu_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uma loja operacional por base. Não inferir vínculos em bases ambíguas.
ALTER TABLE empresa ADD COLUMN IF NOT EXISTS lojista_id INT UNSIGNED NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS lojista_id INT UNSIGNED NULL;

UPDATE empresa SET lojista_id = (SELECT MIN(id) FROM lojistas)
WHERE lojista_id IS NULL AND (SELECT COUNT(*) FROM lojistas) = 1;

UPDATE usuarios u JOIN lojistas l ON l.usuario_id = u.id
SET u.lojista_id = l.id
WHERE u.perfil = 'dono' AND u.lojista_id IS NULL
AND (SELECT COUNT(*) FROM lojistas x WHERE x.usuario_id = u.id) = 1;

UPDATE usuarios SET lojista_id = (SELECT MIN(id) FROM lojistas)
WHERE lojista_id IS NULL AND perfil NOT IN ('admin','dono')
AND (SELECT COUNT(*) FROM lojistas) = 1;

UPDATE motoboys SET lojista_id = (SELECT MIN(id) FROM lojistas)
WHERE lojista_id IS NULL AND (SELECT COUNT(*) FROM lojistas) = 1;
