<?php
require_once __DIR__ . '/AuthController.php';

$error = '';
$correoIngresado = '';

if (($_GET['expirada'] ?? '') === '1') {
    $error = 'Tu sesión expiró por inactividad. Inicia sesión de nuevo.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correoIngresado = $_POST['correo'] ?? '';
    $password = $_POST['password'] ?? '';

    if (trim($correoIngresado) === '' || $password === '') {
        $error = 'Correo o contraseña incorrectos';
    } else {
        $resultado = autenticarUsuario($correoIngresado, $password);

        if ($resultado['ok']) {
            switch ($resultado['rol']) {
                case 'Administrador':
                    header('Location: /servicios-musicales/panel_admin.php');
                    exit;
                case 'Empleado':
                    header('Location: /servicios-musicales/panel_empleado.php');
                    exit;
                case 'Cliente':
                default:
                    header('Location: /servicios-musicales/panel_cliente.php');
                    exit;
            }
        } else {
            $error = $resultado['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-telon.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-telon">
    <h1>Iniciar sesión</h1>

    <?php if ($error !== ''): ?>
        <p style="color: red;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="POST" action="/servicios-musicales/login.php">
        <div>
            <label for="correo">Correo electrónico</label><br>
            <input
                type="email"
                id="correo"
                name="correo"
                value="<?php echo htmlspecialchars($correoIngresado, ENT_QUOTES, 'UTF-8'); ?>"
                required
            >
        </div>
        <br>
        <div>
            <label for="password">Contraseña</label><br>
            <input type="password" id="password" name="password" required>
        </div>
        <br>
        <button type="submit">Ingresar</button>
    </form>
</body>
</html>
