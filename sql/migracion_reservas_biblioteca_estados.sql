ALTER TABLE reservas_biblioteca
    ADD COLUMN estado ENUM('PENDIENTE', 'APROBADA', 'RECHAZADA') NOT NULL DEFAULT 'PENDIENTE' AFTER hora,
    ADD COLUMN fecha_respuesta DATETIME NULL AFTER created_at;

UPDATE reservas_biblioteca
SET estado = 'APROBADA',
    fecha_respuesta = created_at
WHERE estado = 'PENDIENTE';

ALTER TABLE reservas_biblioteca
    DROP INDEX uq_reservas_biblioteca_sede_fecha_hora;

ALTER TABLE reservas_biblioteca
    ADD COLUMN slot_activo TINYINT GENERATED ALWAYS AS (
        CASE WHEN estado IN ('PENDIENTE', 'APROBADA') THEN 1 ELSE NULL END
    ) STORED AFTER estado;

ALTER TABLE reservas_biblioteca
    ADD UNIQUE KEY uq_reservas_biblioteca_slot_activo (sede, fecha, hora, slot_activo);
