<?php
// Casos: cotizaciones de punta a punta (RF-09 a RF-17, RF-13).

/** Filas de la bandeja: [numero, cliente, tipo, estado, responsable]. */
function filasBandeja(Respuesta $r): array
{
    preg_match_all('#<tr>\s*<td>(COT-[^<]+)</td>\s*<td>([^<]*)</td>\s*<td>([^<]*)</td>\s*<td>([^<]*)</td>\s*<td>([^<]*)</td>#', $r->cuerpo, $m, PREG_SET_ORDER);
    return array_map(fn($f) => [
        'numero' => $f[1], 'cliente' => html_entity_decode($f[2]), 'tipo' => html_entity_decode($f[3]),
        'estado' => html_entity_decode($f[4]), 'responsable' => html_entity_decode($f[5]),
    ], $m);
}

function numeroCotizacion(Contexto $c, int $id): string
{
    return (string) $c->valor('SELECT numero_seguimiento FROM cotizaciones WHERE id = ?', [$id]);
}

caso('COT-01', ['RF-09'], 'Solicitar una cotización de Uniformes entrega número de seguimiento y estado Pendiente (HU-06)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $r = $cli->post('cotizacion_nueva.php', [
        'tipo' => 'Uniformes', 'descripcion' => 'Banda de 20 integrantes',
        'item_descripcion' => ['Chaqueta azul'], 'item_cantidad' => ['20'], 'item_marca' => [''], 'item_caracteristicas' => ['Talla M y L'],
    ]);
    estado($r, 200, 'página tras enviar');
    afirmar(preg_match('/COT-\d{4}-\d{5}/', $r->texto(), $m) === 1, 'no se muestra un número de seguimiento COT-AAAA-NNNNN');
    visible($r, 'Pendiente', 'estado visible en Mis solicitudes');
    $f = $c->fila('SELECT estado, tipo FROM cotizaciones WHERE numero_seguimiento = ?', [$m[0]]);
    igual('Pendiente', $f['estado'] ?? null, 'estado guardado');
    igual('Uniformes', $f['tipo'] ?? null, 'tipo guardado');
});

caso('COT-02', ['RF-09'], 'Se aceptan los seis tipos de cotización y se rechaza uno inventado', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    foreach (['Instrumentos', 'Accesorios', 'Uniformes', 'Banners', 'Diseño de shows', 'Asesoría'] as $tipo) {
        $r = $cli->postSinSeguir('cotizacion_nueva.php', ['tipo' => $tipo, 'item_descripcion' => ['x'], 'item_cantidad' => ['1']]);
        estado($r, 302, "tipo $tipo");
    }
    $antes = (int) $c->valor('SELECT COUNT(*) FROM cotizaciones');
    $r = $cli->post('cotizacion_nueva.php', ['tipo' => 'Hackeo', 'item_descripcion' => ['x'], 'item_cantidad' => ['1']]);
    visible($r, 'tipo de cotización válido', 'tipo inválido');
    igual($antes, (int) $c->valor('SELECT COUNT(*) FROM cotizaciones'), 'no debe crearse la cotización');
});

caso('COT-03', ['RF-10'], 'Dos ítems con cantidades válidas se guardan completos (HU-07)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $r = $cli->postSinSeguir('cotizacion_nueva.php', [
        'tipo' => 'Instrumentos', 'descripcion' => '',
        'item_descripcion' => ['Trompeta', 'Flauta'], 'item_cantidad' => ['3', '5'],
        'item_marca' => ['Yamaha', ''], 'item_caracteristicas' => ['Con estuche', 'Para iniciación'],
    ]);
    estado($r, 302);
    $id = (int) $c->valor('SELECT MAX(id) FROM cotizaciones');
    $items = $c->filas('SELECT descripcion, cantidad, marca_preferida, caracteristicas FROM cotizacion_items WHERE cotizacion_id = ? ORDER BY id', [$id]);
    igual(2, count($items), 'ítems guardados');
    igual('Trompeta', $items[0]['descripcion'], 'ítem 1');
    igual(3, (int) $items[0]['cantidad'], 'cantidad ítem 1');
    igual('Yamaha', $items[0]['marca_preferida'], 'marca ítem 1');
    igual(5, (int) $items[1]['cantidad'], 'cantidad ítem 2');
});

