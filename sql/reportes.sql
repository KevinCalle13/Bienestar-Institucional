USE sgi_inan;

CREATE TABLE IF NOT EXISTS reportes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('Queja', 'Sugerencia', 'Reclamo', 'Felicitación') NOT NULL,
    asunto VARCHAR(255) NOT NULL,
    descripcion TEXT NOT NULL,
    estudiante VARCHAR(50) NOT NULL,
    estado ENUM('Pendiente', 'En Proceso', 'Resuelto', 'Cerrado') NOT NULL DEFAULT 'Pendiente',
    responsable_id INT,
    fecha_creacion DATETIME NOT NULL,
    fecha_respuesta DATETIME,
    respuesta TEXT,
    INDEX idx_estudiante (estudiante),
    INDEX idx_responsable (responsable_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;