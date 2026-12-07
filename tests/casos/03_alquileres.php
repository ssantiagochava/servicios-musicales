<?php
// Casos: catálogo de instrumentos y ciclo de alquiler (RF-21 a RF-30, RNF-17).

function diaFuturo(int $dias): string
{
    return date('Y-m-d', strtotime(sprintf('%+d days', $dias)));
}

/** Solicita un alquiler y devuelve su id (falla si la solicitud no se registra). */
function alquilerSolicitado(Contexto $c, Navegador $cli, int $instrumento, string $ini, string $fin): int
{
    $r = $c->solicitarAlquiler($cli, $instrumento, $ini, $fin);
    afirmar(str_contains($r->url, 'alquiler_detalle.php'), 'la solicitud de alquiler no se registró: ' . $r->mensaje());
    return $c->ultimoAlquiler();
}

caso('ALQ-01', ['RF-21'], 'El catálogo muestra cada instrumento activo con foto, tarifa, requisitos y periodo (HU-13)', function (Contexto $c) {
    $nombre = 'Violín ' . $c->unico('v');
    $r = $c->como('admin')->postSinSeguir('admin_catalogo.php', [
        'accion' => 'guardar', 'id' => '0', 'nombre' => $nombre, 'categoria_id' => '3', 'descripcion' => 'Violín 4/4',
        'foto' => 'https://ejemplo.test/violin.jpg', 'tarifa' => '12500', 'periodo_tarifa' => 'Mes',
        'requisitos' => 'Cédula y depósito de garantía', 'existencias' => '2',
    ], 'admin_catalogo.php');
    estado($r, 302, 'crear instrumento');
    [$cli] = $c->nuevoCliente();
    $cat = $cli->get('catalogo.php');
    visible($cat, $nombre, 'nombre');
    visible($cat, '₡12.500,00', 'tarifa en colones');
    visible($cat, 'por mes', 'periodo de la tarifa');
    visible($cat, 'Cédula y depósito de garantía', 'requisitos');
    afirmar($cat->contiene('src="https://ejemplo.test/violin.jpg"'), 'falta la foto del instrumento');
});

caso('ALQ-02', ['RF-22'], 'El catálogo filtra por categoría y por disponibilidad', function (Contexto $c) {
    [$percusion, $nPer] = $c->nuevoInstrumento(1, '5000', 'Mes', 2);
    [$viento, $nVie] = $c->nuevoInstrumento(1, '5000', 'Mes', 1);
    [$agotado, $nAgo] = $c->nuevoInstrumento(0, '5000', 'Mes', 2);
    [$cli] = $c->nuevoCliente();
    $r = $cli->get('catalogo.php?categoria=2');
    visible($r, $nPer, 'percusión incluye su instrumento');
    noVisible($r, $nVie, 'percusión no debe incluir viento');
    $r = $cli->get('catalogo.php?categoria=1');
    visible($r, $nVie, 'viento incluye su instrumento');
    noVisible($r, $nPer, 'viento no debe incluir percusión');
    visible($cli->get('catalogo.php?categoria=2'), $nAgo, 'sin filtro de disponibilidad aparece el agotado');
    $r = $cli->get('catalogo.php?categoria=2&disponibles=1');
    visible($r, $nPer, 'con disponibilidad aparece el que tiene existencias');
    noVisible($r, $nAgo, 'con disponibilidad no aparece el agotado');
});