caso('COT-04', ['RF-10', 'RNF-09'], 'Un ítem con cantidad 0 muestra «La cantidad debe ser mayor que cero» y no se guarda (HU-07)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $antes = (int) $c->valor('SELECT COUNT(*) FROM cotizaciones');
    $r = $cli->post('cotizacion_nueva.php', ['tipo' => 'Banners', 'item_descripcion' => ['Banner'], 'item_cantidad' => ['0']]);
    visible($r, 'La cantidad debe ser mayor que cero', 'cantidad 0');
    $r = $cli->post('cotizacion_nueva.php', ['tipo' => 'Banners', 'item_descripcion' => ['Banner'], 'item_cantidad' => ['-4']]);
    visible($r, 'La cantidad debe ser mayor que cero', 'cantidad negativa');
    $r = $cli->post('cotizacion_nueva.php', ['tipo' => 'Banners', 'item_descripcion' => ['Banner'], 'item_cantidad' => ['2.5']]);
    visible($r, 'La cantidad debe ser mayor que cero', 'cantidad decimal');
    $r = $cli->post('cotizacion_nueva.php', ['tipo' => 'Banners', 'item_descripcion' => [''], 'item_cantidad' => ['']]);
    visible($r, 'al menos un ítem', 'sin ítems');
    igual($antes, (int) $c->valor('SELECT COUNT(*) FROM cotizaciones'), 'no debe guardarse ninguna cotización');
});

caso('COT-05', ['RF-12'], 'Filtrar la bandeja por Pendiente muestra solo las pendientes, ordenadas por fecha (HU-08)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $a = $c->nuevaCotizacion($cli, 'Banners');
    $b = $c->nuevaCotizacion($cli, 'Banners');
    $enProceso = $c->nuevaCotizacion($cli, 'Banners');
    $v = $c->como('ventas');
    $v->post('gestionar_cotizacion.php', ['accion' => 'tomar', 'id' => (string) $enProceso], "gestionar_cotizacion.php?id=$enProceso");
    $filas = filasBandeja($v->get('bandeja_cotizaciones.php?estado=Pendiente'));
    afirmar(count($filas) >= 2, 'la bandeja debería mostrar las pendientes');
    foreach ($filas as $f) {
        igual('Pendiente', $f['estado'], 'estado de ' . $f['numero']);
    }
    $numeros = array_column($filas, 'numero');
    afirmar(in_array(numeroCotizacion($c, $a), $numeros, true) && in_array(numeroCotizacion($c, $b), $numeros, true), 'faltan las cotizaciones pendientes creadas');
    afirmar(!in_array(numeroCotizacion($c, $enProceso), $numeros, true), 'la cotización En proceso no debe aparecer');
    $ordenados = $numeros;
    rsort($ordenados);
    igual($ordenados, $numeros, 'orden por fecha (más reciente primero)');
});

caso('COT-06', ['RF-12'], 'La bandeja filtra también por tipo y por rango de fechas', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $banner = $c->nuevaCotizacion($cli, 'Banners');
    $c->nuevaCotizacion($cli, 'Accesorios');
    $v = $c->como('ventas');
    $filas = filasBandeja($v->get('bandeja_cotizaciones.php?tipo=Banners'));
    afirmar(count($filas) >= 1, 'debería haber banners');
    foreach ($filas as $f) {
        igual('Banners', $f['tipo'], 'tipo de ' . $f['numero']);
    }
    $hoy = date('Y-m-d');
    $enRango = array_column(filasBandeja($v->get("bandeja_cotizaciones.php?desde=$hoy&hasta=$hoy")), 'numero');
    afirmar(in_array(numeroCotizacion($c, $banner), $enRango, true), 'la cotización de hoy debe estar en el rango de hoy');
    $manana = date('Y-m-d', strtotime('+1 day'));
    igual([], filasBandeja($v->get("bandeja_cotizaciones.php?desde=$manana")), 'ninguna cotización desde mañana');
    $ayer = date('Y-m-d', strtotime('-1 day'));
    igual([], filasBandeja($v->get("bandeja_cotizaciones.php?hasta=$ayer")), 'ninguna cotización hasta ayer');
});

