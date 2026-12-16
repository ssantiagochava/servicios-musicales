<?php
// Casos: cuentas, sesión, control de acceso y seguridad (RF-01 a RF-08, RNF-01 a RNF-06).

caso('AUT-01', ['RF-01'], 'Un registro válido crea una cuenta con rol Cliente (HU-01)', function (Contexto $c) {
    $correo = $c->unico('reg') . '@test.local';
    $r = $c->anonimo()->post('registro.php', [
        'nombre' => 'Familia Prueba', 'correo' => $correo, 'telefono' => '8888-1234', 'tipo_cliente' => 'Familia',
        'password' => 'Prueba1234', 'confirmar_password' => 'Prueba1234',
    ]);
    visible($r, 'Registro completado correctamente');
    $f = $c->fila('SELECT r.nombre AS rol, u.tipo_cliente, u.activo FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.correo = ?', [$correo]);
    igual('Cliente', $f['rol'] ?? null, 'rol de la cuenta creada');
    igual('Familia', $f['tipo_cliente'] ?? null, 'tipo de cliente');
    igual(1, (int) ($f['activo'] ?? 0), 'cuenta activa');
});

caso('AUT-02', ['RF-01'], 'Un correo ya registrado muestra «Este correo ya está registrado» (HU-01)', function (Contexto $c) {
    $datos = [
        'nombre' => 'Duplicado', 'correo' => 'cliente@prueba.local', 'telefono' => '', 'tipo_cliente' => 'Músico',
        'password' => 'Prueba1234', 'confirmar_password' => 'Prueba1234',
    ];
    $r = $c->anonimo()->post('registro.php', $datos);
    visible($r, 'Este correo ya está registrado');
    igual(1, (int) $c->valor('SELECT COUNT(*) FROM usuarios WHERE correo = ?', ['cliente@prueba.local']), 'cuentas con ese correo');
});

caso('AUT-03', ['RF-01', 'RNF-09'], 'El registro valida cada campo con su mensaje específico en español', function (Contexto $c) {
    $base = ['nombre' => 'Ok', 'correo' => $c->unico('v') . '@test.local', 'telefono' => '', 'tipo_cliente' => 'Músico', 'password' => 'Prueba1234', 'confirmar_password' => 'Prueba1234'];
    $nav = $c->anonimo();
    $casos = [
        ['nombre', '', 'El nombre completo es obligatorio'],
        ['correo', 'no-es-correo', 'correo electrónico válido'],
        ['telefono', 'abc', 'El teléfono solo puede tener números'],
        ['tipo_cliente', 'Otro', 'Selecciona el tipo de cliente'],
        ['password', 'corta', 'al menos 8 caracteres'],
    ];
    foreach ($casos as [$campo, $valor, $esperado]) {
        $d = array_merge($base, [$campo => $valor]);
        if ($campo === 'password') {
            $d['confirmar_password'] = $valor;
        }
        visible($nav->post('registro.php', $d), $esperado, "campo $campo");
    }
    visible($nav->post('registro.php', array_merge($base, ['confirmar_password' => 'Distinta123'])), 'no coinciden', 'confirmación distinta');
});

caso('AUT-04', ['RNF-06'], 'El formulario de registro muestra el aviso de uso de datos personales (Ley 8968)', function (Contexto $c) {
    $r = $c->anonimo()->get('registro.php');
    visible($r, '8968', 'aviso de protección de datos');
});

caso('AUT-05', ['RF-02'], 'Credenciales válidas llevan al panel de cada rol (HU-02)', function (Contexto $c) {
    $esperado = ['admin' => 'panel_admin.php', 'ventas' => 'panel_empleado.php', 'produccion' => 'panel_empleado.php', 'cliente' => 'panel_cliente.php'];
    foreach ($esperado as $rol => $panel) {
        [$correo, $clave] = Contexto::cuentas()[$rol];
        $n = $c->anonimo();
        $r = $n->login($correo, $clave);
        redirige($r, $panel, "login de $rol");
        estado($n->get($panel), 200, "panel de $rol");
    }
});

caso('AUT-06', ['RF-02'], 'Un login inválido muestra el mismo mensaje genérico sin revelar qué dato falló (HU-02)', function (Contexto $c) {
    $malaClave = $c->anonimo()->login('admin@prueba.local', 'incorrecta');
    $noExiste = $c->anonimo()->login('nadie@prueba.local', Contexto::cuentas()['admin'][1]);
    visible($malaClave, 'Correo o contraseña incorrectos', 'contraseña incorrecta');
    visible($noExiste, 'Correo o contraseña incorrectos', 'correo inexistente');
    igual($malaClave->mensaje(), $noExiste->mensaje(), 'ambos mensajes deben ser idénticos');
});

