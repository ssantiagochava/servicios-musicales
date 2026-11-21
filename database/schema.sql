-- =============================================================================
-- Plataforma web de servicios musicales - Esquema de base de datos (MySQL 8)
-- Motor: InnoDB | Codificacion: utf8mb4
--
-- Cubre los requerimientos RF-01 a RF-40 del informe tecnico:
--   Base y usuarios            -> roles, usuarios, password_resets
--   Cotizaciones y uniformes   -> cotizaciones, cotizacion_items,
--                                 pedidos_uniforme, uniforme_tallas
--   Catalogo y alquileres      -> categorias_instrumento, instrumentos, alquileres
--   Asesorias y seguimiento    -> horarios_asesoria, asesorias,
--                                 historial_estados, notificaciones
--
-- Ejecutar completo (crea la BD si no existe; NO borra datos existentes):
--   mysql -u root -p < database/schema.sql
--   mysql -u root -p < database/seed.sql
-- =============================================================================

CREATE DATABASE IF NOT EXISTS servicios_musicales
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE servicios_musicales;

-- -----------------------------------------------------------------------------
-- ROLES Y USUARIOS (RF-01 a RF-08)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id     TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(30) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuarios (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rol_id            TINYINT UNSIGNED NOT NULL,
    nombre            VARCHAR(120) NOT NULL,
    correo            VARCHAR(150) NOT NULL,
    telefono          VARCHAR(25) NULL,
    -- Solo aplica a clientes (RF-01)
    tipo_cliente      ENUM('Director de banda','Institución','Músico','Familia') NULL,
    -- Solo aplica a empleados (RF-06)
    subtipo_empleado  ENUM('Ventas/Atención','Producción') NULL,
    password_hash     VARCHAR(255) NOT NULL,
    activo            TINYINT(1) NOT NULL DEFAULT 1,
    creado_en         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_correo (correo),
    KEY ix_usuarios_rol (rol_id),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles (id)
) ENGINE=InnoDB;

