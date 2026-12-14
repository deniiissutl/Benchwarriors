-- =====================================================================
--  BENCH WARRIORS · Esquema de la base de datos
--  Basado en el diagrama de QuickDBD (https://app.quickdatabasediagrams.com/#/d/J3UOn5)
--
--  Cambios respecto al export de QuickDBD:
--    · CREATE DATABASE + InnoDB + utf8mb4 (tildes, ñ y emojis).
--    · recetas: + tiempo_min, raciones, dificultad, pasos  (los usa receta.php)
--    · recetas y rutas: + estado, motivo_rechazo, id_revisor, fecha_publicacion, fecha_revision
--      (revisión de las recetas y rutas que suben los usuarios)
--    · ejercicios: + icono  (qué icono pinta la vista de rutinas)
--    · ON DELETE CASCADE / SET NULL en las claves ajenas.
--    · amistades: no se puede repetir la misma pareja.
--    · + recuperaciones_contrasena  (enlaces de "¿Has olvidado tu contraseña?")
--
--  Formato de los campos de texto con varias líneas:
--    recetas.ingredientes → una línea por ingrediente:  Nombre | cantidad
--    recetas.pasos        → una línea por paso:         Título | explicación
--
--  ¡OJO! Borra la base de datos entera y la vuelve a crear.
-- =====================================================================

DROP DATABASE IF EXISTS benchwarriors;
CREATE DATABASE benchwarriors CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE benchwarriors;

CREATE TABLE usuarios (
    id_usuario      INT AUTO_INCREMENT NOT NULL,
    nombre_usuario  VARCHAR(30)  NOT NULL,
    nombre          VARCHAR(60)  NOT NULL,
    email           VARCHAR(150) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    rol             VARCHAR(10)  NOT NULL DEFAULT 'user',      -- user | admin
    perfil          VARCHAR(10)  NOT NULL DEFAULT 'gymbro',
    objetivo        VARCHAR(15)  NULL,                          -- volumen | definicion | mantener
    es_pro          BOOLEAN      NOT NULL DEFAULT FALSE,
    bio             VARCHAR(160) NULL,
    foto            VARCHAR(255) NULL,
    localidad       VARCHAR(100) NULL,
    puntos          INT          NOT NULL DEFAULT 0,
    racha_actual    INT          NOT NULL DEFAULT 0,
    racha_maxima    INT          NOT NULL DEFAULT 0,
    fecha_alta      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario),
    CONSTRAINT uc_usuarios_nombre_usuario UNIQUE (nombre_usuario),
    CONSTRAINT uc_usuarios_email UNIQUE (email)
) ENGINE=InnoDB;

CREATE TABLE amistades (
    id_amistad  INT AUTO_INCREMENT NOT NULL,
    id_usuario  INT         NOT NULL,                           -- quien envía la solicitud
    id_amigo    INT         NOT NULL,                           -- quien la recibe
    estado      VARCHAR(10) NOT NULL DEFAULT 'pendiente',       -- pendiente | aceptada | rechazada
    fecha       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_amistad),
    CONSTRAINT uc_amistades_pareja UNIQUE (id_usuario, id_amigo)
) ENGINE=InnoDB;

CREATE TABLE ejercicios (
    id_ejercicio    INT AUTO_INCREMENT NOT NULL,
    nombre          VARCHAR(80)  NOT NULL,
    grupo_muscular  VARCHAR(30)  NOT NULL,
    icono           VARCHAR(15)  NOT NULL DEFAULT 'mancuerna',  -- mancuerna | pesa_rusa | banco | cardio | tiempo
    descripcion     TEXT         NOT NULL,
    tecnica         TEXT         NULL,
    video_url       VARCHAR(255) NULL,
    PRIMARY KEY (id_ejercicio),
    CONSTRAINT uc_ejercicios_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE rutinas (
    id_rutina   INT AUTO_INCREMENT NOT NULL,
    id_usuario  INT         NOT NULL,
    nombre      VARCHAR(60) NOT NULL,
    orden       INT         NOT NULL,                           -- se muestra como "Día N"
    dia_semana  TINYINT     NULL,                               -- 1 = lunes … 7 = domingo
    PRIMARY KEY (id_rutina)
) ENGINE=InnoDB;

CREATE TABLE rutina_ejercicios (
    id_rutina_ejercicio INT AUTO_INCREMENT NOT NULL,
    id_rutina           INT NOT NULL,
    id_ejercicio        INT NOT NULL,
    orden               INT NOT NULL,
    series              INT NOT NULL,
    repeticiones        INT NOT NULL,
    descanso_seg        INT NULL,
    PRIMARY KEY (id_rutina_ejercicio)
) ENGINE=InnoDB;

CREATE TABLE entrenamientos (
    id_entrenamiento INT AUTO_INCREMENT NOT NULL,
    id_usuario       INT          NOT NULL,
    id_rutina        INT          NULL,
    fecha            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    duracion_min     INT          NULL,
    notas            VARCHAR(255) NULL,
    PRIMARY KEY (id_entrenamiento)
) ENGINE=InnoDB;

CREATE TABLE series (
    id_serie         INT AUTO_INCREMENT NOT NULL,
    id_entrenamiento INT          NOT NULL,
    id_ejercicio     INT          NOT NULL,
    numero           INT          NOT NULL,
    repeticiones     INT          NOT NULL,
    peso_kg          DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (id_serie)
) ENGINE=InnoDB;

CREATE TABLE recetas (
    id_receta        INT AUTO_INCREMENT NOT NULL,
    id_autor         INT          NULL,                         -- NULL = receta oficial de la app
    titulo           VARCHAR(100) NOT NULL,
    descripcion      TEXT         NOT NULL,
    ingredientes     TEXT         NOT NULL,
    pasos            TEXT         NULL,
    objetivo         VARCHAR(15)  NOT NULL,                     -- volumen | definicion | mantener
    tiempo_min       INT          NULL,
    raciones         INT          NOT NULL DEFAULT 1,
    dificultad       VARCHAR(10)  NOT NULL DEFAULT 'Fácil',     -- Fácil | Media | Difícil
    kcal             INT          NOT NULL,
    proteinas_g      INT          NOT NULL,
    carbohidratos_g  INT          NOT NULL,
    grasas_g         INT          NOT NULL,
    imagen           VARCHAR(255) NULL,
    -- Revisión: las recetas de usuario no salen en el feed hasta que un admin las aprueba
    estado             VARCHAR(10)  NOT NULL DEFAULT 'pendiente',  -- pendiente | aprobada | rechazada
    motivo_rechazo     VARCHAR(255) NULL,
    id_revisor         INT          NULL,
    fecha_publicacion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- cuando se envió
    fecha_revision     DATETIME     NULL,
    PRIMARY KEY (id_receta),
    INDEX idx_recetas_estado (estado, fecha_revision)
) ENGINE=InnoDB;

CREATE TABLE comidas (
    id_comida   INT AUTO_INCREMENT NOT NULL,
    id_usuario  INT          NOT NULL,
    id_receta   INT          NULL,
    nombre      VARCHAR(100) NOT NULL,
    kcal        INT          NULL,
    fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_comida)
) ENGINE=InnoDB;

