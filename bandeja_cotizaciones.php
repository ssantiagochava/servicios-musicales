<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/CotizacionController.php';

exigirVentas();

$estado = $_GET['estado'] ?? '';
$tipo = $_GET['tipo'] ?? '';
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';

$error = '';
$cotizaciones = [];
try {
    $cotizaciones = listarBandeja($estado, $tipo, $desde, $hasta);
} catch (PDOException $ex) {
    error_log('Bandeja: ' . $ex->getMessage());
    $error = 'No se pudo cargar la bandeja.';
}
$volver = ($_SESSION['rol_nombre'] === 'Administrador') ? 'panel_admin.php' : 'panel_empleado.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bandeja de cotizaciones - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-saxo.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-saxo">
    <h1>Bandeja de cotizaciones</h1>
    <p><a href="/servicios-musicales/<?php echo $volver; ?>">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>
    <?php if ($error !== ''): ?><p style="color: red;"><?php echo e($error); ?></p><?php endif; ?>

    <form method="GET" action="/servicios-musicales/bandeja_cotizaciones.php">
        <label>Estado
            <select name="estado">
                <option value="">Todos</option>
                <?php foreach (ESTADOS_COTIZACION as $s): ?>
                    <option value="<?php echo e($s); ?>" <?php echo $s === $estado ? 'selected' : ''; ?>><?php echo e($s); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tipo
            <select name="tipo">
                <option value="">Todos</option>
                <?php foreach (TIPOS_COTIZACION as $t): ?>
                    <option value="<?php echo e($t); ?>" <?php echo $t === $tipo ? 'selected' : ''; ?>><?php echo e($t); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Desde <input type="date" name="desde" value="<?php echo e($desde); ?>"></label>
        <label>Hasta <input type="date" name="hasta" value="<?php echo e($hasta); ?>"></label>
        <button type="submit">Filtrar</button>
        <a href="/servicios-musicales/bandeja_cotizaciones.php">Limpiar</a>
    </form>
    <br>

    <?php if (empty($cotizaciones)): ?>
        <p>No hay cotizaciones con esos filtros.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>Número</th><th>Cliente</th><th>Tipo</th><th>Estado</th><th>Responsable</th><th>Fecha</th><th></th></tr>
            <?php foreach ($cotizaciones as $c): ?>
                <tr>
                    <td><?php echo e($c['numero_seguimiento']); ?></td>
                    <td><?php echo e($c['cliente']); ?></td>
                    <td><?php echo e($c['tipo']); ?></td>
                    <td><?php echo e($c['estado']); ?></td>
                    <td><?php echo e($c['responsable']); ?></td>
                    <td><?php echo fechaHoraCR($c['creado_en']); ?></td>
                    <td><a href="/servicios-musicales/gestionar_cotizacion.php?id=<?php echo (int) $c['id']; ?>">Abrir</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
