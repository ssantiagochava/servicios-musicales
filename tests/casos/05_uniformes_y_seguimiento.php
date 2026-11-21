<?php
// Casos: pedidos de uniformes (RF-17 a RF-20), seguimiento del cliente y panel del administrador (RF-37, RF-38, RF-40).

/** Lleva una cotización de uniformes hasta aceptada y devuelve el id del pedido creado. */
function pedidoDeUniformes(Contexto $c, Navegador $cli, int $cantidad = 20): int
{
    $cot = $c->cotizacionEnviada($cli, 'Uniformes', $cantidad);
    $cli->post('cotizacion_detalle.php', ['id' => (string) $cot, 'accion' => 'aceptar'], "cotizacion_detalle.php?id=$cot");
    $id = (int) $c->valor('SELECT id FROM pedidos_uniforme WHERE cotizacion_id = ?', [$cot]);
    afirmar($id > 0, 'no se creó el pedido de uniformes');
    return $id;
}

function avanzarUniforme(Navegador $p, int $id, string $desde): Respuesta
{
    return $p->post('gestion_uniformes.php', ['accion' => 'avanzar', 'id' => (string) $id, 'desde' => $desde], 'gestion_uniformes.php');
}

function estadoUniforme(Contexto $c, int $id): string
{
    return (string) $c->valor('SELECT estado FROM pedidos_uniforme WHERE id = ?', [$id]);
}

caso('UNI-01', ['RF-19'], 'El pedido avanza Solicitado → En confección → Terminado → Entregado y el cliente ve cada estado (HU-12)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = pedidoDeUniformes($c, $cli);
    $p = $c->como('produccion');
    foreach ([['Solicitado', 'En confección'], ['En confección', 'Terminado'], ['Terminado', 'Entregado']] as [$desde, $hacia]) {
        igual($desde, estadoUniforme($c, $id), 'estado antes de avanzar');
        visible(avanzarUniforme($p, $id, $desde), "Pedido actualizado: $hacia", "pasar a $hacia");
        igual($hacia, estadoUniforme($c, $id), "estado guardado tras pasar a $hacia");
        visible($cli->get("uniforme_detalle.php?id=$id"), $hacia, "el cliente ve $hacia");
    }
});

caso('UNI-02', ['RF-19'], 'El sistema no permite saltar estados ni avanzar un pedido ya entregado (HU-12)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = pedidoDeUniformes($c, $cli);
    $p = $c->como('produccion');
    visible(avanzarUniforme($p, $id, 'Terminado'), 'ya está en Solicitado', 'intentar saltar de Solicitado usando un estado de origen falso');
    igual('Solicitado', estadoUniforme($c, $id), 'no debe cambiar');
    avanzarUniforme($p, $id, 'Solicitado');
    visible(avanzarUniforme($p, $id, 'Solicitado'), 'ya está en En confección', 'doble clic sobre el mismo estado');
    igual('En confección', estadoUniforme($c, $id), 'el doble clic no debe saltar un estado');
    avanzarUniforme($p, $id, 'En confección');
    avanzarUniforme($p, $id, 'Terminado');
    visible(avanzarUniforme($p, $id, 'Entregado'), 'ya fue entregado', 'avanzar un pedido entregado');
    igual(3, (int) $c->valor("SELECT COUNT(*) FROM historial_estados WHERE tipo_solicitud = 'Uniforme' AND solicitud_id = ? AND estado_anterior IS NOT NULL", [$id]), 'transiciones registradas');
});

