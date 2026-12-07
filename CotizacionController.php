<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/historial.php';

const TIPOS_COTIZACION = ['Instrumentos', 'Accesorios', 'Uniformes', 'Banners', 'Diseño de shows', 'Asesoría'];
const ESTADOS_COTIZACION = ['Pendiente', 'En proceso', 'Enviada', 'Aceptada', 'Rechazada', 'Vencida'];

/**
 * Crea una cotización con sus ítems (RF-09, RF-10).
 * $items: lista de ['descripcion','cantidad','marca','caracteristicas'] ya recortados.
 * Devuelve ['ok'=>bool, 'errores'=>[], 'numero'=>string|null].
 */
function crearCotizacion(int $clienteId, string $tipo, string $descripcion, array $items): array
{
    $errores = [];
    if (!in_array($tipo, TIPOS_COTIZACION, true)) {
        $errores[] = 'Selecciona un tipo de cotización válido.';
    }

    $validos = [];
    foreach ($items as $it) {
        $desc = trim($it['descripcion'] ?? '');
        $cant = $it['cantidad'] ?? '';
        if ($desc === '' && ($cant === '' || $cant === null)) {
            continue; // fila vacía
        }
        if ($desc === '') {
            $errores[] = 'Cada ítem necesita una descripción.';
            break;
        }
        if (!ctype_digit((string) $cant) || (int) $cant < 1) {
            $errores[] = 'La cantidad debe ser mayor que cero.';
            break;
        }
        $validos[] = [
            'descripcion' => mb_substr($desc, 0, 200),
            'cantidad' => (int) $cant,
            'marca' => mb_substr(trim($it['marca'] ?? ''), 0, 80),
            'caracteristicas' => trim($it['caracteristicas'] ?? ''),
        ];
    }
    if (empty($validos) && empty($errores)) {
        $errores[] = 'Agrega al menos un ítem con cantidad mayor que cero.';
    }
    if ($errores) {
        return ['ok' => false, 'errores' => array_values(array_unique($errores)), 'numero' => null];
    }

    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();

        $pdo->prepare(
            'INSERT INTO cotizaciones (numero_seguimiento, cliente_id, tipo, descripcion)
             VALUES (:tmp, :c, :t, :d)'
        )->execute([':tmp' => 'TMP' . bin2hex(random_bytes(7)), ':c' => $clienteId, ':t' => $tipo, ':d' => $descripcion !== '' ? $descripcion : null]);
        $id = (int) $pdo->lastInsertId();

        $numero = sprintf('COT-%s-%05d', date('Y'), $id);
        $pdo->prepare('UPDATE cotizaciones SET numero_seguimiento = :n WHERE id = :id')->execute([':n' => $numero, ':id' => $id]);

        $ins = $pdo->prepare(
            'INSERT INTO cotizacion_items (cotizacion_id, descripcion, cantidad, marca_preferida, caracteristicas)
             VALUES (:c, :d, :q, :m, :k)'
        );
        foreach ($validos as $v) {
            $ins->execute([
                ':c' => $id, ':d' => $v['descripcion'], ':q' => $v['cantidad'],
                ':m' => $v['marca'] !== '' ? $v['marca'] : null,
                ':k' => $v['caracteristicas'] !== '' ? $v['caracteristicas'] : null,
            ]);
        }

        registrarHistorial($pdo, 'Cotización', $id, null, 'Pendiente', $clienteId);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('crearCotizacion: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo guardar la cotización. Intenta más tarde.'], 'numero' => null];
    }

    return ['ok' => true, 'errores' => [], 'numero' => $numero];
}

/** Historial del cliente, más reciente primero (RF-16). */
function listarCotizacionesCliente(int $clienteId): array
{
    $stmt = obtenerConexion()->prepare(
        'SELECT id, numero_seguimiento, tipo, estado, monto, vigente_hasta, creado_en
           FROM cotizaciones WHERE cliente_id = :c ORDER BY creado_en DESC, id DESC'
    );
    $stmt->execute([':c' => $clienteId]);
    return $stmt->fetchAll();
}

