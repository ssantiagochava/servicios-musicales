<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AlquilerController.php';

exigirRol(['Administrador']);

$adminId = (int) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $id = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'aprobar') {
        $r = aprobarAlquiler($id, $adminId);
        flash($r['ok'] ? 'Alquiler aprobado.' : $r['error'], $r['ok'] ? 'ok' : 'error');
    } elseif ($accion === 'rechazar') {
        $r = rechazarAlquiler($id, $adminId, $_POST['motivo'] ?? '');
        flash($r['ok'] ? 'Alquiler rechazado.' : $r['error'], $r['ok'] ? 'ok' : 'error');
    }
    redirigir('admin_alquileres.php');
}

$solicitudes = listarAlquileres(['Solicitado']);
$activos = listarAlquileres(['Aprobado', 'Entregado']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alquileres (admin) - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-guitarra.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-guitarra">
    <h1>Alquileres</h1>
    <p><a href="/servicios-musicales/panel_admin.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <h2>Solicitudes por revisar</h2>
    <?php if (empty($solicitudes)): ?>
        <p>No hay solicitudes pendientes.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>#</th><th>Cliente</th><th>Instrumento</th><th>Periodo</th><th>Costo estimado</th><th>Decisión</th></tr>
            <?php foreach ($solicitudes as $a): ?>
                <tr>
                    <td><?php echo (int) $a['id']; ?></td>
                    <td><?php echo e($a['cliente']); ?></td>
                    <td><?php echo e($a['instrumento']); ?></td>
                    <td><?php echo fechaCR($a['fecha_inicio']); ?> al <?php echo fechaCR($a['fecha_fin']); ?></td>
                    <td>₡<?php echo number_format((float) $a['costo_estimado'], 2, ',', '.'); ?></td>
                    <td>
                        <form method="POST" action="/servicios-musicales/admin_alquileres.php" style="display:inline">
                            <?php echo csrfCampo(); ?>
                            <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                            <button type="submit" name="accion" value="aprobar">Aprobar</button>
                        </form>
                        <form method="POST" action="/servicios-musicales/admin_alquileres.php" style="display:inline">
                            <?php echo csrfCampo(); ?>
                            <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                            <input type="text" name="motivo" aria-label="Motivo del rechazo" placeholder="Motivo del rechazo" maxlength="255" required>
                            <button type="submit" name="accion" value="rechazar">Rechazar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2>Aprobados y en curso</h2>
    <?php if (empty($activos)): ?>
        <p>No hay alquileres activos.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>#</th><th>Cliente</th><th>Instrumento</th><th>Periodo</th><th>Estado</th></tr>
            <?php foreach ($activos as $a): ?>
                <tr>
                    <td><?php echo (int) $a['id']; ?></td>
                    <td><?php echo e($a['cliente']); ?></td>
                    <td><?php echo e($a['instrumento']); ?></td>
                    <td><?php echo fechaCR($a['fecha_inicio']); ?> al <?php echo fechaCR($a['fecha_fin']); ?></td>
                    <td><?php echo e($a['estado']); ?><?php echo $a['vencido'] ? ' <strong style="color:red;">(VENCIDO)</strong>' : ''; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
