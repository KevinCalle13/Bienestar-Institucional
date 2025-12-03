-- Tabla para almacenar las solicitudes de becas
CREATE TABLE IF NOT EXISTS becas_estudiantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    estudiante_id INT NOT NULL,
    fecha_solicitud DATE NOT NULL,
    motivo TEXT NOT NULL,
    promedio_academico DECIMAL(4,2) NOT NULL,
    materias_reprobadas INT DEFAULT 0,
    problemas_familiares TEXT,
    archivo_respaldo VARCHAR(255),
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('Pendiente', 'Aprobada', 'Rechazada', 'Finalizada', 'Baja') NOT NULL DEFAULT 'Pendiente',
    observaciones TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (estudiante_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla para almacenar el historial de cambios en las becas
CREATE TABLE IF NOT EXISTS historial_becas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    beca_id INT NOT NULL,
    fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado_anterior VARCHAR(20) NOT NULL,
    estado_nuevo VARCHAR(20) NOT NULL,
    observaciones TEXT,
    FOREIGN KEY (beca_id) REFERENCES becas_estudiantes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Índices para optimizar las consultas
CREATE INDEX idx_becas_estudiante ON becas_estudiantes(estudiante_id);
CREATE INDEX idx_becas_estado ON becas_estudiantes(estado);
CREATE INDEX idx_becas_fechas ON becas_estudiantes(fecha_inicio, fecha_fin);
CREATE INDEX idx_historial_beca ON historial_becas(beca_id);

-- Trigger para registrar cambios de estado en el historial
DELIMITER //
CREATE TRIGGER after_beca_update 
AFTER UPDATE ON becas_estudiantes
FOR EACH ROW
BEGIN
    IF OLD.estado != NEW.estado THEN
        INSERT INTO historial_becas 
            (beca_id, estado_anterior, estado_nuevo, observaciones)
        VALUES 
            (NEW.id, OLD.estado, NEW.estado, NEW.observaciones);
    END IF;
END;//
DELIMITER ;