/** Bandeja filtrable por estado, tipo y fecha (RF-12). */
function listarBandeja(string $estado, string $tipo, string $desde, string $hasta): array
{
    $sql = 'SELECT c.id, c.numero_seguimiento, c.tipo, c.estado, c.creado_en, c.monto,
                   cli.nombre AS cliente, emp.nombre AS responsable
              FROM cotizaciones c
              JOIN usuarios cli ON cli.id = c.cliente_id
              LEFT JOIN usuarios emp ON emp.id = c.empleado_id
             WHERE 1 = 1';
    $p = [];
    if (in_array($estado, ESTADOS_COTIZACION, true)) {
        $sql .= ' AND c.estado = :estado';
        $p[':estado'] = $estado;
    }
    if (in_array($tipo, TIPOS_COTIZACION, true)) {
        $sql .= ' AND c.tipo = :tipo';
        $p[':tipo'] = $tipo;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
        $sql .= ' AND c.creado_en >= :desde';
        $p[':desde'] = $desde . ' 00:00:00';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
        $sql .= ' AND c.creado_en <= :hasta';
        $p[':hasta'] = $hasta . ' 23:59:59';
    }
    $stmt = obtenerConexion()->prepare($sql . ' ORDER BY c.creado_en DESC, c.id DESC LIMIT 200');
    $stmt->execute($p);
    return $stmt->fetchAll();
}

/** Cotización con ítems e historial. Si $clienteId se pasa, solo devuelve las de ese cliente. */
function obtenerCotizacion(int $id, ?int $clienteId = null): ?array
{
    $pdo = obtenerConexion();
    $sql = 'SELECT c.*, cli.nombre AS cliente, emp.nombre AS responsable
              FROM cotizaciones c
              JOIN usuarios cli ON cli.id = c.cliente_id
              LEFT JOIN usuarios emp ON emp.id = c.empleado_id
             WHERE c.id = :id';
    $p = [':id' => $id];
    if ($clienteId !== null) {
        $sql .= ' AND c.cliente_id = :cli';
        $p[':cli'] = $clienteId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($p);
    $cot = $stmt->fetch();
    if (!$cot) {
        return null;
    }

    $it = $pdo->prepare('SELECT descripcion, cantidad, marca_preferida, caracteristicas FROM cotizacion_items WHERE cotizacion_id = :id ORDER BY id');
    $it->execute([':id' => $id]);
    $cot['items'] = $it->fetchAll();

    $h = $pdo->prepare(
        "SELECT h.estado_anterior, h.estado_nuevo, h.cambiado_en, u.nombre AS usuario
           FROM historial_estados h JOIN usuarios u ON u.id = h.usuario_id
          WHERE h.tipo_solicitud = 'Cotización' AND h.solicitud_id = :id ORDER BY h.cambiado_en, h.id"
    );
    $h->execute([':id' => $id]);
    $cot['historial'] = $h->fetchAll();

    return $cot;
}

/** El empleado toma una cotización Pendiente -> En proceso (RF-13, RF-14). */
function tomarCotizacion(int $id, int $empleadoId): bool
{
    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        // Si ya tiene responsable asignado (RF-13), solo esa persona puede tomarla.
        $u = $pdo->prepare(
            "UPDATE cotizaciones SET estado = 'En proceso', empleado_id = :e
              WHERE id = :id AND estado = 'Pendiente' AND (empleado_id IS NULL OR empleado_id = :e2)"
        );
        $u->execute([':e' => $empleadoId, ':e2' => $empleadoId, ':id' => $id]);
        if ($u->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }
        registrarHistorial($pdo, 'Cotización', $id, 'Pendiente', 'En proceso', $empleadoId);
        $pdo->commit();
        return true;
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('tomarCotizacion: ' . $ex->getMessage());
        return false;
    }
}

/** Empleados activos de Ventas/Atención, a quienes se pueden asignar cotizaciones (RF-13). */
function listarEmpleadosVentas(): array
{
    return obtenerConexion()->query(
        "SELECT u.id, u.nombre FROM usuarios u JOIN roles r ON r.id = u.rol_id
          WHERE r.nombre = 'Empleado' AND u.subtipo_empleado = 'Ventas/Atención' AND u.activo = 1
          ORDER BY u.nombre"
    )->fetchAll();
}

/**
 * Asigna la cotización a un empleado de Ventas/Atención activo (RF-13). Solo mientras está
 * Pendiente o En proceso. El estado no cambia; solo cambia quién es el responsable.
 */
