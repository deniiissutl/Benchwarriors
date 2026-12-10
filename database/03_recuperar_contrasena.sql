-- =====================================================================
--  BENCH WARRIORS · Tabla para "¿Has olvidado tu contraseña?"
--  Solo hace falta si ya tenías la BD creada y NO quieres volver a
--  ejecutar 01 y 02 (01_esquema.sql ya incluye esta tabla).
--  Se puede ejecutar varias veces sin problema.
-- =====================================================================

USE benchwarriors;

CREATE TABLE IF NOT EXISTS recuperaciones_contrasena (
    id_recuperacion INT AUTO_INCREMENT NOT NULL,
    id_usuario      INT      NOT NULL,
    token_hash      CHAR(64) NOT NULL,
    fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expira          DATETIME NOT NULL,
    usada           BOOLEAN  NOT NULL DEFAULT FALSE,
    PRIMARY KEY (id_recuperacion),
    CONSTRAINT uc_recuperaciones_token UNIQUE (token_hash),
    CONSTRAINT fk_recuperaciones_id_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;
