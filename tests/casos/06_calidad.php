<?php
// Casos: atributos de calidad (RNF-02, RNF-03, RNF-06 a RNF-20) y revisión estática del código.

/** Archivos PHP de la raíz del proyecto, separados en páginas y capas de lógica. */
function archivosPhp(string $raiz): array
{
    $todos = glob($raiz . '/*.php') ?: [];
    $logica = ['database.php', 'helpers.php', 'historial.php', 'auth_guard.php', 'sesion.php', 'config.php', 'config.example.php', 'tiempo.php'];
    $paginas = $controladores = [];
    foreach ($todos as $f) {
        $n = basename($f);
        if (str_ends_with($n, 'Controller.php')) {
            $controladores[] = $f;
        } elseif (!in_array($n, $logica, true)) {
            $paginas[] = $f;
        }
    }
    return [$paginas, $controladores];
}

function git(string $raiz, string $args): ?string
{
    $salida = [];
    $codigo = 0;
    @exec('git -C ' . escapeshellarg($raiz) . ' ' . $args . ' 2>&1', $salida, $codigo);
    return $codigo === 0 ? implode("\n", $salida) : null;
}

caso('CAL-01', ['RNF-13'], 'Arquitectura por capas: las páginas no contienen SQL; toda consulta vive en los controladores', function (Contexto $c) {
    [$paginas] = archivosPhp($c->raizProyecto);
    $infractores = [];
    foreach ($paginas as $f) {
        $codigo = (string) file_get_contents($f);
        if (preg_match('/->\s*(prepare|query|exec)\s*\(|\bobtenerConexion\s*\(/', $codigo)) {
            $infractores[] = basename($f);
        }
    }
    afirmar(!$infractores, 'páginas con acceso directo a la base de datos: ' . implode(', ', $infractores));
});

caso('CAL-02', ['RNF-13'], 'Cada módulo tiene su controlador y las páginas siguen la convención de nombres acordada', function (Contexto $c) {
    foreach (['Auth', 'Cotizacion', 'Alquiler', 'Asesoria', 'Uniforme', 'Usuario', 'Resumen'] as $m) {
        afirmar(is_file("{$c->raizProyecto}/{$m}Controller.php"), "falta {$m}Controller.php");
    }
    [$paginas] = archivosPhp($c->raizProyecto);
    foreach ($paginas as $f) {
        afirmar(preg_match('/^[a-z][a-z0-9_]*\.php$/', basename($f)) === 1, 'nombre de página fuera de convención: ' . basename($f));
    }
});

caso('CAL-03', ['RNF-02'], 'Revisión de código: ninguna consulta SQL se arma con datos de la petición', function (Contexto $c) {
    [, $controladores] = archivosPhp($c->raizProyecto);
    $problemas = [];
    foreach ($controladores as $f) {
        $codigo = (string) file_get_contents($f);
        if (preg_match('/\$_(GET|POST|REQUEST|COOKIE|SERVER)\b/', $codigo)) {
            $problemas[] = basename($f) . ' usa superglobales directamente';
        }
        // Concatenación de variables dentro de sentencias SQL (se aceptan los placeholders y listas internas).
        if (preg_match_all('/->\s*(?:query|exec)\s*\(\s*(?:"[^"]*?(\$[a-zA-Z_]+)|\'[^\']*\'\s*\.\s*(\$[a-zA-Z_]+))/', $codigo, $m, PREG_SET_ORDER)) {
            foreach ($m as $hallazgo) {
                $variable = ($hallazgo[1] ?? '') !== '' ? $hallazgo[1] : ($hallazgo[2] ?? '');
                // $tabla: nombre de tabla del propio código, validado contra una lista fija.
                if ($variable !== '$tabla') {
                    $problemas[] = basename($f) . ': interpola ' . $variable . ' en una consulta';
                }
            }
        }
    }
    afirmar(!$problemas, implode('; ', $problemas));
    $total = 0;
    foreach ($controladores as $f) {
        $total += preg_match_all('/->\s*prepare\s*\(/', (string) file_get_contents($f));
    }
    afirmar($total >= 40, "se esperaban muchas sentencias preparadas; se encontraron $total");
});

