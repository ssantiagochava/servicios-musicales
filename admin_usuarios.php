<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/UsuarioController.php';

exigirRol(['Administrador']);

$adminId = (int) $_SESSION['usuario_id'];
$errores = [];
$editarId = (int) ($_GET['editar'] ?? $_POST['id'] ?? 0);
$form = ['nombre' => '', 'correo' => '', 'telefono' => '', 'subtipo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'alternar') {
        $r = alternarUsuario((int) ($_POST['id'] ?? 0), $adminId);
        if ($r['ok']) {
            flash($r['activo'] ? 'Cuenta activada.' : 'Cuenta desactivada. Su historial se conserva.');
        } else {
            flash($r['error'], 'error');
        }
        redirigir('admin_usuarios.php');
    }

    if ($accion === 'guardar') {
        $form = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'correo' => trim(mb_strtolower($_POST['correo'] ?? '')),
            'telefono' => trim($_POST['telefono'] ?? ''),
            'subtipo' => $_POST['subtipo'] ?? '',
        ];
        $password = $_POST['password'] ?? '';

        if ($editarId > 0) {
            $r = actualizarEmpleado($editarId, $form['nombre'], $form['telefono'], $form['subtipo'], $password);
        } else {
            $r = crearEmpleado($form['nombre'], $form['correo'], $form['telefono'], $form['subtipo'], $password);
        }
        if ($r['ok']) {
            flash($editarId > 0 ? 'Empleado actualizado.' : 'Cuenta de empleado creada. Ya puede iniciar sesión.');
            redirigir('admin_usuarios.php');
        }
        $errores = $r['errores'];
    }
} elseif ($editarId > 0) {
    $u = obtenerUsuario($editarId);
    if ($u && $u['rol'] === 'Empleado') {
        $form = ['nombre' => $u['nombre'], 'correo' => $u['correo'], 'telefono' => (string) $u['telefono'], 'subtipo' => (string) $u['subtipo_empleado']];
    } else {
        flash('Solo se pueden editar cuentas de empleados.', 'error');
        redirigir('admin_usuarios.php');
    }
}

$usuarios = listarUsuarios();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-trompeta.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-trompeta">
    <h1>Administración de usuarios</h1>
    <p><a href="/servicios-musicales/panel_admin.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <h2>Cuentas</h2>
    <table border="1" cellpadding="4">
        <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Subtipo / tipo</th><th>Activa</th><th>Acciones</th></tr>
        <?php foreach ($usuarios as $u): ?>
            <tr<?php echo $u['activo'] ? '' : ' style="color:#777;"'; ?>>
                <td><?php echo e($u['nombre']); ?></td>
                <td><?php echo e($u['correo']); ?></td>
                <td><?php echo e($u['rol']); ?></td>
                <td><?php echo e($u['rol'] === 'Cliente' ? $u['tipo_cliente'] : $u['subtipo_empleado']); ?></td>
                <td><?php echo $u['activo'] ? 'Sí' : 'No'; ?></td>
                <td>
                    <?php if ($u['rol'] === 'Empleado'): ?>
                        <a href="/servicios-musicales/admin_usuarios.php?editar=<?php echo (int) $u['id']; ?>">Editar</a>
                    <?php endif; ?>
                    <?php if ((int) $u['id'] !== $adminId): ?>
                        <form method="POST" action="/servicios-musicales/admin_usuarios.php" style="display:inline">
                            <?php echo csrfCampo(); ?>
                            <input type="hidden" name="accion" value="alternar">
                            <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                            <button type="submit"><?php echo $u['activo'] ? 'Desactivar' : 'Activar'; ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2><?php echo $editarId > 0 ? 'Editar empleado' : 'Nueva cuenta de empleado'; ?></h2>
    <?php if ($errores): ?>
        <ul style="color: red;"><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="POST" action="/servicios-musicales/admin_usuarios.php">
        <?php echo csrfCampo(); ?>
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id" value="<?php echo $editarId; ?>">
        <div><label>Nombre completo<br><input type="text" name="nombre" maxlength="120" value="<?php echo e($form['nombre']); ?>" required></label></div><br>
        <div><label>Correo electrónico<br>
            <input type="email" name="correo" maxlength="150" value="<?php echo e($form['correo']); ?>" <?php echo $editarId > 0 ? 'readonly' : 'required'; ?>></label>
            <?php if ($editarId > 0): ?><small>(el correo no se puede cambiar)</small><?php endif; ?></div><br>
        <div><label>Teléfono (opcional)<br><input type="tel" name="telefono" value="<?php echo e($form['telefono']); ?>"></label></div><br>
        <div><label>Subtipo<br>
            <select name="subtipo" required>
                <option value="">Selecciona...</option>
                <?php foreach (SUBTIPOS_EMPLEADO as $s): ?>
                    <option value="<?php echo e($s); ?>" <?php echo $s === $form['subtipo'] ? 'selected' : ''; ?>><?php echo e($s); ?></option>
                <?php endforeach; ?>
            </select></label></div><br>
        <div><label><?php echo $editarId > 0 ? 'Nueva contraseña (déjala vacía para no cambiarla)' : 'Contraseña inicial (mínimo 8 caracteres)'; ?><br>
            <input type="password" name="password" minlength="8" autocomplete="new-password" <?php echo $editarId > 0 ? '' : 'required'; ?>></label></div><br>
        <button type="submit">Guardar</button>
        <?php if ($editarId > 0): ?><a href="/servicios-musicales/admin_usuarios.php">Cancelar edición</a><?php endif; ?>
    </form>
</body>
</html>
