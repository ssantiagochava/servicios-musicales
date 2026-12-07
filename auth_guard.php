<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/sesion.php';

function cerrarSesionYIrAlLogin(bool $porInactividad = false): never
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: /servicios-musicales/login.php' . ($porInactividad ? '?expirada=1' : ''));
    exit;
}

/**
 * Exige una sesión válida. Además revalida la cuenta contra la base de datos en cada petición:
 * si el administrador la desactivó (RF-08) se cierra la sesión de inmediato, y si le cambió el
 * rol o el subtipo (RF-06) los permisos nuevos aplican sin esperar a que vuelva a iniciar sesión.
 */
function exigirSesion(): void
{
    if (empty($_SESSION['usuario_id'])) {
        header('Location: /servicios-musicales/login.php');
        exit;
    }

    // Expiración por inactividad (RNF-05): cada petición renueva el plazo.
    $ahora = time();
    if (isset($_SESSION['ultima_actividad']) && $ahora - (int) $_SESSION['ultima_actividad'] > SESION_INACTIVIDAD_MAX) {
        cerrarSesionYIrAlLogin(true);
    }
    $_SESSION['ultima_actividad'] = $ahora;

    try {
        $stmt = obtenerConexion()->prepare(
            'SELECT u.activo, u.nombre, u.subtipo_empleado, r.nombre AS rol_nombre
               FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = :id'
        );
        $stmt->execute([':id' => $_SESSION['usuario_id']]);
        $usuario = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('exigirSesion: ' . $e->getMessage());
        http_response_code(503);
        echo 'Servicio no disponible. Intenta más tarde.';
        exit;
    }

    if (!$usuario || !$usuario['activo']) {
        cerrarSesionYIrAlLogin();
    }

    $_SESSION['nombre'] = $usuario['nombre'];
    $_SESSION['rol_nombre'] = $usuario['rol_nombre'];
    $_SESSION['subtipo'] = $usuario['subtipo_empleado'];
}

// Bandeja de cotizaciones: empleados de Ventas/Atención o administrador (RF-12, RF-06).
function exigirVentas(): void
{
    exigirRol(['Empleado', 'Administrador']);
    if (($_SESSION['rol_nombre'] ?? '') === 'Empleado' && ($_SESSION['subtipo'] ?? '') !== 'Ventas/Atención') {
        http_response_code(403);
        echo 'Acceso denegado';
        exit;
    }
}

// Pedidos de uniformes: empleados de Producción o administrador (RF-19).
function exigirProduccion(): void
{
    exigirRol(['Empleado', 'Administrador']);
    if (($_SESSION['rol_nombre'] ?? '') === 'Empleado' && ($_SESSION['subtipo'] ?? '') !== 'Producción') {
        http_response_code(403);
        echo 'Acceso denegado';
        exit;
    }
}

function exigirRol(array $rolesPermitidos): void
{
    exigirSesion();
    $rolActual = $_SESSION['rol_nombre'] ?? '';

    if (!in_array($rolActual, $rolesPermitidos, true)) {
        http_response_code(403);
        echo 'Acceso denegado';
        exit;
    }
}
