<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/SeguimientoController.php';

exigirRol(['Cliente']);

$nombreUsuario = $_SESSION['nombre'] ?? 'Cliente';
$error = '';
$solicitudes = [];

try {
    $solicitudes = solicitudesDelCliente((int) $_SESSION['usuario_id']);
} catch (PDOException $ex) {
    error_log('Panel cliente: ' . $ex->getMessage());
    $error = 'No se pudieron cargar tus solicitudes.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Cliente - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-xilofono.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-xilofono">
    <h1>Panel del Cliente</h1>
    <p>Bienvenido, <?php echo e($nombreUsuario); ?>.</p>
    <?php mostrarFlash(); ?>
    <?php if ($error !== ''): ?><p style="color: red;"><?php echo e($error); ?></p><?php endif; ?>

    <h2>Qué puedes hacer</h2>
    <ul>
        <li><a href="/servicios-musicales/cotizacion_nueva.php">Solicitar una cotización</a></li>
        <li><a href="/servicios-musicales/catalogo.php">Ver el catálogo y solicitar un alquiler</a></li>
        <li><a href="/servicios-musicales/asesoria_nueva.php">Reservar una asesoría</a></li>
    </ul>

    <h2>Mis solicitudes</h2>
    <?php if (empty($solicitudes)): ?>
        <p>Aún no tienes solicitudes.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>Tipo</th><th>Referencia</th><th>Fecha</th><th>Estado</th></tr>
            <?php foreach ($solicitudes as $s): ?>
                <tr>
                    <td><?php echo e($s['tipo']); ?></td>
                    <td>
                        <?php if ($s['cotizacion_id']): ?>
                            <a href="/servicios-musicales/cotizacion_detalle.php?id=<?php echo (int) $s['cotizacion_id']; ?>"><?php echo e($s['referencia']); ?></a>
                        <?php elseif ($s['alquiler_id']): ?>
                            <a href="/servicios-musicales/alquiler_detalle.php?id=<?php echo (int) $s['alquiler_id']; ?>"><?php echo e($s['referencia']); ?></a>
                        <?php elseif ($s['asesoria_id']): ?>
                            <a href="/servicios-musicales/asesoria_detalle.php?id=<?php echo (int) $s['asesoria_id']; ?>"><?php echo e($s['referencia']); ?></a>
                        <?php elseif ($s['pedido_id']): ?>
                            <a href="/servicios-musicales/uniforme_detalle.php?id=<?php echo (int) $s['pedido_id']; ?>"><?php echo e($s['referencia']); ?></a>
                        <?php else: echo e($s['referencia']); endif; ?>
                    </td>
                    <td><?php echo fechaHoraCR($s['fecha']); ?></td>
                    <td><?php echo e($s['estado']); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="/servicios-musicales/perfil.php">Mi perfil</a> &middot; <a href="/servicios-musicales/logout.php">Cerrar sesión</a></p>
</body>
</html>