caso('UNI-03', ['RF-18'], 'Las tallas deben sumar la cantidad total del pedido, sin repetir ni valores inválidos', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = pedidoDeUniformes($c, $cli, 20);
    $enviar = fn(array $tallas, array $cants) => $cli->post('uniforme_detalle.php', ['id' => (string) $id, 'talla' => $tallas, 'cantidad' => $cants], "uniforme_detalle.php?id=$id");
    visible($enviar(['M', 'L'], ['1', '1']), 'suma de las tallas (2) debe coincidir', 'suma menor');
    visible($enviar(['M', 'L'], ['15', '15']), 'suma de las tallas (30) debe coincidir', 'suma mayor');
    visible($enviar(['M', 'm'], ['10', '10']), 'repetida', 'talla repetida');
    visible($enviar(['M'], ['-3']), 'cantidad mayor que cero', 'cantidad negativa');
    visible($enviar([''], ['']), 'al menos una talla', 'sin tallas');
    igual(0, (int) $c->valor('SELECT COUNT(*) FROM uniforme_tallas WHERE pedido_id = ?', [$id]), 'nada debe guardarse con datos inválidos');
    visible($enviar(['M', 'l'], ['12', '8']), 'Tallas guardadas');
    $t = $c->filas('SELECT talla, cantidad FROM uniforme_tallas WHERE pedido_id = ? ORDER BY talla', [$id]);
    igual([['talla' => 'L', 'cantidad' => 8], ['talla' => 'M', 'cantidad' => 12]], array_map(fn($f) => ['talla' => $f['talla'], 'cantidad' => (int) $f['cantidad']], $t), 'tallas guardadas (en mayúscula)');
    igual(20, (int) $c->valor('SELECT SUM(cantidad) FROM uniforme_tallas WHERE pedido_id = ?', [$id]), 'la suma coincide con el total');
});

caso('UNI-04', ['RF-18'], 'El cliente edita tallas solo mientras está Solicitado; Producción hasta que se termina', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = pedidoDeUniformes($c, $cli, 10);
    $p = $c->como('produccion');
    $porCliente = fn() => $cli->post('uniforme_detalle.php', ['id' => (string) $id, 'talla' => ['S'], 'cantidad' => ['10']], 'cotizacion_nueva.php');
    $porProduccion = fn() => $p->post('gestion_uniformes.php', ['accion' => 'tallas', 'id' => (string) $id, 'talla' => ['XL'], 'cantidad' => ['10']], 'gestion_uniformes.php');
    visible($porCliente(), 'Tallas guardadas', 'cliente con pedido Solicitado');
    avanzarUniforme($p, $id, 'Solicitado');
    visible($porCliente(), 'ya no se pueden modificar', 'cliente con pedido En confección');
    visible($porProduccion(), 'Tallas guardadas', 'Producción con pedido En confección');
    avanzarUniforme($p, $id, 'En confección');
    visible($porProduccion(), 'ya no se pueden modificar', 'Producción con pedido Terminado');
    igual('XL', $c->valor('SELECT talla FROM uniforme_tallas WHERE pedido_id = ?', [$id]), 'las tallas quedaron como las dejó Producción');
});

caso('UNI-05', ['RF-20'], 'La fecha estimada de entrega la fija Producción y la ve el cliente en su pedido', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $id = pedidoDeUniformes($c, $cli);
    $p = $c->como('produccion');
    visible($cli->get("uniforme_detalle.php?id=$id"), 'Aún sin definir', 'antes de fijarla');
    visible($p->post('gestion_uniformes.php', ['accion' => 'fecha', 'id' => (string) $id, 'fecha' => '2020-01-01'], 'gestion_uniformes.php'), 'anterior a hoy', 'fecha pasada');
    visible($p->post('gestion_uniformes.php', ['accion' => 'fecha', 'id' => (string) $id, 'fecha' => 'mañana'], 'gestion_uniformes.php'), 'fecha válida', 'fecha inválida');
    $f = date('Y-m-d', strtotime('+14 days'));
    visible($p->post('gestion_uniformes.php', ['accion' => 'fecha', 'id' => (string) $id, 'fecha' => $f], 'gestion_uniformes.php'), 'Fecha estimada de entrega guardada');
    igual($f, $c->valor('SELECT fecha_estimada_entrega FROM pedidos_uniforme WHERE id = ?', [$id]), 'fecha guardada');
    visible($cli->get("uniforme_detalle.php?id=$id"), date('d/m/Y', strtotime($f)), 'el cliente ve la fecha en formato dd/mm/aaaa');
    foreach (['Solicitado', 'En confección', 'Terminado'] as $desde) {
        avanzarUniforme($p, $id, $desde);
    }
    visible($p->post('gestion_uniformes.php', ['accion' => 'fecha', 'id' => (string) $id, 'fecha' => date('Y-m-d', strtotime('+30 days'))], 'gestion_uniformes.php'), 'No se pudo guardar', 'fecha en pedido entregado');
});