caso('ALQ-03', ['RF-23'], 'El administrador crea, edita y desactiva instrumentos; el desactivado sale del catálogo (HU-14)', function (Contexto $c) {
    [$id, $nombre] = $c->nuevoInstrumento(3, '9000', 'Mes', 3);
    [$cli] = $c->nuevoCliente();
    $adm = $c->como('admin');
    visible($cli->get('catalogo.php'), $nombre, 'aparece al crearlo');
    $r = $adm->post('admin_catalogo.php', ['accion' => 'guardar', 'id' => (string) $id, 'nombre' => $nombre . ' (editado)', 'categoria_id' => '3', 'descripcion' => '', 'foto' => '', 'tarifa' => '9500', 'periodo_tarifa' => 'Semana', 'requisitos' => '', 'existencias' => '7'], "admin_catalogo.php?editar=$id");
    visible($r, 'Instrumento actualizado');
    $f = $c->fila('SELECT nombre, tarifa, periodo_tarifa, existencias FROM instrumentos WHERE id = ?', [$id]);
    igual(9500.0, (float) $f['tarifa'], 'tarifa editada');
    igual(7, (int) $f['existencias'], 'existencias editadas');
    visible($adm->post('admin_catalogo.php', ['accion' => 'alternar', 'id' => (string) $id], 'admin_catalogo.php'), 'Estado del instrumento actualizado');
    noVisible($cli->get('catalogo.php'), $nombre, 'desactivado no debe verse en el catálogo');
    estado($cli->get("alquiler_nuevo.php?instrumento=$id"), 404, 'solicitar un instrumento desactivado');
    $adm->post('admin_catalogo.php', ['accion' => 'alternar', 'id' => (string) $id], 'admin_catalogo.php');
    visible($cli->get('catalogo.php'), $nombre, 'reactivado vuelve a verse');
});

caso('ALQ-04', ['RF-23', 'RNF-09'], 'El formulario del catálogo valida nombre, categoría, tarifa, existencias y foto', function (Contexto $c) {
    $adm = $c->como('admin');
    $base = ['accion' => 'guardar', 'id' => '0', 'nombre' => 'Válido ' . $c->unico(), 'categoria_id' => '1', 'descripcion' => '', 'foto' => '', 'tarifa' => '1000', 'periodo_tarifa' => 'Mes', 'requisitos' => '', 'existencias' => '1'];
    $antes = (int) $c->valor('SELECT COUNT(*) FROM instrumentos');
    foreach ([
        ['nombre', '', 'El nombre es obligatorio'],
        ['categoria_id', '99', 'categoría válida'],
        ['tarifa', 'abc', 'tarifa debe ser un número válido'],
        ['tarifa', '-5', 'tarifa debe ser un número válido'],
        ['periodo_tarifa', 'Año', 'periodo de la tarifa'],
        ['existencias', '-1', 'existencias deben ser un número entero'],
        ['foto', 'javascript:alert(1)', 'http:// o https://'],
    ] as [$campo, $valor, $esperado]) {
        visible($adm->post('admin_catalogo.php', array_merge($base, [$campo => $valor]), 'admin_catalogo.php'), $esperado, "campo $campo = $valor");
    }
    igual($antes, (int) $c->valor('SELECT COUNT(*) FROM instrumentos'), 'no debe crearse ningún instrumento inválido');
});

caso('ALQ-05', ['RF-24'], 'Con fechas válidas la solicitud queda Solicitado; fin anterior o igual al inicio da error (HU-15)', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(2);
    [$cli] = $c->nuevoCliente();
    $id = alquilerSolicitado($c, $cli, $inst, diaFuturo(5), diaFuturo(12));
    igual('Solicitado', $c->valor('SELECT estado FROM alquileres WHERE id = ?', [$id]), 'estado de la solicitud');
    visible($c->solicitarAlquiler($cli, $inst, diaFuturo(20), diaFuturo(15)), 'fecha de fin debe ser posterior', 'fin anterior al inicio');
    visible($c->solicitarAlquiler($cli, $inst, diaFuturo(20), diaFuturo(20)), 'fecha de fin debe ser posterior', 'fin igual al inicio');
    visible($c->solicitarAlquiler($cli, $inst, '2020-01-01', '2020-02-01'), 'anterior a hoy', 'inicio en el pasado');
    visible($c->solicitarAlquiler($cli, $inst, 'no-fecha', 'tampoco'), 'fechas de inicio y fin válidas', 'fechas inválidas');
    igual(1, (int) $c->valor('SELECT COUNT(*) FROM alquileres WHERE instrumento_id = ?', [$inst]), 'solo la solicitud válida debe existir');
});

