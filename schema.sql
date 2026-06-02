SET FOREIGN_KEY_CHECKS = 0;

-- 1. TABLA: intereses
CREATE TABLE intereses (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    nombre      VARCHAR(100)    NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nombre (nombre)
) ENGINE=InnoDB;

-- 2. TABLA: usuarios
CREATE TABLE usuarios (
    id                      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    username                VARCHAR(50)     NOT NULL,
    email                   VARCHAR(255)    NOT NULL,
    password_hash           VARCHAR(255)    NOT NULL,
    nombre                  VARCHAR(100)    NOT NULL,
    apellido                VARCHAR(100)    NOT NULL,
    fecha_nacimiento        DATE            NULL,
    biografia               TEXT            NULL,
    foto_perfil_actual_id   INT UNSIGNED    NULL,
    es_cuenta_privada       TINYINT(1)      NOT NULL DEFAULT 0,
    fecha_registro          TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    deleted_at              TIMESTAMP       NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_username (username),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB;

-- 3. TABLA: usuario_intereses
CREATE TABLE usuario_intereses (
    usuario_id  INT UNSIGNED    NOT NULL,
    interes_id  INT UNSIGNED    NOT NULL,
    PRIMARY KEY (usuario_id, interes_id),
    CONSTRAINT fk_ui_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_ui_interes FOREIGN KEY (interes_id) REFERENCES intereses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. TABLA: albumes (CORREGIDA)
CREATE TABLE albumes (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    usuario_id          INT UNSIGNED    NOT NULL,
    titulo              VARCHAR(200)    NOT NULL,
    descripcion         TEXT            NULL,
    tipo                ENUM('normal', 'perfil') NOT NULL DEFAULT 'normal',
    privacidad          ENUM('publico', 'privado') NOT NULL DEFAULT 'publico', -- Columna agregada
    likes_from_user_id  INT UNSIGNED    NULL,                                  -- Columna agregada
    created_at          TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_usuario (usuario_id),
    CONSTRAINT fk_album_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_album_likes_from FOREIGN KEY (likes_from_user_id) REFERENCES usuarios(id) ON DELETE SET NULL -- Relación agregada
) ENGINE=InnoDB;

-- 5. TABLA: imagenes (CORREGIDA)
CREATE TABLE imagenes (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    album_id            INT UNSIGNED    NOT NULL,
    original_autor_id   INT UNSIGNED    NULL, -- Columna agregada
    original_image_id   INT UNSIGNED    NULL, -- Columna agregada
    titulo              VARCHAR(200)    NULL,
    url_almacen         VARCHAR(500)    NOT NULL,
    mime_type           VARCHAR(100)    NOT NULL,
    tamano_bytes        INT UNSIGNED    NOT NULL,
    privacidad          ENUM('publico', 'privado') DEFAULT 'publico',
    estado_moderacion   ENUM('aprobada', 'bajo_revision', 'bloqueada') DEFAULT 'aprobada',
    created_at          TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_album (album_id),
    CONSTRAINT fk_img_album FOREIGN KEY (album_id) REFERENCES albumes(id) ON DELETE CASCADE,
    CONSTRAINT fk_img_original_autor FOREIGN KEY (original_autor_id) REFERENCES usuarios(id) ON DELETE SET NULL,  -- Relación agregada
    CONSTRAINT fk_img_original_image FOREIGN KEY (original_image_id) REFERENCES imagenes(id) ON DELETE SET NULL -- Relación agregada
) ENGINE=InnoDB;

-- 6. TABLA: historial_fotos_perfil
CREATE TABLE historial_fotos_perfil (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED    NOT NULL,
    imagen_id   INT UNSIGNED    NOT NULL,
    fecha_desde TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    fecha_hasta TIMESTAMP       NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_hist_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_hist_imagen  FOREIGN KEY (imagen_id)  REFERENCES imagenes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. CLAVE FORÁNEA DIFERIDA (Para la foto de perfil actual)
ALTER TABLE usuarios
    ADD CONSTRAINT fk_user_foto_perfil
    FOREIGN KEY (foto_perfil_actual_id) REFERENCES historial_fotos_perfil(id)
    ON DELETE SET NULL;

-- 8. TABLA: interacciones_comentarios
CREATE TABLE interacciones_comentarios (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    imagen_id       INT UNSIGNED    NOT NULL,
    usuario_id      INT UNSIGNED    NOT NULL,
    comentario_id_padre INT UNSIGNED NULL,
    contenido       TEXT            NOT NULL,
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_imagen (imagen_id),
    CONSTRAINT fk_com_imagen FOREIGN KEY (imagen_id) REFERENCES imagenes(id) ON DELETE CASCADE,
    CONSTRAINT fk_com_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_com_padre  FOREIGN KEY (comentario_id_padre) REFERENCES interacciones_comentarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. TABLA: interacciones_likes
CREATE TABLE interacciones_likes (
    imagen_id   INT UNSIGNED    NOT NULL,
    usuario_id  INT UNSIGNED    NOT NULL,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (imagen_id, usuario_id),
    CONSTRAINT fk_like_imagen FOREIGN KEY (imagen_id) REFERENCES imagenes(id) ON DELETE CASCADE,
    CONSTRAINT fk_like_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. TABLA: seguidores
CREATE TABLE seguidores (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    seguidor_id     INT UNSIGNED    NOT NULL,
    seguido_id      INT UNSIGNED    NOT NULL,
    estado          ENUM('pendiente', 'aceptada', 'rechazada') DEFAULT 'pendiente',
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_seguimiento (seguidor_id, seguido_id),
    CONSTRAINT fk_seguidor FOREIGN KEY (seguidor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_seguido  FOREIGN KEY (seguido_id)  REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT chk_no_seguirse_mismo CHECK (seguidor_id <> seguido_id)
) ENGINE=InnoDB;

-- 11. TABLA: denuncias
CREATE TABLE denuncias (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    imagen_id   INT UNSIGNED    NOT NULL,
    usuario_id  INT UNSIGNED    NOT NULL,
    motivo      TEXT            NOT NULL,
    resuelta    TINYINT(1)      DEFAULT 0,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_denuncia_activa (imagen_id, usuario_id, resuelta),
    CONSTRAINT fk_denuncia_img FOREIGN KEY (imagen_id) REFERENCES imagenes(id) ON DELETE CASCADE,
    CONSTRAINT fk_denuncia_user FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;