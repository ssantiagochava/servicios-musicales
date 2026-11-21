<?php
require_once __DIR__ . '/auth_guard.php';

// Valida la sesión contra la base de datos y manda a cada rol a su panel.
exigirSesion();

switch ($_SESSION['rol_nombre'] ?? 'Cliente') {
    case 'Administrador':
        header('Location: /servicios-musicales/panel_admin.php');
        exit;
    case 'Empleado':
        header('Location: /servicios-musicales/panel_empleado.php');
        exit;
    case 'Cliente':
    default:
        header('Location: /servicios-musicales/panel_cliente.php');
        exit;
}
