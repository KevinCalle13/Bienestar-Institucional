CREATE TABLE becas_estudiantes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    estudiante_id INT NOT NULL,
    motivo_solicitud TEXT NOT NULL,
    ingresos_familiares DECIMAL(10,2) NOT NULL,
    gastos_familiares DECIMAL(10,2) NOT NULL,
    problemas_familiares TEXT,
    promedio_academico DECIMAL(4,2) NOT NULL,
    materias_reprobadas INT DEFAULT 0,
    archivo_respaldo VARCHAR(255),
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('Pendiente', 'Aprobada', 'Rechazada', 'Finalizada', 'Baja') DEFAULT 'Pendiente',
    observaciones TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (estudiante_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_estudiante_id ON becas_estudiantes(estudiante_id);
CREATE INDEX idx_estado ON becas_estudiantes(estado);