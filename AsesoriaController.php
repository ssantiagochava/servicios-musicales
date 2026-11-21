<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/historial.php';

const MODALIDADES = ['Presencial', 'Virtual'];
const TIPOS_ASESORIA = [
    'Selección de instrumento',
    'Clases o técnica',
    'Marching band',
    'Diseño de shows',
    'Uniformes',
    'Otro',
];

/* ------------------------------------------------------------------ horarios */

function horaValida(string $h): bool
{
    $d = DateTime::createFromFormat('H:i', $h);
    return $d && $d->format('H:i') === $h;
}

/** El administrador crea un bloque de horario (RF-31). */
function crearHorario(int $adminId, string $fecha, string $inicio, string $fin, string $modalidad): array
{
    $errores = [];
    $f = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$f || $f->format('Y-m-d') !== $fecha) {
        $errores[] = 'Indica una fecha válida.';
    } elseif ($fecha < date('Y-m-d')) {
        $errores[] = 'La fecha no puede ser anterior a hoy.';
    }
    if (!horaValida($inicio) || !horaValida($fin)) {
        $errores[] = 'Indica horas de inicio y fin válidas.';
    } elseif ($fin <= $inicio) {
        $errores[] = 'La hora de fin debe ser posterior a la de inicio.';
    }
    if (!in_array($modalidad, MODALIDADES, true)) {
        $errores[] = 'Selecciona la modalidad.';
    }
    if (!$errores && $fecha === date('Y-m-d') && $inicio <= date('H:i')) {
        $errores[] = 'Ese bloque de hoy ya comenzó.';
    }
    if ($errores) {
        return ['ok' => false, 'errores' => $errores];
    }

    try {
        obtenerConexion()->prepare(
            'INSERT INTO horarios_asesoria (fecha, hora_inicio, hora_fin, modalidad, creado_por)
             VALUES (:f, :i, :fin, :m, :u)'
        )->execute([':f' => $fecha, ':i' => $inicio, ':fin' => $fin, ':m' => $modalidad, ':u' => $adminId]);
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            return ['ok' => false, 'errores' => ['Ya existe un bloque con esa fecha, hora de inicio y modalidad.']];
        }
        error_log('crearHorario: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo crear el horario.']];
    }
    return ['ok' => true, 'errores' => []];
}

/** Solo se puede borrar un bloque que nunca tuvo asesorías. */
function eliminarHorario(int $id): array
{
    try {
        $d = obtenerConexion()->prepare('DELETE FROM horarios_asesoria WHERE id = :id');
        $d->execute([':id' => $id]);
        return $d->rowCount() === 1 ? ['ok' => true, 'error' => ''] : ['ok' => false, 'error' => 'El horario no existe.'];
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            return ['ok' => false, 'error' => 'Ese horario ya tiene asesorías asociadas y no se puede eliminar.'];
        }
        error_log('eliminarHorario: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'No se pudo eliminar el horario.'];
    }
}

/** Bloques desde hoy en adelante, con indicador de si están ocupados. */
function listarHorariosAdmin(): array
{
    return obtenerConexion()->query(
        "SELECT h.*, (a.id IS NOT NULL) AS ocupado
           FROM horarios_asesoria h
           LEFT JOIN asesorias a ON a.horario_activo = h.id
          WHERE h.fecha >= CURDATE()
          ORDER BY h.fecha, h.hora_inicio, h.modalidad"
    )->fetchAll();
}

/** Bloques libres y futuros, opcionalmente de una modalidad (RF-32, RF-33). */
function listarHorariosLibres(string $modalidad = ''): array
{
    $sql = "SELECT h.* FROM horarios_asesoria h
              LEFT JOIN asesorias a ON a.horario_activo = h.id
             WHERE a.id IS NULL
               AND (h.fecha > CURDATE() OR (h.fecha = CURDATE() AND h.hora_inicio > CURTIME()))";
    $p = [];
    if (in_array($modalidad, MODALIDADES, true)) {
        $sql .= ' AND h.modalidad = :m';
        $p[':m'] = $modalidad;
    }
    $stmt = obtenerConexion()->prepare($sql . ' ORDER BY h.fecha, h.hora_inicio');
    $stmt->execute($p);
    return $stmt->fetchAll();
}

/* ---------------------------------------------------------------- asesorías */