CREATE TABLE rutas (
    id_ruta            INT AUTO_INCREMENT NOT NULL,
    id_autor           INT          NULL,                       -- NULL = ruta oficial de la app
    titulo             VARCHAR(100) NOT NULL,
    descripcion        TEXT         NOT NULL,
    localidad          VARCHAR(100) NOT NULL,
    distancia_km       DECIMAL(5,2) NOT NULL,
    url_maps           VARCHAR(500) NOT NULL,
    imagen             VARCHAR(255) NULL,
    -- Revisión: igual que las recetas
    estado             VARCHAR(10)  NOT NULL DEFAULT 'pendiente',  -- pendiente | aprobada | rechazada
    motivo_rechazo     VARCHAR(255) NULL,
    id_revisor         INT          NULL,
    fecha_publicacion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- cuando se envió
    fecha_revision     DATETIME     NULL,
    PRIMARY KEY (id_ruta),
    INDEX idx_rutas_estado (estado, fecha_revision)
) ENGINE=InnoDB;

CREATE TABLE recuperaciones_contrasena (
    id_recuperacion INT AUTO_INCREMENT NOT NULL,
    id_usuario      INT      NOT NULL,
    token_hash      CHAR(64) NOT NULL,                          -- SHA-256 del token (el token en claro solo va en el enlace)
    fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expira          DATETIME NOT NULL,
    usada           BOOLEAN  NOT NULL DEFAULT FALSE,
    PRIMARY KEY (id_recuperacion),
    CONSTRAINT uc_recuperaciones_token UNIQUE (token_hash)
) ENGINE=InnoDB;

-- ---------- Claves ajenas ----------
ALTER TABLE amistades ADD CONSTRAINT fk_amistades_id_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE;
ALTER TABLE amistades ADD CONSTRAINT fk_amistades_id_amigo FOREIGN KEY (id_amigo)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE;

ALTER TABLE rutinas ADD CONSTRAINT fk_rutinas_id_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE;

ALTER TABLE rutina_ejercicios ADD CONSTRAINT fk_rutina_ejercicios_id_rutina FOREIGN KEY (id_rutina)
    REFERENCES rutinas (id_rutina) ON DELETE CASCADE;
ALTER TABLE rutina_ejercicios ADD CONSTRAINT fk_rutina_ejercicios_id_ejercicio FOREIGN KEY (id_ejercicio)
    REFERENCES ejercicios (id_ejercicio);

ALTER TABLE entrenamientos ADD CONSTRAINT fk_entrenamientos_id_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE;
ALTER TABLE entrenamientos ADD CONSTRAINT fk_entrenamientos_id_rutina FOREIGN KEY (id_rutina)
    REFERENCES rutinas (id_rutina) ON DELETE SET NULL;

ALTER TABLE series ADD CONSTRAINT fk_series_id_entrenamiento FOREIGN KEY (id_entrenamiento)
    REFERENCES entrenamientos (id_entrenamiento) ON DELETE CASCADE;
ALTER TABLE series ADD CONSTRAINT fk_series_id_ejercicio FOREIGN KEY (id_ejercicio)
    REFERENCES ejercicios (id_ejercicio);

ALTER TABLE recetas ADD CONSTRAINT fk_recetas_id_autor FOREIGN KEY (id_autor)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE;
ALTER TABLE recetas ADD CONSTRAINT fk_recetas_id_revisor FOREIGN KEY (id_revisor)
    REFERENCES usuarios (id_usuario) ON DELETE SET NULL;

ALTER TABLE comidas ADD CONSTRAINT fk_comidas_id_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE;
ALTER TABLE comidas ADD CONSTRAINT fk_comidas_id_receta FOREIGN KEY (id_receta)
    REFERENCES recetas (id_receta) ON DELETE SET NULL;

ALTER TABLE rutas ADD CONSTRAINT fk_rutas_id_autor FOREIGN KEY (id_autor)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE;
ALTER TABLE rutas ADD CONSTRAINT fk_rutas_id_revisor FOREIGN KEY (id_revisor)
    REFERENCES usuarios (id_usuario) ON DELETE SET NULL;

ALTER TABLE recuperaciones_contrasena ADD CONSTRAINT fk_recuperaciones_id_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE;