caso('UNI-06', ['RF-07', 'RF-19'], 'Ventas y clientes no gestionan uniformes; un cliente no ve el pedido de otro', function (Contexto $c) {
    [$dueno] = $c->nuevoCliente();
    [$intruso] = $c->nuevoCliente();
    $id = pedidoDeUniformes($c, $dueno);
    estado($c->como('ventas')->get('gestion_uniformes.php'), 403, 'Ventas');
    estado($dueno->get('gestion_uniformes.php'), 403, 'cliente');
    estado($intruso->get("uniforme_detalle.php?id=$id"), 404, 'pedido ajeno');
    $r = $c->como('ventas')->postCrudo('gestion_uniformes.php', ['accion' => 'avanzar', 'id' => (string) $id, 'desde' => 'Solicitado', 'csrf' => $c->como('produccion')->get('gestion_uniformes.php')->csrf()]);
    estado($r, 403, 'Ventas intenta avanzar el pedido');
    igual('Solicitado', estadoUniforme($c, $id), 'el pedido no debe cambiar');
});

caso('UNI-07', ['RF-38', 'RF-19'], 'Cada cambio del pedido de uniformes queda en el historial con el usuario que lo hizo', function (Contexto $c) {
    [$cli] = $c->nuevoCliente('Cliente Uniforme');
    $id = pedidoDeUniformes($c, $cli);
    $p = $c->como('produccion');
    avanzarUniforme($p, $id, 'Solicitado');
    $t = $cli->get("uniforme_detalle.php?id=$id")->texto();
    foreach (['Solicitado (Cliente Uniforme)', 'Solicitado → En confección (Empleado Producción)'] as $linea) {
        afirmar(str_contains($t, $linea), "falta en el historial: «{$linea}»");
    }
});

caso('SEG-01', ['RF-37'], 'El panel del cliente muestra cotización, alquiler, asesoría y uniformes con tipo, fecha y estado (HU-25)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $cot = $c->nuevaCotizacion($cli, 'Banners');
    [$inst, $nombreInst] = $c->nuevoInstrumento(1);
    $c->solicitarAlquiler($cli, $inst, date('Y-m-d', strtotime('+5 days')), date('Y-m-d', strtotime('+9 days')));
    $h = $c->nuevoHorario('Virtual');
    $cli->post('asesoria_nueva.php', ['tipo' => 'Otro', 'horario' => (string) $h], 'asesoria_nueva.php');
    pedidoDeUniformes($c, $cli, 4);
    $r = $cli->get('panel_cliente.php');
    preg_match_all('#<tr>\s*<td>(Cotización|Alquiler|Asesoría|Uniformes)</td>\s*<td>(.*?)</td>\s*<td>([^<]*)</td>\s*<td>([^<]*)</td>#s', $r->cuerpo, $m, PREG_SET_ORDER);
    $tipos = array_count_values(array_column($m, 1));
    foreach (['Cotización' => 2, 'Alquiler' => 1, 'Asesoría' => 1, 'Uniformes' => 1] as $tipo => $minimo) {
        afirmar(($tipos[$tipo] ?? 0) >= $minimo, "el panel debería listar al menos $minimo solicitud(es) de tipo $tipo; muestra " . ($tipos[$tipo] ?? 0));
    }
    foreach ($m as $fila) {
        afirmar(trim($fila[3]) !== '' && trim($fila[4]) !== '', 'cada solicitud debe mostrar fecha y estado: ' . $fila[1]);
    }
    afirmar(str_contains($r->texto(), numeroCotizacion($c, $cot)), 'la cotización se identifica por su número de seguimiento');
    visible($r, $nombreInst, 'el alquiler se identifica por el instrumento');
});