/**
 * El cliente reserva un bloque (RF-32). El bloque se bloquea con FOR UPDATE y,
 * además, el UNIQUE de horario_activo garantiza que solo gane la primera (RF-33).
 */
function reservarAsesoria(int $clienteId, int $horarioId, string $tipo, string $notas): array
{
    if (!in_array($tipo, TIPOS_ASESORIA, true)) {
        return ['ok' => false, 'errores' => ['Selecciona el tipo de asesoría.']];
    }

    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT * FROM horarios_asesoria WHERE id = :id FOR UPDATE');
        $s->execute([':id' => $horarioId]);
        $h = $s->fetch();

        $futuro = $h && ($h['fecha'] > date('Y-m-d') || ($h['fecha'] === date('Y-m-d') && $h['hora_inicio'] > date('H:i:s')));
        if (!$h || !$futuro) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['El horario ya no está disponible. Elige otro bloque.']];
        }

        $ocupado = $pdo->prepare('SELECT 1 FROM asesorias WHERE horario_activo = :id');
        $ocupado->execute([':id' => $horarioId]);
        if ($ocupado->fetchColumn()) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['El horario ya no está disponible: otro cliente lo reservó antes. Elige otro bloque.']];
        }

        $pdo->prepare(
            'INSERT INTO asesorias (cliente_id, horario_id, tipo, modalidad, notas)
             VALUES (:c, :h, :t, :m, :n)'
        )->execute([':c' => $clienteId, ':h' => $horarioId, ':t' => $tipo, ':m' => $h['modalidad'], ':n' => trim($notas) ?: null]);
        $id = (int) $pdo->lastInsertId();
        registrarHistorial($pdo, 'Asesoría', $id, null, 'Pendiente', $clienteId);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex->getCode() === '23000') {
            return ['ok' => false, 'errores' => ['El horario ya no está disponible: otro cliente lo reservó antes. Elige otro bloque.']];
        }
        error_log('reservarAsesoria: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo reservar la asesoría. Intenta más tarde.']];
    }
    return ['ok' => true, 'errores' => [], 'id' => $id];
}

const SELECT_ASESORIA = 'SELECT a.*, h.fecha, h.hora_inicio, h.hora_fin,
                                cli.nombre AS cliente, emp.nombre AS responsable
                           FROM asesorias a
                           JOIN horarios_asesoria h ON h.id = a.horario_id
                           JOIN usuarios cli ON cli.id = a.cliente_id
                           LEFT JOIN usuarios emp ON emp.id = a.empleado_id';

function obtenerAsesoria(int $id, ?int $clienteId = null): ?array
{
    $pdo = obtenerConexion();
    $sql = SELECT_ASESORIA . ' WHERE a.id = :id';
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
          WHERE h.tipo_solicitud = 'Asesoría' AND h.solicitud_id = :id ORDER BY h.cambiado_en, h.id"
    );
    $h->execute([':id' => $id]);
    $a['historial'] = $h->fetchAll();
    return $a;
}

/** Asesorías en ciertos estados, de la más próxima a la más lejana. */
function listarAsesorias(array $estados): array
{
    $validos = array_values(array_intersect($estados, ['Pendiente', 'Confirmada', 'Cancelada']));
    if (!$validos) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($validos), '?'));
    $stmt = obtenerConexion()->prepare(
        SELECT_ASESORIA . " WHERE a.estado IN ($marcas) ORDER BY h.fecha, h.hora_inicio, a.id"
    );
    $stmt->execute($validos);
    return $stmt->fetchAll();
}

/** Agenda de asesorías confirmadas entre dos fechas (RF-36). */
function agendaConfirmadas(string $desde, string $hasta): array
{
    $stmt = obtenerConexion()->prepare(
        SELECT_ASESORIA . " WHERE a.estado = 'Confirmada' AND h.fecha BETWEEN :d AND :h
          ORDER BY h.fecha, h.hora_inicio"
    );
    $stmt->execute([':d' => $desde, ':h' => $hasta]);
    return $stmt->fetchAll();
}

