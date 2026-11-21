<?php
// Casos: horarios y asesorías (RF-31 a RF-36, RNF-17).

/** Ids de los bloques libres que ofrece la pantalla de reservación al cliente. */
function bloquesLibres(Navegador $cli, string $modalidad = ''): array
{
    $r = $cli->get('asesoria_nueva.php' . ($modalidad !== '' ? "?modalidad=$modalidad" : ''));
    preg_match_all('/name="horario" value="(\d+)"/', $r->cuerpo, $m);
    return array_map('intval', $m[1]);
}

/** El cliente reserva un bloque y devuelve el id de la asesoría. */
function reservar(Contexto $c, Navegador $cli, int $horario, string $tipo = 'Marching band', string $notas = ''): int
{
    $r = $cli->postSinSeguir('asesoria_nueva.php', ['tipo' => $tipo, 'horario' => (string) $horario, 'notas' => $notas], 'asesoria_nueva.php');
    afirmar($r->status === 302, 'la reserva no se registró: ' . $cli->post('asesoria_nueva.php', ['tipo' => $tipo, 'horario' => (string) $horario], 'asesoria_nueva.php')->mensaje());
    return (int) $c->valor('SELECT MAX(id) FROM asesorias');
}

function estadoAsesoria(Contexto $c, int $id): string
{
    return (string) $c->valor('SELECT estado FROM asesorias WHERE id = ?', [$id]);
}

function gestionar(Navegador $v, string $accion, int $id, array $extra = []): Respuesta
{
    return $v->post('gestion_asesorias.php', array_merge(['accion' => $accion, 'id' => (string) $id], $extra), 'gestion_asesorias.php');
}

caso('ASE-01', ['RF-31'], 'El administrador crea un bloque y el cliente lo ve disponible al reservar (HU-20)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $fecha = date('Y-m-d', strtotime('next monday +' . random_int(5, 60) . ' weeks'));
    $minuto = sprintf('%02d:%02d', random_int(5, 7), random_int(0, 59)); // hora poco común para no chocar con otros casos
    $id = $c->nuevoHorario('Presencial', $fecha, $minuto, '08:59');
    if ($id === 0) {
        throw new Falla('no se pudo crear el bloque de prueba');
    }
    afirmar(in_array($id, bloquesLibres($cli), true), 'el bloque creado no aparece como disponible');
    afirmar(in_array($id, bloquesLibres($cli, 'Presencial'), true), 'debe aparecer al filtrar por Presencial');
    afirmar(!in_array($id, bloquesLibres($cli, 'Virtual'), true), 'no debe aparecer al filtrar por Virtual');
});

caso('ASE-02', ['RF-31', 'RNF-09'], 'La creación de horarios valida fecha, horas, modalidad y duplicados', function (Contexto $c) {
    $adm = $c->como('admin');
    $f = date('Y-m-d', strtotime('+' . random_int(500, 900) . ' days'));
    $base = ['accion' => 'crear', 'fecha' => $f, 'hora_inicio' => '09:00', 'hora_fin' => '10:00', 'modalidad' => 'Virtual'];
    visible($adm->post('admin_horarios.php', array_merge($base, ['hora_fin' => '08:00']), 'admin_horarios.php'), 'hora de fin debe ser posterior', 'fin antes del inicio');
    visible($adm->post('admin_horarios.php', array_merge($base, ['fecha' => '2020-01-01']), 'admin_horarios.php'), 'no puede ser anterior a hoy', 'fecha pasada');
    visible($adm->post('admin_horarios.php', array_merge($base, ['fecha' => 'xx']), 'admin_horarios.php'), 'fecha válida', 'fecha inválida');
    visible($adm->post('admin_horarios.php', array_merge($base, ['modalidad' => 'Mixta']), 'admin_horarios.php'), 'Selecciona la modalidad', 'modalidad inválida');
    visible($adm->post('admin_horarios.php', array_merge($base, ['hora_inicio' => '25:99']), 'admin_horarios.php'), 'horas de inicio y fin válidas', 'hora inválida');
    visible($adm->post('admin_horarios.php', $base, 'admin_horarios.php'), 'Bloque de horario creado', 'bloque válido');
    visible($adm->post('admin_horarios.php', $base, 'admin_horarios.php'), 'Ya existe un bloque', 'duplicado');
});

