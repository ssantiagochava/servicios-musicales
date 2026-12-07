<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/CotizacionController.php';

exigirRol(['Cliente']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$clienteId = (int) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $r = responderCotizacionCliente($id, $clienteId, $_POST['accion'] ?? '');
    if ($r['ok']) {
        flash('Cotización ' . strtolower($r['estado']) . '.');
    } else {
        flash($r['error'], 'error');
    }
    redirigir('cotizacion_detalle.php?id=' . $id);
}

$cot = $id > 0 ? obtenerCotizacion($id, $clienteId) : null;
if (!$cot) {
    http_response_code(404);
    echo 'Cotización no encontrada.';
    exit;
}

$vigente = $cot['estado'] === 'Enviada' && $cot['vigente_hasta'] >= date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotización <?php echo e($cot['numero_seguimiento']); ?> - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-acordeon.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-acordeon">
    <h1>Cotización <?php echo e($cot['numero_seguimiento']); ?></h1>
    <p><a href="/servicios-musicales/panel_cliente.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <p><strong>Tipo:</strong> <?php echo e($cot['tipo']); ?><br>
       <strong>Estado:</strong> <?php echo e($cot['estado']); ?><br>
       <strong>Solicitada:</strong> <?php echo fechaHoraCR($cot['creado_en']); ?><br>
       <strong>Responsable:</strong> <?php echo e($cot['responsable'] ?? 'Sin asignar'); ?></p>
    <?php if ($cot['descripcion']): ?><p><strong>Comentarios:</strong> <?php echo e($cot['descripcion']); ?></p><?php endif; ?>

    <h2>Ítems</h2>
    <table border="1" cellpadding="4">
        <tr><th>Descripción</th><th>Cantidad</th><th>Marca</th><th>Características</th></tr>
        <?php foreach ($cot['items'] as $it): ?>
            <tr>
                <td><?php echo e($it['descripcion']); ?></td>
                <td><?php echo (int) $it['cantidad']; ?></td>
                <td><?php echo e($it['marca_preferida']); ?></td>
                <td><?php echo e($it['caracteristicas']); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php if ($cot['monto'] !== null): ?>
        <h2>Respuesta de la empresa</h2>
        <p><strong>Monto:</strong> ₡<?php echo number_format((float) $cot['monto'], 2, ',', '.'); ?><br>
           <strong>Vigente hasta:</strong> <?php echo fechaCR($cot['vigente_hasta']); ?></p>
        <p><?php echo nl2br(e($cot['detalle_respuesta'])); ?></p>
    <?php endif; ?>

    <?php if ($vigente): ?>
        <form method="POST" action="/servicios-musicales/cotizacion_detalle.php" style="display:inline">
            <?php echo csrfCampo(); ?>
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <button type="submit" name="accion" value="aceptar">Aceptar cotización</button>
            <button type="submit" name="accion" value="rechazar">Rechazar cotización</button>
        </form>
    <?php elseif ($cot['estado'] === 'Enviada'): ?>
        <p style="color: red;">Esta cotización venció el <?php echo fechaCR($cot['vigente_hasta']); ?> y ya no se puede aceptar.</p>
    <?php endif; ?>

    <h2>Historial de estados</h2>
    <ul>
        <?php foreach ($cot['historial'] as $h): ?>
            <li><?php echo fechaHoraCR($h['cambiado_en']); ?> &mdash;
                <?php echo $h['estado_anterior'] ? e($h['estado_anterior']) . ' &rarr; ' : ''; ?><?php echo e($h['estado_nuevo']); ?>
                (<?php echo e($h['usuario']); ?>)</li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
