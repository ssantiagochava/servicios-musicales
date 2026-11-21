<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/historial.php';

const PERIODOS_TARIFA = ['Dia', 'Semana', 'Mes'];
const CONDICIONES_DEVOLUCION = ['Buena', 'Daño leve', 'Daño grave'];
// Estados que ocupan una existencia del instrumento en un rango de fechas.
const ESTADOS_QUE_OCUPAN = "('Aprobado','Entregado')";

function listarCategorias(): array
{
    return obtenerConexion()->query('SELECT id, nombre FROM categorias_instrumento ORDER BY id')->fetchAll();
}

/* ---------------------------------------------------------------- catálogo */

/** Catálogo del cliente: solo activos, con existencias libres hoy (RF-21, RF-22). */
function listarCatalogo(int $categoriaId, bool $soloDisponibles): array
{
    $sql = 'SELECT i.*, c.nombre AS categoria,
                   i.existencias - (
                       SELECT COUNT(*) FROM alquileres a
                        WHERE a.instrumento_id = i.id AND a.estado IN ' . ESTADOS_QUE_OCUPAN . '
                          AND a.fecha_inicio <= CURDATE() AND a.fecha_fin >= CURDATE()
                   ) AS disponibles_hoy
              FROM instrumentos i JOIN categorias_instrumento c ON c.id = i.categoria_id
             WHERE i.activo = 1';
    $p = [];
    if ($categoriaId > 0) {
        $sql .= ' AND i.categoria_id = :cat';
        $p[':cat'] = $categoriaId;
    }
    if ($soloDisponibles) {
        $sql .= ' HAVING disponibles_hoy > 0';
    }
    $stmt = obtenerConexion()->prepare($sql . ' ORDER BY i.nombre');
    $stmt->execute($p);
    return $stmt->fetchAll();
}

function obtenerInstrumento(int $id, bool $soloActivos = true): ?array
{
    $sql = 'SELECT i.*, c.nombre AS categoria FROM instrumentos i
              JOIN categorias_instrumento c ON c.id = i.categoria_id WHERE i.id = :id';
    if ($soloActivos) {
        $sql .= ' AND i.activo = 1';
    }
    $stmt = obtenerConexion()->prepare($sql);
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

/** Administración del catálogo: todos, activos o no (RF-23). */
function listarInstrumentosAdmin(): array
{
    return obtenerConexion()->query(
        'SELECT i.*, c.nombre AS categoria FROM instrumentos i
           JOIN categorias_instrumento c ON c.id = i.categoria_id ORDER BY i.activo DESC, i.nombre'
    )->fetchAll();
}

/** Valida y guarda un instrumento. $id = null crea uno nuevo (RF-23). */
function guardarInstrumento(?int $id, array $d): array
{
    $errores = [];
    $nombre = trim($d['nombre'] ?? '');
    $categoria = (int) ($d['categoria_id'] ?? 0);
    $tarifa = trim($d['tarifa'] ?? '');
    $periodo = $d['periodo_tarifa'] ?? '';
    $existencias = trim($d['existencias'] ?? '');
    $foto = trim($d['foto'] ?? '');

    if ($nombre === '') {
        $errores[] = 'El nombre es obligatorio.';
    }
    if (!in_array($categoria, array_map(fn($c) => (int) $c['id'], listarCategorias()), true)) {
        $errores[] = 'Selecciona una categoría válida.';
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $tarifa)) {
        $errores[] = 'La tarifa debe ser un número válido (0 o mayor).';
    }
    if (!in_array($periodo, PERIODOS_TARIFA, true)) {
        $errores[] = 'Selecciona el periodo de la tarifa.';
    }
    if (!ctype_digit($existencias)) {
        $errores[] = 'Las existencias deben ser un número entero (0 o mayor).';
    }
    if ($foto !== '' && !preg_match('#^https?://#i', $foto)) {
        $errores[] = 'La foto debe ser un enlace que empiece con http:// o https://.';
    }
    if ($errores) {
        return ['ok' => false, 'errores' => $errores];
    }

    $vals = [
        ':n' => mb_substr($nombre, 0, 120),
        ':cat' => $categoria,
        ':desc' => trim($d['descripcion'] ?? '') ?: null,
        ':foto' => $foto !== '' ? mb_substr($foto, 0, 255) : null,
        ':t' => $tarifa,
        ':p' => $periodo,
        ':req' => trim($d['requisitos'] ?? '') ?: null,
        ':ex' => (int) $existencias,
    ];
    try {
        $pdo = obtenerConexion();
        if ($id === null) {
            $pdo->prepare(
                'INSERT INTO instrumentos (nombre, categoria_id, descripcion, foto, tarifa, periodo_tarifa, requisitos, existencias)
                 VALUES (:n, :cat, :desc, :foto, :t, :p, :req, :ex)'
            )->execute($vals);
        } else {
            $vals[':id'] = $id;
            $pdo->prepare(
                'UPDATE instrumentos SET nombre = :n, categoria_id = :cat, descripcion = :desc, foto = :foto,
                        tarifa = :t, periodo_tarifa = :p, requisitos = :req, existencias = :ex WHERE id = :id'
            )->execute($vals);
        }
    } catch (PDOException $ex) {
        error_log('guardarInstrumento: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo guardar el instrumento.']];
    }
    return ['ok' => true, 'errores' => []];
}

