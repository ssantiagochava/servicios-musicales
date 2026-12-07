<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AlquilerController.php';

exigirRol(['Cliente']);

$categoria = (int) ($_GET['categoria'] ?? 0);
$soloDisp = ($_GET['disponibles'] ?? '') === '1';

$error = '';
$instrumentos = [];
$categorias = [];
try {
    $categorias = listarCategorias();
    $instrumentos = listarCatalogo($categoria, $soloDisp);
} catch (PDOException $ex) {
    error_log('Catálogo: ' . $ex->getMessage());
    $error = 'No se pudo cargar el catálogo.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de instrumentos - Servicios Musicales</title>
    <link rel="stylesheet" href="/servicios-musicales/estilos.css">
    <link rel="stylesheet" href="/servicios-musicales/tema-ukelele.css">
    <link rel="stylesheet" href="/servicios-musicales/marca.css">
</head>
<body class="tema-ukelele">
    <h1>Catálogo de instrumentos en alquiler</h1>
    <p><a href="/servicios-musicales/panel_cliente.php">&larr; Volver al panel</a></p>
    <?php mostrarFlash(); ?>
    <?php if ($error !== ''): ?><p style="color: red;"><?php echo e($error); ?></p><?php endif; ?>

    <form method="GET" action="/servicios-musicales/catalogo.php">
        <label>Categoría
            <select name="categoria">
                <option value="0">Todas</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?php echo (int) $c['id']; ?>" <?php echo (int) $c['id'] === $categoria ? 'selected' : ''; ?>><?php echo e($c['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><input type="checkbox" name="disponibles" value="1" <?php echo $soloDisp ? 'checked' : ''; ?>> Solo disponibles hoy</label>
        <button type="submit">Filtrar</button>
    </form>
    <br>

    <?php if (empty($instrumentos)): ?>
        <p>No hay instrumentos con esos filtros.</p>
    <?php endif; ?>

    <?php foreach ($instrumentos as $i): ?>
        <div style="border: 1px solid #999; padding: 10px; margin-bottom: 10px; max-width: 640px;">
            <?php if ($i['foto']): ?>
                <img src="<?php echo e($i['foto']); ?>" alt="<?php echo e($i['nombre']); ?>" style="max-width: 160px; float: right;">
            <?php endif; ?>
            <h3><?php echo e($i['nombre']); ?></h3>
            <p><strong>Categoría:</strong> <?php echo e($i['categoria']); ?><br>
               <strong>Tarifa:</strong> ₡<?php echo number_format((float) $i['tarifa'], 2, ',', '.'); ?> por <?php echo e(strtolower($i['periodo_tarifa'])); ?><br>
               <strong>Disponibles hoy:</strong> <?php echo max(0, (int) $i['disponibles_hoy']); ?></p>
            <?php if ($i['descripcion']): ?><p><?php echo e($i['descripcion']); ?></p><?php endif; ?>
            <?php if ($i['requisitos']): ?><p><strong>Requisitos:</strong> <?php echo e($i['requisitos']); ?></p><?php endif; ?>
            <a href="/servicios-musicales/alquiler_nuevo.php?instrumento=<?php echo (int) $i['id']; ?>">Solicitar alquiler</a>
            <div style="clear: both;"></div>
        </div>
    <?php endforeach; ?>
</body>
</html>
