-- =============================================================================
-- Datos iniciales y de PRUEBA (no usar en produccion).
-- Idempotente: se puede ejecutar varias veces sin duplicar filas.
-- Contrasenas de prueba (solo locales):
--   admin@prueba.local      Admin123!
--   produccion@prueba.local Prod123!
--   ventas@prueba.local     Ventas123!
--   cliente@prueba.local    Cliente123!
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
    (1, 1, 'Admin Prueba',         'admin@prueba.local',      NULL, NULL,              NULL,               '$2y$10$5ChPf2F4BP4gc4ho/NOQm.ve1KH8AS1BBmLBKjd/iJ6oFpGuK52NW', 1),
    (2, 2, 'Empleado Producción',  'produccion@prueba.local', NULL, NULL,              'Producción',       '$2y$10$cDimZlmSarvhsFzPlGz.feRgghSgE31krKYPNR.IVju1rV2dE6IKm', 1),
    (3, 2, 'Empleado Ventas',      'ventas@prueba.local',     NULL, NULL,              'Ventas/Atención',  '$2y$10$OmsCOE3R.1klM6SuIXFWW.I7iT0zJA4goyRCNSgdLHdW0.SsiIA7q', 1),
    (4, 3, 'Cliente Prueba',       'cliente@prueba.local',    NULL, 'Director de banda', NULL,            '$2y$10$Z6DcrjoynVFI9BpoDHm0iuOX7qBNRGfaKevQFKUlRKwQj3T6Jgwze', 1);

INSERT IGNORE INTO instrumentos
    (id, categoria_id, nombre, descripcion, tarifa, periodo_tarifa, requisitos, existencias, activo)
VALUES
    (1, 1, 'Trompeta Yamaha YTR-2330', 'Trompeta en Sib para estudiantes.',   15000.00, 'Mes', 'Cédula y depósito de garantía', 5, 1),
    (2, 1, 'Flauta traversa Jupiter',  'Flauta de iniciación, con estuche.',  12000.00, 'Mes', 'Cédula y depósito de garantía', 4, 1),
    (3, 2, 'Redoblante marching 14"',  'Redoblante para marching band.',      10000.00, 'Mes', 'Carta del centro educativo',    3, 1),
    (4, 3, 'Guitarra clásica Yamaha',  'Guitarra clásica 4/4.',                9000.00, 'Mes', 'Cédula',                        6, 1);
