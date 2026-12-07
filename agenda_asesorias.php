<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AsesoriaController.php';

exigirVentas();

$vista = ($_GET['vista'] ?? 'dia') === 'semana' ? 'semana' : 'dia';
$fecha = $_GET['fecha'] ?? date('Y-m-d');
$f = DateTime::createFromFormat('Y-m-d', $fecha);
if (!$f || $f->format('Y-m-d') !== $fecha) {
    $fecha = date('Y-m-d');
    $f = new DateTime($fecha);
}

if ($vista === 'semana') {
    $desde = (clone $f)->modify('monday this week')->format('Y-m-d');
    $hasta = (clone $f)->modify('sunday this week')->format('Y-m-d');
} else {
    $desde = $hasta = $fecha;
}

$asesorias = agendaConfirmadas($desde, $hasta);
$anterior = (clone $f)->modify($vista === 'semana' ? '-7 days' : '-1 day')->format('Y-m-d');
$siguiente = (clone $f)->modify($vista === 'semana' ? '+7 days' : '+1 day')->format('Y-m-d');
$base = '/servicios-musicales/agenda_asesorias.php?vista=' . $vista . '&fecha=';
$volver = ($_SESSION['rol_nombre'] === 'Administrador') ? 'panel_admin.php' : 'panel_empleado.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda de asesorías - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-arpa.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-arpa">
    <h1>Agenda de asesorías</h1>
    <p><a href="/servicios-musicales/<?php echo $volver; ?>">&larr; Volver al panel</a> |
       <a href="/servicios-musicales/gestion_asesorias.php">Gestionar asesorías</a></p>

    <p>
        <a href="/servicios-musicales/agenda_asesorias.php?vista=dia&fecha=<?php echo e($fecha); ?>"><?php echo $vista === 'dia' ? '<strong>Día</strong>' : 'Día'; ?></a> |
        <a href="/servicios-musicales/agenda_asesorias.php?vista=semana&fecha=<?php echo e($fecha); ?>"><?php echo $vista === 'semana' ? '<strong>Semana</strong>' : 'Semana'; ?></a>
        &nbsp;&nbsp;
        <a href="<?php echo e($base . $anterior); ?>">&larr; Anterior</a>
        <a href="<?php echo e($base . date('Y-m-d')); ?>">Hoy</a>
        <a href="<?php echo e($base . $siguiente); ?>">Siguiente &rarr;</a>
    </p>
    <h2><?php echo $vista === 'semana' ? 'Semana del ' . fechaCR($desde) . ' al ' . fechaCR($hasta) : fechaCR($fecha); ?></h2>

    <?php if (empty($asesorias)): ?>
        <p>No hay asesorías confirmadas en este periodo.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>Fecha</th><th>Horario</th><th>Cliente</th><th>Tipo</th><th>Modalidad</th><th>Responsable</th></tr>
            <?php foreach ($asesorias as $a): ?>
                <tr>
                    <td><?php echo fechaCR($a['fecha']); ?></td>
                    <td><?php echo e(substr($a['hora_inicio'], 0, 5)); ?> - <?php echo e(substr($a['hora_fin'], 0, 5)); ?></td>
                    <td><?php echo e($a['cliente']); ?></td>
                    <td><?php echo e($a['tipo']); ?></td>
                    <td><?php echo e($a['modalidad']); ?></td>
                    <td><?php echo e($a['responsable']); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
