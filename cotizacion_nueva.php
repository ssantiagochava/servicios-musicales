<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/CotizacionController.php';

exigirRol(['Cliente']);

$errores = [];
$tipo = '';
$descripcion = '';
$filas = array_fill(0, 3, ['descripcion' => '', 'cantidad' => '', 'marca' => '', 'caracteristicas' => '']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $tipo = $_POST['tipo'] ?? '';
    $descripcion = trim($_POST['descripcion'] ?? '');

    $filas = [];
    $descs = (array) ($_POST['item_descripcion'] ?? []);
    foreach (array_keys($descs) as $i) {
        $filas[] = [
            'descripcion' => (string) ($descs[$i] ?? ''),
            'cantidad' => (string) ($_POST['item_cantidad'][$i] ?? ''),
            'marca' => (string) ($_POST['item_marca'][$i] ?? ''),
            'caracteristicas' => (string) ($_POST['item_caracteristicas'][$i] ?? ''),
        ];
    }

    $resultado = crearCotizacion((int) $_SESSION['usuario_id'], $tipo, $descripcion, $filas);
    if ($resultado['ok']) {
        flash('Cotización enviada. Tu número de seguimiento es ' . $resultado['numero'] . '.');
        redirigir('panel_cliente.php');
    }
    $errores = $resultado['errores'];
    while (count($filas) < 3) {
        $filas[] = ['descripcion' => '', 'cantidad' => '', 'marca' => '', 'caracteristicas' => ''];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar cotización - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-acordeon.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-acordeon">
    <h1>Solicitar cotización</h1>
    <p><a href="/servicios-musicales/panel_cliente.php">&larr; Volver al panel</a></p>

    <?php if ($errores): ?>
        <ul style="color: red;">
            <?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="/servicios-musicales/cotizacion_nueva.php">
        <?php echo csrfCampo(); ?>
        <div>
            <label for="tipo">Tipo de cotización</label><br>
            <select id="tipo" name="tipo" required>
                <option value="">Selecciona...</option>
                <?php foreach (TIPOS_COTIZACION as $t): ?>
                    <option value="<?php echo e($t); ?>" <?php echo $t === $tipo ? 'selected' : ''; ?>><?php echo e($t); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <br>
        <div>
            <label for="descripcion">Comentarios generales (opcional)</label><br>
            <textarea id="descripcion" name="descripcion" rows="3" cols="60"><?php echo e($descripcion); ?></textarea>
        </div>

        <h2>Ítems</h2>
        <p>Llena al menos un ítem. Las filas vacías se ignoran.</p>
        <table border="1" cellpadding="4">
            <tr><th>Descripción</th><th>Cantidad</th><th>Marca preferida</th><th>Características</th></tr>
            <?php foreach ($filas as $i => $f): ?>
                <tr>
                    <td><input type="text" name="item_descripcion[<?php echo $i; ?>]" aria-label="Descripción del ítem <?php echo $i + 1; ?>" maxlength="200" value="<?php echo e($f['descripcion']); ?>"></td>
                    <td><input type="number" name="item_cantidad[<?php echo $i; ?>]" aria-label="Cantidad del ítem <?php echo $i + 1; ?>" min="1" value="<?php echo e($f['cantidad']); ?>"></td>
                    <td><input type="text" name="item_marca[<?php echo $i; ?>]" aria-label="Marca preferida del ítem <?php echo $i + 1; ?>" maxlength="80" value="<?php echo e($f['marca']); ?>"></td>
                    <td><input type="text" name="item_caracteristicas[<?php echo $i; ?>]" aria-label="Características del ítem <?php echo $i + 1; ?>" value="<?php echo e($f['caracteristicas']); ?>"></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <br>
        <button type="submit">Enviar solicitud</button>
    </form>
</body>
</html>