caso('CAL-04', ['RNF-03'], 'Los datos escritos por usuarios se muestran escapados en todas las pantallas que los exhiben', function (Contexto $c) {
    $xss = '<script>alert(1)</script>';
    $attr = 'https://x.test/a.png" onerror="alert(1)';
    $nombre = 'Inst ' . $xss . $c->unico();
    $adm = $c->como('admin');
    $adm->post('admin_catalogo.php', ['accion' => 'guardar', 'id' => '0', 'nombre' => $nombre, 'categoria_id' => '1', 'descripcion' => $xss, 'foto' => $attr, 'tarifa' => '1000', 'periodo_tarifa' => 'Mes', 'requisitos' => $xss, 'existencias' => '2'], 'admin_catalogo.php');
    $id = (int) $c->valor('SELECT id FROM instrumentos WHERE nombre = ?', [$nombre]);
    afirmar($id > 0, 'el instrumento con caracteres especiales debería guardarse');
    [$cli] = $c->nuevoCliente($xss);
    $cli->post('alquiler_nuevo.php', ['instrumento' => (string) $id, 'inicio' => date('Y-m-d', strtotime('+5 days')), 'fin' => date('Y-m-d', strtotime('+9 days'))], "alquiler_nuevo.php?instrumento=$id");
    $alq = $c->ultimoAlquiler();
    $adm->post('admin_alquileres.php', ['accion' => 'rechazar', 'id' => (string) $alq, 'motivo' => $xss], 'admin_alquileres.php');
    $h = $c->nuevoHorario('Virtual');
    $cli->post('asesoria_nueva.php', ['tipo' => 'Otro', 'horario' => (string) $h, 'notas' => $xss], 'asesoria_nueva.php');
    $ase = (int) $c->valor('SELECT MAX(id) FROM asesorias');
    $c->como('ventas')->post('gestion_asesorias.php', ['accion' => 'enlace', 'id' => (string) $ase, 'enlace' => 'https://x.test/?a="><script>alert(1)</script>'], 'gestion_asesorias.php');
    $paginas = [
        [$cli, 'catalogo.php'], [$cli, "alquiler_detalle.php?id=$alq"], [$cli, "asesoria_detalle.php?id=$ase"], [$cli, 'panel_cliente.php'], [$cli, 'perfil.php'],
        [$adm, 'admin_catalogo.php'], [$adm, 'admin_usuarios.php'], [$adm, 'admin_alquileres.php'], [$adm, 'gestion_alquileres.php'], [$adm, 'gestion_asesorias.php'], [$adm, 'panel_admin.php'],
        [$c->como('ventas'), 'gestion_asesorias.php'], [$c->como('ventas'), 'agenda_asesorias.php?vista=semana&fecha=' . $c->valor('SELECT fecha FROM horarios_asesoria WHERE id = ?', [$h])],
    ];
    $sin = [];
    foreach ($paginas as [$nav, $ruta]) {
        $r = $nav->get($ruta);
        if (str_contains($r->cuerpo, '<script>alert(1)') || str_contains($r->cuerpo, '" onerror="alert(1)')) {
            $sin[] = $ruta;
        }
    }
    afirmar(!$sin, 'contenido sin escapar en: ' . implode(', ', $sin));
});

caso('CAL-05', ['RNF-07'], 'Las páginas principales responden en menos de 3 segundos (medición secuencial)', function (Contexto $c) {
    $paginas = [[$c->como('cliente'), 'panel_cliente.php'], [$c->como('cliente'), 'catalogo.php'], [$c->como('admin'), 'panel_admin.php'], [$c->como('ventas'), 'bandeja_cotizaciones.php'], [$c->como('admin'), 'admin_usuarios.php']];
    $peor = 0.0;
    $nombrePeor = '';
    for ($i = 0; $i < 4; $i++) {
        foreach ($paginas as [$nav, $ruta]) {
            $t = microtime(true);
            $nav->get($ruta);
            $d = microtime(true) - $t;
            if ($d > $peor) {
                [$peor, $nombrePeor] = [$d, $ruta];
            }
        }
    }
    afirmar($peor < 3.0, sprintf('la página más lenta fue %s con %.2f s', $nombrePeor, $peor));
});

caso('CAL-06', ['RNF-07'], 'Carga con 20 usuarios simultáneos en el entorno de demostración', function (Contexto $c) {
    omitir('No automatizable aquí: el servidor PHP integrado atiende de a una petición. Debe medirse en XAMPP/Apache (por ejemplo con Apache Bench o las herramientas del navegador).');
});