caso('ASE-03', ['RF-32'], 'Reservar un horario disponible deja la asesoría Pendiente y oculta el bloque (HU-21)', function (Contexto $c) {
    [$cli, , $cliId] = $c->nuevoCliente();
    $h = $c->nuevoHorario('Virtual');
    $id = reservar($c, $cli, $h, 'Diseño de shows', 'Quiero ideas');
    $f = $c->fila('SELECT estado, tipo, modalidad, cliente_id, horario_id FROM asesorias WHERE id = ?', [$id]);
    igual('Pendiente', $f['estado'], 'estado');
    igual('Diseño de shows', $f['tipo'], 'tipo');
    igual('Virtual', $f['modalidad'], 'modalidad tomada del bloque');
    igual($cliId, (int) $f['cliente_id'], 'cliente');
    afirmar(!in_array($h, bloquesLibres($cli), true), 'el bloque reservado ya no debe mostrarse disponible');
    visible($cli->get("asesoria_detalle.php?id=$id"), 'Pendiente', 'detalle para el cliente');
    $r = $cli->post('asesoria_nueva.php', ['tipo' => 'Inventado', 'horario' => (string) $c->nuevoHorario('Virtual')], 'asesoria_nueva.php');
    visible($r, 'Selecciona el tipo de asesoría', 'tipo inválido');
});

caso('ASE-04', ['RF-33'], 'Un bloque ya reservado muestra «El horario ya no está disponible» al segundo cliente (HU-22)', function (Contexto $c) {
    [$a] = $c->nuevoCliente();
    [$b] = $c->nuevoCliente();
    $h = $c->nuevoHorario('Presencial');
    reservar($c, $a, $h);
    $antes = (int) $c->valor('SELECT COUNT(*) FROM asesorias WHERE horario_id = ?', [$h]);
    $r = $b->post('asesoria_nueva.php', ['tipo' => 'Otro', 'horario' => (string) $h], 'asesoria_nueva.php');
    visible($r, 'El horario ya no está disponible', 'segundo cliente');
    igual($antes, (int) $c->valor('SELECT COUNT(*) FROM asesorias WHERE horario_id = ?', [$h]), 'no debe duplicarse la reserva');
    $r = $b->post('asesoria_nueva.php', ['tipo' => 'Otro', 'horario' => '999999'], 'asesoria_nueva.php');
    visible($r, 'El horario ya no está disponible', 'horario inexistente');
});

caso('ASE-05', ['RF-33', 'RNF-17'], 'Cuatro reservas simultáneas del mismo bloque: solo la primera se guarda', function (Contexto $c) {
    $h = $c->nuevoHorario('Virtual');
    $ids = [];
    for ($i = 0; $i < 4; $i++) {
        [, , $id] = $c->nuevoCliente();
        $ids[] = [$id, $h];
    }
    $res = $c->concurrente('reservar', $ids);
    igual(1, count(array_filter($res, fn($x) => $x['ok'])), 'reservas exitosas entre 4 intentos simultáneos');
    igual(1, (int) $c->valor("SELECT COUNT(*) FROM asesorias WHERE horario_id = ? AND estado <> 'Cancelada'", [$h]), 'asesorías activas en el bloque');
});

caso('ASE-06', ['RF-34'], 'Confirmar pasa a Confirmada; cancelar libera el horario (HU-23)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $h = $c->nuevoHorario('Virtual');
    $id = reservar($c, $cli, $h);
    $v = $c->como('ventas');
    visible(gestionar($v, 'confirmar', $id), 'Asesoría confirmada');
    igual('Confirmada', estadoAsesoria($c, $id), 'estado tras confirmar');
    visible(gestionar($v, 'confirmar', $id), 'no está en un estado que permita', 'confirmar dos veces');
    afirmar(!in_array($h, bloquesLibres($cli), true), 'confirmada: el bloque sigue ocupado');
    visible(gestionar($v, 'cancelar', $id), 'El horario quedó libre');
    igual('Cancelada', estadoAsesoria($c, $id), 'estado tras cancelar');
    afirmar(in_array($h, bloquesLibres($cli), true), 'cancelada: el bloque vuelve a estar disponible');
    visible(gestionar($v, 'confirmar', $id), 'no está en un estado que permita', 'confirmar una cancelada');
    $d = $cli->get("asesoria_detalle.php?id=$id");
    visible($d, 'Cancelada', 'el cliente ve la cancelación');
    $otro = reservar($c, $cli, $h);
    igual('Pendiente', estadoAsesoria($c, $otro), 'el bloque liberado se puede reservar de nuevo');
});

