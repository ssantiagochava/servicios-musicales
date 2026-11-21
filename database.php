<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/tiempo.php';

function obtenerConexion(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // APP_DB_NAME permite apuntar a otra base (la suite de pruebas usa una base aparte). Sin ella se usa DB_NAME.
    $nombreBd = getenv('APP_DB_NAME') ?: DB_NAME;
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . $nombreBd . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . ZONA_HORARIA_MYSQL . "'",
    ]);

    return $pdo;
}
