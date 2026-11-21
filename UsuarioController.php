<?php
require_once __DIR__ . '/database.php';

const SUBTIPOS_EMPLEADO = ['Ventas/Atención', 'Producción'];

/** Todas las cuentas con su rol, para la administración (RF-06, RF-08). */
function listarUsuarios(): array
{
    return obtenerConexion()->query(
        'SELECT u.id, u.nombre, u.correo, u.telefono, u.tipo_cliente, u.subtipo_empleado, u.activo,
                u.creado_en, r.nombre AS rol
           FROM usuarios u JOIN roles r ON r.id = u.rol_id
          ORDER BY FIELD(r.nombre, \'Administrador\', \'Empleado\', \'Cliente\'), u.nombre'
    )->fetchAll();
}

function obtenerUsuario(int $id): ?array
{
    $stmt = obtenerConexion()->prepare(
        'SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = :id'
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

/** Valida los datos comunes de una cuenta de empleado. Devuelve la lista de errores. */
function validarDatosEmpleado(string $nombre, string $telefono, string $subtipo): array
{
    $errores = [];
    if ($nombre === '') {
        $errores[] = 'El nombre completo es obligatorio.';
    }
    if ($telefono !== '' && !preg_match('/^[0-9+\-\s]{8,25}$/', $telefono)) {
        $errores[] = 'El teléfono solo puede tener números, espacios, + y guiones (mínimo 8 caracteres).';
    }
    if (!in_array($subtipo, SUBTIPOS_EMPLEADO, true)) {
        $errores[] = 'Selecciona el subtipo del empleado.';
    }
    return $errores;
}

/** El administrador crea una cuenta de empleado con su subtipo (RF-06). */
function crearEmpleado(string $nombre, string $correo, string $telefono, string $subtipo, string $password): array
{
    $errores = validarDatosEmpleado($nombre, $telefono, $subtipo);
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if (strlen($password) < 8) {
        $errores[] = 'La contraseña inicial debe tener al menos 8 caracteres.';
    }
    if ($errores) {
        return ['ok' => false, 'errores' => $errores];
    }

    try {
        obtenerConexion()->prepare(
            "INSERT INTO usuarios (rol_id, nombre, correo, telefono, subtipo_empleado, password_hash)
             VALUES ((SELECT id FROM roles WHERE nombre = 'Empleado'), :n, :c, :t, :s, :h)"
        )->execute([
            ':n' => mb_substr($nombre, 0, 120),
            ':c' => $correo,
            ':t' => $telefono !== '' ? $telefono : null,
            ':s' => $subtipo,
            ':h' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            return ['ok' => false, 'errores' => ['Ese correo electrónico ya está registrado.']];
        }
        error_log('crearEmpleado: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo crear la cuenta. Intenta más tarde.']];
    }
    return ['ok' => true, 'errores' => []];
}

/** Edita nombre, teléfono y subtipo de un empleado; la contraseña solo cambia si se envía una nueva (RF-06). */
function actualizarEmpleado(int $id, string $nombre, string $telefono, string $subtipo, string $nuevaPassword): array
{
    $errores = validarDatosEmpleado($nombre, $telefono, $subtipo);
    if ($nuevaPassword !== '' && strlen($nuevaPassword) < 8) {
        $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
    }
    if ($errores) {
        return ['ok' => false, 'errores' => $errores];
    }

    $campos = 'nombre = :n, telefono = :t, subtipo_empleado = :s';
    $p = [':n' => mb_substr($nombre, 0, 120), ':t' => $telefono !== '' ? $telefono : null, ':s' => $subtipo, ':id' => $id];
    if ($nuevaPassword !== '') {
        $campos .= ', password_hash = :h';
        $p[':h'] = password_hash($nuevaPassword, PASSWORD_DEFAULT);
    }

    try {
        // Solo se editan cuentas con rol Empleado: esta pantalla no toca administradores ni clientes.
        $u = obtenerConexion()->prepare(
            "UPDATE usuarios SET $campos
              WHERE id = :id AND rol_id = (SELECT id FROM roles WHERE nombre = 'Empleado')"
        );
        $u->execute($p);
        $existe = obtenerUsuario($id);
    } catch (PDOException $ex) {
        error_log('actualizarEmpleado: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo guardar el empleado.']];
    }
    if (!$existe || $existe['rol'] !== 'Empleado') {
        return ['ok' => false, 'errores' => ['Solo se pueden editar cuentas de empleados.']];
    }
    return ['ok' => true, 'errores' => []];
}

/** El propio usuario actualiza su nombre y teléfono (RF-05). */
function actualizarPerfil(int $id, string $nombre, string $telefono): array
{
    $errores = [];
    if ($nombre === '') {
        $errores[] = 'El nombre completo es obligatorio.';
    }
    if ($telefono !== '' && !preg_match('/^[0-9+\-\s]{8,25}$/', $telefono)) {
        $errores[] = 'El teléfono solo puede tener números, espacios, + y guiones (mínimo 8 caracteres).';
    }
    if ($errores) {
        return ['ok' => false, 'errores' => $errores];
    }

    try {
        obtenerConexion()->prepare('UPDATE usuarios SET nombre = :n, telefono = :t WHERE id = :id')
            ->execute([':n' => mb_substr($nombre, 0, 120), ':t' => $telefono !== '' ? $telefono : null, ':id' => $id]);
    } catch (PDOException $ex) {
        error_log('actualizarPerfil: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo guardar tu perfil. Intenta más tarde.']];
    }
    return ['ok' => true, 'errores' => []];
}

/** Cambia la contraseña del propio usuario; exige la contraseña actual (RF-05). */
function cambiarPassword(int $id, string $actual, string $nueva, string $confirmacion): array
{
    $u = obtenerUsuario($id);
    if (!$u || !password_verify($actual, $u['password_hash'])) {
        return ['ok' => false, 'errores' => ['La contraseña actual no es correcta.']];
    }
    if (strlen($nueva) < 8) {
        return ['ok' => false, 'errores' => ['La nueva contraseña debe tener al menos 8 caracteres.']];
    }
    if ($nueva !== $confirmacion) {
        return ['ok' => false, 'errores' => ['La nueva contraseña y su confirmación no coinciden.']];
    }
    if (hash_equals($actual, $nueva)) {
        return ['ok' => false, 'errores' => ['La nueva contraseña debe ser distinta de la actual.']];
    }

    try {
        obtenerConexion()->prepare('UPDATE usuarios SET password_hash = :h WHERE id = :id')
            ->execute([':h' => password_hash($nueva, PASSWORD_DEFAULT), ':id' => $id]);
    } catch (PDOException $ex) {
        error_log('cambiarPassword: ' . $ex->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo cambiar la contraseña. Intenta más tarde.']];
    }
    return ['ok' => true, 'errores' => []];
}

/**
 * Activa o desactiva cualquier cuenta sin borrar su historial (RF-08).
 * No permite que el administrador se desactive a sí mismo ni dejar el sistema sin administradores activos.
 */
function alternarUsuario(int $id, int $adminId): array
{
    if ($id === $adminId) {
        return ['ok' => false, 'error' => 'No puedes desactivar tu propia cuenta.'];
    }

    $pdo = obtenerConexion();
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT u.activo, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = :id FOR UPDATE');
        $s->execute([':id' => $id]);
        $u = $s->fetch();
        if (!$u) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'El usuario no existe.'];
        }

        if ($u['activo'] && $u['rol'] === 'Administrador') {
            $otros = $pdo->prepare(
                "SELECT COUNT(*) FROM usuarios x JOIN roles r ON r.id = x.rol_id
                  WHERE r.nombre = 'Administrador' AND x.activo = 1 AND x.id <> :id"
            );
            $otros->execute([':id' => $id]);
            if ((int) $otros->fetchColumn() < 1) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Debe quedar al menos un administrador activo.'];
            }
        }

        $nuevo = $u['activo'] ? 0 : 1;
        $pdo->prepare('UPDATE usuarios SET activo = :a WHERE id = :id')->execute([':a' => $nuevo, ':id' => $id]);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('alternarUsuario: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'No se pudo cambiar el estado de la cuenta.'];
    }
    return ['ok' => true, 'error' => '', 'activo' => (bool) $nuevo];
}