caso('ASE-07', ['RF-34'], 'Reprogramar mueve la asesoría a otro bloque libre de la misma modalidad y libera el anterior', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $v = $c->como('ventas');
    $a = $c->nuevoHorario('Virtual');
    $b = $c->nuevoHorario('Virtual');
    $presencial = $c->nuevoHorario('Presencial');
    $id = reservar($c, $cli, $a);
    gestionar($v, 'confirmar', $id);
    visible(gestionar($v, 'reprogramar', $id, ['nuevo_horario' => (string) $presencial]), 'misma modalidad', 'otra modalidad');
    visible(gestionar($v, 'reprogramar', $id, ['nuevo_horario' => (string) $a]), 'distinto al actual', 'mismo bloque');
    visible(gestionar($v, 'reprogramar', $id, ['nuevo_horario' => '999999']), 'no está disponible', 'bloque inexistente');
    visible(gestionar($v, 'reprogramar', $id, ['nuevo_horario' => (string) $b]), 'reprogramada');
    $f = $c->fila('SELECT estado, horario_id FROM asesorias WHERE id = ?', [$id]);
    igual('Pendiente', $f['estado'], 'vuelve a Pendiente con el nuevo horario');
    igual($b, (int) $f['horario_id'], 'nuevo bloque');
    afirmar(in_array($a, bloquesLibres($cli), true), 'el bloque anterior queda libre');
    afirmar(!in_array($b, bloquesLibres($cli), true), 'el nuevo bloque queda ocupado');
    [$otro] = $c->nuevoCliente();
    $ocupado = reservar($c, $otro, $c->nuevoHorario('Virtual'));
    visible(gestionar($v, 'reprogramar', $id, ['nuevo_horario' => (string) $c->valor('SELECT horario_id FROM asesorias WHERE id = ?', [$ocupado])]), 'ocupado', 'bloque ocupado por otra asesoría');
});

caso('ASE-08', ['RF-35'], 'El enlace virtual válido lo ve el cliente; un texto que no es URL se rechaza (HU-24)', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $v = $c->como('ventas');
    $id = reservar($c, $cli, $c->nuevoHorario('Virtual'));
    noVisible($cli->get("asesoria_detalle.php?id=$id"), 'meet.ejemplo.test', 'antes de registrarlo');
    visible(gestionar($v, 'enlace', $id, ['enlace' => 'esto no es una url']), 'enlace válido', 'texto que no es URL');
    visible(gestionar($v, 'enlace', $id, ['enlace' => 'javascript:alert(1)']), 'enlace válido', 'esquema javascript');
    visible(gestionar($v, 'enlace', $id, ['enlace' => 'ftp://servidor.test/sala']), 'enlace válido', 'esquema ftp');
    visible(gestionar($v, 'enlace', $id, ['enlace' => 'https://meet.ejemplo.test/sala-123']), 'Enlace de la reunión guardado');
    $d = $cli->get("asesoria_detalle.php?id=$id");
    visible($d, 'https://meet.ejemplo.test/sala-123', 'el cliente ve el enlace');
    afirmar($d->contiene('rel="noopener noreferrer"'), 'el enlace externo debe abrir con rel="noopener noreferrer"');
    $pres = reservar($c, $cli, $c->nuevoHorario('Presencial'));
    visible(gestionar($v, 'enlace', $pres, ['enlace' => 'https://meet.ejemplo.test/x']), 'Solo las asesorías virtuales', 'asesoría presencial');
});

