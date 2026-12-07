<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/CotizacionController.php';

exigirVentas();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$empleadoId = (int) $_SESSION['usuario_id'];
$errores = [];
$monto = $detalle = $vigencia = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'tomar') {
        if (tomarCotizacion($id, $empleadoId)) {
            flash('Cotización asignada a ti. Ya puedes responderla.');
        } else {
            flash('No se pudo tomar la cotización: ya no está pendiente o está asignada a otra persona.', 'error');
        }
        redirigir('gestionar_cotizacion.php?id=' . $id);
    }

    if ($accion === 'asignar') {
        $r = asignarCotizacion($id, (int) ($_POST['empleado'] ?? 0));
        flash($r['ok'] ? 'Responsable asignado.' : $r['error'], $r['ok'] ? 'ok' : 'error');
        redirigir('gestionar_cotizacion.php?id=' . $id);
    }

    if ($accion === 'responder') {
        $monto = trim($_POST['monto'] ?? '');
        $detalle = trim($_POST['detalle'] ?? '');
        $vigencia = trim($_POST['vigencia'] ?? '');
        $r = enviarRespuestaCotizacion($id, $empleadoId, $monto, $detalle, $vigencia);
        if ($r['ok']) {
            flash('Respuesta enviada al cliente.');
            redirigir('gestionar_cotizacion.php?id=' . $id);
        }
        $errores = $r['errores'];
    }
}

$cot = $id > 0 ? obtenerCotizacion($id) : null;
if (!$cot) {
    http_response_code(404);
    echo 'Cotización no encontrada.';
    exit;
}

$esMia = (int) $cot['empleado_id'] === $empleadoId;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotización <?php echo e($cot['numero_seguimiento']); ?> - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-saxo.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-saxo">
    <h1>Cotización <?php echo e($cot['numero_seguimiento']); ?></h1>
    <p><a href="/servicios-musicales/bandeja_cotizaciones.php">&larr; Volver a la bandeja</a></p>
    <?php mostrarFlash(); ?>
    <?php if ($errores): ?>
        <ul style="color: red;"><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <p><strong>Cliente:</strong> <?php echo e($cot['cliente']); ?><br>
       <strong>Tipo:</strong> <?php echo e($cot['tipo']); ?><br>
       <strong>Estado:</strong> <?php echo e($cot['estado']); ?><br>
       <strong>Responsable:</strong> <?php echo e($cot['responsable'] ?? 'Sin asignar'); ?><br>
       <strong>Solicitada:</strong> <?php echo fechaHoraCR($cot['creado_en']); ?></p>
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

    <?php if (in_array($cot['estado'], ['Pendiente', 'En proceso'], true)): ?>
        <h2>Asignar responsable</h2>
        <form method="POST" action="/servicios-musicales/gestionar_cotizacion.php">
            <?php echo csrfCampo(); ?>
            <input type="hidden" name="accion" value="asignar">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <select name="empleado" required>
                <option value="">Selecciona un empleado...</option>
                <?php foreach (listarEmpleadosVentas() as $emp): ?>
                    <option value="<?php echo (int) $emp['id']; ?>" <?php echo (int) $emp['id'] === (int) $cot['empleado_id'] ? 'selected' : ''; ?>><?php echo e($emp['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Asignar</button>
        </form>
    <?php endif; ?>

    <?php if ($cot['estado'] === 'Pendiente' && $cot['empleado_id'] !== null && !$esMia): ?>
        <h2>Atender</h2>
        <p>Esta cotización está asignada a <?php echo e($cot['responsable']); ?>. Solo esa persona puede tomarla; puedes reasignarla arriba.</p>
    <?php elseif ($cot['estado'] === 'Pendiente'): ?>
        <h2>Atender</h2>
        <form method="POST" action="/servicios-musicales/gestionar_cotizacion.php">
            <?php echo csrfCampo(); ?>
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <button type="submit" name="accion" value="tomar">Tomar esta cotización</button>
        </form>
    <?php elseif ($cot['estado'] === 'En proceso' && $esMia): ?>
        <h2>Responder al cliente</h2>
        <form method="POST" action="/servicios-musicales/gestionar_cotizacion.php">
            <?php echo csrfCampo(); ?>
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <input type="hidden" name="accion" value="responder">
            <div><label>Monto (₡)<br><input type="text" name="monto" value="<?php echo e($monto); ?>" required></label></div><br>
            <div><label>Vigente hasta<br><input type="date" name="vigencia" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($vigencia); ?>" required></label></div><br>
            <div><label>Detalle<br><textarea name="detalle" rows="4" cols="60" required><?php echo e($detalle); ?></textarea></label></div><br>
            <button type="submit">Enviar al cliente</button>
        </form>
    <?php elseif ($cot['monto'] !== null): ?>
        <h2>Respuesta enviada</h2>
        <p><strong>Monto:</strong> ₡<?php echo number_format((float) $cot['monto'], 2, ',', '.'); ?><br>
           <strong>Vigente hasta:</strong> <?php echo fechaCR($cot['vigente_hasta']); ?></p>
        <p><?php echo nl2br(e($cot['detalle_respuesta'])); ?></p>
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
