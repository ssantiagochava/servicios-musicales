<?php
require_once __DIR__ . '/database.php';

/**
 * Panel de seguimiento del cliente (RF-37): todas sus solicitudes (cotizaciones, alquileres,
 * asesorías y pedidos de uniformes) con tipo, referencia, fecha y estado actual, de la más
 * reciente a la más antigua. Cada fila trae el id que corresponde a su pantalla de detalle.
 */
function solicitudesDelCliente(int $clienteId): array
{
    $stmt = obtenerConexion()->prepare(
        "SELECT 'Cotización' AS tipo, numero_seguimiento AS referencia, creado_en AS fecha, estado,
                id AS cotizacion_id, NULL AS alquiler_id, NULL AS asesoria_id, NULL AS pedido_id
           FROM cotizaciones WHERE cliente_id = :c1
         UNION ALL
         SELECT 'Alquiler', i.nombre, a.creado_en, a.estado, NULL, a.id, NULL, NULL
           FROM alquileres a JOIN instrumentos i ON i.id = a.instrumento_id WHERE a.cliente_id = :c2
         UNION ALL
         SELECT 'Asesoría', CONCAT(DATE_FORMAT(h.fecha, '%d/%m/%Y'), ' ', TIME_FORMAT(h.hora_inicio, '%H:%i'), ' - ', a.tipo),
                a.creado_en, a.estado, NULL, NULL, a.id, NULL
           FROM asesorias a JOIN horarios_asesoria h ON h.id = a.horario_id WHERE a.cliente_id = :c3
         UNION ALL
         SELECT 'Uniformes', CONCAT('Pedido de ', c.numero_seguimiento), p.creado_en, p.estado, NULL, NULL, NULL, p.id
           FROM pedidos_uniforme p JOIN cotizaciones c ON c.id = p.cotizacion_id WHERE p.cliente_id = :c4
         ORDER BY fecha DESC, referencia DESC"
    );
    $stmt->execute([':c1' => $clienteId, ':c2' => $clienteId, ':c3' => $clienteId, ':c4' => $clienteId]);
    return $stmt->fetchAll();
}