caso('AUT-07', ['RF-03'], 'Cerrar sesión destruye la sesión: volver a una página protegida redirige al login (HU-03)', function (Contexto $c) {
    $n = $c->sesionNueva('cliente');
    estado($n->get('panel_cliente.php'), 200, 'con sesión');
    $n->get('logout.php');
    redirige($n->get('panel_cliente.php'), 'login.php', 'tras cerrar sesión');
});

caso('AUT-08', ['RF-03'], 'Las páginas protegidas indican al navegador no guardar copia (el botón Atrás no muestra datos)', function (Contexto $c) {
    $r = $c->como('cliente')->get('panel_cliente.php');
    $cc = strtolower($r->cabeceras['cache-control'] ?? '');
    afirmar(str_contains($cc, 'no-store') || str_contains($cc, 'no-cache'), "Cache-Control debería impedir el caché; se obtuvo «{$cc}»");
});

caso('AUT-09', ['RF-07'], 'Cada rol solo accede a sus páginas; el resto responde «Acceso denegado» (HU-05)', function (Contexto $c) {
    $paginas = [
        // página => roles con acceso (200); el resto debe recibir 403
        'panel_admin.php' => ['admin'], 'admin_catalogo.php' => ['admin'], 'admin_alquileres.php' => ['admin'],
        'admin_horarios.php' => ['admin'], 'admin_usuarios.php' => ['admin'],
        'bandeja_cotizaciones.php' => ['admin', 'ventas'], 'gestion_alquileres.php' => ['admin', 'ventas'],
        'gestion_asesorias.php' => ['admin', 'ventas'], 'agenda_asesorias.php' => ['admin', 'ventas'],
        'gestion_uniformes.php' => ['admin', 'produccion'],
        'panel_empleado.php' => ['ventas', 'produccion'],
        'panel_cliente.php' => ['cliente'], 'cotizacion_nueva.php' => ['cliente'], 'catalogo.php' => ['cliente'], 'asesoria_nueva.php' => ['cliente'],
        'perfil.php' => ['admin', 'ventas', 'produccion', 'cliente'],
    ];
    $errores = [];
    foreach ($paginas as $pagina => $permitidos) {
        foreach (array_keys(Contexto::cuentas()) as $rol) {
            $r = $c->como($rol)->get($pagina);
            $debe = in_array($rol, $permitidos, true) ? 200 : 403;
            if ($r->status !== $debe) {
                $errores[] = "$rol → $pagina: esperado $debe, obtenido {$r->status}";
            }
        }
    }
    afirmar(!$errores, count($errores) . ' accesos incorrectos: ' . implode('; ', array_slice($errores, 0, 4)));
    $denegado = $c->como('cliente')->get('panel_admin.php');
    visible($denegado, 'Acceso denegado', 'mensaje al cliente en el panel administrativo');
});

caso('AUT-10', ['RF-07'], 'Sin sesión, toda página protegida redirige al inicio de sesión (HU-05)', function (Contexto $c) {
    $paginas = ['panel_admin.php', 'panel_cliente.php', 'panel_empleado.php', 'perfil.php', 'catalogo.php', 'bandeja_cotizaciones.php', 'gestion_uniformes.php', 'admin_usuarios.php', 'cotizacion_nueva.php'];
    foreach ($paginas as $p) {
        redirige($c->anonimo()->get($p), 'login.php', $p);
    }
});

caso('AUT-11', ['RNF-01'], 'Ninguna contraseña legible en la tabla usuarios: todas son hashes bcrypt', function (Contexto $c) {
    $c->nuevoCliente();
    $hashes = $c->filas('SELECT correo, password_hash FROM usuarios');
    afirmar(count($hashes) >= 5, 'se esperaban varias cuentas');
    foreach ($hashes as $h) {
        afirmar(str_starts_with($h['password_hash'], '$2y$'), "la cuenta {$h['correo']} no usa bcrypt");
        igual(60, strlen($h['password_hash']), 'longitud del hash de ' . $h['correo']);
        afirmar(!in_array($h['password_hash'], array_merge(array_column(Contexto::cuentas(), 1), ['Prueba1234']), true), 'contraseña en texto plano');
    }
});

