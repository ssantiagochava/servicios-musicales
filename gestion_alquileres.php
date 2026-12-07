<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AlquilerController.php';

exigirVentas();

$usuarioId = (int) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $id = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'entregar') {
        $r = registrarEntrega($id, $usuarioId, $_POST['observaciones'] ?? '');
        flash($r['ok'] ? 'Entrega registrada.' : $r['error'], $r['ok'] ? 'ok' : 'error');
    } elseif ($accion === 'devolver') {
        $r = registrarDevolucion($id, $usuarioId, $_POST['condicion'] ?? '');
        flash($r['ok'] ? 'Devolución registrada. El instrumento vuelve a estar disponible.' : $r['error'], $r['ok'] ? 'ok' : 'error');
    }
    redirigir('gestion_alquileres.php');
}

$porEntregar = listarAlquileres(['Aprobado']);
$enCurso = listarAlquileres(['Entregado']);
$volver = ($_SESSION['rol_nombre'] === 'Administrador') ? 'panel_admin.php' : 'panel_empleado.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entregas y devoluciones - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-bateria.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-bateria">
    <h1>Entregas y devoluciones</h1>
    <p><a href="/servicios-musicales/<?php echo $volver; ?>">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <h2>Aprobados, por entregar</h2>
    <?php if (empty($porEntregar)): ?>
        <p>No hay alquileres aprobados pendientes de entrega.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>#</th><th>Cliente</th><th>Instrumento</th><th>Periodo</th><th>Registrar entrega</th></tr>
            <?php foreach ($porEntregar as $a): ?>
                <tr>
                    <td><?php echo (int) $a['id']; ?></td>
                    <td><?php echo e($a['cliente']); ?></td>
                    <td><?php echo e($a['instrumento']); ?></td>
                    <td><?php echo fechaCR($a['fecha_inicio']); ?> al <?php echo fechaCR($a['fecha_fin']); ?></td>
                    <td>
                        <form method="POST" action="/servicios-musicales/gestion_alquileres.php">
                            <?php echo csrfCampo(); ?>
                            <input type="hidden" name="accion" value="entregar">
                            <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                            <input type="text" name="observaciones" aria-label="Observaciones de la entrega" placeholder="Observaciones" maxlength="255">
                            <button type="submit">Entregar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2>En curso (entregados)</h2>
    <?php if (empty($enCurso)): ?>
        <p>No hay alquileres en curso.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>#</th><th>Cliente</th><th>Instrumento</th><th>Vence</th><th>Registrar devolución</th></tr>
            <?php foreach ($enCurso as $a): ?>
                <tr<?php echo $a['vencido'] ? ' style="background:#fdd;"' : ''; ?>>
                    <td><?php echo (int) $a['id']; ?></td>
                    <td><?php echo e($a['cliente']); ?></td>
                    <td><?php echo e($a['instrumento']); ?></td>
                    <td><?php echo fechaCR($a['fecha_fin']); ?><?php echo $a['vencido'] ? ' <strong style="color:red;">VENCIDO</strong>' : ''; ?></td>
                    <td>
                        <form method="POST" action="/servicios-musicales/gestion_alquileres.php">
                            <?php echo csrfCampo(); ?>
                            <input type="hidden" name="accion" value="devolver">
                            <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                            <select name="condicion" required aria-label="Condición del instrumento devuelto">
                                <option value="">Condición...</option>
                                <?php foreach (CONDICIONES_DEVOLUCION as $c): ?>
                                    <option value="<?php echo e($c); ?>"><?php echo e($c); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Devolver</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