caso('COT-07', ['RF-14'], 'Atender → En proceso; responder con monto y vigencia → Enviada y el cliente la ve (HU-09)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = $c->nuevaCotizacion($cli);
    $v = $c->como('ventas');
    visible($v->post('gestionar_cotizacion.php', ['accion' => 'tomar', 'id' => (string) $id], "gestionar_cotizacion.php?id=$id"), 'Cotización asignada a ti');
    igual('En proceso', $c->cotizacion($id)['estado'], 'estado tras atender');
    $vigencia = date('Y-m-d', strtotime('+15 days'));
    $r = $v->post('gestionar_cotizacion.php', ['accion' => 'responder', 'id' => (string) $id, 'monto' => '', 'detalle' => 'x', 'vigencia' => $vigencia], "gestionar_cotizacion.php?id=$id");
    visible($r, 'monto válido', 'monto vacío');
    igual('En proceso', $c->cotizacion($id)['estado'], 'no se envía con monto vacío');
    $r = $v->post('gestionar_cotizacion.php', ['accion' => 'responder', 'id' => (string) $id, 'monto' => '450000', 'detalle' => 'Incluye bordado', 'vigencia' => $vigencia], "gestionar_cotizacion.php?id=$id");
    visible($r, 'Respuesta enviada');
    $cot = $c->cotizacion($id);
    igual('Enviada', $cot['estado'], 'estado tras enviar');
    $detalle = $cli->get("cotizacion_detalle.php?id=$id");
    visible($detalle, '450.000', 'el cliente ve el monto');
    visible($detalle, 'Incluye bordado', 'el cliente ve el detalle');
    visible($detalle, 'Aceptar cotización', 'el cliente puede aceptar');
});

caso('COT-08', ['RF-14', 'RNF-09'], 'La respuesta rechaza monto inválido, detalle vacío y vigencia pasada', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = $c->nuevaCotizacion($cli);
    $v = $c->como('ventas');
    $v->post('gestionar_cotizacion.php', ['accion' => 'tomar', 'id' => (string) $id], "gestionar_cotizacion.php?id=$id");
    $futuro = date('Y-m-d', strtotime('+5 days'));
    $ruta = "gestionar_cotizacion.php?id=$id";
    $base = ['accion' => 'responder', 'id' => (string) $id, 'monto' => '1000', 'detalle' => 'ok', 'vigencia' => $futuro];
    visible($v->post('gestionar_cotizacion.php', array_merge($base, ['monto' => '-5']), $ruta), 'monto válido', 'monto negativo');
    visible($v->post('gestionar_cotizacion.php', array_merge($base, ['monto' => 'abc']), $ruta), 'monto válido', 'monto no numérico');
    visible($v->post('gestionar_cotizacion.php', array_merge($base, ['detalle' => '  ']), $ruta), 'detalle de la respuesta es obligatorio', 'detalle vacío');
    visible($v->post('gestionar_cotizacion.php', array_merge($base, ['vigencia' => date('Y-m-d', strtotime('-1 day'))]), $ruta), 'vigencia debe ser una fecha de hoy en adelante', 'vigencia pasada');
    igual('En proceso', $c->cotizacion($id)['estado'], 'ninguna respuesta inválida debe enviarse');
});

caso('COT-09', ['RF-13'], 'Asignar y reasignar cotizaciones a empleados de Ventas; solo el asignado puede tomarla', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    [$otro, , $idOtro] = $c->nuevoEmpleado('Ventas/Atención', 'Ventas Alterno');
    $idVentas = (int) $c->valor("SELECT id FROM usuarios WHERE correo = 'ventas@prueba.local'");
    $idProd = (int) $c->valor("SELECT id FROM usuarios WHERE correo = 'produccion@prueba.local'");
    $id = $c->nuevaCotizacion($cli);
    $ruta = "gestionar_cotizacion.php?id=$id";
    $adm = $c->como('admin');
    $v = $c->como('ventas');

    visible($adm->post('gestionar_cotizacion.php', ['accion' => 'asignar', 'id' => (string) $id, 'empleado' => (string) $idProd], $ruta), 'empleado de Ventas/Atención activo', 'asignar a Producción');
    visible($adm->post('gestionar_cotizacion.php', ['accion' => 'asignar', 'id' => (string) $id, 'empleado' => '1'], $ruta), 'empleado de Ventas/Atención activo', 'asignar a un administrador');
    visible($adm->post('gestionar_cotizacion.php', ['accion' => 'asignar', 'id' => (string) $id, 'empleado' => (string) $idVentas], $ruta), 'Responsable asignado');
    $fila = array_values(array_filter(filasBandeja($v->get('bandeja_cotizaciones.php')), fn($f) => $f['numero'] === numeroCotizacion($c, $id)));
    igual('Empleado Ventas', $fila[0]['responsable'] ?? null, 'responsable mostrado en la bandeja');
    visible($otro->post('gestionar_cotizacion.php', ['accion' => 'tomar', 'id' => (string) $id], $ruta), 'asignada a otra persona', 'otro empleado intenta tomarla');
    igual('Pendiente', $c->cotizacion($id)['estado'], 'sigue pendiente');
    visible($v->post('gestionar_cotizacion.php', ['accion' => 'tomar', 'id' => (string) $id], $ruta), 'Cotización asignada a ti', 'el asignado la toma');
    visible($adm->post('gestionar_cotizacion.php', ['accion' => 'asignar', 'id' => (string) $id, 'empleado' => (string) $idOtro], $ruta), 'Responsable asignado', 'reasignar En proceso');
    $r = $v->post('gestionar_cotizacion.php', ['accion' => 'responder', 'id' => (string) $id, 'monto' => '1000', 'detalle' => 'x', 'vigencia' => date('Y-m-d', strtotime('+3 days'))], $ruta);
    visible($r, 'Solo puedes responder cotizaciones que tienes en proceso', 'el responsable anterior ya no responde');
    visible($otro->post('gestionar_cotizacion.php', ['accion' => 'responder', 'id' => (string) $id, 'monto' => '1000', 'detalle' => 'Listo', 'vigencia' => date('Y-m-d', strtotime('+3 days'))], $ruta), 'Respuesta enviada', 'el nuevo responsable responde');
    visible($adm->post('gestionar_cotizacion.php', ['accion' => 'asignar', 'id' => (string) $id, 'empleado' => (string) $idVentas], 'perfil.php'), 'pendientes o en proceso', 'asignar una Enviada');
});