caso('AUT-12', ['RNF-02'], 'Entradas con inyección SQL no alteran las consultas ni provocan errores', function (Contexto $c) {
    $malas = ["' OR '1'='1", "admin@prueba.local' --", "'; DROP TABLE usuarios; --", '" OR ""="'];
    foreach ($malas as $m) {
        $r = $c->anonimo()->login($m, $m);
        afirmar($r->status === 200 && $r->visible('Correo o contraseña incorrectos'), "el login aceptó o falló raro con «{$m}»");
    }
    $v = $c->como('ventas');
    foreach (["' OR 1=1 --", "x' UNION SELECT 1,2,3 -- "] as $m) {
        foreach (['estado', 'tipo', 'desde', 'hasta'] as $param) {
            $r = $v->get('bandeja_cotizaciones.php?' . $param . '=' . urlencode($m));
            afirmar($r->status === 200 && !$r->contiene('SQLSTATE') && !$r->contiene('Fatal error'), "bandeja con $param inyectado: HTTP {$r->status}");
        }
        $r = $c->como('cliente')->get('catalogo.php?categoria=' . urlencode($m) . '&disponibles=' . urlencode($m));
        afirmar($r->status === 200 && !$r->contiene('SQLSTATE'), 'catálogo con parámetros inyectados');
    }
    afirmar((int) $c->valor('SELECT COUNT(*) FROM usuarios') >= 4, 'la tabla usuarios sigue existiendo');
});

caso('AUT-13', ['RNF-03'], 'Un <script> escrito en un campo se muestra escapado y no se ejecuta', function (Contexto $c) {
    $xss = '<script>alert("xss")</script>';
    [$cli] = $c->nuevoCliente($xss);
    $paginas = [
        'perfil.php' => $cli,
        'panel_cliente.php' => $cli,
        'admin_usuarios.php' => $c->como('admin'),
    ];
    foreach ($paginas as $pagina => $nav) {
        $r = $nav->get($pagina);
        afirmar(!$r->contiene('<script>alert("xss")'), "$pagina muestra el script sin escapar");
    }
    afirmar($c->como('admin')->get('admin_usuarios.php')->contiene('&lt;script&gt;'), 'el texto debería verse escapado (&lt;script&gt;)');
    // En ítems de cotización, comentarios y razones de rechazo.
    $r = $cli->postSinSeguir('cotizacion_nueva.php', ['tipo' => 'Banners', 'descripcion' => $xss, 'item_descripcion' => [$xss], 'item_cantidad' => ['1'], 'item_marca' => [$xss], 'item_caracteristicas' => [$xss]]);
    estado($r, 302);
    $id = (int) $c->valor('SELECT MAX(id) FROM cotizaciones');
    foreach ([$cli->get("cotizacion_detalle.php?id=$id"), $c->como('ventas')->get("gestionar_cotizacion.php?id=$id")] as $pagina) {
        afirmar(!$pagina->contiene('<script>alert("xss")'), 'la cotización muestra el script sin escapar');
    }
});

caso('AUT-14', ['RNF-04'], 'Un envío sin token CSRF válido es rechazado en los formularios que modifican datos', function (Contexto $c) {
    $cli = $c->como('cliente');
    $adm = $c->como('admin');
    $envios = [
        [$cli, 'cotizacion_nueva.php', ['tipo' => 'Banners', 'item_descripcion' => ['x'], 'item_cantidad' => ['1']]],
        [$cli, 'perfil.php', ['accion' => 'perfil', 'nombre' => 'Hack', 'telefono' => '']],
        [$adm, 'admin_usuarios.php', ['accion' => 'alternar', 'id' => '4']],
        [$adm, 'admin_catalogo.php', ['accion' => 'alternar', 'id' => '1']],
        [$adm, 'admin_alquileres.php', ['accion' => 'aprobar', 'id' => '1']],
        [$adm, 'admin_horarios.php', ['accion' => 'eliminar', 'id' => '1']],
        [$c->como('ventas'), 'gestion_asesorias.php', ['accion' => 'cancelar', 'id' => '1']],
        [$c->como('produccion'), 'gestion_uniformes.php', ['accion' => 'avanzar', 'id' => '1', 'desde' => 'Solicitado']],
    ];
    foreach ($envios as [$nav, $pagina, $datos]) {
        estado($nav->postCrudo($pagina, $datos), 400, "$pagina sin token");
        estado($nav->postCrudo($pagina, $datos + ['csrf' => 'token-falso']), 400, "$pagina con token falso");
    }
    igual('Cliente Prueba', $c->valor('SELECT nombre FROM usuarios WHERE correo = ?', ['cliente@prueba.local']), 'el perfil no debe haber cambiado');
});

