<?php
declare(strict_types=1);

/**
 * Mini marco de pruebas de aceptación: cada caso se registra con su id, los requisitos que
 * verifica y una función que usa navegadores HTTP reales contra la aplicación.
 */

final class Falla extends Exception
{
}

final class Omitido extends Exception
{
}

final class Respuesta
{
    public function __construct(
        public int $status,
        public string $cuerpo,
        public array $cabeceras,
        public string $url
    ) {
    }

    public function ubicacion(): string
    {
        return $this->cabeceras['location'] ?? '';
    }

    public function contiene(string $texto): bool
    {
        return str_contains($this->cuerpo, $texto);
    }

    /** Texto visible: sin etiquetas, con entidades decodificadas y espacios normalizados. */
    public function texto(): string
    {
        $sinScripts = preg_replace('#<(script|style|head)\b.*?</\1>#is', ' ', $this->cuerpo) ?? $this->cuerpo;
        $plano = html_entity_decode(strip_tags($sinScripts), ENT_QUOTES, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $plano) ?? $plano);
    }

    public function visible(string $texto): bool
    {
        return str_contains($this->texto(), $texto);
    }

    public function csrf(): string
    {
        return preg_match('/name="csrf" value="([^"]+)"/', $this->cuerpo, $m) ? $m[1] : '';
    }

    /** Primer id numérico que sigue a un patrón, p. ej. "id=" en un enlace. */
    public function primerNumero(string $patron): ?int
    {
        return preg_match($patron, $this->cuerpo, $m) ? (int) $m[1] : null;
    }

    /** Mensaje principal que muestra la página: aviso verde/rojo o primer error de lista. */
    public function mensaje(): string
    {
        if (preg_match('/<p style="color: (?:green|red);">\s*(.*?)\s*<\/p>/s', $this->cuerpo, $m)) {
            return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
        }
        if (preg_match('/<ul style="color: red;">(.*?)<\/ul>/s', $this->cuerpo, $m)) {
            preg_match_all('/<li>(.*?)<\/li>/s', $m[1], $li);
            return trim(html_entity_decode(strip_tags(implode(' | ', $li[1])), ENT_QUOTES, 'UTF-8'));
        }
        return '';
    }
}

final class Navegador
{
    private string $jar;
    public string $nombre;

    public function __construct(private string $base, string $nombre)
    {
        $this->nombre = $nombre;
        $this->jar = tempnam(sys_get_temp_dir(), 'cj_') ?: sys_get_temp_dir() . '/cj_' . uniqid();
    }

    public function __destruct()
    {
        @unlink($this->jar);
    }

    public function pedir(string $metodo, string $ruta, array $datos = [], bool $seguir = false): Respuesta
    {
        $url = $this->base . ltrim($ruta, '/');
        $cabeceras = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => $seguir,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HEADERFUNCTION => function ($c, string $linea) use (&$cabeceras): int {
                if (strpos($linea, ':') !== false) {
                    [$k, $v] = explode(':', $linea, 2);
                    $k = strtolower(trim($k));
                    $v = trim($v);
                    $cabeceras[$k] = isset($cabeceras[$k]) ? $cabeceras[$k] . "\n" . $v : $v;
                }
                return strlen($linea);
            },
        ]);
        if ($metodo === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($datos));
        }
        $cuerpo = curl_exec($ch);
        if ($cuerpo === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new Falla("No se pudo conectar con la aplicación ($url): $err");
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        return new Respuesta($status, (string) $cuerpo, $cabeceras, $final);
    }

    public function get(string $ruta, bool $seguir = false): Respuesta
    {
        return $this->pedir('GET', $ruta, [], $seguir);
    }

    /** POST con token CSRF tomado de la página $tokenDe (por defecto, la misma ruta). */
    public function post(string $ruta, array $datos = [], string|false|null $tokenDe = null, bool $seguir = true): Respuesta
    {
        // $tokenDe: null = tomar el token de la misma página; texto = de esa página; false = no enviar token.
        if ($tokenDe !== false && !array_key_exists('csrf', $datos)) {
            $datos['csrf'] = $this->get($tokenDe ?? $ruta, true)->csrf();
        }
        return $this->pedir('POST', $ruta, $datos, $seguir);
    }

    /** POST que NO sigue la redirección: devuelve la 302 original (para comprobar que hubo éxito). */
    public function postSinSeguir(string $ruta, array $datos = [], string|false|null $tokenDe = null): Respuesta
    {
        return $this->post($ruta, $datos, $tokenDe, false);
    }

    /** POST sin token ni cabeceras extra (para probar rechazos CSRF). */
    public function postCrudo(string $ruta, array $datos = []): Respuesta
    {
        return $this->pedir('POST', $ruta, $datos);
    }

    public function login(string $correo, string $clave): Respuesta
    {
        return $this->pedir('POST', 'login.php', ['correo' => $correo, 'password' => $clave]);
    }

    public function sid(): ?string
    {
        foreach (file($this->jar, FILE_IGNORE_NEW_LINES) ?: [] as $linea) {
            if (str_starts_with($linea, '#HttpOnly_')) {
                $linea = substr($linea, strlen('#HttpOnly_'));
            }
            $c = explode("\t", $linea);
            if (count($c) >= 7 && $c[5] === 'PHPSESSID') {
                return $c[6];
            }
        }
        return null;
    }
}