caso('ALQ-06', ['RF-25'], 'Sin existencias en las fechas elegidas se informa «No hay disponibilidad para esas fechas» (HU-16)', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(1);
    [$cli1] = $c->nuevoCliente();
    [$cli2] = $c->nuevoCliente();
    $a = alquilerSolicitado($c, $cli1, $inst, diaFuturo(10), diaFuturo(20));
    visible($c->como('admin')->post('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $a], 'admin_alquileres.php'), 'Alquiler aprobado');
    $antes = (int) $c->valor('SELECT COUNT(*) FROM alquileres WHERE instrumento_id = ?', [$inst]);
    $r = $c->solicitarAlquiler($cli2, $inst, diaFuturo(15), diaFuturo(25));
    visible($r, 'No hay disponibilidad para esas fechas', 'fechas que se superponen');
    igual($antes, (int) $c->valor('SELECT COUNT(*) FROM alquileres WHERE instrumento_id = ?', [$inst]), 'no se debe registrar la solicitud');
    $r = $c->solicitarAlquiler($cli2, $inst, diaFuturo(21), diaFuturo(30));
    afirmar(str_contains($r->url, 'alquiler_detalle.php'), 'fechas posteriores sí deberían aceptarse: ' . $r->mensaje());
});

caso('ALQ-07', ['RF-26'], 'El administrador aprueba o rechaza con motivo; el cliente ve el rechazo con su motivo (HU-17)', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(3);
    [$cli] = $c->nuevoCliente();
    $a = alquilerSolicitado($c, $cli, $inst, diaFuturo(5), diaFuturo(9));
    $b = alquilerSolicitado($c, $cli, $inst, diaFuturo(5), diaFuturo(9));
    $adm = $c->como('admin');
    visible($adm->post('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $a], 'admin_alquileres.php'), 'Alquiler aprobado');
    igual('Aprobado', $c->valor('SELECT estado FROM alquileres WHERE id = ?', [$a]), 'estado tras aprobar');
    visible($adm->post('admin_alquileres.php', ['accion' => 'rechazar', 'id' => (string) $b, 'motivo' => ''], 'admin_alquileres.php'), 'motivo del rechazo', 'rechazar sin motivo');
    igual('Solicitado', $c->valor('SELECT estado FROM alquileres WHERE id = ?', [$b]), 'sin motivo no se rechaza');
    visible($adm->post('admin_alquileres.php', ['accion' => 'rechazar', 'id' => (string) $b, 'motivo' => 'Documentación incompleta'], 'admin_alquileres.php'), 'Alquiler rechazado');
    $d = $cli->get("alquiler_detalle.php?id=$b");
    visible($d, 'Rechazado', 'estado visible al cliente');
    visible($d, 'Documentación incompleta', 'motivo visible al cliente');
    visible($adm->post('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $b], 'admin_alquileres.php'), 'desde el estado Solicitado', 'aprobar uno ya rechazado');
});

caso('ALQ-08', ['RF-26', 'RF-07'], 'Un empleado no ve ni puede usar la opción de aprobar (HU-17)', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(1);
    [$cli] = $c->nuevoCliente();
    $id = alquilerSolicitado($c, $cli, $inst, diaFuturo(5), diaFuturo(9));
    $v = $c->como('ventas');
    estado($v->get('admin_alquileres.php'), 403, 'pantalla de aprobación');
    noVisible($v->get('gestion_alquileres.php'), 'Aprobar', 'la pantalla del empleado no ofrece aprobar');
    $r = $v->postCrudo('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $id, 'csrf' => $c->como('admin')->get('admin_alquileres.php')->csrf()]);
    afirmar(in_array($r->status, [400, 403], true), "un empleado no debería poder aprobar (HTTP {$r->status})");
    igual('Solicitado', $c->valor('SELECT estado FROM alquileres WHERE id = ?', [$id]), 'el alquiler sigue Solicitado');
});

caso('ALQ-09', ['RF-27'], 'Solo un alquiler Aprobado pasa a Entregado, con fecha (HU-18)', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(3);
    [$cli] = $c->nuevoCliente();
    $sol = alquilerSolicitado($c, $cli, $inst, diaFuturo(5), diaFuturo(9));
    $apr = alquilerSolicitado($c, $cli, $inst, diaFuturo(5), diaFuturo(9));
    $c->como('admin')->post('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $apr], 'admin_alquileres.php');
    $v = $c->como('ventas');
    visible($v->post('gestion_alquileres.php', ['accion' => 'entregar', 'id' => (string) $sol, 'observaciones' => ''], 'gestion_alquileres.php'), 'desde el estado Aprobado', 'entregar uno sin aprobar');
    visible($v->post('gestion_alquileres.php', ['accion' => 'entregar', 'id' => (string) $apr, 'observaciones' => 'Con estuche'], 'gestion_alquileres.php'), 'Entrega registrada');
    $f = $c->fila('SELECT estado, entregado_en, observaciones_entrega FROM alquileres WHERE id = ?', [$apr]);
    igual('Entregado', $f['estado'], 'estado tras entregar');
    afirmar($f['entregado_en'] !== null, 'debe guardarse la fecha de entrega');
    igual('Con estuche', $f['observaciones_entrega'], 'observaciones');
    visible($v->post('gestion_alquileres.php', ['accion' => 'entregar', 'id' => (string) $apr, 'observaciones' => ''], 'gestion_alquileres.php'), 'desde el estado Aprobado', 'entregar dos veces');
});

caso('ALQ-10', ['RF-28'], 'La devolución con condición Buena pasa a Devuelto y libera la existencia (HU-19)', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(1);
    [$cli1] = $c->nuevoCliente();
    [$cli2] = $c->nuevoCliente();
    $a = alquilerSolicitado($c, $cli1, $inst, diaFuturo(5), diaFuturo(15));
    $adm = $c->como('admin');
    $v = $c->como('ventas');
    $adm->post('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $a], 'admin_alquileres.php');
    visible($v->post('gestion_alquileres.php', ['accion' => 'devolver', 'id' => (string) $a, 'condicion' => 'Buena'], 'gestion_alquileres.php'), 'desde el estado Entregado', 'devolver sin haber entregado');
    $v->post('gestion_alquileres.php', ['accion' => 'entregar', 'id' => (string) $a, 'observaciones' => ''], 'gestion_alquileres.php');
    visible($c->solicitarAlquiler($cli2, $inst, diaFuturo(10), diaFuturo(12)), 'No hay disponibilidad', 'mientras está entregado no hay existencia');
    visible($v->post('gestion_alquileres.php', ['accion' => 'devolver', 'id' => (string) $a, 'condicion' => 'Inventada'], 'gestion_alquileres.php'), 'condición del instrumento', 'condición inválida');
    visible($v->post('gestion_alquileres.php', ['accion' => 'devolver', 'id' => (string) $a, 'condicion' => 'Buena'], 'gestion_alquileres.php'), 'Devolución registrada');
    $f = $c->fila('SELECT estado, devuelto_en, condicion_devolucion FROM alquileres WHERE id = ?', [$a]);
    igual('Devuelto', $f['estado'], 'estado tras devolver');
    igual('Buena', $f['condicion_devolucion'], 'condición guardada');
    afirmar($f['devuelto_en'] !== null, 'debe guardarse la fecha de devolución');
    $r = $c->solicitarAlquiler($cli2, $inst, diaFuturo(10), diaFuturo(12));
    afirmar(str_contains($r->url, 'alquiler_detalle.php'), 'tras la devolución la existencia debe estar disponible: ' . $r->mensaje());
});

caso('ALQ-11', ['RF-29'], 'Un alquiler entregado con fecha de fin pasada aparece marcado como vencido', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(1);
    [$cli] = $c->nuevoCliente();
    $id = alquilerSolicitado($c, $cli, $inst, diaFuturo(5), diaFuturo(9));
    $c->como('admin')->post('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $id], 'admin_alquileres.php');
    $c->como('ventas')->post('gestion_alquileres.php', ['accion' => 'entregar', 'id' => (string) $id, 'observaciones' => ''], 'gestion_alquileres.php');
    noVisible($c->como('ventas')->get('gestion_alquileres.php'), 'VENCIDO', 'aún no vence');
    $c->bd()->prepare('UPDATE alquileres SET fecha_inicio = ?, fecha_fin = ? WHERE id = ?')->execute([diaFuturo(-10), diaFuturo(-1), $id]);
    visible($c->como('ventas')->get('gestion_alquileres.php'), 'VENCIDO', 'pantalla del empleado');
    visible($c->como('admin')->get('admin_alquileres.php'), 'VENCIDO', 'pantalla del administrador');
    visible($cli->get("alquiler_detalle.php?id=$id"), 'vencido', 'el cliente también lo ve');
});

caso('ALQ-12', ['RF-30'], 'El costo estimado es la tarifa por el número de periodos solicitados (redondeado hacia arriba)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $casos = [
        ['Semana', '8000', 10, 16000.0],   // 10 días = 2 semanas
        ['Mes', '30000', 40, 60000.0],     // 40 días = 2 meses
        ['Dia', '1500', 5, 7500.0],        // 5 días
        ['Semana', '8000', 7, 8000.0],     // exactamente 1 semana
    ];
    foreach ($casos as [$periodo, $tarifa, $dias, $esperado]) {
        [$inst] = $c->nuevoInstrumento(2, $tarifa, $periodo);
        $id = alquilerSolicitado($c, $cli, $inst, diaFuturo(3), diaFuturo(3 + $dias));
        igual($esperado, (float) $c->valor('SELECT costo_estimado FROM alquileres WHERE id = ?', [$id]), "costo de $dias días con tarifa $tarifa por $periodo");
    }
    visible($cli->get('alquiler_detalle.php?id=' . $c->ultimoAlquiler()), '₡8.000,00', 'el costo se muestra en colones');
});

caso('ALQ-13', ['RNF-17', 'RF-26'], 'Dos aprobaciones simultáneas de la última unidad no dejan existencias negativas', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(1);
    [$cli1] = $c->nuevoCliente();
    [$cli2] = $c->nuevoCliente();
    $a = alquilerSolicitado($c, $cli1, $inst, diaFuturo(10), diaFuturo(20));
    $b = alquilerSolicitado($c, $cli2, $inst, diaFuturo(12), diaFuturo(22));
    $adminId = (int) $c->valor("SELECT id FROM usuarios WHERE correo = 'admin@prueba.local'");
    $res = $c->concurrente('aprobar', [[$a, $adminId], [$b, $adminId], [$a, $adminId], [$b, $adminId]]);
    $ok = count(array_filter($res, fn($x) => $x['ok']));
    igual(1, $ok, 'aprobaciones exitosas entre 4 intentos simultáneos');
    $aprobados = (int) $c->valor("SELECT COUNT(*) FROM alquileres WHERE instrumento_id = ? AND estado = 'Aprobado'", [$inst]);
    igual(1, $aprobados, 'alquileres aprobados con una sola existencia');
});

caso('ALQ-14', ['RF-07', 'RF-24'], 'Un cliente no puede ver el alquiler de otro', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(1);
    [$dueno] = $c->nuevoCliente();
    [$intruso] = $c->nuevoCliente();
    $id = alquilerSolicitado($c, $dueno, $inst, diaFuturo(5), diaFuturo(9));
    estado($intruso->get("alquiler_detalle.php?id=$id"), 404, 'ver alquiler ajeno');
});

