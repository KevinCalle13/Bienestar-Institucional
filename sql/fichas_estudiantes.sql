-- Tabla para fichas estudiantiles
CREATE TABLE fichas_estudiantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    estudiante_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultima_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Información personal
    fecha_nacimiento DATE,
    lugar_nacimiento VARCHAR(255),
    direccion_residencia VARCHAR(255),
    telefono VARCHAR(20),
    email_personal VARCHAR(255),
    estado_civil ENUM('soltero', 'casado', 'divorciado', 'viudo', 'union_libre'),
    
    -- Información académica
    programa_academico VARCHAR(255),
    semestre INT,
    promedio_actual DECIMAL(3,2),
    
    -- Información socioeconómica
    estrato INT,
    ocupacion VARCHAR(255),
    personas_dependientes INT,
    ingreso_mensual DECIMAL(10,2),
    
    -- Información de salud
    eps VARCHAR(255),
    grupo_sanguineo VARCHAR(5),
    alergias TEXT,
    medicamentos_actuales TEXT,
    enfermedades_cronicas TEXT,
    
    -- Información familiar
    nombre_contacto_emergencia VARCHAR(255),
    parentesco_contacto VARCHAR(100),
    telefono_contacto VARCHAR(20),
    
    -- Información adicional
    actividades_extracurriculares TEXT,
    intereses_personales TEXT,
    observaciones TEXT,
    
    -- Campos de seguimiento
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    created_by INT,
    updated_by INT,
    
    FOREIGN KEY (estudiante_id) REFERENCES usuarios(id),
    FOREIGN KEY (created_by) REFERENCES usuarios(id),
    FOREIGN KEY (updated_by) REFERENCES usuarios(id)
);

-- Índices para mejorar el rendimiento
CREATE INDEX idx_estudiante_id ON fichas_estudiantes(estudiante_id);
CREATE INDEX idx_programa_academico ON fichas_estudiantes(programa_academico);
CREATE INDEX idx_estado ON fichas_estudiantes(estado);