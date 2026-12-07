<?php
require_once __DIR__ . '/auth_guard.php';

exigirRol(['Empleado']);

$nombreUsuario = $_SESSION['nombre'] ?? 'Empleado';
$rolUsuario = $_SESSION['rol_nombre'] ?? 'Empleado';
$subtipoUsuario = $_SESSION['subtipo'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Empleado - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-banjo.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-banjo">
    <h1>Panel del Empleado</h1>
    <p>Bienvenido, <?php echo htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8'); ?> (Rol: <?php echo htmlspecialchars($rolUsuario, ENT_QUOTES, 'UTF-8'); ?>).</p>

    <?php if ($subtipoUsuario !== ''): ?>
        <p>Área / Subtipo: <?php echo htmlspecialchars($subtipoUsuario, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <?php if ($subtipoUsuario === 'Ventas/Atención'): ?>
        <h2>Tus funciones</h2>
        <ul>
            <li><a href="/servicios-musicales/bandeja_cotizaciones.php">Bandeja de cotizaciones</a></li>
            <li><a href="/servicios-musicales/gestion_alquileres.php">Entregas y devoluciones de alquileres</a></li>
            <li><a href="/servicios-musicales/gestion_asesorias.php">Gestionar asesorías</a></li>
            <li><a href="/servicios-musicales/agenda_asesorias.php">Agenda de asesorías</a></li>
        </ul>
    <?php endif; ?>

    <?php if ($subtipoUsuario === 'Producción'): ?>
        <h2>Tus funciones</h2>
        <ul>
            <li><a href="/servicios-musicales/gestion_uniformes.php">Pedidos de uniformes</a></li>
        </ul>
    <?php endif; ?>

    <p><a href="/servicios-musicales/perfil.php">Mi perfil</a> &middot; <a href="/servicios-musicales/logout.php">Cerrar sesión</a></p>
</body>
</html>
