<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AlquilerController.php';

exigirRol(['Cliente']);

$instrumentoId = (int) ($_GET['instrumento'] ?? $_POST['instrumento'] ?? 0);
$inst = $instrumentoId > 0 ? obtenerInstrumento($instrumentoId) : null;
if (!$inst) {
    http_response_code(404);
    echo 'Instrumento no encontrado.';
    exit;
}

$errores = [];
$inicio = trim($_POST['inicio'] ?? '');
$fin = trim($_POST['fin'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $r = solicitarAlquiler((int) $_SESSION['usuario_id'], $instrumentoId, $inicio, $fin);
    if ($r['ok']) {
        flash('Solicitud de alquiler enviada. Costo estimado: ₡' . number_format($r['costo'], 2, ',', '.') . '. Un administrador la revisará.');
        redirigir('alquiler_detalle.php?id=' . $r['id']);
    }
    $errores = $r['errores'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar alquiler - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-ukelele.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-ukelele">
    <h1>Solicitar alquiler</h1>
    <p><a href="/servicios-musicales/catalogo.php">&larr; Volver al catálogo</a></p>

    <h2><?php echo e($inst['nombre']); ?></h2>
    <p>Tarifa: ₡<?php echo number_format((float) $inst['tarifa'], 2, ',', '.'); ?> por <?php echo e(strtolower($inst['periodo_tarifa'])); ?>.
       El costo estimado se calcula con el número de periodos, redondeado hacia arriba.</p>
    <?php if ($inst['requisitos']): ?><p><strong>Requisitos:</strong> <?php echo e($inst['requisitos']); ?></p><?php endif; ?>

    <?php if ($errores): ?>
        <ul style="color: red;"><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <form method="POST" action="/servicios-musicales/alquiler_nuevo.php">
        <?php echo csrfCampo(); ?>
        <input type="hidden" name="instrumento" value="<?php echo $instrumentoId; ?>">
        <div><label>Fecha de inicio<br><input type="date" name="inicio" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($inicio); ?>" required></label></div><br>
        <div><label>Fecha de fin<br><input type="date" name="fin" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($fin); ?>" required></label></div><br>
        <button type="submit">Enviar solicitud</button>
    </form>
</body>
</html>
