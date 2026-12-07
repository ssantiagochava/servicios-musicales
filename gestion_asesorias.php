<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AsesoriaController.php';

exigirVentas();

$usuarioId = (int) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $id = (int) ($_POST['id'] ?? 0);

    switch ($_POST['accion'] ?? '') {
        case 'confirmar':
            $r = confirmarAsesoria($id, $usuarioId);
            $ok = 'Asesoría confirmada.';
            break;
        case 'cancelar':
            $r = cancelarAsesoria($id, $usuarioId);
            $ok = 'Asesoría cancelada. El horario quedó libre.';
            break;
        case 'reprogramar':
            $r = reprogramarAsesoria($id, $usuarioId, (int) ($_POST['nuevo_horario'] ?? 0));
            $ok = 'Asesoría reprogramada. Queda pendiente con el nuevo horario.';
            break;
        case 'enlace':
            $r = guardarEnlaceReunion($id, $usuarioId, $_POST['enlace'] ?? '');
            $ok = 'Enlace de la reunión guardado.';
            break;
        default:
            $r = ['ok' => false, 'error' => 'Acción no válida.'];
            $ok = '';
    }
    flash($r['ok'] ? $ok : $r['error'], $r['ok'] ? 'ok' : 'error');
    redirigir('gestion_asesorias.php');
}

$asesorias = listarAsesorias(['Pendiente', 'Confirmada']);
$libres = listarHorariosLibres();
$volver = ($_SESSION['rol_nombre'] === 'Administrador') ? 'panel_admin.php' : 'panel_empleado.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de asesorías - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-violin.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-violin">
    <h1>Gestión de asesorías</h1>
    <p><a href="/servicios-musicales/<?php echo $volver; ?>">&larr; Volver al panel</a> |
       <a href="/servicios-musicales/agenda_asesorias.php">Ver agenda</a></p>
    <?php mostrarFlash(); ?>

    <?php if (empty($asesorias)): ?>
        <p>No hay asesorías pendientes ni confirmadas.</p>
    <?php endif; ?>

    <?php foreach ($asesorias as $a): ?>
        <div style="border: 1px solid #999; padding: 10px; margin-bottom: 12px; max-width: 760px;">
            <p><strong>#<?php echo (int) $a['id']; ?> &mdash; <?php echo e($a['tipo']); ?></strong> (<?php echo e($a['modalidad']); ?>)<br>
               Cliente: <?php echo e($a['cliente']); ?><br>
               Cuándo: <?php echo fechaCR($a['fecha']); ?>, <?php echo e(substr($a['hora_inicio'], 0, 5)); ?> - <?php echo e(substr($a['hora_fin'], 0, 5)); ?><br>
               Estado: <strong><?php echo e($a['estado']); ?></strong><?php echo $a['responsable'] ? ' &middot; Responsable: ' . e($a['responsable']) : ''; ?></p>
            <?php if ($a['notas']): ?><p>Comentarios del cliente: <?php echo e($a['notas']); ?></p><?php endif; ?>
            <?php if ($a['modalidad'] === 'Virtual' && $a['enlace_reunion']): ?>
                <p>Enlace: <?php echo e($a['enlace_reunion']); ?></p>
            <?php endif; ?>

            <?php if ($a['estado'] === 'Pendiente'): ?>
                <form method="POST" action="/servicios-musicales/gestion_asesorias.php" style="display:inline">
                    <?php echo csrfCampo(); ?>
                    <input type="hidden" name="accion" value="confirmar">
                    <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                    <button type="submit">Confirmar</button>
                </form>
            <?php endif; ?>

            <form method="POST" action="/servicios-musicales/gestion_asesorias.php" style="display:inline">
                <?php echo csrfCampo(); ?>
                <input type="hidden" name="accion" value="cancelar">
                <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                <button type="submit">Cancelar</button>
            </form>

            <form method="POST" action="/servicios-musicales/gestion_asesorias.php" style="display:inline">
                <?php echo csrfCampo(); ?>
                <input type="hidden" name="accion" value="reprogramar">
                <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                <select name="nuevo_horario" required aria-label="Nuevo horario">
                    <option value="">Reprogramar a...</option>
                    <?php foreach ($libres as $h): ?>
                        <?php if ($h['modalidad'] === $a['modalidad']): ?>
                            <option value="<?php echo (int) $h['id']; ?>"><?php echo fechaCR($h['fecha']); ?> <?php echo e(substr($h['hora_inicio'], 0, 5)); ?>-<?php echo e(substr($h['hora_fin'], 0, 5)); ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Reprogramar</button>
            </form>

            <?php if ($a['modalidad'] === 'Virtual'): ?>
                <form method="POST" action="/servicios-musicales/gestion_asesorias.php" style="margin-top:8px;">
                    <?php echo csrfCampo(); ?>
                    <input type="hidden" name="accion" value="enlace">
                    <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                    <input type="url" name="enlace" aria-label="Enlace de la reunión virtual" size="45" maxlength="255" placeholder="https://..." value="<?php echo e($a['enlace_reunion']); ?>" required>
                    <button type="submit">Guardar enlace</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</body>
</html>