-- Recuperacion de contrasena (RF-04): enlace valido 60 min y de un solo uso.
-- Se guarda el hash del token, nunca el token en claro.
CREATE TABLE IF NOT EXISTS password_resets (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    expira_en   DATETIME NOT NULL,
    usado       TINYINT(1) NOT NULL DEFAULT 0,
    creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_resets_token (token_hash),
    CONSTRAINT fk_resets_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- COTIZACIONES (RF-09 a RF-16)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cotizaciones (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    numero_seguimiento  VARCHAR(20) NOT NULL,
    cliente_id          INT UNSIGNED NOT NULL,
    empleado_id         INT UNSIGNED NULL,                 -- responsable (RF-13)
    tipo                ENUM('Instrumentos','Accesorios','Uniformes','Banners','Diseño de shows','Asesoría') NOT NULL,
    estado              ENUM('Pendiente','En proceso','Enviada','Aceptada','Rechazada','Vencida') NOT NULL DEFAULT 'Pendiente',
    descripcion         TEXT NULL,
    monto               DECIMAL(12,2) NULL,                -- lo registra el empleado (RF-14)
    detalle_respuesta   TEXT NULL,
    vigente_hasta       DATE NULL,
    archivo_referencia  VARCHAR(255) NULL,                 -- RF-11 (opcional, max 5 MB)
    creado_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cotizaciones_seguimiento (numero_seguimiento),
    KEY ix_cotizaciones_cliente (cliente_id, creado_en),
    KEY ix_cotizaciones_bandeja (estado, tipo, creado_en),
    CONSTRAINT fk_cotizaciones_cliente  FOREIGN KEY (cliente_id)  REFERENCES usuarios (id),
    CONSTRAINT fk_cotizaciones_empleado FOREIGN KEY (empleado_id) REFERENCES usuarios (id),
    CONSTRAINT ck_cotizaciones_monto CHECK (monto IS NULL OR monto >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cotizacion_items (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cotizacion_id     INT UNSIGNED NOT NULL,
    descripcion       VARCHAR(200) NOT NULL,
    cantidad          INT UNSIGNED NOT NULL,
    marca_preferida   VARCHAR(80) NULL,
    caracteristicas   TEXT NULL,
    PRIMARY KEY (id),
    KEY ix_items_cotizacion (cotizacion_id),
    CONSTRAINT fk_items_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones (id) ON DELETE CASCADE,
    CONSTRAINT ck_items_cantidad CHECK (cantidad > 0)       -- RF-10
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- PEDIDOS DE UNIFORMES (RF-17 a RF-20)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pedidos_uniforme (
    id                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cotizacion_id           INT UNSIGNED NOT NULL,
    cliente_id              INT UNSIGNED NOT NULL,
    estado                  ENUM('Solicitado','En confección','Terminado','Entregado') NOT NULL DEFAULT 'Solicitado',
    cantidad_total          INT UNSIGNED NOT NULL DEFAULT 0,
    fecha_estimada_entrega  DATE NULL,
    creado_en               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pedidos_cotizacion (cotizacion_id),       -- un pedido por cotizacion aceptada
    KEY ix_pedidos_cliente (cliente_id),
    CONSTRAINT fk_pedidos_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones (id),
    CONSTRAINT fk_pedidos_cliente    FOREIGN KEY (cliente_id)    REFERENCES usuarios (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS uniforme_tallas (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pedido_id   INT UNSIGNED NOT NULL,
    talla       VARCHAR(10) NOT NULL,
    cantidad    INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tallas_pedido (pedido_id, talla),
    CONSTRAINT fk_tallas_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos_uniforme (id) ON DELETE CASCADE,
    CONSTRAINT ck_tallas_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- CATALOGO Y ALQUILERES (RF-21 a RF-30)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorias_instrumento (
    id      TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre  VARCHAR(40) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS instrumentos (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    categoria_id       TINYINT UNSIGNED NOT NULL,
    nombre             VARCHAR(120) NOT NULL,
    descripcion        TEXT NULL,
    foto               VARCHAR(255) NULL,
    tarifa             DECIMAL(10,2) NOT NULL,              -- por periodo (RF-30)
    periodo_tarifa     ENUM('Dia','Semana','Mes') NOT NULL DEFAULT 'Mes',
    requisitos         TEXT NULL,
    existencias        INT UNSIGNED NOT NULL DEFAULT 0,     -- RF-23
    activo             TINYINT(1) NOT NULL DEFAULT 1,
    creado_en          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_instrumentos_catalogo (activo, categoria_id),
    CONSTRAINT fk_instrumentos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias_instrumento (id),
    CONSTRAINT ck_instrumentos_tarifa CHECK (tarifa >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alquileres (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    instrumento_id       INT UNSIGNED NOT NULL,
    cliente_id           INT UNSIGNED NOT NULL,
    fecha_inicio         DATE NOT NULL,
    fecha_fin            DATE NOT NULL,
    estado               ENUM('Solicitado','Aprobado','Rechazado','Entregado','Devuelto') NOT NULL DEFAULT 'Solicitado',
    costo_estimado       DECIMAL(12,2) NULL,
    aprobado_por         INT UNSIGNED NULL,                 -- solo Administrador (RF-26)
    motivo_rechazo       VARCHAR(255) NULL,
    entregado_en         DATETIME NULL,                     -- RF-27
    observaciones_entrega VARCHAR(255) NULL,
    devuelto_en          DATETIME NULL,                     -- RF-28
    condicion_devolucion ENUM('Buena','Daño leve','Daño grave') NULL,
    creado_en            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_alquileres_disponibilidad (instrumento_id, estado, fecha_inicio, fecha_fin),
    KEY ix_alquileres_cliente (cliente_id),
    CONSTRAINT fk_alquileres_instrumento FOREIGN KEY (instrumento_id) REFERENCES instrumentos (id),
    CONSTRAINT fk_alquileres_cliente     FOREIGN KEY (cliente_id)     REFERENCES usuarios (id),
    CONSTRAINT fk_alquileres_aprobador   FOREIGN KEY (aprobado_por)   REFERENCES usuarios (id),
    CONSTRAINT ck_alquileres_fechas CHECK (fecha_fin > fecha_inicio) -- RF-24
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- ASESORIAS (RF-31 a RF-36)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS horarios_asesoria (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fecha        DATE NOT NULL,
    hora_inicio  TIME NOT NULL,
    hora_fin     TIME NOT NULL,
    modalidad    ENUM('Presencial','Virtual') NOT NULL,
    creado_por   INT UNSIGNED NOT NULL,                     -- Administrador (RF-31)
    PRIMARY KEY (id),
    UNIQUE KEY uq_horarios_bloque (fecha, hora_inicio, modalidad),
    CONSTRAINT fk_horarios_creador FOREIGN KEY (creado_por) REFERENCES usuarios (id),
    CONSTRAINT ck_horarios_horas CHECK (hora_fin > hora_inicio)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS asesorias (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id       INT UNSIGNED NOT NULL,
    empleado_id      INT UNSIGNED NULL,
    horario_id       INT UNSIGNED NOT NULL,
    tipo             VARCHAR(80) NOT NULL,
    modalidad        ENUM('Presencial','Virtual') NOT NULL,
    estado           ENUM('Pendiente','Confirmada','Cancelada') NOT NULL DEFAULT 'Pendiente',
    enlace_reunion   VARCHAR(255) NULL,                     -- RF-35
    notas            TEXT NULL,
    creado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- Bloque ocupado solo mientras la asesoria no este cancelada. El UNIQUE sobre
    -- esta columna impide dos asesorias activas en el mismo bloque (RF-33), y al
    -- cancelar el bloque queda libre sin perder el historial.
    horario_activo   INT UNSIGNED
        GENERATED ALWAYS AS (CASE WHEN estado <> 'Cancelada' THEN horario_id ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_asesorias_horario_activo (horario_activo),
    KEY ix_asesorias_horario (horario_id),
    KEY ix_asesorias_cliente (cliente_id),
    CONSTRAINT fk_asesorias_cliente  FOREIGN KEY (cliente_id)  REFERENCES usuarios (id),
    CONSTRAINT fk_asesorias_empleado FOREIGN KEY (empleado_id) REFERENCES usuarios (id),
    CONSTRAINT fk_asesorias_horario  FOREIGN KEY (horario_id)  REFERENCES horarios_asesoria (id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- SEGUIMIENTO (RF-37 a RF-39)
-- -----------------------------------------------------------------------------
-- Historial unico de cambios de estado para los cuatro tipos de solicitud.
-- solicitud_id apunta a la tabla indicada por tipo_solicitud.
CREATE TABLE IF NOT EXISTS historial_estados (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo_solicitud   ENUM('Cotización','Asesoría','Alquiler','Uniforme') NOT NULL,
    solicitud_id     INT UNSIGNED NOT NULL,
    estado_anterior  VARCHAR(30) NULL,
    estado_nuevo     VARCHAR(30) NOT NULL,
    usuario_id       INT UNSIGNED NOT NULL,                 -- quien hizo el cambio (RF-38)
    cambiado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_historial_solicitud (tipo_solicitud, solicitud_id, cambiado_en),
    CONSTRAINT fk_historial_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notificaciones (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED NOT NULL,                      -- destinatario
    asunto      VARCHAR(150) NOT NULL,
    mensaje     TEXT NOT NULL,
    enviada     TINYINT(1) NOT NULL DEFAULT 0,
    creada_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_notificaciones_usuario (usuario_id, creada_en),
    CONSTRAINT fk_notificaciones_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;
