CREATE TABLE IF NOT EXISTS reservas_biblioteca (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    sede ENUM('MATRIZ', 'ALPALLANA') NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estado ENUM('PENDIENTE', 'APROBADA', 'RECHAZADA') NOT NULL DEFAULT 'PENDIENTE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_respuesta DATETIME NULL,
    slot_activo TINYINT GENERATED ALWAYS AS (
        CASE WHEN estado IN ('PENDIENTE', 'APROBADA') THEN 1 ELSE NULL END
    ) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reservas_biblioteca_slot_activo (sede, fecha, hora, slot_activo),
    KEY idx_reservas_biblioteca_usuario_fecha (usuario_id, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
