CREATE TABLE IF NOT EXISTS rede_cargos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, loja BIGINT UNSIGNED NOT NULL,
 unidade BIGINT UNSIGNED NOT NULL, nome VARCHAR(80) NOT NULL, modulos TEXT NOT NULL,
 UNIQUE KEY cargo_local(loja,unidade,nome)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rede_temporarios (
 usuario BIGINT UNSIGNED NOT NULL, unidade BIGINT UNSIGNED NOT NULL,
 modulos TEXT NOT NULL, ate DATE NOT NULL, PRIMARY KEY(usuario,unidade),
 FOREIGN KEY(usuario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE OR REPLACE SQL SECURITY INVOKER VIEW rede_efetivos AS
 SELECT usuario,unidade,CONVERT(modulos USING utf8mb4) COLLATE utf8mb4_unicode_ci AS modulos,ate FROM rede_temporarios WHERE ate>=CURDATE()
 UNION ALL
 SELECT a.usuario,a.unidade,CONVERT(a.modulos USING utf8mb4) COLLATE utf8mb4_unicode_ci,NULL FROM rede_acessos a WHERE NOT EXISTS
 (SELECT 1 FROM rede_temporarios t WHERE t.usuario=a.usuario AND t.unidade=a.unidade AND t.ate>=CURDATE());
CREATE OR REPLACE SQL SECURITY INVOKER VIEW uo_usuarios AS SELECT * FROM usuarios u
WHERE u.perfil NOT IN ('admin','suporte_gein') AND u.lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)
AND (u.perfil='dono' OR u.unidade_id=gein_unidade() OR EXISTS
(SELECT 1 FROM rede_efetivos r WHERE r.usuario=u.id AND r.unidade=gein_unidade()));
