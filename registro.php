<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/helpers.php';

// Errores por campo: [campo => mensaje]. La clave 'general' es para fallos que no son de un campo.
$errores = [];
$exito = '';
$nombre = $correo = $telefono = $tipoCliente = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim(mb_strtolower($_POST['correo'] ?? ''));
    $telefono = trim($_POST['telefono'] ?? '');
    $tipoCliente = $_POST['tipo_cliente'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmarPassword = $_POST['confirmar_password'] ?? '';

    if ($nombre === '') {
        $errores['nombre'] = 'El nombre completo es obligatorio.';
    }
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'Ingresa un correo electrónico válido.';
    }
    if ($telefono !== '' && !preg_match('/^[0-9+\-\s]{8,25}$/', $telefono)) {
        $errores['telefono'] = 'El teléfono solo puede tener números, espacios, + y guiones (mínimo 8 caracteres).';
    }
    if (!in_array($tipoCliente, TIPOS_CLIENTE, true)) {
        $errores['tipo_cliente'] = 'Selecciona el tipo de cliente.';
    }
    if (strlen($password) < 8) {
        $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirmarPassword) {
        $errores['confirmar_password'] = 'Las contraseñas no coinciden.';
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

/** Mensaje de error junto a su campo, enlazado con aria-describedby para lectores de pantalla. */
function errorCampo(array $errores, string $campo): string
{
    return isset($errores[$campo])
        ? '<br><span class="error-campo" id="error-' . $campo . '" role="alert" style="color: red;">' . e($errores[$campo]) . '</span>'
        : '';
}

function atributosCampo(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="error-' . $campo . '"' : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Cliente - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-telon.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-telon">
    <h1>Crear cuenta</h1>

    <?php if (isset($errores['general'])): ?>
        <p style="color: red;"><?php echo e($errores['general']); ?></p>
    <?php endif; ?>

    <?php if ($exito !== ''): ?>
        <p style="color: green;">
            <?php echo e($exito); ?>
            <a href="/servicios-musicales/login.php">Ir a iniciar sesión</a>
        </p>
    <?php endif; ?>

    <form method="POST" action="/servicios-musicales/registro.php">
        <?php echo csrfCampo(); ?>
        <div>
            <label for="nombre">Nombre completo</label><br>
            <input type="text" id="nombre" name="nombre" value="<?php echo e($nombre); ?>" required<?php echo atributosCampo($errores, 'nombre'); ?>>
            <?php echo errorCampo($errores, 'nombre'); ?>
        </div>
        <br>
        <div>
            <label for="correo">Correo electrónico</label><br>
            <input type="email" id="correo" name="correo" value="<?php echo e($correo); ?>" required<?php echo atributosCampo($errores, 'correo'); ?>>
            <?php echo errorCampo($errores, 'correo'); ?>
        </div>
        <br>
        <div>
            <label for="telefono">Teléfono (opcional)</label><br>
            <input type="tel" id="telefono" name="telefono" value="<?php echo e($telefono); ?>"<?php echo atributosCampo($errores, 'telefono'); ?>>
            <?php echo errorCampo($errores, 'telefono'); ?>
        </div>
        <br>
        <div>
            <label for="tipo_cliente">Tipo de cliente</label><br>
            <select id="tipo_cliente" name="tipo_cliente" required<?php echo atributosCampo($errores, 'tipo_cliente'); ?>>
                <option value="">Selecciona...</option>
                <?php foreach (TIPOS_CLIENTE as $tipo): ?>
                    <option value="<?php echo e($tipo); ?>" <?php echo $tipo === $tipoCliente ? 'selected' : ''; ?>><?php echo e($tipo); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo errorCampo($errores, 'tipo_cliente'); ?>
        </div>
        <br>
        <div>
            <label for="password">Contraseña (mínimo 8 caracteres)</label><br>
            <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password"<?php echo atributosCampo($errores, 'password'); ?>>
            <?php echo errorCampo($errores, 'password'); ?>
        </div>
        <br>
        <div>
            <label for="confirmar_password">Confirmar contraseña</label><br>
            <input type="password" id="confirmar_password" name="confirmar_password" minlength="8" required autocomplete="new-password"<?php echo atributosCampo($errores, 'confirmar_password'); ?>>
            <?php echo errorCampo($errores, 'confirmar_password'); ?>
        </div>
        <br>
        <p><small><strong>Aviso de privacidad:</strong> tu nombre, correo, teléfono y tipo de cliente se usan únicamente para
            gestionar tus cotizaciones, alquileres, asesorías y pedidos de uniformes, y no se comparten con terceros.
            El tratamiento de tus datos personales se rige por la Ley N.º 8968, Protección de la Persona frente al
            tratamiento de sus datos personales (Costa Rica). Al registrarte aceptas este uso.</small></p>
        <button type="submit">Registrarse</button>
    </form>

    <p>¿Ya tienes cuenta? <a href="/servicios-musicales/login.php">Inicia sesión aquí</a></p>
</body>
</html>