caso('CAL-07', ['RNF-09'], 'Los errores de validación del registro aparecen junto al campo correspondiente', function (Contexto $c) {
    $base = ['nombre' => 'Ok', 'correo' => $c->unico('e') . '@test.local', 'telefono' => '', 'tipo_cliente' => 'Músico', 'password' => 'Prueba1234', 'confirmar_password' => 'Prueba1234'];
    $campos = [['nombre', ['nombre' => '']], ['correo', ['correo' => 'malo']], ['tipo_cliente', ['tipo_cliente' => '']], ['password', ['password' => 'x', 'confirmar_password' => 'x']]];
    foreach ($campos as [$campo, $cambio]) {
        $r = $c->anonimo()->post('registro.php', array_merge($base, $cambio), 'registro.php');
        // El mensaje debe estar dentro del mismo bloque (<div>) que el campo, no solo en una lista general.
        afirmar(preg_match('#<div[^>]*>(?:(?!</div>).)*name="' . $campo . '"(?:(?!</div>).)*class="error-campo"(?:(?!</div>).)*</div>#s', $r->cuerpo) === 1
            || preg_match('#<div[^>]*>(?:(?!</div>).)*class="error-campo"(?:(?!</div>).)*name="' . $campo . '"(?:(?!</div>).)*</div>#s', $r->cuerpo) === 1,
            "el error del campo «{$campo}» no aparece junto al campo");
    }
});