caso('COT-10', ['RF-15'], 'El cliente acepta o rechaza una cotización vigente y no puede responder dos veces (HU-10)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $a = $c->cotizacionEnviada($cli);
    $b = $c->cotizacionEnviada($cli);
    visible($cli->post('cotizacion_detalle.php', ['id' => (string) $a, 'accion' => 'aceptar'], "cotizacion_detalle.php?id=$a"), 'Cotización aceptada');
    igual('Aceptada', $c->cotizacion($a)['estado'], 'estado final tras aceptar');
    visible($cli->post('cotizacion_detalle.php', ['id' => (string) $b, 'accion' => 'rechazar'], "cotizacion_detalle.php?id=$b"), 'Cotización rechazada');
    igual('Rechazada', $c->cotizacion($b)['estado'], 'estado final tras rechazar');
    $r = $cli->post('cotizacion_detalle.php', ['id' => (string) $a, 'accion' => 'rechazar'], 'cotizacion_nueva.php');
    visible($r, 'no está disponible para responder', 'responder una cotización ya cerrada');
    igual('Aceptada', $c->cotizacion($a)['estado'], 'el estado final no cambia');
});

caso('COT-11', ['RF-15'], 'Una cotización vencida no se puede aceptar: no hay botón y el envío manual se rechaza (HU-10)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = $c->cotizacionEnviada($cli, 'Uniformes', 5);
    $c->bd()->prepare('UPDATE cotizaciones SET vigente_hasta = ? WHERE id = ?')->execute([date('Y-m-d', strtotime('-1 day')), $id]);
    $d = $cli->get("cotizacion_detalle.php?id=$id");
    noVisible($d, 'Aceptar cotización', 'el botón Aceptar no debe estar disponible');
    visible($d, 'venció', 'aviso de vencimiento');
    $r = $cli->post('cotizacion_detalle.php', ['id' => (string) $id, 'accion' => 'aceptar'], 'cotizacion_nueva.php');
    visible($r, 'vencida y ya no se puede aceptar', 'aceptar a mano una cotización vencida');
    igual('Vencida', $c->cotizacion($id)['estado'], 'estado Vencida');
    igual(0, (int) $c->valor('SELECT COUNT(*) FROM pedidos_uniforme WHERE cotizacion_id = ?', [$id]), 'no debe crearse pedido de uniformes');
});

caso('COT-12', ['RF-16'], 'El historial del cliente lista sus cotizaciones de la más reciente a la más antigua', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $ids = [];
    foreach (['Banners', 'Accesorios', 'Instrumentos'] as $tipo) {
        $ids[] = $c->nuevaCotizacion($cli, $tipo);
        sleep(1); // marcas de tiempo distintas
    }
    $panel = $cli->get('panel_cliente.php')->cuerpo;
    preg_match_all('/COT-\d{4}-\d{5}/', $panel, $m);
    $esperado = array_reverse(array_map(fn($i) => numeroCotizacion($c, $i), $ids));
    igual($esperado, array_values(array_unique($m[0])), 'orden del historial');
});