function alternarInstrumento(int $id): bool
{
    $u = obtenerConexion()->prepare('UPDATE instrumentos SET activo = 1 - activo WHERE id = :id');
    $u->execute([':id' => $id]);
    return $u->rowCount() === 1;
}

/* ---------------------------------------------------- fechas, costo, stock */

function fechaValida(string $f): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d && $d->format('Y-m-d') === $f;
}

/** Número de periodos a cobrar: se redondea hacia arriba (RF-30). */
function calcularPeriodos(string $periodoTarifa, string $inicio, string $fin): int
{
    $dias = (int) (new DateTime($inicio))->diff(new DateTime($fin))->days;
    $dias = max($dias, 1);
    return match ($periodoTarifa) {
        'Semana' => (int) ceil($dias / 7),
        'Mes' => (int) ceil($dias / 30),
        default => $dias,
    };
}

function calcularCosto(array $instrumento, string $inicio, string $fin): float
{
    return round(calcularPeriodos($instrumento['periodo_tarifa'], $inicio, $fin) * (float) $instrumento['tarifa'], 2);
}

/** Unidades libres del instrumento entre dos fechas (RF-25). Usar dentro de una transacción con el instrumento bloqueado. */
function unidadesLibres(PDO $pdo, int $instrumentoId, int $existencias, string $inicio, string $fin, ?int $excluirAlquiler = null): int
{
    $sql = 'SELECT COUNT(*) FROM alquileres
             WHERE instrumento_id = :i AND estado IN ' . ESTADOS_QUE_OCUPAN . '
               AND fecha_inicio <= :fin AND fecha_fin >= :ini';
    $p = [':i' => $instrumentoId, ':fin' => $fin, ':ini' => $inicio];
    if ($excluirAlquiler !== null) {
        $sql .= ' AND id <> :ex';
        $p[':ex'] = $excluirAlquiler;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($p);
    return $existencias - (int) $stmt->fetchColumn();
}

/* ---------------------------------------------------------------- alquileres */

/** El cliente solicita un alquiler (RF-24, RF-25, RF-30). */
function solicitarAlquiler(int $clienteId, int $instrumentoId, string $inicio, string $fin): array
{
    if (!fechaValida($inicio) || !fechaValida($fin)) {
        return ['ok' => false, 'errores' => ['Indica fechas de inicio y fin válidas.']];
    }
    if ($inicio < date('Y-m-d')) {
        return ['ok' => false, 'errores' => ['La fecha de inicio no puede ser anterior a hoy.']];
    }
    if ($fin <= $inicio) {
        return ['ok' => false, 'errores' => ['La fecha de fin debe ser posterior a la de inicio.']];
    }

    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT * FROM instrumentos WHERE id = :id AND activo = 1 FOR UPDATE');
        $s->execute([':id' => $instrumentoId]);
        $inst = $s->fetch();
        if (!$inst) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['El instrumento no está disponible en el catálogo.']];
        }

        if (unidadesLibres($pdo, $instrumentoId, (int) $inst['existencias'], $inicio, $fin) < 1) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['No hay existencias de este instrumento en esas fechas. Prueba con otro periodo.']];
        }

        $costo = calcularCosto($inst, $inicio, $fin);
        $pdo->prepare(
            'INSERT INTO alquileres (instrumento_id, cliente_id, fecha_inicio, fecha_fin, costo_estimado)
             VALUES (:i, :c, :ini, :fin, :costo)'
        )->execute([':i' => $instrumentoId, ':c' => $clienteId, ':ini' => $inicio, ':fin' => $fin, ':costo' => $costo]);
        $id = (int) $pdo->lastInsertId();
        registrarHistorial($pdo, 'Alquiler', $id, null, 'Solicitado', $clienteId);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('solicitarAlquiler: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo registrar la solicitud. Intenta más tarde.']];
    }
    return ['ok' => true, 'errores' => [], 'id' => $id, 'costo' => $costo];
}

/** Lista alquileres. Filtra por estados y, opcionalmente, por cliente. Marca los vencidos (RF-29). */
function listarAlquileres(array $estados, ?int $clienteId = null): array
{
    $validos = array_values(array_intersect($estados, ['Solicitado', 'Aprobado', 'Rechazado', 'Entregado', 'Devuelto']));
    if (!$validos) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($validos), '?'));
    $sql = "SELECT a.*, i.nombre AS instrumento, u.nombre AS cliente,
                   (a.estado = 'Entregado' AND a.fecha_fin < CURDATE()) AS vencido
              FROM alquileres a
              JOIN instrumentos i ON i.id = a.instrumento_id
              JOIN usuarios u ON u.id = a.cliente_id
             WHERE a.estado IN ($marcas)";
    $p = $validos;
    if ($clienteId !== null) {
        $sql .= ' AND a.cliente_id = ?';
        $p[] = $clienteId;
    }
    $stmt = obtenerConexion()->prepare($sql . ' ORDER BY a.fecha_inicio, a.id');
    $stmt->execute($p);
    return $stmt->fetchAll();
}

