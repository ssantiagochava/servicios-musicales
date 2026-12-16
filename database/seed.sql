-- =============================================================================
-- Datos iniciales y de PRUEBA (no usar en produccion).
-- Idempotente: se puede ejecutar varias veces sin duplicar filas.
-- Las contrasenas de las cuentas de prueba NO se publican: las entrega el equipo
-- por privado. Los hashes de abajo corresponden a esas cuentas.
-- =============================================================================
USE servicios_musicales;

INSERT IGNORE INTO roles (id, nombre) VALUES
    (1, 'Administrador'),
    (2, 'Empleado'),
    (3, 'Cliente');

INSERT IGNORE INTO categorias_instrumento (id, nombre) VALUES
    (1, 'Viento'),
    (2, 'Percusión'),
    (3, 'Cuerdas'),
    (4, 'Otros');

INSERT IGNORE INTO usuarios
    (id, rol_id, nombre, correo, telefono, tipo_cliente, subtipo_empleado, password_hash, activo)
VALUES
    (1, 1, 'Admin Prueba',         'admin@prueba.local',      NULL, NULL,              NULL,               '$2y$10$CNKtd79FIOOB.35EumqxB.nsKJkK6P/dqqSi/D3/vIy/bXm3Xa5Iq', 1),
    (2, 2, 'Empleado Producción',  'produccion@prueba.local', NULL, NULL,              'Producción',       '$2y$10$tRtidkVH4nr0mRky/GNzPuhiaIasKinPfm7ny6JOkBdD1e5mu.5ca', 1),
    (3, 2, 'Empleado Ventas',      'ventas@prueba.local',     NULL, NULL,              'Ventas/Atención',  '$2y$10$VJIjAkHHKMvnc2dhh5y97e8B/RSfB5mqfnmaS8IvArqoB/NRzbeyS', 1),
    (4, 3, 'Cliente Prueba',       'cliente@prueba.local',    NULL, 'Director de banda', NULL,            '$2y$10$BRz.YRmnJ7iSj08XkntBoeDlBEoolU/sD6gQ7Keiej5OfQPoUUNeC', 1);

INSERT IGNORE INTO instrumentos
    (id, categoria_id, nombre, descripcion, tarifa, periodo_tarifa, requisitos, existencias, activo)
VALUES
    (1, 1, 'Trompeta Yamaha YTR-2330', 'Trompeta en Sib para estudiantes.',   15000.00, 'Mes', 'Cédula y depósito de garantía', 5, 1),
    (2, 1, 'Flauta traversa Jupiter',  'Flauta de iniciación, con estuche.',  12000.00, 'Mes', 'Cédula y depósito de garantía', 4, 1),
    (3, 2, 'Redoblante marching 14"',  'Redoblante para marching band.',      10000.00, 'Mes', 'Carta del centro educativo',    3, 1),
    (4, 3, 'Guitarra clásica Yamaha',  'Guitarra clásica 4/4.',                9000.00, 'Mes', 'Cédula',                        6, 1);
