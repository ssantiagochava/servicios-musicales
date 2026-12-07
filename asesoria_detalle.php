<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AsesoriaController.php';

exigirRol(['Cliente']);

$id = (int) ($_GET['id'] ?? 0);
$a = $id > 0 ? obtenerAsesoria($id, (int) $_SESSION['usuario_id']) : null;
if (!$a) {
    http_response_code(404);
    echo 'Asesoría no encontrada.';
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asesoría #<?php echo $id; ?> - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-clarinete.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-clarinete">
    <h1>Asesoría #<?php echo $id; ?></h1>
    <p><a href="/servicios-musicales/panel_cliente.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <p><strong>Tipo:</strong> <?php echo e($a['tipo']); ?><br>
       <strong>Fecha:</strong> <?php echo fechaCR($a['fecha']); ?>, <?php echo e(substr($a['hora_inicio'], 0, 5)); ?> - <?php echo e(substr($a['hora_fin'], 0, 5)); ?><br>
       <strong>Modalidad:</strong> <?php echo e($a['modalidad']); ?><br>
       <strong>Estado:</strong> <?php echo e($a['estado']); ?><br>
       <strong>Atendida por:</strong> <?php echo e($a['responsable'] ?? 'Por asignar'); ?></p>
    <?php if ($a['notas']): ?><p><strong>Tus comentarios:</strong> <?php echo e($a['notas']); ?></p><?php endif; ?>

    <?php if ($a['modalidad'] === 'Virtual' && $a['estado'] !== 'Cancelada'): ?>
        <?php if ($a['enlace_reunion']): ?>
            <p><strong>Enlace de la reunión:</strong>
               <a href="<?php echo e($a['enlace_reunion']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($a['enlace_reunion']); ?></a></p>
        <?php else: ?>
            <p>El enlace de la videollamada se publicará aquí cuando el equipo lo registre.</p>
        <?php endif; ?>
    <?php endif; ?>

    <h2>Historial de estados</h2>
    <ul>
        <?php foreach ($a['historial'] as $h): ?>
            <li><?php echo fechaHoraCR($h['cambiado_en']); ?> &mdash;
                <?php echo $h['estado_anterior'] ? e($h['estado_anterior']) . ' &rarr; ' : ''; ?><?php echo e($h['estado_nuevo']); ?>
                (<?php echo e($h['usuario']); ?>)</li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