caso('COT-13', ['RF-17'], 'Al aceptar una cotización de Uniformes se crea un pedido Solicitado que Producción ve (HU-11)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = $c->cotizacionEnviada($cli, 'Uniformes', 12);
    $c->como('produccion'); // sesión de Producción
    igual(0, (int) $c->valor('SELECT COUNT(*) FROM pedidos_uniforme WHERE cotizacion_id = ?', [$id]), 'sin pedido antes de aceptar');
    visible($cli->post('cotizacion_detalle.php', ['id' => (string) $id, 'accion' => 'aceptar'], "cotizacion_detalle.php?id=$id"), 'Cotización aceptada');
    $p = $c->fila('SELECT id, estado, cantidad_total FROM pedidos_uniforme WHERE cotizacion_id = ?', [$id]);
    igual('Solicitado', $p['estado'] ?? null, 'estado del pedido');
    igual(12, (int) ($p['cantidad_total'] ?? 0), 'cantidad total del pedido');
    $lista = $c->como('produccion')->get('gestion_uniformes.php');
    visible($lista, 'Pedido #' . $p['id'], 'Producción ve el pedido');
    visible($lista, numeroCotizacion($c, $id), 'el pedido indica su cotización');
});

caso('COT-14', ['RF-17'], 'Aceptar una cotización de otro tipo, o rechazar una de Uniformes, no crea pedido', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $banner = $c->cotizacionEnviada($cli, 'Banners');
    $uniforme = $c->cotizacionEnviada($cli, 'Uniformes');
    $cli->post('cotizacion_detalle.php', ['id' => (string) $banner, 'accion' => 'aceptar'], "cotizacion_detalle.php?id=$banner");
    $cli->post('cotizacion_detalle.php', ['id' => (string) $uniforme, 'accion' => 'rechazar'], "cotizacion_detalle.php?id=$uniforme");
    igual(0, (int) $c->valor('SELECT COUNT(*) FROM pedidos_uniforme WHERE cotizacion_id IN (?, ?)', [$banner, $uniforme]), 'pedidos creados');
});

caso('COT-15', ['RF-07', 'RF-15'], 'Un cliente no puede ver ni responder las cotizaciones de otro', function (Contexto $c) {
    [$dueno] = $c->nuevoCliente();
    [$intruso] = $c->nuevoCliente();
    $id = $c->cotizacionEnviada($dueno);
    estado($intruso->get("cotizacion_detalle.php?id=$id"), 404, 'ver la cotización ajena');
    estado($intruso->post('cotizacion_detalle.php', ['id' => (string) $id, 'accion' => 'aceptar'], 'cotizacion_nueva.php'), 404, 'aceptar la cotización ajena');
    igual('Enviada', $c->cotizacion($id)['estado'], 'la cotización ajena no debe cambiar');
});

caso('COT-16', ['RF-38', 'RF-14'], 'El detalle muestra cada cambio de estado con fecha, hora y nombre de quien lo hizo (HU-26)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente('Cliente Historial');
    $id = $c->cotizacionEnviada($cli);
    $cli->post('cotizacion_detalle.php', ['id' => (string) $id, 'accion' => 'aceptar'], "cotizacion_detalle.php?id=$id");
    foreach ([$cli->get("cotizacion_detalle.php?id=$id"), $c->como('ventas')->get("gestionar_cotizacion.php?id=$id")] as $pagina) {
        $t = $pagina->texto();
        afirmar(preg_match('/\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}[^\n]*?Pendiente → En proceso \(Empleado Ventas\)/u', $t) === 1, 'falta «Pendiente → En proceso (Empleado Ventas)» con fecha dd/mm/aaaa y hora. Historial: ' . mb_substr($t, -260));
        afirmar(str_contains($t, 'En proceso → Enviada (Empleado Ventas)'), 'falta el cambio a Enviada');
        afirmar(str_contains($t, 'Enviada → Aceptada (Cliente Historial)'), 'falta el cambio a Aceptada con el nombre del cliente');
    }
    $filas = (int) $c->valor("SELECT COUNT(*) FROM historial_estados WHERE tipo_solicitud = 'Cotización' AND solicitud_id = ?", [$id]);
    igual(4, $filas, 'registros en historial_estados (Pendiente, En proceso, Enviada, Aceptada)');
});

caso('COT-17', ['RF-11'], 'Adjuntar una imagen o PDF de referencia de hasta 5 MB', function (Contexto $c) {
    omitir('No implementado (requerimiento opcional): la tabla tiene la columna archivo_referencia pero no hay carga de archivos.');
});
