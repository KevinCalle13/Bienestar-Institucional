-- Script para crear la tabla de solicitudes de vacaciones
-- Esta tabla almacenará todas las solicitudes de vacaciones de los usuarios

USE sig;

-- Crear tabla solicitudes_vacaciones
CREATE TABLE IF NOT EXISTS solicitudes_vacaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    
    -- Datos del solicitante (se llenan automáticamente)
    nombre_completo VARCHAR(255) NOT NULL,
    coordinacion_asignatura VARCHAR(255),
    cedula_identidad VARCHAR(20),
    telefono_contacto VARCHAR(20),
    periodo_academico VARCHAR(100),
    
    -- Detalle de la solicitud de vacaciones
    direccion_solicitud VARCHAR(500),
    correo_electronico VARCHAR(255),
    fecha_solicitud DATE,
    puesto VARCHAR(255),
    tipo_sucursal VARCHAR(255),
    fecha_inicio_vacaciones DATE NOT NULL,
    fecha_final_vacaciones DATE NOT NULL,
    total_dias_vacaciones INT,
    fecha_regreso_vacaciones DATE,
    
    -- Campos de control
    estado ENUM('pendiente', 'aprobado', 'no-aprobado') DEFAULT 'pendiente',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    documento_pdf VARCHAR(500) NULL,
    
    -- Clave foránea
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- Verificar la estructura de la tabla creada
DESCRIBE solicitudes_vacaciones;