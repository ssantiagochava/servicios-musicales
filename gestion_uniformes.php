<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/UniformeController.php';

exigirProduccion();

$usuarioId = (int) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $id = (int) ($_POST['id'] ?? 0);

    switch ($_POST['accion'] ?? '') {
        case 'avanzar':
            $r = avanzarEstadoUniforme($id, $usuarioId, $_POST['desde'] ?? '');
            $ok = 'Pedido actualizado: ' . ($r['estado'] ?? '') . '.';
            break;
        case 'fecha':
            $r = fijarFechaEntregaUniforme($id, trim($_POST['fecha'] ?? ''));
            $ok = 'Fecha estimada de entrega guardada. El cliente ya la puede ver.';
            break;
        case 'tallas':
            $r = guardarTallasUniforme($id, leerFilasTallas($_POST));
            $ok = 'Tallas guardadas.';
            if (!$r['ok']) {
                $r['error'] = implode(' ', $r['errores']);
            }
            break;
        default:
            $r = ['ok' => false, 'error' => 'Acción no válida.'];
            $ok = '';
    }
    flash($r['ok'] ? $ok : $r['error'], $r['ok'] ? 'ok' : 'error');
    redirigir('gestion_uniformes.php');
}

$enCurso = listarPedidosUniforme(['Solicitado', 'En confección', 'Terminado']);
$entregados = listarPedidosUniforme(['Entregado']);
$volver = ($_SESSION['rol_nombre'] === 'Administrador') ? 'panel_admin.php' : 'panel_empleado.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos de uniformes - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-bajo.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-bajo">
    <h1>Pedidos de uniformes</h1>
    <p><a href="/servicios-musicales/<?php echo $volver; ?>">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <h2>En curso</h2>
    <?php if (empty($enCurso)): ?>
        <p>No hay pedidos en curso.</p>
    <?php endif; ?>

    <?php foreach ($enCurso as $p): ?>
        <?php
        $siguiente = siguienteEstadoUniforme($p['estado']);
        $tallasEditables = in_array($p['estado'], ['Solicitado', 'En confección'], true);
        $suma = array_sum(array_column($p['tallas'], 'cantidad'));
        ?>
        <div style="border: 1px solid #999; padding: 10px; margin-bottom: 14px; max-width: 760px;">
            <p><strong>Pedido #<?php echo (int) $p['id']; ?></strong> &mdash; cotización <?php echo e($p['numero_seguimiento']); ?><br>
               Cliente: <?php echo e($p['cliente']); ?><br>
               Cantidad total: <?php echo (int) $p['cantidad_total']; ?> uniformes<br>
               Estado: <strong><?php echo e($p['estado']); ?></strong><br>
               Entrega estimada: <?php echo $p['fecha_estimada_entrega'] ? fechaCR($p['fecha_estimada_entrega']) : 'sin definir'; ?></p>

            <p>Tallas:
                <?php if (empty($p['tallas'])): ?>
                    <span style="color: #b60;">sin registrar</span>
                <?php else: ?>
                    <?php echo e(implode(', ', array_map(fn($t) => $t['talla'] . ' × ' . $t['cantidad'], $p['tallas']))); ?>
                    <?php if ($suma !== (int) $p['cantidad_total']): ?><span style="color:red;">(no suma el total)</span><?php endif; ?>
                <?php endif; ?>
            </p>

            <?php if ($siguiente): ?>
                <form method="POST" action="/servicios-musicales/gestion_uniformes.php" style="display:inline">
                    <?php echo csrfCampo(); ?>
                    <input type="hidden" name="accion" value="avanzar">
                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                    <input type="hidden" name="desde" value="<?php echo e($p['estado']); ?>">
                    <button type="submit">Pasar a: <?php echo e($siguiente); ?></button>
                </form>
            <?php endif; ?>

            <form method="POST" action="/servicios-musicales/gestion_uniformes.php" style="display:inline; margin-left: 12px;">
                <?php echo csrfCampo(); ?>
                <input type="hidden" name="accion" value="fecha">
                <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                <label>Entrega estimada
                    <input type="date" name="fecha" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e((string) $p['fecha_estimada_entrega']); ?>" required></label>
                <button type="submit">Guardar fecha</button>
            </form>

            <?php if ($tallasEditables): ?>
                <details style="margin-top: 10px;">
                    <summary>Registrar o corregir tallas</summary>
                    <form method="POST" action="/servicios-musicales/gestion_uniformes.php">
                        <?php echo csrfCampo(); ?>
                        <input type="hidden" name="accion" value="tallas">
                        <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                        <p>La suma debe ser <?php echo (int) $p['cantidad_total']; ?>.</p>
                        <?php foreach (filasTallasFormulario($p['tallas']) as $i => $f): ?>
                            <div>
                                <input type="text" name="talla[<?php echo $i; ?>]" aria-label="Talla <?php echo $i + 1; ?>" maxlength="10" size="6" placeholder="Talla" value="<?php echo e($f['talla']); ?>">
                                <input type="number" name="cantidad[<?php echo $i; ?>]" aria-label="Cantidad de la talla <?php echo $i + 1; ?>" min="1" placeholder="Cantidad" value="<?php echo e($f['cantidad']); ?>">
                            </div>
                        <?php endforeach; ?>
                        <button type="submit">Guardar tallas</button>
                    </form>
                </details>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <h2>Entregados</h2>
    <?php if (empty($entregados)): ?>
        <p>Aún no hay pedidos entregados.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>Pedido</th><th>Cotización</th><th>Cliente</th><th>Cantidad</th></tr>
            <?php foreach ($entregados as $p): ?>
                <tr>
                    <td>#<?php echo (int) $p['id']; ?></td>
                    <td><?php echo e($p['numero_seguimiento']); ?></td>
                    <td><?php echo e($p['cliente']); ?></td>
                    <td><?php echo (int) $p['cantidad_total']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