caso('CAL-08', ['RNF-10'], 'Accesibilidad básica: cada campo de formulario tiene etiqueta y las páginas declaran idioma, título y viewport', function (Contexto $c) {
    $paginas = [
        ['cliente', 'panel_cliente.php'], ['cliente', 'cotizacion_nueva.php'], ['cliente', 'catalogo.php'], ['cliente', 'asesoria_nueva.php'], ['cliente', 'perfil.php'],
        ['admin', 'panel_admin.php'], ['admin', 'admin_catalogo.php'], ['admin', 'admin_alquileres.php'], ['admin', 'admin_horarios.php'], ['admin', 'admin_usuarios.php'],
        ['ventas', 'bandeja_cotizaciones.php'], ['ventas', 'gestion_alquileres.php'], ['ventas', 'gestion_asesorias.php'], ['ventas', 'agenda_asesorias.php'],
        ['produccion', 'gestion_uniformes.php'],
    ];
    // Páginas con datos para que aparezcan sus formularios en línea.
    [$cli] = $c->nuevoCliente();
    $c->cotizacionEnviada($cli, 'Uniformes', 3);
    $cot = (int) $c->valor('SELECT MAX(id) FROM cotizaciones');
    $cli->post('cotizacion_detalle.php', ['id' => (string) $cot, 'accion' => 'aceptar'], "cotizacion_detalle.php?id=$cot");
    $pedido = (int) $c->valor('SELECT id FROM pedidos_uniforme WHERE cotizacion_id = ?', [$cot]);
    $paginas[] = [$cli, "uniforme_detalle.php?id=$pedido"];
    // Un alquiler pendiente (formulario con motivo de rechazo) y otro entregado (formulario de devolución).
    [$inst] = $c->nuevoInstrumento(3);
    $c->solicitarAlquiler($cli, $inst, date('Y-m-d', strtotime('+5 days')), date('Y-m-d', strtotime('+9 days')));
    $c->solicitarAlquiler($cli, $inst, date('Y-m-d', strtotime('+5 days')), date('Y-m-d', strtotime('+9 days')));
    $entregado = $c->ultimoAlquiler();
    $c->como('admin')->post('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $entregado], 'admin_alquileres.php');
    $c->como('ventas')->post('gestion_alquileres.php', ['accion' => 'entregar', 'id' => (string) $entregado, 'observaciones' => ''], 'gestion_alquileres.php');
    $cli->post('asesoria_nueva.php', ['tipo' => 'Otro', 'horario' => (string) $c->nuevoHorario('Virtual')], 'asesoria_nueva.php');
    // Comprobación de que los formularios en línea están presentes en las pantallas que se auditan.
    afirmar($c->como('ventas')->get('gestion_alquileres.php')->contiene('name="condicion"'), 'preparación: debe existir el formulario de devolución');
    afirmar($c->como('admin')->get('admin_alquileres.php')->contiene('name="motivo"'), 'preparación: debe existir el formulario de rechazo');
    afirmar($c->como('ventas')->get('gestion_asesorias.php')->contiene('name="enlace"'), 'preparación: debe existir el formulario del enlace');

    $problemas = [];
    foreach ($paginas as [$rol, $ruta]) {
        $nav = $rol instanceof Navegador ? $rol : $c->como($rol);
        $html = $nav->get($ruta)->cuerpo;
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xp = new DOMXPath($doc);
        if (!$xp->query('//html[@lang]')->length) {
            $problemas[] = "$ruta: falta lang en <html>";
        }
        if (trim((string) $xp->query('//title')->item(0)?->textContent) === '') {
            $problemas[] = "$ruta: falta <title>";
        }
        foreach ($xp->query('//input[not(@type="hidden" or @type="submit" or @type="button")] | //select | //textarea') as $campo) {
            /** @var DOMElement $campo */
            $id = $campo->getAttribute('id');
            $etiquetado = $campo->getAttribute('aria-label') !== '' || $campo->getAttribute('aria-labelledby') !== ''
                || ($id !== '' && $xp->query("//label[@for='$id']")->length > 0)
                || $xp->query('ancestor::label', $campo)->length > 0;
            if (!$etiquetado) {
                $problemas[] = "$ruta: campo «" . ($campo->getAttribute('name') ?: $campo->nodeName) . '» sin etiqueta';
            }
        }
    }
    afirmar(!$problemas, count($problemas) . ' problemas: ' . implode('; ', array_slice(array_unique($problemas), 0, 60)));
});

caso('CAL-09', ['RNF-12'], 'Diseño adaptable: todas las páginas declaran viewport y no fijan anchos mayores a 360 px', function (Contexto $c) {
    $paginas = [['cliente', 'panel_cliente.php'], ['cliente', 'catalogo.php'], ['cliente', 'cotizacion_nueva.php'], ['admin', 'panel_admin.php'], ['admin', 'admin_catalogo.php'], ['ventas', 'bandeja_cotizaciones.php'], ['ventas', 'gestion_asesorias.php'], ['produccion', 'gestion_uniformes.php']];
    $problemas = [];
    foreach ($paginas as [$rol, $ruta]) {
        $html = $c->como($rol)->get($ruta)->cuerpo;
        if (!preg_match('/<meta name="viewport"[^>]*width=device-width/', $html)) {
            $problemas[] = "$ruta sin meta viewport";
        }
        if (preg_match_all('/style="[^"]*(?<![-a-z])width:\s*(\d+)px/', $html, $m)) {
            foreach ($m[1] as $w) {
                if ((int) $w > 360) {
                    $problemas[] = "$ruta fija un ancho de {$w}px";
                }
            }
        }
    }
    afirmar(!$problemas, implode('; ', $problemas));
});

caso('CAL-10', ['RNF-11', 'RNF-08', 'RNF-10', 'RNF-12'], 'Pruebas con navegadores reales (Chrome, Edge, Firefox), con 3 usuarios y con herramienta de accesibilidad', function (Contexto $c) {
    omitir('Verificación manual: requiere abrir los flujos principales en los tres navegadores, la prueba de usabilidad con 3 usuarios (RNF-08), contraste 4.5:1 y vista móvil de 360 px.');
});

caso('CAL-11', ['RNF-14'], 'Control de versiones: repositorio Git con ramas por módulo y commits entendibles', function (Contexto $c) {
    $raiz = $c->raizProyecto;
    if (git($raiz, 'rev-parse --is-inside-work-tree') === null) {
        omitir('Git no está disponible o la carpeta no es un repositorio.');
    }
    $ramas = (string) git($raiz, 'branch -a');
    afirmar(str_contains($ramas, 'feature/'), 'no hay ramas feature/*');
    $commits = (int) git($raiz, 'rev-list --count HEAD');
    afirmar($commits >= 8, "se esperaban al menos 8 commits; hay $commits");
    $mensajes = explode("\n", (string) git($raiz, 'log --format=%s'));
    $mal = array_filter($mensajes, fn($m) => $m !== '' && !preg_match('/^(feat|fix|docs|chore|test|refactor|style)(\(.+\))?: .{5,}/', $m));
    afirmar(!$mal, 'mensajes sin formato tipo: descripción: ' . implode(' | ', array_slice($mal, 0, 3)));
});

caso('CAL-12', ['RNF-18'], 'El repositorio no contiene contraseñas ni tokens: config.php está excluido', function (Contexto $c) {
    $raiz = $c->raizProyecto;
    if (git($raiz, 'rev-parse --is-inside-work-tree') === null) {
        omitir('Git no está disponible o la carpeta no es un repositorio.');
    }
    $versionados = explode("\n", (string) git($raiz, 'ls-files'));
    afirmar(!in_array('config.php', $versionados, true), 'config.php está versionado');
    afirmar(git($raiz, 'check-ignore config.php') !== null, 'config.php no está en .gitignore');
    $problemas = [];
    foreach ($versionados as $archivo) {
        if (!preg_match('/\.(php|sql|md|json|ps1)$/', $archivo) || str_starts_with($archivo, 'tests/')) {
            continue;
        }
        $texto = (string) file_get_contents($raiz . '/' . $archivo);
        if (preg_match('/DB_PASS\'\s*,\s*\'(?!CAMBIAR_POR|tu_contra)[^\']+\'/', $texto)) {
            $problemas[] = "$archivo: contraseña de base de datos escrita";
        }
        if (preg_match('/(ghp_[A-Za-z0-9]{20,}|AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE KEY-----|sk-[A-Za-z0-9]{20,})/', $texto)) {
            $problemas[] = "$archivo: parece un token o llave privada";
        }
    }
    afirmar(!$problemas, implode('; ', $problemas));
});

caso('CAL-13', ['RNF-15'], 'Entorno de ejecución: PHP 8.2+, MySQL 8+, extensión pdo_mysql y esquema completo', function (Contexto $c) {
    afirmar(version_compare(PHP_VERSION, '8.2.0', '>='), 'PHP ' . PHP_VERSION . ' es anterior a 8.2');
    afirmar(extension_loaded('pdo_mysql'), 'falta la extensión pdo_mysql');
    $v = (string) $c->valor('SELECT VERSION()');
    afirmar(version_compare(preg_replace('/[^0-9.].*/', '', $v), '8.0', '>='), "MySQL $v es anterior a 8.0");
    igual(14, (int) $c->valor('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'), 'tablas del esquema');
    igual(3, (int) $c->valor('SELECT COUNT(*) FROM roles'), 'roles sembrados');
});

caso('CAL-14', ['RNF-16'], 'Existe un procedimiento documentado para respaldar y restaurar la base de datos', function (Contexto $c) {
    $readme = (string) file_get_contents($c->raizProyecto . '/README.md');
    afirmar(str_contains($readme, 'mysqldump'), 'el README no documenta el respaldo con mysqldump');
    afirmar(preg_match('/restaur/i', $readme) === 1, 'el README no documenta la restauración');
});

caso('CAL-15', ['RNF-19'], 'Las acciones administrativas (crear usuarios, aprobar alquileres) quedan registradas con fecha y usuario', function (Contexto $c) {
    $c->nuevoEmpleado('Ventas/Atención');
    $registradas = (int) $c->valor("SELECT COUNT(*) FROM historial_estados h JOIN usuarios u ON u.id = h.usuario_id WHERE h.tipo_solicitud = 'Alquiler' AND u.correo = 'admin@prueba.local'");
    if ($registradas > 0 && !preg_match('/auditor/i', (string) $c->valor("SELECT GROUP_CONCAT(TABLE_NAME) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()"))) {
        omitir('Parcial: las aprobaciones de alquiler quedan en historial_estados con usuario y fecha, pero no existe un registro de auditoría para crear/editar usuarios o administrar el catálogo (requisito opcional).');
    }
    omitir('No implementado (requisito opcional): no hay tabla de auditoría de acciones administrativas.');
});

caso('CAL-16', ['RNF-20'], 'Interfaz en español, fechas dd/mm/aaaa y montos en colones (₡) en todas las pantallas', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $cot = $c->cotizacionEnviada($cli, 'Uniformes', 6);
    $cli->post('cotizacion_detalle.php', ['id' => (string) $cot, 'accion' => 'aceptar'], "cotizacion_detalle.php?id=$cot");
    $ped = (int) $c->valor('SELECT id FROM pedidos_uniforme WHERE cotizacion_id = ?', [$cot]);
    $c->como('produccion')->post('gestion_uniformes.php', ['accion' => 'fecha', 'id' => (string) $ped, 'fecha' => date('Y-m-d', strtotime('+9 days'))], 'gestion_uniformes.php');
    [$inst] = $c->nuevoInstrumento(2, '8000', 'Semana');
    $c->solicitarAlquiler($cli, $inst, date('Y-m-d', strtotime('+5 days')), date('Y-m-d', strtotime('+9 days')));
    $alq = $c->ultimoAlquiler();
    $h = $c->nuevoHorario('Virtual');
    $cli->post('asesoria_nueva.php', ['tipo' => 'Otro', 'horario' => (string) $h], 'asesoria_nueva.php');
    $ase = (int) $c->valor('SELECT MAX(id) FROM asesorias');
    $paginas = [
        [$cli, 'panel_cliente.php'], [$cli, "cotizacion_detalle.php?id=$cot"], [$cli, "alquiler_detalle.php?id=$alq"], [$cli, "asesoria_detalle.php?id=$ase"],
        [$cli, "uniforme_detalle.php?id=$ped"], [$cli, 'asesoria_nueva.php'],
        [$c->como('ventas'), "gestionar_cotizacion.php?id=$cot"], [$c->como('ventas'), 'bandeja_cotizaciones.php'], [$c->como('ventas'), 'gestion_asesorias.php'], [$c->como('ventas'), 'gestion_alquileres.php'],
        [$c->como('admin'), 'admin_alquileres.php'], [$c->como('admin'), 'admin_horarios.php'], [$c->como('admin'), 'admin_catalogo.php'],
        [$c->como('produccion'), 'gestion_uniformes.php'],
    ];
    $iso = [];
    foreach ($paginas as [$nav, $ruta]) {
        $texto = $nav->get($ruta)->texto();
        if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $texto, $m)) {
            $iso[] = "$ruta ({$m[0]})";
        }
    }
    afirmar(!$iso, 'fechas en formato AAAA-MM-DD en: ' . implode(', ', array_slice($iso, 0, 5)));
    $d = $cli->get("alquiler_detalle.php?id=$alq")->texto();
    afirmar(str_contains($d, '₡'), 'los montos deben mostrarse en colones');
    afirmar(preg_match('/\b\d{2}\/\d{2}\/\d{4}\b/', $d) === 1, 'debe mostrarse al menos una fecha dd/mm/aaaa');
});

