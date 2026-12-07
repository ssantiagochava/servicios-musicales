<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/ResumenController.php';

exigirRol(['Administrador']);

$nombreUsuario = $_SESSION['nombre'] ?? 'Administrador';
$error = '';
$r = null;

try {
    $r = resumenAdministrador();
} catch (PDOException $ex) {
    error_log('Panel admin: ' . $ex->getMessage());
    $error = 'No se pudieron cargar los datos del panel.';
}

function tablaEstados(string $titulo, array $conteos): void
{
    echo '<table border="1" cellpadding="4"><caption><strong>' . e($titulo) . '</strong></caption><tr>';
    foreach (array_keys($conteos) as $estado) {
        echo '<th>' . e($estado) . '</th>';
    }
    echo '<th>Total</th></tr><tr>';
    foreach ($conteos as $n) {
        echo '<td align="center">' . (int) $n . '</td>';
    }
    echo '<td align="center"><strong>' . array_sum($conteos) . '</strong></td></tr></table><br>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-orquesta.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-orquesta">
    <h1>Panel del Administrador</h1>
    <p>Bienvenido, <?php echo e($nombreUsuario); ?>. &middot; <a href="/servicios-musicales/perfil.php">Mi perfil</a></p>
    <?php if ($error !== ''): ?><p style="color: red;"><?php echo e($error); ?></p><?php endif; ?>

    <h2>Funciones del administrador</h2>
    <ul>
        <li><a href="/servicios-musicales/bandeja_cotizaciones.php">Bandeja de cotizaciones</a></li>
        <li><a href="/servicios-musicales/admin_catalogo.php">Administrar el catálogo de instrumentos</a></li>
        <li><a href="/servicios-musicales/admin_alquileres.php">Aprobar alquileres</a></li>
        <li><a href="/servicios-musicales/gestion_alquileres.php">Entregas y devoluciones</a></li>
        <li><a href="/servicios-musicales/admin_horarios.php">Configurar horarios de asesoría</a></li>
        <li><a href="/servicios-musicales/gestion_asesorias.php">Gestionar asesorías</a></li>
        <li><a href="/servicios-musicales/agenda_asesorias.php">Agenda de asesorías</a></li>
        <li><a href="/servicios-musicales/gestion_uniformes.php">Pedidos de uniformes</a></li>
        <li><a href="/servicios-musicales/admin_usuarios.php">Usuarios: cuentas de empleados y activación</a></li>
    </ul>

    <?php if ($r): ?>
        <h2>Resumen general</h2>

        <h3>Cotizaciones por tipo y estado</h3>
        <table border="1" cellpadding="4">
            <tr>
                <th>Tipo</th>
                <?php foreach ($r['estados_cotizacion'] as $estado): ?><th><?php echo e($estado); ?></th><?php endforeach; ?>
                <th>Total</th>
            </tr>
            <?php
            $totalesCol = array_fill_keys($r['estados_cotizacion'], 0);
            foreach ($r['tipos'] as $tipo):
                $fila = $r['matriz_cotizaciones'][$tipo];
                ?>
                <tr>
                    <td><?php echo e($tipo); ?></td>
                    <?php foreach ($fila as $estado => $n): $totalesCol[$estado] += $n; ?>
                        <td align="center"><?php echo $n; ?></td>
                    <?php endforeach; ?>
                    <td align="center"><strong><?php echo array_sum($fila); ?></strong></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td><strong>Total</strong></td>
                <?php foreach ($totalesCol as $n): ?><td align="center"><strong><?php echo $n; ?></strong></td><?php endforeach; ?>
                <td align="center"><strong><?php echo array_sum($totalesCol); ?></strong></td>
            </tr>
        </table>

        <h3>Alquileres</h3>
        <p>Activos (entregados): <strong><?php echo (int) $r['alquileres']['Entregado']; ?></strong>
           <?php if ($r['alquileres_vencidos'] > 0): ?>
               &mdash; <span style="color: red;"><?php echo (int) $r['alquileres_vencidos']; ?> vencido(s) sin devolver</span>
           <?php endif; ?></p>
        <?php tablaEstados('Alquileres por estado', $r['alquileres']); ?>

        <h3>Asesorías</h3>
        <?php tablaEstados('Asesorías por estado', $r['asesorias']); ?>
        <p><strong>Asesorías confirmadas para hoy: <?php echo count($r['asesorias_hoy']); ?></strong></p>
        <?php if ($r['asesorias_hoy']): ?>
            <ul>
                <?php foreach ($r['asesorias_hoy'] as $a): ?>
                    <li><?php echo e(substr($a['hora_inicio'], 0, 5)); ?> - <?php echo e(substr($a['hora_fin'], 0, 5)); ?>
                        &middot; <?php echo e($a['cliente']); ?> &middot; <?php echo e($a['tipo']); ?> (<?php echo e($a['modalidad']); ?>)</li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h3>Pedidos de uniformes</h3>
        <?php tablaEstados('Pedidos por estado', $r['uniformes']); ?>

        <h3>Usuarios</h3>
        <table border="1" cellpadding="4">
            <tr><th>Rol</th><th>Activos</th><th>Desactivados</th></tr>
            <?php foreach ($r['usuarios'] as $rol => $n): ?>
                <tr><td><?php echo e($rol); ?></td><td align="center"><?php echo $n['activos']; ?></td><td align="center"><?php echo $n['inactivos']; ?></td></tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="/servicios-musicales/logout.php">Cerrar sesión</a></p>
</body>
</html>
