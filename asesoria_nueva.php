<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AsesoriaController.php';

exigirRol(['Cliente']);

$errores = [];
$tipo = $_POST['tipo'] ?? '';
$notas = trim($_POST['notas'] ?? '');
$horarioSel = (int) ($_POST['horario'] ?? 0);
$filtro = $_GET['modalidad'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $r = reservarAsesoria((int) $_SESSION['usuario_id'], $horarioSel, $tipo, $notas);
    if ($r['ok']) {
        flash('Asesoría reservada. Queda pendiente de confirmación por nuestro equipo.');
        redirigir('asesoria_detalle.php?id=' . $r['id']);
    }
    $errores = $r['errores'];
}

$horarios = listarHorariosLibres($filtro);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar asesoría - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-clarinete.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-clarinete">
    <h1>Reservar asesoría</h1>
    <p><a href="/servicios-musicales/panel_cliente.php">&larr; Volver al panel</a></p>

    <form method="GET" action="/servicios-musicales/asesoria_nueva.php">
        <label>Ver horarios
            <select name="modalidad" onchange="this.form.submit()">
                <option value="">Todas las modalidades</option>
                <?php foreach (MODALIDADES as $m): ?>
                    <option value="<?php echo e($m); ?>" <?php echo $m === $filtro ? 'selected' : ''; ?>><?php echo e($m); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <noscript><button type="submit">Filtrar</button></noscript>
    </form>

    <?php if ($errores): ?>
        <ul style="color: red;"><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <?php if (empty($horarios)): ?>
        <p>No hay horarios disponibles por ahora. Vuelve a intentarlo más tarde.</p>
    <?php else: ?>
        <form method="POST" action="/servicios-musicales/asesoria_nueva.php<?php echo $filtro !== '' ? '?modalidad=' . urlencode($filtro) : ''; ?>">
            <?php echo csrfCampo(); ?>
            <div><label>Tipo de asesoría<br>
                <select name="tipo" required>
                    <option value="">Selecciona...</option>
                    <?php foreach (TIPOS_ASESORIA as $t): ?>
                        <option value="<?php echo e($t); ?>" <?php echo $t === $tipo ? 'selected' : ''; ?>><?php echo e($t); ?></option>
                    <?php endforeach; ?>
                </select></label></div><br>

            <fieldset>
                <legend>Horario disponible</legend>
                <?php foreach ($horarios as $h): ?>
                    <label style="display:block;">
                        <input type="radio" name="horario" value="<?php echo (int) $h['id']; ?>" <?php echo (int) $h['id'] === $horarioSel ? 'checked' : ''; ?> required>
                        <?php echo fechaCR($h['fecha']); ?>, <?php echo e(substr($h['hora_inicio'], 0, 5)); ?> - <?php echo e(substr($h['hora_fin'], 0, 5)); ?>
                        (<?php echo e($h['modalidad']); ?>)
                    </label>
                <?php endforeach; ?>
            </fieldset><br>

            <div><label>Comentarios (opcional)<br><textarea name="notas" rows="3" cols="50"><?php echo e($notas); ?></textarea></label></div><br>
            <button type="submit">Reservar</button>
        </form>
    <?php endif; ?>
</body>
</html>
