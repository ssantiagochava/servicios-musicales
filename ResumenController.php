<?php
require_once __DIR__ . '/database.php';

/**
 * Datos del panel general del administrador (RF-40). Todo sale de consultas directas a la base,
 * así los totales coinciden con los registros.
 */
function resumenAdministrador(): array
{
    $pdo = obtenerConexion();

    // Cotizaciones: matriz tipo x estado.
    $tipos = ['Instrumentos', 'Accesorios', 'Uniformes', 'Banners', 'Diseño de shows', 'Asesoría'];
    $estados = ['Pendiente', 'En proceso', 'Enviada', 'Aceptada', 'Rechazada', 'Vencida'];
    $matriz = [];
    foreach ($tipos as $t) {
        $matriz[$t] = array_fill_keys($estados, 0);
    }
    foreach ($pdo->query('SELECT tipo, estado, COUNT(*) AS n FROM cotizaciones GROUP BY tipo, estado') as $f) {
        $matriz[$f['tipo']][$f['estado']] = (int) $f['n'];
    }

    $porEstado = function (string $tabla, array $estadosPosibles) use ($pdo): array {
        // El nombre de tabla se interpola en el SQL, así que solo se admiten estas tres (nunca datos externos).
        if (!in_array($tabla, ['alquileres', 'asesorias', 'pedidos_uniforme'], true)) {
            throw new InvalidArgumentException("Tabla no permitida: $tabla");
        }
        $r = array_fill_keys($estadosPosibles, 0);
        foreach ($pdo->query("SELECT estado, COUNT(*) AS n FROM $tabla GROUP BY estado") as $f) {
            $r[$f['estado']] = (int) $f['n'];
        }
        return $r;
    };

    $alquileres = $porEstado('alquileres', ['Solicitado', 'Aprobado', 'Rechazado', 'Entregado', 'Devuelto']);
    $vencidos = (int) $pdo->query("SELECT COUNT(*) FROM alquileres WHERE estado = 'Entregado' AND fecha_fin < CURDATE()")->fetchColumn();
    $asesorias = $porEstado('asesorias', ['Pendiente', 'Confirmada', 'Cancelada']);
    $uniformes = $porEstado('pedidos_uniforme', ['Solicitado', 'En confección', 'Terminado', 'Entregado']);

    $hoy = $pdo->query(
        "SELECT h.hora_inicio, h.hora_fin, a.tipo, a.modalidad, cli.nombre AS cliente
           FROM asesorias a
           JOIN horarios_asesoria h ON h.id = a.horario_id
           JOIN usuarios cli ON cli.id = a.cliente_id
          WHERE h.fecha = CURDATE() AND a.estado = 'Confirmada'
          ORDER BY h.hora_inicio"
    )->fetchAll();

    $usuarios = [];
    foreach ($pdo->query(
        'SELECT r.nombre AS rol, SUM(u.activo = 1) AS activos, SUM(u.activo = 0) AS inactivos
           FROM usuarios u JOIN roles r ON r.id = u.rol_id GROUP BY r.nombre'
    ) as $f) {
        $usuarios[$f['rol']] = ['activos' => (int) $f['activos'], 'inactivos' => (int) $f['inactivos']];
    }

    return [
        'tipos' => $tipos,
        'estados_cotizacion' => $estados,
        'matriz_cotizaciones' => $matriz,
        'alquileres' => $alquileres,
        'alquileres_vencidos' => $vencidos,
        'asesorias' => $asesorias,
        'asesorias_hoy' => $hoy,
        'uniformes' => $uniformes,
        'usuarios' => $usuarios,
    ];
}
