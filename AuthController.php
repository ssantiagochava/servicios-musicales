<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/sesion.php';

const TIPOS_CLIENTE = ['Director de banda', 'Institución', 'Músico', 'Familia'];

function autenticarUsuario(string $correo, string $password): array
{
    $correoNormalizado = trim(mb_strtolower($correo));
    $falla = ['ok' => false, 'error' => 'Correo o contraseña incorrectos'];

    try {
        $stmt = obtenerConexion()->prepare(
            'SELECT u.id, u.nombre, u.password_hash, u.subtipo_empleado, r.nombre AS rol_nombre
               FROM usuarios u
               JOIN roles r ON r.id = u.rol_id
              WHERE u.correo = :correo AND u.activo = 1'
        );
        $stmt->execute([':correo' => $correoNormalizado]);
        $usuario = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('Login: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'No se pudo conectar con el servidor. Intenta más tarde.'];
    }

    if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
        return $falla; // mensaje genérico: no revela cuál dato falló (RF-02)
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['nombre'] = $usuario['nombre'];
    $_SESSION['rol_nombre'] = $usuario['rol_nombre'];
    $_SESSION['subtipo'] = $usuario['subtipo_empleado'];
    $_SESSION['ultima_actividad'] = time();

    return ['ok' => true, 'rol' => $usuario['rol_nombre']];
}

/**
 * Crea una cuenta con rol Cliente (RF-01). Devuelve ['ok'=>bool, 'errores'=>[campo => mensaje]];
 * la clave 'general' agrupa los errores que no pertenecen a un campo.
 */
function registrarCliente(string $nombre, string $correo, string $telefono, string $tipoCliente, string $password): array
{
    try {
        $pdo = obtenerConexion();

        $existe = $pdo->prepare('SELECT 1 FROM usuarios WHERE correo = :correo');
        $existe->execute([':correo' => $correo]);
        if ($existe->fetchColumn()) {
            return ['ok' => false, 'errores' => ['correo' => 'Este correo ya está registrado.']];
        }

        $stmt = $pdo->prepare(
            "INSERT INTO usuarios (rol_id, nombre, correo, telefono, tipo_cliente, password_hash)
             VALUES ((SELECT id FROM roles WHERE nombre = 'Cliente'), :nombre, :correo, :telefono, :tipo, :hash)"
        );
        $stmt->execute([
            ':nombre' => $nombre,
            ':correo' => $correo,
            ':telefono' => $telefono !== '' ? $telefono : null,
            ':tipo' => $tipoCliente,
            ':hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $e) {
        // 23000 = violación de UNIQUE (dos registros simultáneos con el mismo correo)
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'errores' => ['correo' => 'Este correo ya está registrado.']];
        }
        error_log('Registro: ' . $e->getMessage());
        return ['ok' => false, 'errores' => ['general' => 'No se pudo completar el registro. Intenta más tarde.']];
    }

    return ['ok' => true, 'errores' => []];
}
