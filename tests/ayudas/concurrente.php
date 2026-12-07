<?php
// Ayuda de la suite de pruebas: ejecuta UNA operación crítica en un proceso propio, esperando
// a una hora de arranque común para que varios procesos choquen a la vez (RNF-17).
//
// Uso: php concurrente.php <accion> <hora_arranque> <params...>
//   reservar <t0> <cliente_id> <horario_id>
//   aprobar  <t0> <alquiler_id> <admin_id>
//   zona     <t0>                      (informa la zona horaria de PHP y de MySQL)

$raiz = dirname(__DIR__, 2);
require $raiz . '/AsesoriaController.php';
require $raiz . '/AlquilerController.php';

[$_, $accion, $t0] = $argv;
$params = array_slice($argv, 3);

while (microtime(true) < (float) $t0) {
    // espera activa hasta la hora común de arranque
}

switch ($accion) {
    case 'reservar':
        $r = reservarAsesoria((int) $params[0], (int) $params[1], 'Otro', '');
        echo json_encode(['ok' => $r['ok'], 'detalle' => implode(' ', $r['errores'] ?? [])]);
        break;
    case 'aprobar':
        $r = aprobarAlquiler((int) $params[0], (int) $params[1]);
        echo json_encode(['ok' => $r['ok'], 'detalle' => $r['error'] ?? '']);
        break;
    case 'zona':
        // Zona horaria efectiva de PHP y de la sesión MySQL tal como las deja el arranque de la aplicación.
        echo json_encode([
            'ok' => true,
            'php' => date_default_timezone_get(),
            'mysql' => obtenerConexion()->query('SELECT @@session.time_zone')->fetchColumn(),
        ]);
        break;
    default:
        echo json_encode(['ok' => false, 'detalle' => 'acción desconocida']);
}
