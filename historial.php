<?php
// Registro de cambios de estado de cualquier solicitud (RF-38).

function registrarHistorial(PDO $pdo, string $tipoSolicitud, int $solicitudId, ?string $anterior, string $nuevo, int $usuarioId): void
{
    $pdo->prepare(
        'INSERT INTO historial_estados (tipo_solicitud, solicitud_id, estado_anterior, estado_nuevo, usuario_id)
         VALUES (:t, :s, :a, :n, :u)'
    )->execute([':t' => $tipoSolicitud, ':s' => $solicitudId, ':a' => $anterior, ':n' => $nuevo, ':u' => $usuarioId]);
}