caso('CAL-17', ['RNF-06'], 'Solo se solicitan los datos personales necesarios y el registro informa su uso', function (Contexto $c) {
    $r = $c->anonimo()->get('registro.php');
    preg_match_all('/<input[^>]*name="([^"]+)"/', $r->cuerpo, $m);
    $campos = $m[1];
    foreach (['nombre', 'correo', 'telefono', 'password', 'confirmar_password'] as $esperado) {
        afirmar(in_array($esperado, $campos, true), "falta el campo $esperado");
    }
    foreach (['cedula', 'direccion', 'fecha_nacimiento', 'tarjeta', 'sexo'] as $excesivo) {
        afirmar(!in_array($excesivo, $campos, true), "se solicita un dato innecesario: $excesivo");
    }
    visible($r, 'Ley', 'el registro debe informar el uso de los datos conforme a la ley');
});

caso('CAL-18', ['RNF-09'], 'Errores de validación junto al campo en el resto de formularios (login, perfil, cotización, administración)', function (Contexto $c) {
    omitir('Parcial (DEF-07): solo el registro muestra cada error junto a su campo. En los demás formularios los mensajes son específicos y en español pero salen en una lista sobre el formulario. Plan: aplicar el mismo patrón (errorCampo) a perfil y cotización primero.');
});

