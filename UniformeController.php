<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/historial.php';

// Orden fijo de estados (RF-19): solo se puede avanzar al siguiente.
const ESTADOS_UNIFORME = ['Solicitado', 'En confección', 'Terminado', 'Entregado'];

const SELECT_PEDIDO = 'SELECT p.*, c.numero_seguimiento, cli.nombre AS cliente
                         FROM pedidos_uniforme p
                         JOIN cotizaciones c ON c.id = p.cotizacion_id
                         JOIN usuarios cli ON cli.id = p.cliente_id';

function siguienteEstadoUniforme(string $estado): ?string
{
    $i = array_search($estado, ESTADOS_UNIFORME, true);
    return ($i !== false && isset(ESTADOS_UNIFORME[$i + 1])) ? ESTADOS_UNIFORME[$i + 1] : null;
}

/** Filas del formulario de tallas: las ya registradas más filas vacías hasta completar $minimo. */
function filasTallasFormulario(array $tallas, int $minimo = 6): array
{
    $filas = array_map(fn($t) => ['talla' => $t['talla'], 'cantidad' => (string) $t['cantidad']], $tallas);
    while (count($filas) < $minimo) {
        $filas[] = ['talla' => '', 'cantidad' => ''];
    }
    return $filas;
}

/** Lee las filas de tallas enviadas por el formulario (campos talla[] y cantidad[]). */
function leerFilasTallas(array $post): array
{
    $filas = [];
    foreach ((array) ($post['talla'] ?? []) as $i => $talla) {
        $filas[] = ['talla' => (string) $talla, 'cantidad' => (string) ($post['cantidad'][$i] ?? '')];
    }
    return $filas;
}

/** Pedidos en los estados indicados, los más antiguos primero. Incluye sus tallas. */
function listarPedidosUniforme(array $estados): array
{
    $validos = array_values(array_intersect($estados, ESTADOS_UNIFORME));
    if (!$validos) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($validos), '?'));
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare(SELECT_PEDIDO . " WHERE p.estado IN ($marcas) ORDER BY p.creado_en, p.id");
    $stmt->execute($validos);
    $pedidos = $stmt->fetchAll();

    $t = $pdo->prepare('SELECT talla, cantidad FROM uniforme_tallas WHERE pedido_id = :id ORDER BY id');
    foreach ($pedidos as &$p) {
        $t->execute([':id' => $p['id']]);
        $p['tallas'] = $t->fetchAll();
    }
    return $pedidos;
}