caso('ALQ-15', ['RF-38', 'RF-26'], 'Cada cambio de estado del alquiler queda en el historial con el usuario que lo hizo', function (Contexto $c) {
    [$inst] = $c->nuevoInstrumento(1);
    [$cli] = $c->nuevoCliente('Cliente Alquiler');
    $id = alquilerSolicitado($c, $cli, $inst, diaFuturo(5), diaFuturo(9));
    $c->como('admin')->post('admin_alquileres.php', ['accion' => 'aprobar', 'id' => (string) $id], 'admin_alquileres.php');
    $c->como('ventas')->post('gestion_alquileres.php', ['accion' => 'entregar', 'id' => (string) $id, 'observaciones' => ''], 'gestion_alquileres.php');
    $c->como('ventas')->post('gestion_alquileres.php', ['accion' => 'devolver', 'id' => (string) $id, 'condicion' => 'Buena'], 'gestion_alquileres.php');
    $t = $cli->get("alquiler_detalle.php?id=$id")->texto();
    foreach (['Solicitado (Cliente Alquiler)', 'Solicitado → Aprobado (Admin Prueba)', 'Aprobado → Entregado (Empleado Ventas)', 'Entregado → Devuelto (Empleado Ventas)'] as $linea) {
        afirmar(str_contains($t, $linea), "falta en el historial: «{$linea}»");
    }
});