caso('AUT-15', ['RNF-04', 'RF-01'], 'El formulario de registro (que crea datos) también exige token CSRF', function (Contexto $c) {
    $n = $c->anonimo();
    $correo = $c->unico('csrf') . '@test.local';
    $r = $n->postCrudo('registro.php', [
        'nombre' => 'Sin Token', 'correo' => $correo, 'telefono' => '', 'tipo_cliente' => 'Músico',
        'password' => 'Prueba1234', 'confirmar_password' => 'Prueba1234',
    ]);
    $creada = (int) $c->valor('SELECT COUNT(*) FROM usuarios WHERE correo = ?', [$correo]);
    afirmar($r->status === 400 && $creada === 0, "el registro sin token debería rechazarse (HTTP {$r->status}, cuentas creadas: $creada)");
});

caso('AUT-16', ['RNF-05'], 'Tras 30 minutos de inactividad se pide iniciar sesión otra vez', function (Contexto $c) {
    $n = $c->sesionNueva('cliente');
    estado($n->get('panel_cliente.php'), 200, 'con sesión reciente');
    $archivo = $c->dirSesiones . DIRECTORY_SEPARATOR . 'sess_' . $n->sid();
    afirmar(is_file($archivo), 'no se encontró el archivo de sesión');
    $hace31min = time() - 1860;
    file_put_contents($archivo, preg_replace('/ultima_actividad\|i:\d+;/', "ultima_actividad|i:$hace31min;", (string) file_get_contents($archivo)));
    $r = $n->get('panel_cliente.php');
    redirige($r, 'login.php?expirada=1', 'sesión inactiva 31 min');
    visible($n->get('login.php?expirada=1'), 'sesión expiró por inactividad', 'aviso en el login');
    redirige($n->get('panel_cliente.php'), 'login.php', 'la sesión vieja ya no sirve');

    $dentro = $c->sesionNueva('cliente');
    $archivo2 = $c->dirSesiones . DIRECTORY_SEPARATOR . 'sess_' . $dentro->sid();
    file_put_contents($archivo2, preg_replace('/ultima_actividad\|i:\d+;/', 'ultima_actividad|i:' . (time() - 1500) . ';', (string) file_get_contents($archivo2)));
    estado($dentro->get('panel_cliente.php'), 200, 'con 25 min de inactividad la sesión sigue válida');
});

caso('AUT-17', ['RNF-05'], 'La cookie de sesión es HttpOnly y SameSite=Lax', function (Contexto $c) {
    $r = $c->anonimo()->login('cliente@prueba.local', Contexto::cuentas()['cliente'][1]);
    $cookie = $r->cabeceras['set-cookie'] ?? '';
    afirmar(stripos($cookie, 'HttpOnly') !== false, "falta HttpOnly: $cookie");
    afirmar(stripos($cookie, 'SameSite=Lax') !== false, "falta SameSite=Lax: $cookie");
});

caso('AUT-18', ['RF-06'], 'Un empleado de Producción creado por el administrador inicia sesión y solo ve pedidos de uniformes (HU-04)', function (Contexto $c) {
    [$emp, $correo] = $c->nuevoEmpleado('Producción');
    estado($emp->get('panel_empleado.php'), 200, 'su panel');
    estado($emp->get('gestion_uniformes.php'), 200, 'pedidos de uniformes');
    foreach (['bandeja_cotizaciones.php', 'gestion_asesorias.php', 'gestion_alquileres.php', 'admin_usuarios.php'] as $p) {
        estado($emp->get($p), 403, $p);
    }
    $f = $c->fila('SELECT subtipo_empleado, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE correo = ?', [$correo]);
    igual('Producción', $f['subtipo_empleado'], 'subtipo guardado');
    igual('Empleado', $f['rol'], 'rol guardado');
});

