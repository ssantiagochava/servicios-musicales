<?php
// Configuracion para Railway: los datos llegan por variables de entorno (nunca se escriben aqui).
define('DB_HOST', (string) getenv('MYSQLHOST'));
define('DB_PORT', getenv('MYSQLPORT') ?: '3306');
define('DB_NAME', (string) getenv('MYSQLDATABASE'));
define('DB_USER', (string) getenv('MYSQLUSER'));
define('DB_PASS', (string) getenv('MYSQLPASSWORD'));
