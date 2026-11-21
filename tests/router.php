<?php
// Enrutador del servidor PHP de pruebas: expone el proyecto bajo /servicios-musicales/
// igual que lo hace Apache en XAMPP. Solo se usa en la suite de pruebas (127.0.0.1).

$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$prefijo = '/servicios-musicales/';

if ($ruta === '/servicios-musicales') {
    $ruta = $prefijo;
}
if (strpos($ruta, $prefijo) !== 0) {
    http_response_code(404);
    echo 'No encontrado';
    return true;
}

$relativa = substr($ruta, strlen($prefijo));
if ($relativa === '') {
    $relativa = 'index.php';
}

$raiz = realpath(__DIR__ . '/..');
$archivo = realpath($raiz . '/' . $relativa);

// Solo se sirven archivos .php de la raíz del proyecto (nunca tests/ ni database/).
$permitido = $archivo !== false
    && strpos($archivo, $raiz . DIRECTORY_SEPARATOR) === 0
    && dirname($archivo) === $raiz
    && pathinfo($archivo, PATHINFO_EXTENSION) === 'php';

if (!$permitido) {
    http_response_code(404);
    echo 'No encontrado';
    return true;
}

$_SERVER['SCRIPT_NAME'] = $prefijo . $relativa;
$_SERVER['PHP_SELF'] = $prefijo . $relativa;
$_SERVER['SCRIPT_FILENAME'] = $archivo;
chdir($raiz);
require $archivo;
return true;
