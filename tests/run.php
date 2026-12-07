<?php
declare(strict_types=1);

/**
 * Ejecutor de la suite de pruebas de aceptación.
 *
 *   php tests/run.php                       corre todos los casos
 *   php tests/run.php --filtro=RF-33        solo casos que verifican ese requisito
 *   php tests/run.php --filtro=AUT          solo casos cuyo id empieza así
 *   php tests/run.php --conservar-bd        no borra la base de pruebas al terminar
 *   php tests/run.php --puerto=8090         puerto del servidor temporal (por defecto 8085)
 *
 * Usa una base APARTE (servicios_musicales_test) y un servidor PHP temporal en 127.0.0.1,
 * así que nunca toca los datos de la base real. Requiere config.php con acceso a MySQL.
 */

date_default_timezone_set('America/Costa_Rica');
$raiz = dirname(__DIR__);
require __DIR__ . '/lib.php';

$opts = getopt('', ['filtro:', 'conservar-bd', 'puerto:']);
$filtro = isset($opts['filtro']) ? (string) $opts['filtro'] : '';
$puerto = (int) ($opts['puerto'] ?? 8085);
$bdPrueba = 'servicios_musicales_test';

if (!is_file($raiz . '/config.php')) {
    fwrite(STDERR, "Falta config.php. Cópialo desde config.example.php y escribe la contraseña de MySQL.\n");
    exit(2);
}
require $raiz . '/config.php';
if (DB_NAME === $bdPrueba) {
    fwrite(STDERR, "DB_NAME no puede ser $bdPrueba: esa base la borra y recrea la suite.\n");
    exit(2);
}

/* ---------------------------------------------------------------- base de pruebas */

function ejecutarScript(PDO $pdo, string $archivo, string $bd): void
{
    $sql = (string) file_get_contents($archivo);
    $sql = str_replace('servicios_musicales', $bd, $sql);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    foreach (preg_split('/;\s*(\r?\n|$)/', $sql) ?: [] as $sentencia) {
        if (trim($sentencia) !== '') {
            $pdo->exec($sentencia);
        }
    }
}

try {
    $admin = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $admin->exec("DROP DATABASE IF EXISTS `$bdPrueba`");
    ejecutarScript($admin, $raiz . '/database/schema.sql', $bdPrueba);
    ejecutarScript($admin, $raiz . '/database/seed.sql', $bdPrueba);
    $versionMysql = (string) $admin->query('SELECT VERSION()')->fetchColumn();
} catch (Throwable $e) {
    fwrite(STDERR, 'No se pudo preparar la base de pruebas: ' . $e->getMessage() . "\n");
    exit(2);
}

/* --------------------------------------------------------------- servidor temporal */

$dirSesiones = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sesiones_pruebas_' . getmypid();
@mkdir($dirSesiones, 0777, true);
$logServidor = __DIR__ . '/resultados/servidor.log';
@mkdir(dirname($logServidor), 0777, true);

$cmd = [
    PHP_BINARY, '-S', "127.0.0.1:$puerto",
    '-d', 'session.save_path=' . $dirSesiones,
    '-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_log=' . $logServidor,
    __DIR__ . '/router.php',
];
$env = array_merge(getenv(), ['APP_DB_NAME' => $bdPrueba]);
$proceso = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $logServidor, 'a'], 2 => ['file', $logServidor, 'a']], $pipes, $raiz, $env, ['bypass_shell' => true]);

