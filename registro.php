<?php
require_once __DIR__ . '/AuthController.php';

$errores = [];
$exito = '';
$nombre = $correo = $telefono = $tipoCliente = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim(mb_strtolower($_POST['correo'] ?? ''));
    $telefono = trim($_POST['telefono'] ?? '');
    $tipoCliente = $_POST['tipo_cliente'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmarPassword = $_POST['confirmar_password'] ?? '';

    if ($nombre === '') {
        $errores[] = 'El nombre completo es obligatorio.';
    }
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($telefono !== '' && !preg_match('/^[0-9+\-\s]{8,25}$/', $telefono)) {
        $errores[] = 'El teléfono solo puede tener números, espacios, + y guiones (mínimo 8 caracteres).';
    }
    if (!in_array($tipoCliente, TIPOS_CLIENTE, true)) {
        $errores[] = 'Selecciona el tipo de cliente.';
    }
    if (strlen($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirmarPassword) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if (empty($errores)) {
        $resultado = registrarCliente($nombre, $correo, $telefono, $tipoCliente, $password);
        if ($resultado['ok']) {
            $exito = 'Registro completado correctamente. Ya puedes iniciar sesión.';
            $nombre = $correo = $telefono = $tipoCliente = '';
        } else {
            $errores = $resultado['errores'];
        }
    }
}

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Cliente - Servicios Musicales</title>
</head>
<body>
    <h1>Crear cuenta</h1>

    <?php if (!empty($errores)): ?>
        <ul style="color: red;">
            <?php foreach ($errores as $error): ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($exito !== ''): ?>
        <p style="color: green;">
            <?php echo e($exito); ?>
            <a href="/servicios-musicales/login.php">Ir a iniciar sesión</a>
        </p>
    <?php endif; ?>

    <form method="POST" action="/servicios-musicales/registro.php">
        <div>
            <label for="nombre">Nombre completo</label><br>
            <input type="text" id="nombre" name="nombre" value="<?php echo e($nombre); ?>" required>
        </div>
        <br>
        <div>
            <label for="correo">Correo electrónico</label><br>
            <input type="email" id="correo" name="correo" value="<?php echo e($correo); ?>" required>
        </div>
        <br>
        <div>
            <label for="telefono">Teléfono (opcional)</label><br>
            <input type="tel" id="telefono" name="telefono" value="<?php echo e($telefono); ?>">
        </div>
        <br>
        <div>
            <label for="tipo_cliente">Tipo de cliente</label><br>
            <select id="tipo_cliente" name="tipo_cliente" required>
                <option value="">Selecciona...</option>
                <?php foreach (TIPOS_CLIENTE as $tipo): ?>
                    <option value="<?php echo e($tipo); ?>" <?php echo $tipo === $tipoCliente ? 'selected' : ''; ?>><?php echo e($tipo); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <br>
        <div>
            <label for="password">Contraseña (mínimo 8 caracteres)</label><br>
            <input type="password" id="password" name="password" minlength="8" required>
        </div>
        <br>
        <div>
            <label for="confirmar_password">Confirmar contraseña</label><br>
            <input type="password" id="confirmar_password" name="confirmar_password" minlength="8" required>
        </div>
        <br>
        <button type="submit">Registrarse</button>
    </form>

    <p>¿Ya tienes cuenta? <a href="/servicios-musicales/login.php">Inicia sesión aquí</a></p>
</body>
</html>
