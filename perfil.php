<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/UsuarioController.php';

exigirSesion();

$id = (int) $_SESSION['usuario_id'];
$erroresPerfil = [];
$erroresClave = [];
$u = obtenerUsuario($id);

$nombre = $u['nombre'];
$telefono = (string) $u['telefono'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();

    if (($_POST['accion'] ?? '') === 'perfil') {
        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $r = actualizarPerfil($id, $nombre, $telefono);
        if ($r['ok']) {
            flash('Perfil actualizado.');
            redirigir('perfil.php');
        }
        $erroresPerfil = $r['errores'];
    } elseif (($_POST['accion'] ?? '') === 'clave') {
        $r = cambiarPassword($id, $_POST['actual'] ?? '', $_POST['nueva'] ?? '', $_POST['confirmar'] ?? '');
        if ($r['ok']) {
            flash('Contraseña cambiada correctamente.');
            redirigir('perfil.php');
        }
        $erroresClave = $r['errores'];
    }
}

$paneles = ['Administrador' => 'panel_admin.php', 'Empleado' => 'panel_empleado.php', 'Cliente' => 'panel_cliente.php'];
$volver = $paneles[$_SESSION['rol_nombre']] ?? 'index.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-telon.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-telon">
    <h1>Mi perfil</h1>
    <p><a href="/servicios-musicales/<?php echo $volver; ?>">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <p><strong>Correo:</strong> <?php echo e($u['correo']); ?> (no se puede cambiar)<br>
       <strong>Rol:</strong> <?php echo e($u['rol']); ?><?php echo $u['subtipo_empleado'] ? ' &middot; ' . e($u['subtipo_empleado']) : ''; ?></p>

    <h2>Mis datos</h2>
    <?php if ($erroresPerfil): ?>
        <ul style="color: red;"><?php foreach ($erroresPerfil as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="POST" action="/servicios-musicales/perfil.php">
        <?php echo csrfCampo(); ?>
        <input type="hidden" name="accion" value="perfil">
        <div><label>Nombre completo<br><input type="text" name="nombre" maxlength="120" value="<?php echo e($nombre); ?>" required></label></div><br>
        <div><label>Teléfono (opcional)<br><input type="tel" name="telefono" value="<?php echo e($telefono); ?>"></label></div><br>
        <button type="submit">Guardar cambios</button>
    </form>

    <h2>Cambiar contraseña</h2>
    <?php if ($erroresClave): ?>
        <ul style="color: red;"><?php foreach ($erroresClave as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="POST" action="/servicios-musicales/perfil.php">
        <?php echo csrfCampo(); ?>
        <input type="hidden" name="accion" value="clave">
        <div><label>Contraseña actual<br><input type="password" name="actual" autocomplete="current-password" required></label></div><br>
        <div><label>Nueva contraseña (mínimo 8 caracteres)<br><input type="password" name="nueva" minlength="8" autocomplete="new-password" required></label></div><br>
        <div><label>Confirmar nueva contraseña<br><input type="password" name="confirmar" minlength="8" autocomplete="new-password" required></label></div><br>
        <button type="submit">Cambiar contraseña</button>
    </form>
</body>
</html>