/** Ejecuta un cambio sobre una asesoría bloqueada, validando estados de origen y registrando el historial. */
function cambiarAsesoria(int $id, int $empleadoId, array $estadosOrigen, ?string $nuevoEstado, ?callable $extra = null): array
{
    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT * FROM asesorias WHERE id = :id FOR UPDATE');
        $s->execute([':id' => $id]);
        $a = $s->fetch();
        if (!$a || !in_array($a['estado'], $estadosOrigen, true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'La asesoría no está en un estado que permita esta acción.'];
        }

        // $nuevoEstado null = solo se editan datos (p. ej. el enlace), sin cambio de estado ni historial.
        $campos = ['empleado_id = :emp'];
        $p = [':emp' => $empleadoId, ':id' => $id];
        if ($nuevoEstado !== null) {
            $campos[] = 'estado = :estado';
            $p[':estado'] = $nuevoEstado;
        }
        if ($extra) {
            $r = $extra($pdo, $a);
            if (isset($r['error'])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => $r['error']];
            }
            foreach ($r['campos'] ?? [] as $campo => $valor) {
                $campos[] = "$campo = :$campo"; // nombres de columna siempre de código propio
                $p[":$campo"] = $valor;
            }
        }
        $pdo->prepare('UPDATE asesorias SET ' . implode(', ', $campos) . ' WHERE id = :id')->execute($p);
        if ($nuevoEstado !== null) {
            registrarHistorial($pdo, 'Asesoría', $id, $a['estado'], $nuevoEstado, $empleadoId);
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex->getCode() === '23000') {
            return ['ok' => false, 'error' => 'Ese horario ya fue tomado por otra asesoría.'];
        }
        error_log('cambiarAsesoria: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'No se pudo actualizar la asesoría. Intenta más tarde.'];
    }
    return ['ok' => true, 'error' => ''];
}

function confirmarAsesoria(int $id, int $empleadoId): array
{
    return cambiarAsesoria($id, $empleadoId, ['Pendiente'], 'Confirmada');
}

/** Cancela y libera el bloque, porque horario_activo pasa a NULL solo (RF-34). */
function cancelarAsesoria(int $id, int $empleadoId): array
{
    return cambiarAsesoria($id, $empleadoId, ['Pendiente', 'Confirmada'], 'Cancelada');
}

/** Cambia a otro bloque libre de la misma modalidad; vuelve a Pendiente con el nuevo horario (RF-34). */
function reprogramarAsesoria(int $id, int $empleadoId, int $nuevoHorarioId): array
{
    return cambiarAsesoria($id, $empleadoId, ['Pendiente', 'Confirmada'], 'Pendiente', function (PDO $pdo, array $a) use ($nuevoHorarioId) {
        if ($nuevoHorarioId === (int) $a['horario_id']) {
            return ['error' => 'Elige un horario distinto al actual.'];
        }
        $s = $pdo->prepare('SELECT * FROM horarios_asesoria WHERE id = :id FOR UPDATE');
        $s->execute([':id' => $nuevoHorarioId]);
        $h = $s->fetch();
        $futuro = $h && ($h['fecha'] > date('Y-m-d') || ($h['fecha'] === date('Y-m-d') && $h['hora_inicio'] > date('H:i:s')));
        if (!$h || !$futuro) {
            return ['error' => 'El nuevo horario no está disponible.'];
        }
        if ($h['modalidad'] !== $a['modalidad']) {
            return ['error' => 'El nuevo horario debe tener la misma modalidad (' . $a['modalidad'] . ').'];
        }
        $o = $pdo->prepare('SELECT 1 FROM asesorias WHERE horario_activo = :id');
        $o->execute([':id' => $nuevoHorarioId]);
        if ($o->fetchColumn()) {
            return ['error' => 'Ese horario ya está ocupado.'];
        }
        return ['campos' => ['horario_id' => $nuevoHorarioId]];
    });
}

/** Registra a mano el enlace de la videollamada (RF-35). Debe ser una URL http(s) válida. */
function guardarEnlaceReunion(int $id, int $empleadoId, string $enlace): array
{
    $enlace = trim($enlace);
    if (!filter_var($enlace, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $enlace) || strlen($enlace) > 255) {
        return ['ok' => false, 'error' => 'Ingresa un enlace válido que empiece con http:// o https://.'];
    }
    return cambiarAsesoria($id, $empleadoId, ['Pendiente', 'Confirmada'], null, function (PDO $pdo, array $a) use ($enlace) {
        if ($a['modalidad'] !== 'Virtual') {
            return ['error' => 'Solo las asesorías virtuales llevan enlace de reunión.'];
        }
        return ['campos' => ['enlace_reunion' => $enlace]];
    });
}