function asignarCotizacion(int $id, int $empleadoDestinoId): array
{
    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT estado FROM cotizaciones WHERE id = :id FOR UPDATE');
        $s->execute([':id' => $id]);
        $estado = $s->fetchColumn();
        if ($estado === false || !in_array($estado, ['Pendiente', 'En proceso'], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Solo se pueden asignar cotizaciones pendientes o en proceso.'];
        }

        $validos = array_column(listarEmpleadosVentas(), 'id');
        if (!in_array($empleadoDestinoId, array_map('intval', $validos), true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Selecciona un empleado de Ventas/Atención activo.'];
        }

        $pdo->prepare('UPDATE cotizaciones SET empleado_id = :e WHERE id = :id')->execute([':e' => $empleadoDestinoId, ':id' => $id]);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('asignarCotizacion: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'No se pudo asignar la cotización. Intenta más tarde.'];
    }
    return ['ok' => true, 'error' => ''];
}

/** En proceso -> Enviada con monto, detalle y vigencia (RF-14). */
function enviarRespuestaCotizacion(int $id, int $empleadoId, string $monto, string $detalle, string $vigencia): array
{
    $errores = [];
    if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $monto) || (float) $monto <= 0) {
        $errores[] = 'Ingresa un monto válido mayor que cero.';
    }
    if (trim($detalle) === '') {
        $errores[] = 'El detalle de la respuesta es obligatorio.';
    }
    $fecha = DateTime::createFromFormat('Y-m-d', $vigencia);
    if (!$fecha || $fecha->format('Y-m-d') !== $vigencia || $vigencia < date('Y-m-d')) {
        $errores[] = 'La vigencia debe ser una fecha de hoy en adelante.';
    }
    if ($errores) {
        return ['ok' => false, 'errores' => $errores];
    }

    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $u = $pdo->prepare(
            "UPDATE cotizaciones
                SET estado = 'Enviada', monto = :m, detalle_respuesta = :d, vigente_hasta = :v
              WHERE id = :id AND estado = 'En proceso' AND empleado_id = :e"
        );
        $u->execute([':m' => $monto, ':d' => trim($detalle), ':v' => $vigencia, ':id' => $id, ':e' => $empleadoId]);
        if ($u->rowCount() !== 1) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['Solo puedes responder cotizaciones que tienes en proceso.']];
        }
        registrarHistorial($pdo, 'Cotización', $id, 'En proceso', 'Enviada', $empleadoId);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('enviarRespuestaCotizacion: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo enviar la respuesta. Intenta más tarde.']];
    }
    return ['ok' => true, 'errores' => []];
}

/**
 * El cliente acepta o rechaza una cotización Enviada y vigente (RF-15).
 * Al aceptar una de uniformes se crea el pedido en estado Solicitado (RF-17).
 */
function responderCotizacionCliente(int $id, int $clienteId, string $accion): array
{
    if (!in_array($accion, ['aceptar', 'rechazar'], true)) {
        return ['ok' => false, 'error' => 'Acción no válida.'];
    }
    $nuevo = $accion === 'aceptar' ? 'Aceptada' : 'Rechazada';

    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT estado, tipo, vigente_hasta FROM cotizaciones WHERE id = :id AND cliente_id = :c FOR UPDATE');
        $s->execute([':id' => $id, ':c' => $clienteId]);
        $cot = $s->fetch();

        if (!$cot || $cot['estado'] !== 'Enviada') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Esta cotización no está disponible para responder.'];
        }

        if ($cot['vigente_hasta'] < date('Y-m-d')) {
            $pdo->prepare("UPDATE cotizaciones SET estado = 'Vencida' WHERE id = :id")->execute([':id' => $id]);
            registrarHistorial($pdo, 'Cotización', $id, 'Enviada', 'Vencida', $clienteId);
            $pdo->commit();
            return ['ok' => false, 'error' => 'La cotización está vencida y ya no se puede aceptar.'];
        }

        $pdo->prepare('UPDATE cotizaciones SET estado = :e WHERE id = :id')->execute([':e' => $nuevo, ':id' => $id]);
        registrarHistorial($pdo, 'Cotización', $id, 'Enviada', $nuevo, $clienteId);

        if ($nuevo === 'Aceptada' && $cot['tipo'] === 'Uniformes') {
            $total = $pdo->prepare('SELECT COALESCE(SUM(cantidad), 0) FROM cotizacion_items WHERE cotizacion_id = :id');
            $total->execute([':id' => $id]);
            $pdo->prepare('INSERT INTO pedidos_uniforme (cotizacion_id, cliente_id, cantidad_total) VALUES (:c, :cli, :t)')
                ->execute([':c' => $id, ':cli' => $clienteId, ':t' => (int) $total->fetchColumn()]);
            registrarHistorial($pdo, 'Uniforme', (int) $pdo->lastInsertId(), null, 'Solicitado', $clienteId);
        }

        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('responderCotizacionCliente: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'No se pudo registrar tu respuesta. Intenta más tarde.'];
    }
    return ['ok' => true, 'error' => '', 'estado' => $nuevo];
}