$limpiar = function () use (&$proceso, $dirSesiones, $admin, $bdPrueba, $opts): void {
    if (is_resource($proceso)) {
        $estado = proc_get_status($proceso);
        if (!empty($estado['pid']) && PHP_OS_FAMILY === 'Windows') {
            @exec('taskkill /F /T /PID ' . (int) $estado['pid'] . ' 2>NUL');
        }
        @proc_terminate($proceso);
        @proc_close($proceso);
        $proceso = null;
    }
    foreach (glob($dirSesiones . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($dirSesiones);
    if (!isset($opts['conservar-bd'])) {
        try {
            $admin->exec("DROP DATABASE IF EXISTS `$bdPrueba`");
        } catch (Throwable) {
        }
    }
};
register_shutdown_function($limpiar);

$listo = false;
for ($i = 0; $i < 60 && !$listo; $i++) {
    $c = @fsockopen('127.0.0.1', $puerto, $en, $es, 0.2);
    if ($c) {
        fclose($c);
        $listo = true;
    } else {
        usleep(250000);
    }
}
if (!$listo) {
    fwrite(STDERR, "El servidor de pruebas no arrancó en el puerto $puerto (¿está ocupado?).\n");
    exit(2);
}

$ctx = new Contexto(
    "http://127.0.0.1:$puerto/servicios-musicales/",
    $bdPrueba, DB_HOST, DB_PORT, DB_USER, DB_PASS,
    $raiz, $dirSesiones, PHP_BINARY
);

/* -------------------------------------------------------------------------- casos */

foreach (glob(__DIR__ . '/casos/*.php') ?: [] as $archivoCasos) {
    require $archivoCasos;
}

$requisitos = require __DIR__ . '/requisitos.php';
$todos = $GLOBALS['CASOS'];
$ejecutar = array_values(array_filter($todos, function (array $c) use ($filtro): bool {
    return $filtro === '' || str_starts_with($c['id'], $filtro) || in_array($filtro, $c['reqs'], true);
}));

echo "Suite de pruebas de aceptación — " . count($ejecutar) . " casos (BD: $bdPrueba, MySQL $versionMysql, PHP " . PHP_VERSION . ")\n\n";

$resultados = [];
foreach ($ejecutar as $c) {
    $t0 = microtime(true);
    $estadoCaso = 'APROBADO';
    $detalle = '';
    try {
        ($c['fn'])($ctx);
    } catch (Omitido $o) {
        $estadoCaso = 'OMITIDO';
        $detalle = $o->getMessage();
    } catch (Falla $f) {
        $estadoCaso = 'FALLIDO';
        $detalle = $f->getMessage();
    } catch (Throwable $e) {
        $estadoCaso = 'FALLIDO';
        $detalle = 'Error inesperado: ' . get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
    }
    $ms = (int) round((microtime(true) - $t0) * 1000);
    $resultados[] = $c + ['estado' => $estadoCaso, 'detalle' => $detalle, 'ms' => $ms];
    $marca = ['APROBADO' => 'OK    ', 'FALLIDO' => 'FALLA ', 'OMITIDO' => 'OMITE '][$estadoCaso];
    printf("[%s] %-11s %-26s %s%s\n", $marca, $c['id'], implode(',', $c['reqs']), $c['titulo'], $detalle !== '' ? "\n          -> $detalle" : '');
}

$cuenta = array_count_values(array_column($resultados, 'estado'));
$aprobados = $cuenta['APROBADO'] ?? 0;
$fallidos = $cuenta['FALLIDO'] ?? 0;
$omitidos = $cuenta['OMITIDO'] ?? 0;
echo "\nResumen: $aprobados aprobados, $fallidos fallidos, $omitidos omitidos de " . count($resultados) . " casos.\n";

/* ------------------------------------------------------------------------ informes */

$esc = fn(string $s): string => str_replace(['|', "\n"], ['\|', ' '], $s);
$icono = ['APROBADO' => 'Aprobado', 'FALLIDO' => '**FALLIDO**', 'OMITIDO' => 'Omitido'];

$md = "# Resultado de la ejecución de pruebas\n\n";
$md .= '- **Fecha:** ' . date('Y-m-d H:i') . "\n";
$md .= '- **Entorno:** PHP ' . PHP_VERSION . ", MySQL $versionMysql, " . PHP_OS_FAMILY . ", servidor PHP integrado en 127.0.0.1:$puerto\n";
$md .= "- **Base de datos:** `$bdPrueba` (recreada desde `schema.sql` y `seed.sql` antes de cada ejecución)\n";
$md .= '- **Comando:** `php tests/run.php' . ($filtro !== '' ? " --filtro=$filtro" : '') . "`\n\n";
$md .= "## Resumen\n\n| Aprobados | Fallidos | Omitidos | Total |\n|---|---|---|---|\n| $aprobados | $fallidos | $omitidos | " . count($resultados) . " |\n\n";
$md .= "## Casos\n\n| Caso | Requisitos | Descripción | Resultado | Detalle | ms |\n|---|---|---|---|---|---|\n";
foreach ($resultados as $r) {
    $md .= "| {$r['id']} | " . implode(', ', $r['reqs']) . " | {$esc($r['titulo'])} | {$icono[$r['estado']]} | {$esc($r['detalle'])} | {$r['ms']} |\n";
}
@mkdir(__DIR__ . '/resultados', 0777, true);
file_put_contents(__DIR__ . '/resultados/ultima-ejecucion.md', $md);
echo "Informe: tests/resultados/ultima-ejecucion.md\n";

if ($filtro === '') {
    // Matriz requisito → casos → resultado, sobre toda la línea base.
    $porReq = [];
    foreach ($resultados as $r) {
        foreach ($r['reqs'] as $q) {
            $porReq[$q][] = $r;
        }
    }
    $mx = "# Matriz de trazabilidad requisito–prueba\n\n";
    $mx .= "Generada automáticamente por `php tests/run.php` el " . date('Y-m-d H:i') . ". Cada fila es un requisito de la línea base de la Semana 2; ";
    $mx .= "las columnas indican qué casos lo verifican y el último resultado.\n\n";
    $mx .= "| Requisito | Nombre | Prioridad | Casos | Resultado |\n|---|---|---|---|---|\n";
    $resumen = ['Aprobado' => 0, 'Con fallos' => 0, 'No verificado' => 0, 'Sin caso' => 0];
    foreach ($requisitos as $id => [$nombre, $prioridad]) {
        $cs = $porReq[$id] ?? [];
        if (!$cs) {
            $res = 'Sin caso';
        } elseif (in_array('FALLIDO', array_column($cs, 'estado'), true)) {
            $res = 'Con fallos';
        } elseif (count(array_filter($cs, fn($c) => $c['estado'] === 'APROBADO')) === 0) {
            $res = 'No verificado';
        } else {
            $res = 'Aprobado';
        }
        $resumen[$res]++;
        $lista = implode(', ', array_map(fn($c) => $c['id'] . ($c['estado'] === 'APROBADO' ? '' : ($c['estado'] === 'FALLIDO' ? ' (falla)' : ' (omitido)')), $cs));
        $mx .= "| $id | $nombre | $prioridad | " . ($lista !== '' ? $lista : '—') . " | " . ($res === 'Con fallos' ? "**$res**" : $res) . " |\n";
    }
    $mx .= "\n**Resumen de cobertura:** {$resumen['Aprobado']} requisitos aprobados, {$resumen['Con fallos']} con fallos, {$resumen['No verificado']} no verificados (casos omitidos), {$resumen['Sin caso']} sin caso.\n";
    $mx .= "\n> «No verificado» significa que el requisito se prueba a mano o aún no está implementado; el motivo está en el caso omitido de `tests/resultados/ultima-ejecucion.md`.\n";
    $docs = $raiz . '/docs';
    @mkdir($docs, 0777, true);
    file_put_contents($docs . '/matriz-requisito-prueba.md', $mx);
    echo "Matriz: docs/matriz-requisito-prueba.md\n";
}

exit($fallidos > 0 ? 1 : 0);
