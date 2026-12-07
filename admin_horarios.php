<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AsesoriaController.php';

exigirRol(['Administrador']);

$errores = [];
$fecha = $inicio = $fin = $modalidad = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $fecha = trim($_POST['fecha'] ?? '');
        $inicio = trim($_POST['hora_inicio'] ?? '');
        $fin = trim($_POST['hora_fin'] ?? '');
        $modalidad = $_POST['modalidad'] ?? '';
        $r = crearHorario((int) $_SESSION['usuario_id'], $fecha, $inicio, $fin, $modalidad);
        if ($r['ok']) {
            flash('Bloque de horario creado. Ya está disponible para los clientes.');
            redirigir('admin_horarios.php');
        }
        $errores = $r['errores'];
    } elseif ($accion === 'eliminar') {
        $r = eliminarHorario((int) ($_POST['id'] ?? 0));
        flash($r['ok'] ? 'Horario eliminado.' : $r['error'], $r['ok'] ? 'ok' : 'error');
        redirigir('admin_horarios.php');
    }
}

$horarios = listarHorariosAdmin();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horarios de asesoría - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-flauta.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-flauta">
    <h1>Horarios de asesoría</h1>
    <p><a href="/servicios-musicales/panel_admin.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <h2>Nuevo bloque</h2>
    <?php if ($errores): ?>
        <ul style="color: red;"><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="POST" action="/servicios-musicales/admin_horarios.php">
        <?php echo csrfCampo(); ?>
        <input type="hidden" name="accion" value="crear">
        <label>Fecha <input type="date" name="fecha" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($fecha); ?>" required></label>
        <label>Desde <input type="time" name="hora_inicio" value="<?php echo e($inicio); ?>" required></label>
        <label>Hasta <input type="time" name="hora_fin" value="<?php echo e($fin); ?>" required></label>
        <label>Modalidad
            <select name="modalidad" required>
                <option value="">Selecciona...</option>
                <?php foreach (MODALIDADES as $m): ?>
                    <option value="<?php echo e($m); ?>" <?php echo $m === $modalidad ? 'selected' : ''; ?>><?php echo e($m); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Crear bloque</button>
    </form>

    <h2>Próximos bloques</h2>
    <?php if (empty($horarios)): ?>
        <p>Aún no hay bloques creados.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>Fecha</th><th>Horario</th><th>Modalidad</th><th>Estado</th><th></th></tr>
            <?php foreach ($horarios as $h): ?>
                <tr>
                    <td><?php echo fechaCR($h['fecha']); ?></td>
                    <td><?php echo e(substr($h['hora_inicio'], 0, 5)); ?> - <?php echo e(substr($h['hora_fin'], 0, 5)); ?></td>
                    <td><?php echo e($h['modalidad']); ?></td>
                    <td><?php echo $h['ocupado'] ? 'Reservado' : 'Disponible'; ?></td>
                    <td>
                        <?php if (!$h['ocupado']): ?>
                            <form method="POST" action="/servicios-musicales/admin_horarios.php">
                                <?php echo csrfCampo(); ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?php echo (int) $h['id']; ?>">
                                <button type="submit">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
