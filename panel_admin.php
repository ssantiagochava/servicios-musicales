<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/database.php';

require_once __DIR__ . '/helpers.php';

exigirRol(['Administrador']);

$nombreUsuario = $_SESSION['nombre'] ?? 'Administrador';
$error = '';
$resumen = ['cotizaciones' => 0, 'alquileres' => 0, 'asesorias_hoy' => 0, 'clientes' => 0];

try {
    $pdo = obtenerConexion();
    $resumen['cotizaciones'] = (int) $pdo->query("SELECT COUNT(*) FROM cotizaciones WHERE estado IN ('Pendiente','En proceso')")->fetchColumn();
    $resumen['alquileres'] = (int) $pdo->query("SELECT COUNT(*) FROM alquileres WHERE estado = 'Entregado'")->fetchColumn();
    $resumen['asesorias_hoy'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM asesorias a JOIN horarios_asesoria h ON h.id = a.horario_id
          WHERE h.fecha = CURDATE() AND a.estado = 'Confirmada'"
    )->fetchColumn();
    $resumen['clientes'] = (int) $pdo->query("SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE r.nombre = 'Cliente'")->fetchColumn();
} catch (PDOException $ex) {
    error_log('Panel admin: ' . $ex->getMessage());
    $error = 'No se pudieron cargar los datos del panel.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador - Servicios Musicales</title>
</head>
<body>
    <h1>Panel del Administrador</h1>
    <p>Bienvenido, <?php echo e($nombreUsuario); ?>.</p>
    <?php if ($error !== ''): ?><p style="color: red;"><?php echo e($error); ?></p><?php endif; ?>

    <h2>Resumen</h2>
    <ul>
        <li>Cotizaciones por atender: <?php echo $resumen['cotizaciones']; ?></li>
        <li>Alquileres activos: <?php echo $resumen['alquileres']; ?></li>
        <li>Asesorías confirmadas hoy: <?php echo $resumen['asesorias_hoy']; ?></li>
        <li>Clientes registrados: <?php echo $resumen['clientes']; ?></li>
    </ul>

    <h2>Funciones del administrador</h2>
    <ul>
        <li><a href="/servicios-musicales/bandeja_cotizaciones.php">Bandeja de cotizaciones</a></li>
        <li><a href="/servicios-musicales/admin_catalogo.php">Administrar el catálogo de instrumentos</a></li>
        <li><a href="/servicios-musicales/admin_alquileres.php">Aprobar alquileres</a></li>
        <li><a href="/servicios-musicales/gestion_alquileres.php">Entregas y devoluciones</a></li>
        <li><a href="/servicios-musicales/admin_horarios.php">Configurar horarios de asesoría</a></li>
        <li><a href="/servicios-musicales/gestion_asesorias.php">Gestionar asesorías</a></li>
        <li><a href="/servicios-musicales/agenda_asesorias.php">Agenda de asesorías</a></li>
        <li><a href="/servicios-musicales/gestion_uniformes.php">Pedidos de uniformes</a></li>
        <li><a href="/servicios-musicales/admin_usuarios.php">Usuarios: cuentas de empleados y activación</a></li>
    </ul>

    <p><a href="/servicios-musicales/logout.php">Cerrar sesión</a></p>
</body>
</html>