/* ------------------------------------------------------------------ aserciones */

function afirmar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new Falla($mensaje);
    }
}

function igual(mixed $esperado, mixed $obtenido, string $que): void
{
    if ($esperado !== $obtenido) {
        throw new Falla("$que: esperado " . var_export($esperado, true) . ', obtenido ' . var_export($obtenido, true));
    }
}

function estado(Respuesta $r, int $esperado, string $que = ''): void
{
    if ($r->status !== $esperado) {
        throw new Falla(($que !== '' ? "$que: " : '') . "HTTP esperado $esperado, obtenido {$r->status}");
    }
}

function redirige(Respuesta $r, string $contiene, string $que = ''): void
{
    if (!in_array($r->status, [301, 302, 303], true) || !str_contains($r->ubicacion(), $contiene)) {
        throw new Falla(($que !== '' ? "$que: " : '') . "se esperaba redirección a «{$contiene}», se obtuvo HTTP {$r->status} → «{$r->ubicacion()}»");
    }
}

function visible(Respuesta $r, string $texto, string $que = ''): void
{
    if (!$r->visible($texto)) {
        $muestra = mb_substr($r->mensaje() !== '' ? $r->mensaje() : $r->texto(), 0, 160);
        throw new Falla(($que !== '' ? "$que: " : '') . "no aparece «{$texto}». Se muestra: «{$muestra}»");
    }
}

function noVisible(Respuesta $r, string $texto, string $que = ''): void
{
    if ($r->visible($texto)) {
        throw new Falla(($que !== '' ? "$que: " : '') . "no debería aparecer «{$texto}»");
    }
}

function omitir(string $motivo): never
{
    throw new Omitido($motivo);
}

/* ---------------------------------------------------------------------- registro */

/** @var array<int, array{id:string, reqs:array<int,string>, titulo:string, fn:callable}> */
$GLOBALS['CASOS'] = [];

function caso(string $id, array $reqs, string $titulo, callable $fn): void
{
    $GLOBALS['CASOS'][] = ['id' => $id, 'reqs' => $reqs, 'titulo' => $titulo, 'fn' => $fn];
}

/* --------------------------------------------------------------------- contexto */

final class Contexto
{
    /**
     * Cuentas de prueba. Las contraseñas NO están en el repositorio: se leen de
     * tests/credenciales.local.php (ignorado por git). Ver credenciales.example.php.
     *
     * @return array<string, array{0:string,1:string}>
     */
    public static function cuentas(): array
    {
        static $cuentas = null;
        if ($cuentas === null) {
            $archivo = __DIR__ . '/credenciales.local.php';
            if (!is_file($archivo)) {
                fwrite(STDERR, "Falta tests/credenciales.local.php. Copia tests/credenciales.example.php y completa las contraseñas.\n");
                exit(2);
            }
            $cuentas = require $archivo;
        }
        return $cuentas;
    }

    private array $sesiones = [];
    private ?PDO $pdo = null;
    private int $contador = 0;

    public function __construct(
        public string $base,
        private string $bdNombre,
        private string $host,
        private string $puerto,
        private string $usuario,
        private string $clave,
        public string $raizProyecto,
        public string $dirSesiones,
        public string $php
    ) {
    }