caso('SEG-02', ['RF-40'], 'Los totales del panel del administrador coinciden con la base de datos', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $c->nuevaCotizacion($cli, 'Banners');
    $c->nuevaCotizacion($cli, 'Uniformes');
    $c->cotizacionEnviada($cli, 'Accesorios');
    $p = $c->como('admin')->get('panel_admin.php');
    $total = function (string $patron) use ($p): ?int {
        return preg_match($patron, $p->cuerpo, $m) ? (int) $m[1] : null;
    };
    igual((int) $c->valor('SELECT COUNT(*) FROM cotizaciones'), $total('#Cotizaciones por tipo y estado.*?<td><strong>Total</strong></td>.*?<td align="center"><strong>(\d+)</strong></td>\s*</tr>#s'), 'total de cotizaciones');
    igual((int) $c->valor('SELECT COUNT(*) FROM alquileres'), $total('#Alquileres por estado.*?<strong>(\d+)</strong></td></tr>#s'), 'total de alquileres');
    igual((int) $c->valor("SELECT COUNT(*) FROM alquileres WHERE estado = 'Entregado'"), $total('#Activos \(entregados\): <strong>(\d+)</strong>#'), 'alquileres activos');
    igual((int) $c->valor('SELECT COUNT(*) FROM asesorias'), $total('#Asesorías por estado.*?<strong>(\d+)</strong></td></tr>#s'), 'total de asesorías');
    igual((int) $c->valor('SELECT COUNT(*) FROM pedidos_uniforme'), $total('#Pedidos por estado.*?<strong>(\d+)</strong></td></tr>#s'), 'total de pedidos de uniformes');
    $pend = (int) $c->valor("SELECT COUNT(*) FROM cotizaciones WHERE tipo = 'Banners' AND estado = 'Pendiente'");
    afirmar(preg_match('#<td>Banners</td>\s*<td align="center">(\d+)</td>#', $p->cuerpo, $m) === 1 && (int) $m[1] === $pend, "pendientes de Banners en la matriz debería ser $pend");
});

caso('SEG-03', ['RF-40'], 'El panel del administrador cuenta las asesorías confirmadas de hoy', function (Contexto $c) {
    if (date('H:i') > '23:50') {
        omitir('Se omite cerca de medianoche: el bloque de hoy debe comenzar en el futuro.');
    }
    [$cli] = $c->nuevoCliente();
    $antes = (int) $c->valor("SELECT COUNT(*) FROM asesorias a JOIN horarios_asesoria h ON h.id = a.horario_id WHERE h.fecha = CURDATE() AND a.estado = 'Confirmada'");
    $h = $c->nuevoHorario('Presencial', date('Y-m-d'), '23:55', '23:59');
    $id = reservar($c, $cli, $h);
    gestionar($c->como('ventas'), 'confirmar', $id);
    $p = $c->como('admin')->get('panel_admin.php');
    $esperado = $antes + 1;
    afirmar(preg_match('#confirmadas para hoy: (\d+)#', $p->cuerpo, $m) === 1 && (int) $m[1] === $esperado, "el panel debería indicar $esperado asesorías para hoy");
});

caso('SEG-04', ['RF-39'], 'Se envía un correo al cliente en cada cambio de estado de sus solicitudes', function (Contexto $c) {
    omitir('No implementado: requiere configurar un servidor de correo (la tabla notificaciones existe, sin uso).');
});