/** Pedido con tallas e historial. Si se pasa $clienteId, solo devuelve los de ese cliente. */
function obtenerPedidoUniforme(int $id, ?int $clienteId = null): ?array
{
    $pdo = obtenerConexion();
    $sql = SELECT_PEDIDO . ' WHERE p.id = :id';
    $p = [':id' => $id];
    if ($clienteId !== null) {
        $sql .= ' AND p.cliente_id = :c';
        $p[':c'] = $clienteId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($p);
    $pedido = $stmt->fetch();
    if (!$pedido) {
        return null;
    }

    $t = $pdo->prepare('SELECT talla, cantidad FROM uniforme_tallas WHERE pedido_id = :id ORDER BY id');
    $t->execute([':id' => $id]);
    $pedido['tallas'] = $t->fetchAll();

    $h = $pdo->prepare(
        "SELECT h.estado_anterior, h.estado_nuevo, h.cambiado_en, u.nombre AS usuario
           FROM historial_estados h JOIN usuarios u ON u.id = h.usuario_id
          WHERE h.tipo_solicitud = 'Uniforme' AND h.solicitud_id = :id ORDER BY h.cambiado_en, h.id"
    );
    $h->execute([':id' => $id]);
    $pedido['historial'] = $h->fetchAll();
    return $pedido;
}

/**
 * Registra las tallas y cantidades del pedido (RF-18). La suma debe coincidir con la cantidad total.
 * El cliente solo puede hacerlo mientras el pedido está Solicitado; Producción, hasta que se confecciona.
 * $filas: lista de ['talla' => string, 'cantidad' => string]. Las filas vacías se ignoran.
 */
function guardarTallasUniforme(int $pedidoId, array $filas, ?int $clienteId = null): array
{
    $tallas = [];
    $errores = [];
    foreach ($filas as $f) {
        $talla = mb_strtoupper(trim($f['talla'] ?? ''));
        $cant = trim((string) ($f['cantidad'] ?? ''));
        if ($talla === '' && $cant === '') {
            continue;
        }
        if ($talla === '' || mb_strlen($talla) > 10 || !ctype_digit($cant) || (int) $cant < 1) {
            $errores[] = 'Cada fila necesita una talla (máximo 10 caracteres) y una cantidad mayor que cero.';
            break;
        }
        if (isset($tallas[$talla])) {
            $errores[] = "La talla $talla está repetida; súmala en una sola fila.";
            break;
        }
        $tallas[$talla] = (int) $cant;
    }
    if (!$errores && empty($tallas)) {
        $errores[] = 'Registra al menos una talla con su cantidad.';
    }
    if ($errores) {
        return ['ok' => false, 'errores' => $errores];
    }

    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $sql = 'SELECT estado, cantidad_total, cliente_id FROM pedidos_uniforme WHERE id = :id FOR UPDATE';
        $s = $pdo->prepare($sql);
        $s->execute([':id' => $pedidoId]);
        $pedido = $s->fetch();

        if (!$pedido || ($clienteId !== null && (int) $pedido['cliente_id'] !== $clienteId)) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['Pedido no encontrado.']];
        }
        $editables = $clienteId !== null ? ['Solicitado'] : ['Solicitado', 'En confección'];
        if (!in_array($pedido['estado'], $editables, true)) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['Las tallas ya no se pueden modificar en el estado ' . $pedido['estado'] . '.']];
        }

        $suma = array_sum($tallas);
        if ($suma !== (int) $pedido['cantidad_total']) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ["La suma de las tallas ($suma) debe coincidir con la cantidad total del pedido ({$pedido['cantidad_total']})."]];
        }

        $pdo->prepare('DELETE FROM uniforme_tallas WHERE pedido_id = :id')->execute([':id' => $pedidoId]);
        $ins = $pdo->prepare('INSERT INTO uniforme_tallas (pedido_id, talla, cantidad) VALUES (:p, :t, :c)');
        foreach ($tallas as $talla => $cant) {
            $ins->execute([':p' => $pedidoId, ':t' => $talla, ':c' => $cant]);
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('guardarTallasUniforme: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudieron guardar las tallas. Intenta más tarde.']];
    }
    return ['ok' => true, 'errores' => []];
}

/** Fecha estimada de entrega que verá el cliente (RF-20). */
function fijarFechaEntregaUniforme(int $pedidoId, string $fecha): array
{
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$d || $d->format('Y-m-d') !== $fecha) {
        return ['ok' => false, 'error' => 'Indica una fecha válida.'];
    }
    if ($fecha < date('Y-m-d')) {
        return ['ok' => false, 'error' => 'La fecha estimada no puede ser anterior a hoy.'];
    }
    try {
        $u = obtenerConexion()->prepare(
            "UPDATE pedidos_uniforme SET fecha_estimada_entrega = :f WHERE id = :id AND estado <> 'Entregado'"
        );
        $u->execute([':f' => $fecha, ':id' => $pedidoId]);
        $ok = $u->rowCount() === 1;
    } catch (PDOException $ex) {
        error_log('fijarFechaEntregaUniforme: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'No se pudo guardar la fecha.'];
    }
    return $ok ? ['ok' => true, 'error' => ''] : ['ok' => false, 'error' => 'No se pudo guardar: el pedido no existe, ya fue entregado o la fecha es la misma.'];
}

/**
 * Avanza el pedido al siguiente estado (RF-19). $estadoEsperado evita saltos por doble clic o
 * por una pantalla desactualizada: si el estado real ya cambió, no se hace nada.
 */
function avanzarEstadoUniforme(int $pedidoId, int $empleadoId, string $estadoEsperado): array
{
    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT estado FROM pedidos_uniforme WHERE id = :id FOR UPDATE');
        $s->execute([':id' => $pedidoId]);
        $actual = $s->fetchColumn();

        if ($actual === false) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Pedido no encontrado.'];
        }
        if ($actual !== $estadoEsperado) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => "El pedido ya está en $actual. Recarga la página."];
        }
        $siguiente = siguienteEstadoUniforme($actual);
        if ($siguiente === null) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'El pedido ya fue entregado.'];
        }

        $pdo->prepare('UPDATE pedidos_uniforme SET estado = :e WHERE id = :id')->execute([':e' => $siguiente, ':id' => $pedidoId]);
        registrarHistorial($pdo, 'Uniforme', $pedidoId, $actual, $siguiente, $empleadoId);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('avanzarEstadoUniforme: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'No se pudo actualizar el pedido. Intenta más tarde.'];
    }
    return ['ok' => true, 'error' => '', 'estado' => $siguiente];
}
