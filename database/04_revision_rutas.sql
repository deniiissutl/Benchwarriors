-- =====================================================================
--  BENCH WARRIORS · Revisión de rutas (como la de recetas)
--  Solo hace falta si ya tenías la BD creada y NO quieres volver a
--  ejecutar 01 y 02 (01_esquema.sql ya trae estas columnas).
--  Las rutas que ya había quedan aprobadas. Se puede ejecutar varias veces.
-- =====================================================================

USE benchwarriors;

-- Se crea con 'aprobada' para que las rutas que ya existen sigan saliendo,
-- y luego se cambia el valor por defecto a 'pendiente' para las nuevas.
ALTER TABLE rutas
    ADD COLUMN IF NOT EXISTS estado         VARCHAR(10)  NOT NULL DEFAULT 'aprobada' AFTER imagen,
    ADD COLUMN IF NOT EXISTS motivo_rechazo VARCHAR(255) NULL AFTER estado,
    ADD COLUMN IF NOT EXISTS id_revisor     INT          NULL AFTER motivo_rechazo,
    ADD COLUMN IF NOT EXISTS fecha_revision DATETIME     NULL AFTER fecha_publicacion;

ALTER TABLE rutas ALTER COLUMN estado SET DEFAULT 'pendiente';

ALTER TABLE rutas ADD INDEX IF NOT EXISTS idx_rutas_estado (estado, fecha_revision);

ALTER TABLE rutas ADD CONSTRAINT fk_rutas_id_revisor FOREIGN KEY IF NOT EXISTS (id_revisor)
    REFERENCES usuarios (id_usuario) ON DELETE SET NULL;