function obtenerAlquiler(int $id, ?int $clienteId = null): ?array
{
    $pdo = obtenerConexion();
    $sql = "SELECT a.*, i.nombre AS instrumento, i.periodo_tarifa, i.tarifa, u.nombre AS cliente
              FROM alquileres a
              JOIN instrumentos i ON i.id = a.instrumento_id
              JOIN usuarios u ON u.id = a.cliente_id
             WHERE a.id = :id";
    $p = [':id' => $id];
    if ($clienteId !== null) {
        $sql .= ' AND a.cliente_id = :c';
        $p[':c'] = $clienteId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($p);
    $a = $stmt->fetch();
    if (!$a) {
        return null;
    }
    $h = $pdo->prepare(
        "SELECT h.estado_anterior, h.estado_nuevo, h.cambiado_en, u.nombre AS usuario
           FROM historial_estados h JOIN usuarios u ON u.id = h.usuario_id
          WHERE h.tipo_solicitud = 'Alquiler' AND h.solicitud_id = :id ORDER BY h.cambiado_en, h.id"
    );
    $h->execute([':id' => $id]);
    $a['historial'] = $h->fetchAll();
    return $a;
}

/** Cambia el estado de un alquiler dentro de una transacción, validando el estado de origen. */
function transicionAlquiler(int $id, string $desde, string $hacia, int $usuarioId, array $camposExtra = [], bool $revisarStock = false): array
{
    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare(
            'SELECT a.*, i.existencias FROM alquileres a JOIN instrumentos i ON i.id = a.instrumento_id
              WHERE a.id = :id FOR UPDATE'
        );
        $s->execute([':id' => $id]);
        $a = $s->fetch();
        if (!$a || $a['estado'] !== $desde) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => "Solo se puede pasar a $hacia desde el estado $desde."];
        }

        if ($revisarStock) {
            // Se vuelve a validar al aprobar: otra solicitud pudo ocupar las existencias.
            $pdo->prepare('SELECT id FROM instrumentos WHERE id = :i FOR UPDATE')->execute([':i' => $a['instrumento_id']]);
            if (unidadesLibres($pdo, (int) $a['instrumento_id'], (int) $a['existencias'], $a['fecha_inicio'], $a['fecha_fin'], $id) < 1) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Ya no hay existencias para esas fechas; no se puede aprobar.'];
            }
        }

        $sets = ['estado = :estado'];
        $p = [':estado' => $hacia, ':id' => $id];
        foreach ($camposExtra as $campo => $valor) {
            $sets[] = "$campo = :$campo"; // $campo viene siempre de código propio, nunca del usuario
            $p[":$campo"] = $valor;
        }
        $pdo->prepare('UPDATE alquileres SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($p);
        registrarHistorial($pdo, 'Alquiler', $id, $desde, $hacia, $usuarioId);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('transicionAlquiler: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'No se pudo actualizar el alquiler. Intenta más tarde.'];
    }
    return ['ok' => true, 'error' => ''];
}

/** Solo el administrador aprueba (RF-26). */
function aprobarAlquiler(int $id, int $adminId): array
{
    return transicionAlquiler($id, 'Solicitado', 'Aprobado', $adminId, ['aprobado_por' => $adminId], true);
}

function rechazarAlquiler(int $id, int $adminId, string $motivo): array
{
    $motivo = trim($motivo);
    if ($motivo === '') {
        return ['ok' => false, 'error' => 'Indica el motivo del rechazo.'];
    }
    return transicionAlquiler($id, 'Solicitado', 'Rechazado', $adminId, [
        'aprobado_por' => $adminId,
        'motivo_rechazo' => mb_substr($motivo, 0, 255),
    ]);
}

/** Solo alquileres Aprobados pasan a Entregado (RF-27). */
function registrarEntrega(int $id, int $empleadoId, string $observaciones): array
{
    return transicionAlquiler($id, 'Aprobado', 'Entregado', $empleadoId, [
        'entregado_en' => date('Y-m-d H:i:s'),
        'observaciones_entrega' => mb_substr(trim($observaciones), 0, 255) ?: null,
    ]);
}

/** Entregado -> Devuelto, con condición del instrumento (RF-28). La existencia queda libre sola. */
function registrarDevolucion(int $id, int $empleadoId, string $condicion): array
{
    if (!in_array($condicion, CONDICIONES_DEVOLUCION, true)) {
        return ['ok' => false, 'error' => 'Selecciona la condición del instrumento.'];
    }
    return transicionAlquiler($id, 'Entregado', 'Devuelto', $empleadoId, [
        'devuelto_en' => date('Y-m-d H:i:s'),
        'condicion_devolucion' => $condicion,
    ]);
}