caso('AUT-19', ['RF-06'], 'Crear empleado sin correo o con datos inválidos no crea la cuenta (HU-04)', function (Contexto $c) {
    $adm = $c->como('admin');
    $antes = (int) $c->valor('SELECT COUNT(*) FROM usuarios');
    $r = $adm->post('admin_usuarios.php', ['accion' => 'guardar', 'id' => '0', 'nombre' => 'Sin Correo', 'correo' => '', 'telefono' => '', 'subtipo' => 'Producción', 'password' => 'Clave12345'], 'admin_usuarios.php');
    visible($r, 'correo electrónico válido', 'correo vacío');
    $r = $adm->post('admin_usuarios.php', ['accion' => 'guardar', 'id' => '0', 'nombre' => 'X', 'correo' => 'x@test.local', 'telefono' => '', 'subtipo' => 'Inventado', 'password' => 'Clave12345'], 'admin_usuarios.php');
    visible($r, 'subtipo', 'subtipo inválido');
    $r = $adm->post('admin_usuarios.php', ['accion' => 'guardar', 'id' => '0', 'nombre' => 'X', 'correo' => $c->unico('p') . '@test.local', 'telefono' => '', 'subtipo' => 'Producción', 'password' => '123'], 'admin_usuarios.php');
    visible($r, '8 caracteres', 'contraseña corta');
    $r = $adm->post('admin_usuarios.php', ['accion' => 'guardar', 'id' => '0', 'nombre' => 'X', 'correo' => 'ventas@prueba.local', 'telefono' => '', 'subtipo' => 'Producción', 'password' => 'Clave12345'], 'admin_usuarios.php');
    visible($r, 'ya está registrado', 'correo repetido');
    igual($antes, (int) $c->valor('SELECT COUNT(*) FROM usuarios'), 'no debe haberse creado ninguna cuenta');
});

caso('AUT-20', ['RF-06'], 'Al editar un empleado el cambio de subtipo y de contraseña aplica de inmediato', function (Contexto $c) {
    [$emp, $correo, $id] = $c->nuevoEmpleado('Ventas/Atención');
    estado($emp->get('bandeja_cotizaciones.php'), 200, 'antes del cambio');
    $adm = $c->como('admin');
    $r = $adm->post('admin_usuarios.php', ['accion' => 'guardar', 'id' => (string) $id, 'nombre' => 'Renombrado', 'correo' => $correo, 'telefono' => '', 'subtipo' => 'Producción', 'password' => ''], "admin_usuarios.php?editar=$id");
    visible($r, 'Empleado actualizado');
    estado($emp->get('bandeja_cotizaciones.php'), 403, 'misma sesión, tras cambiar a Producción');
    estado($emp->get('gestion_uniformes.php'), 200, 'misma sesión, ahora Producción');
    $r = $adm->post('admin_usuarios.php', ['accion' => 'guardar', 'id' => (string) $id, 'nombre' => 'Renombrado', 'correo' => $correo, 'telefono' => '', 'subtipo' => 'Producción', 'password' => 'NuevaClave99'], "admin_usuarios.php?editar=$id");
    visible($r, 'Empleado actualizado');
    visible($c->anonimo()->login($correo, 'Clave12345'), 'Correo o contraseña incorrectos', 'clave anterior');
    redirige($c->anonimo()->login($correo, 'NuevaClave99'), 'panel_empleado.php', 'clave nueva');
    $r = $adm->get("admin_usuarios.php?editar=" . $c->valor("SELECT id FROM usuarios WHERE correo = 'cliente@prueba.local'"), true);
    visible($r, 'Solo se pueden editar cuentas de empleados', 'no se edita a un cliente');
});

caso('AUT-21', ['RF-08'], 'Una cuenta desactivada no inicia sesión, pierde su sesión abierta y conserva su historial', function (Contexto $c) {
    [$cli, $correo, $id] = $c->nuevoCliente();
    $cot = $c->nuevaCotizacion($cli, 'Banners', 1);
    estado($cli->get('panel_cliente.php'), 200, 'antes de desactivar');
    $adm = $c->como('admin');
    visible($adm->post('admin_usuarios.php', ['accion' => 'alternar', 'id' => (string) $id], 'admin_usuarios.php'), 'Cuenta desactivada', 'desactivar');
    redirige($cli->get('panel_cliente.php'), 'login.php', 'sesión abierta de la cuenta desactivada');
    visible($c->anonimo()->login($correo, 'Prueba1234'), 'Correo o contraseña incorrectos', 'login de cuenta desactivada');
    igual(1, (int) $c->valor('SELECT COUNT(*) FROM cotizaciones WHERE id = ?', [$cot]), 'la cotización previa se conserva');
    visible($adm->post('admin_usuarios.php', ['accion' => 'alternar', 'id' => (string) $id], 'admin_usuarios.php'), 'Cuenta activada', 'reactivar');
    redirige($c->anonimo()->login($correo, 'Prueba1234'), 'panel_cliente.php', 'login tras reactivar');
});

