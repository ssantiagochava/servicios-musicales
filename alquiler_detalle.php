<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AlquilerController.php';

exigirRol(['Cliente']);

$id = (int) ($_GET['id'] ?? 0);
$a = $id > 0 ? obtenerAlquiler($id, (int) $_SESSION['usuario_id']) : null;
if (!$a) {
    http_response_code(404);
    echo 'Alquiler no encontrado.';
    exit;
}
$vencido = $a['estado'] === 'Entregado' && $a['fecha_fin'] < date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alquiler #<?php echo $id; ?> - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-ukelele.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-ukelele">
    <h1>Alquiler #<?php echo $id; ?></h1>
    <p><a href="/servicios-musicales/panel_cliente.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <p><strong>Instrumento:</strong> <?php echo e($a['instrumento']); ?><br>
       <strong>Periodo:</strong> <?php echo fechaCR($a['fecha_inicio']); ?> al <?php echo fechaCR($a['fecha_fin']); ?><br>
       <strong>Estado:</strong> <?php echo e($a['estado']); ?><?php echo $vencido ? ' <span style="color:red;">(vencido: devuélvelo lo antes posible)</span>' : ''; ?><br>
       <strong>Costo estimado:</strong> ₡<?php echo number_format((float) $a['costo_estimado'], 2, ',', '.'); ?></p>
    <?php if ($a['estado'] === 'Rechazado'): ?>
        <p style="color: red;"><strong>Motivo del rechazo:</strong> <?php echo e($a['motivo_rechazo']); ?></p>
    <?php endif; ?>
    <?php if ($a['entregado_en']): ?><p><strong>Entregado:</strong> <?php echo fechaHoraCR($a['entregado_en']); ?></p><?php endif; ?>
    <?php if ($a['devuelto_en']): ?><p><strong>Devuelto:</strong> <?php echo fechaHoraCR($a['devuelto_en']); ?> (<?php echo e($a['condicion_devolucion']); ?>)</p><?php endif; ?>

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
