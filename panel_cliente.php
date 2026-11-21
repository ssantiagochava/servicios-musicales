<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/database.php';

require_once __DIR__ . '/helpers.php';

exigirRol(['Cliente']);

$nombreUsuario = $_SESSION['nombre'] ?? 'Cliente';
$error = '';
$solicitudes = [];

try {
    // Panel de seguimiento (RF-37): todas las solicitudes del cliente con su estado actual.
    $stmt = obtenerConexion()->prepare(
        "SELECT 'Cotización' AS tipo, numero_seguimiento AS referencia, creado_en AS fecha, estado,
                id AS cotizacion_id, NULL AS alquiler_id, NULL AS asesoria_id, NULL AS pedido_id
           FROM cotizaciones WHERE cliente_id = :c1
         UNION ALL
         SELECT 'Alquiler', i.nombre, a.creado_en, a.estado, NULL, a.id, NULL, NULL
           FROM alquileres a JOIN instrumentos i ON i.id = a.instrumento_id WHERE a.cliente_id = :c2
         UNION ALL
         SELECT 'Asesoría', CONCAT(h.fecha, ' ', TIME_FORMAT(h.hora_inicio, '%H:%i'), ' - ', a.tipo),
                a.creado_en, a.estado, NULL, NULL, a.id, NULL
           FROM asesorias a JOIN horarios_asesoria h ON h.id = a.horario_id WHERE a.cliente_id = :c3
         UNION ALL
         SELECT 'Uniformes', CONCAT('Pedido de ', c.numero_seguimiento), p.creado_en, p.estado, NULL, NULL, NULL, p.id
           FROM pedidos_uniforme p JOIN cotizaciones c ON c.id = p.cotizacion_id WHERE p.cliente_id = :c4
         ORDER BY fecha DESC"
    );
    $uid = $_SESSION['usuario_id'];
    $stmt->execute([':c1' => $uid, ':c2' => $uid, ':c3' => $uid, ':c4' => $uid]);
    $solicitudes = $stmt->fetchAll();
} catch (PDOException $ex) {
    error_log('Panel cliente: ' . $ex->getMessage());
    $error = 'No se pudieron cargar tus solicitudes.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Cliente - Servicios Musicales</title>
</head>
<body>
    <h1>Panel del Cliente</h1>
    <p>Bienvenido, <?php echo e($nombreUsuario); ?>.</p>
    <?php mostrarFlash(); ?>
    <?php if ($error !== ''): ?><p style="color: red;"><?php echo e($error); ?></p><?php endif; ?>

    <h2>Qué puedes hacer</h2>
    <ul>
        <li><a href="/servicios-musicales/cotizacion_nueva.php">Solicitar una cotización</a></li>
        <li><a href="/servicios-musicales/catalogo.php">Ver el catálogo y solicitar un alquiler</a></li>
        <li><a href="/servicios-musicales/asesoria_nueva.php">Reservar una asesoría</a></li>
    </ul>

    <h2>Mis solicitudes</h2>
    <?php if (empty($solicitudes)): ?>
        <p>Aún no tienes solicitudes.</p>
    <?php else: ?>
        <table border="1" cellpadding="4">
            <tr><th>Tipo</th><th>Referencia</th><th>Fecha</th><th>Estado</th></tr>
            <?php foreach ($solicitudes as $s): ?>
                <tr>
                    <td><?php echo e($s['tipo']); ?></td>
                    <td>
                        <?php if ($s['cotizacion_id']): ?>
                            <a href="/servicios-musicales/cotizacion_detalle.php?id=<?php echo (int) $s['cotizacion_id']; ?>"><?php echo e($s['referencia']); ?></a>
                        <?php elseif ($s['alquiler_id']): ?>
                            <a href="/servicios-musicales/alquiler_detalle.php?id=<?php echo (int) $s['alquiler_id']; ?>"><?php echo e($s['referencia']); ?></a>
                        <?php elseif ($s['asesoria_id']): ?>
                            <a href="/servicios-musicales/asesoria_detalle.php?id=<?php echo (int) $s['asesoria_id']; ?>"><?php echo e($s['referencia']); ?></a>
                        <?php elseif ($s['pedido_id']): ?>
                            <a href="/servicios-musicales/uniforme_detalle.php?id=<?php echo (int) $s['pedido_id']; ?>"><?php echo e($s['referencia']); ?></a>
                        <?php else: echo e($s['referencia']); endif; ?>
                    </td>
                    <td><?php echo e($s['fecha']); ?></td>
                    <td><?php echo e($s['estado']); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="/servicios-musicales/perfil.php">Mi perfil</a> &middot; <a href="/servicios-musicales/logout.php">Cerrar sesión</a></p>
</body>
</html>
