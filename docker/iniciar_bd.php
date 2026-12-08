<?php
// Crea las tablas y los datos de ejemplo la primera vez que arranca en el hosting.
// Las cuentas de ejemplo NO usan las contrasenas del repositorio: usan la variable CLAVE_DEMO.
// Si CLAVE_DEMO falta o tiene menos de 10 caracteres, esas cuentas quedan con una clave aleatoria.

require getenv('APP_CONFIG') ?: '/var/www/html/servicios-musicales/config.php';
$carpetaSql = getenv('APP_SQL_DIR') ?: '/opt/servicios/database';

$pdo = null;
for ($intento = 1; $intento <= 30 && !$pdo; $intento++) {
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    } catch (PDOException $e) {
        if ($intento === 30) {
            fwrite(STDERR, 'No se pudo conectar a MySQL. Revisa las variables MYSQL*: ' . $e->getMessage() . PHP_EOL);
            exit(1);
        }
        sleep(2);
    }
}

try {
    if ((int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) {
        echo "La base ya tiene datos; no se cambia nada.\n";
        exit(0);
    }
} catch (PDOException $e) {
    // la tabla todavia no existe: se crea abajo
}

$clave = (string) getenv('CLAVE_DEMO');
$conCuentas = strlen($clave) >= 10;
$hash = password_hash($conCuentas ? $clave : bin2hex(random_bytes(24)), PASSWORD_DEFAULT);

function sentencias(string $sql): array
{
    $sql = preg_replace('/--[^\n]*/', '', str_replace("\r", '', $sql));
    $sql = preg_replace(['/CREATE DATABASE[^;]*;/', '/^USE [^;]*;/m'], '', $sql);
    return array_filter(array_map('trim', preg_split('/;[ \t]*(\n|$)/', $sql)));
}

foreach (sentencias(file_get_contents($carpetaSql . '/schema.sql')) as $s) {
    $pdo->exec($s);
}

// Se reemplazan las huellas publicas ANTES de insertar
$seed = preg_replace_callback('/\$2y\$\d\d\$[.\/A-Za-z0-9]{53}/', fn() => $hash, file_get_contents($carpetaSql . '/seed.sql'));
$pdo->beginTransaction();
foreach (sentencias($seed) as $s) {
    $pdo->exec($s);
}
$pdo->commit();

echo $conCuentas
    ? "Base creada. Las cuentas de ejemplo usan la clave de CLAVE_DEMO.\n"
    : "Base creada. AVISO: falta CLAVE_DEMO (10 caracteres o mas); las cuentas de ejemplo no se pueden usar.\n";