caso('ASE-09', ['RF-36'], 'La agenda diaria y semanal muestra solo asesorías confirmadas', function (Contexto $c) {
    [$cli] = $c->nuevoCliente('Cliente Agenda');
    $v = $c->como('ventas');
    $fecha = date('Y-m-d', strtotime('+' . random_int(700, 1000) . ' days'));
    $conf = reservar($c, $cli, $c->nuevoHorario('Presencial', $fecha, '08:00', '09:00'));
    $pend = reservar($c, $cli, $c->nuevoHorario('Presencial', $fecha, '09:00', '10:00'), 'Otro');
    $canc = reservar($c, $cli, $c->nuevoHorario('Presencial', $fecha, '10:00', '11:00'), 'Uniformes');
    gestionar($v, 'confirmar', $conf);
    gestionar($v, 'cancelar', $canc);
    $dia = $v->get("agenda_asesorias.php?vista=dia&fecha=$fecha");
    visible($dia, 'Cliente Agenda', 'la vista diaria muestra la confirmada');
    afirmar(substr_count($dia->cuerpo, 'Cliente Agenda') === 1, 'solo una asesoría (la confirmada) debe aparecer: pendientes y canceladas no');
    $sem = $v->get("agenda_asesorias.php?vista=semana&fecha=$fecha");
    visible($sem, 'Cliente Agenda', 'la vista semanal muestra la confirmada');
    $otraSemana = $v->get('agenda_asesorias.php?vista=semana&fecha=' . date('Y-m-d', strtotime($fecha . ' +14 days')));
    noVisible($otraSemana, 'Cliente Agenda', 'otra semana no debe mostrarla');
});

caso('ASE-10', ['RF-31'], 'Solo se elimina un bloque libre; uno con asesoría asociada se conserva', function (Contexto $c) {
    [$cli] = $c->nuevoCliente();
    $adm = $c->como('admin');
    $libre = $c->nuevoHorario('Virtual');
    $ocupado = $c->nuevoHorario('Virtual');
    reservar($c, $cli, $ocupado);
    visible($adm->post('admin_horarios.php', ['accion' => 'eliminar', 'id' => (string) $ocupado], 'admin_horarios.php'), 'asesorías asociadas', 'bloque ocupado');
    igual(1, (int) $c->valor('SELECT COUNT(*) FROM horarios_asesoria WHERE id = ?', [$ocupado]), 'el bloque ocupado se conserva');
    visible($adm->post('admin_horarios.php', ['accion' => 'eliminar', 'id' => (string) $libre], 'admin_horarios.php'), 'Horario eliminado', 'bloque libre');
    igual(0, (int) $c->valor('SELECT COUNT(*) FROM horarios_asesoria WHERE id = ?', [$libre]), 'el bloque libre se elimina');
});

caso('ASE-11', ['RF-07', 'RF-32'], 'Un cliente no puede ver la asesoría de otro; Producción no gestiona asesorías', function (Contexto $c) {
    [$dueno] = $c->nuevoCliente();
    [$intruso] = $c->nuevoCliente();
    $id = reservar($c, $dueno, $c->nuevoHorario('Virtual'));
    estado($intruso->get("asesoria_detalle.php?id=$id"), 404, 'ver asesoría ajena');
    estado($c->como('produccion')->get('gestion_asesorias.php'), 403, 'Producción en gestión de asesorías');
});

caso('ASE-12', ['RF-38', 'RF-34'], 'Cada cambio de la asesoría queda en el historial con el usuario que lo hizo', function (Contexto $c) {
    [$cli] = $c->nuevoCliente('Cliente Asesoria');
    $v = $c->como('ventas');
    $id = reservar($c, $cli, $c->nuevoHorario('Virtual'));
    gestionar($v, 'confirmar', $id);
    gestionar($v, 'cancelar', $id);
    $t = $cli->get("asesoria_detalle.php?id=$id")->texto();
    foreach (['Pendiente (Cliente Asesoria)', 'Pendiente → Confirmada (Empleado Ventas)', 'Confirmada → Cancelada (Empleado Ventas)'] as $linea) {
        afirmar(str_contains($t, $linea), "falta en el historial: «{$linea}»");
    }
});
