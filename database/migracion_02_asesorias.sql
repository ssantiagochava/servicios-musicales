-- =============================================================================
-- Migracion 02: la asesoria conserva su horario aunque se cancele.
-- Antes: al cancelar se ponia horario_id en NULL para liberar el bloque, y la
-- asesoria perdia su fecha. Ahora la unicidad solo cuenta asesorias NO
-- canceladas (columna generada horario_activo).
-- Solo hace falta ejecutarla si la base se creo con la primera version de
-- schema.sql. Las instalaciones nuevas ya incluyen este cambio.
-- =============================================================================
USE servicios_musicales;

ALTER TABLE asesorias
    ADD COLUMN horario_activo INT UNSIGNED
        GENERATED ALWAYS AS (CASE WHEN estado <> 'Cancelada' THEN horario_id ELSE NULL END) STORED,
    ADD KEY ix_asesorias_horario (horario_id),
    DROP INDEX uq_asesorias_horario,
    ADD UNIQUE KEY uq_asesorias_horario_activo (horario_activo);
