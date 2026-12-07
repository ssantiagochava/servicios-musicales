<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/UniformeController.php';

exigirRol(['Cliente']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$clienteId = (int) $_SESSION['usuario_id'];
$errores = [];
$filasPost = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $filasPost = leerFilasTallas($_POST);
    $r = guardarTallasUniforme($id, $filasPost, $clienteId);
    if ($r['ok']) {
        flash('Tallas guardadas.');
        redirigir('uniforme_detalle.php?id=' . $id);
    }
    $errores = $r['errores'];
}

$p = $id > 0 ? obtenerPedidoUniforme($id, $clienteId) : null;
if (!$p) {
    http_response_code(404);
    echo 'Pedido no encontrado.';
    exit;
}
$puedeEditar = $p['estado'] === 'Solicitado';
$filas = $filasPost !== null ? $filasPost : filasTallasFormulario($p['tallas']);
while (count($filas) < 6) {
    $filas[] = ['talla' => '', 'cantidad' => ''];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido de uniformes #<?php echo $id; ?> - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-acordeon.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-acordeon">
    <h1>Pedido de uniformes #<?php echo $id; ?></h1>
    <p><a href="/servicios-musicales/panel_cliente.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <p><strong>Cotización de origen:</strong> <?php echo e($p['numero_seguimiento']); ?><br>
       <strong>Cantidad total:</strong> <?php echo (int) $p['cantidad_total']; ?> uniformes<br>
       <strong>Estado:</strong> <?php echo e($p['estado']); ?><br>
       <strong>Entrega estimada:</strong> <?php echo $p['fecha_estimada_entrega'] ? fechaCR($p['fecha_estimada_entrega']) : 'Aún sin definir'; ?></p>

    <h2>Tallas</h2>
    <?php if ($errores): ?>
        <ul style="color: red;"><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <?php if ($puedeEditar): ?>
        <p>Indica cuántos uniformes necesitas por talla. La suma debe ser <?php echo (int) $p['cantidad_total']; ?>.</p>
        <form method="POST" action="/servicios-musicales/uniforme_detalle.php">
            <?php echo csrfCampo(); ?>
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <?php foreach ($filas as $i => $f): ?>
                <div>
                    <input type="text" name="talla[<?php echo $i; ?>]" aria-label="Talla <?php echo $i + 1; ?>" maxlength="10" size="6" placeholder="Talla" value="<?php echo e($f['talla']); ?>">
                    <input type="number" name="cantidad[<?php echo $i; ?>]" aria-label="Cantidad de la talla <?php echo $i + 1; ?>" min="1" placeholder="Cantidad" value="<?php echo e($f['cantidad']); ?>">
                </div>
            <?php endforeach; ?>
            <br><button type="submit">Guardar tallas</button>
        </form>
    <?php elseif (empty($p['tallas'])): ?>
        <p>No se registraron tallas.</p>
    <?php else: ?>
        <p>Las tallas ya no se pueden modificar porque el pedido está en <?php echo e($p['estado']); ?>.</p>
        <table border="1" cellpadding="4">
            <tr><th>Talla</th><th>Cantidad</th></tr>
            <?php foreach ($p['tallas'] as $t): ?>
                <tr><td><?php echo e($t['talla']); ?></td><td><?php echo (int) $t['cantidad']; ?></td></tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2>Historial de estados</h2>
    <ul>
        <?php foreach ($p['historial'] as $h): ?>
            <li><?php echo fechaHoraCR($h['cambiado_en']); ?> &mdash;
                <?php echo $h['estado_anterior'] ? e($h['estado_anterior']) . ' &rarr; ' : ''; ?><?php echo e($h['estado_nuevo']); ?>
                (<?php echo e($h['usuario']); ?>)</li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