caso('AUT-22', ['RF-08'], 'El administrador no puede desactivar su propia cuenta ni dejar el sistema sin administradores', function (Contexto $c) {
    $adminId = (int) $c->valor("SELECT id FROM usuarios WHERE correo = 'admin@prueba.local'");
    $r = $c->como('admin')->post('admin_usuarios.php', ['accion' => 'alternar', 'id' => (string) $adminId], 'admin_usuarios.php');
    visible($r, 'No puedes desactivar tu propia cuenta');
    igual(1, (int) $c->valor('SELECT activo FROM usuarios WHERE id = ?', [$adminId]), 'el administrador sigue activo');
});

caso('AUT-23', ['RF-05'], 'Cada usuario edita su nombre y teléfono y cambia su contraseña con validaciones', function (Contexto $c) {
    [$n, $correo] = $c->nuevoCliente('Nombre Original');
    visible($n->post('perfil.php', ['accion' => 'perfil', 'nombre' => 'Nombre Nuevo', 'telefono' => '8888-9999']), 'Perfil actualizado');
    igual('Nombre Nuevo', $c->valor('SELECT nombre FROM usuarios WHERE correo = ?', [$correo]), 'nombre guardado');
    visible($n->get('panel_cliente.php'), 'Nombre Nuevo', 'el panel muestra el nombre nuevo');
    visible($n->post('perfil.php', ['accion' => 'perfil', 'nombre' => '', 'telefono' => '']), 'nombre completo es obligatorio', 'nombre vacío');
    visible($n->post('perfil.php', ['accion' => 'perfil', 'nombre' => 'X', 'telefono' => 'abc']), 'El teléfono solo puede tener', 'teléfono inválido');
    visible($n->post('perfil.php', ['accion' => 'clave', 'actual' => 'mala', 'nueva' => 'Otra12345', 'confirmar' => 'Otra12345']), 'contraseña actual no es correcta', 'clave actual mala');
    visible($n->post('perfil.php', ['accion' => 'clave', 'actual' => 'Prueba1234', 'nueva' => 'corta', 'confirmar' => 'corta']), '8 caracteres', 'clave corta');
    visible($n->post('perfil.php', ['accion' => 'clave', 'actual' => 'Prueba1234', 'nueva' => 'Otra12345', 'confirmar' => 'Distinta1']), 'no coinciden', 'confirmación');
    visible($n->post('perfil.php', ['accion' => 'clave', 'actual' => 'Prueba1234', 'nueva' => 'Prueba1234', 'confirmar' => 'Prueba1234']), 'distinta de la actual', 'misma clave');
    visible($n->post('perfil.php', ['accion' => 'clave', 'actual' => 'Prueba1234', 'nueva' => 'Otra12345', 'confirmar' => 'Otra12345']), 'Contraseña cambiada');
    visible($c->anonimo()->login($correo, 'Prueba1234'), 'Correo o contraseña incorrectos', 'clave anterior');
    redirige($c->anonimo()->login($correo, 'Otra12345'), 'panel_cliente.php', 'clave nueva');
});

caso('AUT-24', ['RF-04'], 'Recuperación de contraseña por enlace temporal (60 min, un solo uso)', function (Contexto $c) {
    omitir('No implementado: requiere enviar correo (la tabla password_resets existe, falta la pantalla y el servidor de correo).');
});

caso('AUT-25', ['RF-02', 'RNF-05'], 'El identificador de sesión cambia al iniciar sesión (evita la fijación de sesión)', function (Contexto $c) {
    $n = $c->anonimo();
    $n->get('login.php');
    $antes = $n->sid();
    afirmar($antes !== null && $antes !== '', 'la página de login debería abrir una sesión');
    redirige($n->login('cliente@prueba.local', Contexto::cuentas()['cliente'][1]), 'panel_cliente.php');
    $despues = $n->sid();
    afirmar($despues !== null && $despues !== $antes, 'el identificador de sesión debe regenerarse al autenticarse');
});
