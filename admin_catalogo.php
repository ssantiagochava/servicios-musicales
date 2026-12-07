<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AlquilerController.php';

exigirRol(['Administrador']);

$errores = [];
$editarId = (int) ($_GET['editar'] ?? $_POST['id'] ?? 0);
$form = ['nombre' => '', 'categoria_id' => '', 'descripcion' => '', 'foto' => '', 'tarifa' => '', 'periodo_tarifa' => 'Mes', 'requisitos' => '', 'existencias' => '1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'alternar') {
        alternarInstrumento((int) ($_POST['id'] ?? 0));
        flash('Estado del instrumento actualizado.');
        redirigir('admin_catalogo.php');
    }

    if ($accion === 'guardar') {
        $form = array_merge($form, array_intersect_key($_POST, $form));
        $r = guardarInstrumento($editarId > 0 ? $editarId : null, $_POST);
        if ($r['ok']) {
            flash($editarId > 0 ? 'Instrumento actualizado.' : 'Instrumento creado.');
            redirigir('admin_catalogo.php');
        }
        $errores = $r['errores'];
    }
} elseif ($editarId > 0) {
    $existente = obtenerInstrumento($editarId, false);
    if ($existente) {
        foreach ($form as $k => $_) {
            $form[$k] = (string) ($existente[$k] ?? '');
        }
    } else {
        $editarId = 0;
    }
}

$categorias = listarCategorias();
$instrumentos = listarInstrumentosAdmin();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo (admin) - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-piano.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-piano">
    <h1>Administración del catálogo</h1>
    <p><a href="/servicios-musicales/panel_admin.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>

    <h2>Instrumentos</h2>
    <table border="1" cellpadding="4">
        <tr><th>Nombre</th><th>Categoría</th><th>Tarifa</th><th>Existencias</th><th>Activo</th><th>Acciones</th></tr>
        <?php foreach ($instrumentos as $i): ?>
            <tr>
                <td><?php echo e($i['nombre']); ?></td>
                <td><?php echo e($i['categoria']); ?></td>
                <td>₡<?php echo number_format((float) $i['tarifa'], 2, ',', '.'); ?> / <?php echo e(strtolower($i['periodo_tarifa'])); ?></td>
                <td><?php echo (int) $i['existencias']; ?></td>
                <td><?php echo $i['activo'] ? 'Sí' : 'No'; ?></td>
                <td>
                    <a href="/servicios-musicales/admin_catalogo.php?editar=<?php echo (int) $i['id']; ?>">Editar</a>
                    <form method="POST" action="/servicios-musicales/admin_catalogo.php" style="display:inline">
                        <?php echo csrfCampo(); ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?php echo (int) $i['id']; ?>">
                        <button type="submit"><?php echo $i['activo'] ? 'Desactivar' : 'Activar'; ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2><?php echo $editarId > 0 ? 'Editar instrumento' : 'Nuevo instrumento'; ?></h2>
    <?php if ($errores): ?>
        <ul style="color: red;"><?php foreach ($errores as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="POST" action="/servicios-musicales/admin_catalogo.php">
        <?php echo csrfCampo(); ?>
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id" value="<?php echo $editarId; ?>">
        <div><label>Nombre<br><input type="text" name="nombre" maxlength="120" value="<?php echo e($form['nombre']); ?>" required></label></div><br>
        <div><label>Categoría<br>
            <select name="categoria_id" required>
                <option value="">Selecciona...</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?php echo (int) $c['id']; ?>" <?php echo (string) $c['id'] === (string) $form['categoria_id'] ? 'selected' : ''; ?>><?php echo e($c['nombre']); ?></option>
                <?php endforeach; ?>
            </select></label></div><br>
        <div><label>Descripción<br><textarea name="descripcion" rows="3" cols="50"><?php echo e($form['descripcion']); ?></textarea></label></div><br>
        <div><label>Enlace de la foto (opcional)<br><input type="url" name="foto" maxlength="255" size="50" value="<?php echo e($form['foto']); ?>"></label></div><br>
        <div><label>Tarifa (₡)<br><input type="text" name="tarifa" value="<?php echo e($form['tarifa']); ?>" required></label>
             <label>por <select name="periodo_tarifa">
                <?php foreach (PERIODOS_TARIFA as $p): ?>
                    <option value="<?php echo e($p); ?>" <?php echo $p === $form['periodo_tarifa'] ? 'selected' : ''; ?>><?php echo e($p); ?></option>
                <?php endforeach; ?>
            </select></label></div><br>
        <div><label>Requisitos<br><textarea name="requisitos" rows="2" cols="50"><?php echo e($form['requisitos']); ?></textarea></label></div><br>
        <div><label>Existencias<br><input type="number" name="existencias" min="0" value="<?php echo e($form['existencias']); ?>" required></label></div><br>
        <button type="submit">Guardar</button>
        <?php if ($editarId > 0): ?><a href="/servicios-musicales/admin_catalogo.php">Cancelar edición</a><?php endif; ?>
    </form>
</body>
</html>