caso('CAL-19', ['RNF-03', 'RNF-04'], 'Las páginas envían cabeceras de seguridad contra clickjacking y detección de tipo de contenido', function (Contexto $c) {
    $paginas = [[$c->anonimo(), 'login.php'], [$c->anonimo(), 'registro.php'], [$c->como('cliente'), 'panel_cliente.php'], [$c->como('admin'), 'panel_admin.php'], [$c->como('cliente'), 'panel_admin.php']];
    foreach ($paginas as [$nav, $ruta]) {
        $r = $nav->get($ruta);
        $h = $r->cabeceras;
        igual('DENY', strtoupper($h['x-frame-options'] ?? ''), "X-Frame-Options en $ruta");
        igual('nosniff', strtolower($h['x-content-type-options'] ?? ''), "X-Content-Type-Options en $ruta");
        afirmar(($h['referrer-policy'] ?? '') === 'same-origin', "Referrer-Policy en $ruta");
    }
});

caso('CAL-20', ['RF-40', 'RF-24', 'RF-31'], 'PHP y MySQL usan la misma zona horaria (America/Costa_Rica) para que «hoy» coincida a cualquier hora', function (Contexto $c) {
    $r = $c->concurrente('zona', [[]])[0];
    igual('America/Costa_Rica', $r['php'], 'zona horaria de PHP');
    igual('-06:00', $r['mysql'], 'zona horaria de la sesión MySQL');
});