    public function bd(): PDO
    {
        if (!$this->pdo) {
            $this->pdo = new PDO(
                "mysql:host={$this->host};port={$this->puerto};dbname={$this->bdNombre};charset=utf8mb4",
                $this->usuario,
                $this->clave,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        }
        return $this->pdo;
    }

    public function fila(string $sql, array $params = []): array
    {
        $s = $this->bd()->prepare($sql);
        $s->execute($params);
        return $s->fetch() ?: [];
    }

    public function filas(string $sql, array $params = []): array
    {
        $s = $this->bd()->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }

    public function valor(string $sql, array $params = []): mixed
    {
        $s = $this->bd()->prepare($sql);
        $s->execute($params);
        return $s->fetchColumn();
    }

    public function unico(string $prefijo = 'x'): string
    {
        return $prefijo . substr(bin2hex(random_bytes(4)), 0, 7) . (++$this->contador);
    }

    public function anonimo(): Navegador
    {
        return new Navegador($this->base, 'anónimo');
    }

    /** Sesión reutilizable de una cuenta sembrada (admin, ventas, produccion, cliente). */
    public function como(string $rol): Navegador
    {
        if (!isset($this->sesiones[$rol])) {
            [$correo, $clave] = self::cuentas()[$rol];
            $n = new Navegador($this->base, $rol);
            $r = $n->login($correo, $clave);
            afirmar(in_array($r->status, [302], true), "No se pudo iniciar sesión como $rol");
            $this->sesiones[$rol] = $n;
        }
        return $this->sesiones[$rol];
    }

    /** Sesión nueva e independiente de una cuenta sembrada (para pruebas que la cierran o alteran). */
    public function sesionNueva(string $rol): Navegador
    {
        [$correo, $clave] = self::cuentas()[$rol];
        $n = new Navegador($this->base, "$rol*");
        $n->login($correo, $clave);
        return $n;
    }

    /** Registra y deja con sesión a un cliente nuevo. @return array{0:Navegador,1:string,2:int} */
    public function nuevoCliente(string $nombre = 'Cliente de Prueba'): array
    {
        $correo = $this->unico('cli') . '@test.local';
        $n = new Navegador($this->base, 'cliente nuevo');
        $r = $n->post('registro.php', [
            'nombre' => $nombre, 'correo' => $correo, 'telefono' => '88887777', 'tipo_cliente' => 'Músico',
            'password' => 'Prueba1234', 'confirmar_password' => 'Prueba1234',
        ]);
        visible($r, 'Registro completado', 'registro de cliente nuevo');
        $n->login($correo, 'Prueba1234');
        $id = (int) $this->bd()->query("SELECT id FROM usuarios WHERE correo = " . $this->bd()->quote($correo))->fetchColumn();
        return [$n, $correo, $id];
    }

    /** Crea (como administrador) y deja con sesión a un empleado. @return array{0:Navegador,1:string,2:int} */
    public function nuevoEmpleado(string $subtipo, string $nombre = 'Empleado de Prueba'): array
    {
        $correo = $this->unico('emp') . '@test.local';
        $r = $this->como('admin')->post('admin_usuarios.php', [
            'accion' => 'guardar', 'id' => '0', 'nombre' => $nombre, 'correo' => $correo,
            'telefono' => '', 'subtipo' => $subtipo, 'password' => 'Clave12345',
        ], 'admin_usuarios.php');
        visible($r, 'Cuenta de empleado creada', 'crear empleado');
        $n = new Navegador($this->base, "empleado $subtipo");
        $n->login($correo, 'Clave12345');
        $id = (int) $this->bd()->query("SELECT id FROM usuarios WHERE correo = " . $this->bd()->quote($correo))->fetchColumn();
        return [$n, $correo, $id];
    }

    /** Un cliente solicita una cotización y se devuelve su id. */
    public function nuevaCotizacion(Navegador $cliente, string $tipo = 'Instrumentos', int $cantidad = 2, string $descripcion = 'Ítem de prueba'): int
    {
        $r = $cliente->postSinSeguir('cotizacion_nueva.php', [
            'tipo' => $tipo, 'descripcion' => '',
            'item_descripcion' => [$descripcion], 'item_cantidad' => [(string) $cantidad],
            'item_marca' => [''], 'item_caracteristicas' => [''],
        ]);
        afirmar($r->status === 302, 'No se pudo crear la cotización: ' . $r->mensaje());
        return (int) $this->bd()->query('SELECT MAX(id) FROM cotizaciones')->fetchColumn();
    }

    public function cotizacion(int $id): array
    {
        return $this->bd()->query("SELECT * FROM cotizaciones WHERE id = $id")->fetch() ?: [];
    }

    /** Cotización llevada hasta el estado Enviada (con Empleado Ventas como responsable). */
    public function cotizacionEnviada(Navegador $cliente, string $tipo = 'Instrumentos', int $cantidad = 2): int
    {
        $id = $this->nuevaCotizacion($cliente, $tipo, $cantidad);
        $v = $this->como('ventas');
        $v->post('gestionar_cotizacion.php', ['accion' => 'tomar', 'id' => (string) $id], "gestionar_cotizacion.php?id=$id");
        $r = $v->postSinSeguir('gestionar_cotizacion.php', [
            'accion' => 'responder', 'id' => (string) $id, 'monto' => '450000', 'detalle' => 'Incluye todo',
            'vigencia' => date('Y-m-d', strtotime('+10 days')),
        ], "gestionar_cotizacion.php?id=$id");
        afirmar($r->status === 302, 'No se pudo enviar la respuesta: ' . $r->mensaje());
        return $id;
    }

    /** Crea un instrumento activo (como administrador) y devuelve su id. */
    public function nuevoInstrumento(int $existencias = 1, string $tarifa = '8000', string $periodo = 'Semana', int $categoria = 1): array
    {
        $nombre = 'Instrumento ' . $this->unico('t');
        $r = $this->como('admin')->postSinSeguir('admin_catalogo.php', [
            'accion' => 'guardar', 'id' => '0', 'nombre' => $nombre, 'categoria_id' => (string) $categoria,
            'descripcion' => 'Instrumento de prueba', 'foto' => '', 'tarifa' => $tarifa, 'periodo_tarifa' => $periodo,
            'requisitos' => 'Cédula y depósito', 'existencias' => (string) $existencias,
        ], 'admin_catalogo.php');
        afirmar($r->status === 302, 'No se pudo crear el instrumento: ' . $r->mensaje());
        $id = (int) $this->bd()->query('SELECT id FROM instrumentos WHERE nombre = ' . $this->bd()->quote($nombre))->fetchColumn();
        return [$id, $nombre];
    }

    /** El cliente solicita un alquiler; devuelve el id del alquiler o lanza si falla. */
    public function solicitarAlquiler(Navegador $cliente, int $instrumento, string $inicio, string $fin): Respuesta
    {
        return $cliente->post('alquiler_nuevo.php', ['instrumento' => (string) $instrumento, 'inicio' => $inicio, 'fin' => $fin], "alquiler_nuevo.php?instrumento=$instrumento");
    }

    public function ultimoAlquiler(): int
    {
        return (int) $this->bd()->query('SELECT MAX(id) FROM alquileres')->fetchColumn();
    }

    /** Crea un bloque de asesoría en una fecha lejana y única; devuelve su id. */
    public function nuevoHorario(string $modalidad = 'Virtual', ?string $fecha = null, string $inicio = '09:00', string $fin = '10:00'): int
    {
        if ($fecha === null) {
            // Fecha futura al azar que no choque con un bloque existente (misma fecha, hora y modalidad).
            do {
                $fecha = date('Y-m-d', strtotime('+' . random_int(30, 400) . ' days'));
            } while ((int) $this->valor(
                'SELECT COUNT(*) FROM horarios_asesoria WHERE fecha = ? AND hora_inicio = ? AND modalidad = ?',
                [$fecha, $inicio . ':00', $modalidad]
            ) > 0);
        }
        $r = $this->como('admin')->postSinSeguir('admin_horarios.php', [
            'accion' => 'crear', 'fecha' => $fecha, 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'modalidad' => $modalidad,
        ], 'admin_horarios.php');
        afirmar($r->status === 302, 'No se pudo crear el horario: ' . $r->mensaje());
        return (int) $this->bd()->query(
            'SELECT id FROM horarios_asesoria WHERE fecha = ' . $this->bd()->quote($fecha)
            . ' AND hora_inicio = ' . $this->bd()->quote($inicio . ':00') . ' AND modalidad = ' . $this->bd()->quote($modalidad)
        )->fetchColumn();
    }

    /** Lanza varios procesos PHP a la vez para probar condiciones de carrera. @return array<int,array> */
    public function concurrente(string $accion, array $paramsPorProceso): array
    {
        $arranque = microtime(true) + 1.5;
        $procesos = [];
        foreach ($paramsPorProceso as $i => $params) {
            $cmd = array_merge([$this->php, __DIR__ . '/ayudas/concurrente.php', $accion, sprintf('%.4f', $arranque)], array_map('strval', $params));
            $env = array_merge(getenv(), ['APP_DB_NAME' => $this->bdNombre]);
            $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env, ['bypass_shell' => true]);
            $procesos[$i] = [$p, $pipes];
        }
        $salidas = [];
        foreach ($procesos as $i => [$p, $pipes]) {
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($p);
            $json = json_decode(trim((string) $out), true);
            if (!is_array($json)) {
                throw new Falla("Proceso concurrente $i sin respuesta válida. Salida: " . trim($out . ' ' . $err));
            }
            $salidas[$i] = $json;
        }
        return $salidas;
    }
}
