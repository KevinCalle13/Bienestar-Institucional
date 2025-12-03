-- Script para crear la tabla de solicitudes de permisos
-- Base de datos: sig

USE sig;

-- Crear tabla para almacenar las solicitudes de permisos
CREATE TABLE IF NOT EXISTS solicitudes_permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    nombre_completo VARCHAR(255) NOT NULL,
    coordinacion_asignatura VARCHAR(255) NOT NULL,
    cedula_identidad VARCHAR(20) NOT NULL,
    telefono_contacto VARCHAR(20) NOT NULL,
    motivo_permiso TEXT NOT NULL,
    fechas_originales VARCHAR(255) NOT NULL,
    fechas_propuestas VARCHAR(255),
    horas INT NOT NULL,
    justificacion_permiso TEXT NOT NULL,
    estado ENUM('pendiente', 'aprobado', 'no-aprobado') DEFAULT 'pendiente',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_usuario_id (usuario_id),
    INDEX idx_estado (estado),
    INDEX idx_fecha_creacion (fecha_creacion)
);

-- Verificar que la tabla se creó correctamente
DESCRIBE solicitudes_permisos;