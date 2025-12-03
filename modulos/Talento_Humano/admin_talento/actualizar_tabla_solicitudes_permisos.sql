-- Script para actualizar la tabla de solicitudes de permisos
-- Agregar columna template_type y campos dinámicos

USE sig;

-- Agregar columna template_type
ALTER TABLE solicitudes_permisos 
ADD COLUMN template_type VARCHAR(50) DEFAULT 'PERMISOS_TEMPLATE' AFTER motivo_permiso;

-- Agregar campos para PERMISOS2_TEMPLATE (permisos personales, salud, familiares)
ALTER TABLE solicitudes_permisos 
ADD COLUMN fecha_permiso_inicio DATE AFTER template_type,
ADD COLUMN fecha_permiso_fin DATE AFTER fecha_permiso_inicio,
ADD COLUMN hora_salida_regreso VARCHAR(255) AFTER fecha_permiso_fin,
ADD COLUMN justificacion_personal TEXT AFTER hora_salida_regreso;

-- Agregar campos para PERMISOS3_TEMPLATE (reemplazo docente)
ALTER TABLE solicitudes_permisos 
ADD COLUMN tipo_solicitud VARCHAR(255) AFTER justificacion_personal,
ADD COLUMN otro_tipo_solicitud VARCHAR(255) AFTER tipo_solicitud,
ADD COLUMN fecha_reemplazo_inicio DATE AFTER otro_tipo_solicitud,
ADD COLUMN fecha_reemplazo_fin DATE AFTER fecha_reemplazo_inicio,
ADD COLUMN hora_inicio TIME AFTER fecha_reemplazo_fin,
ADD COLUMN hora_final TIME AFTER hora_inicio,
ADD COLUMN dias_afectados VARCHAR(255) AFTER hora_final,
ADD COLUMN aula_asignada VARCHAR(255) AFTER dias_afectados,
ADD COLUMN nombre_reemplazo VARCHAR(255) AFTER aula_asignada,
ADD COLUMN asignatura_domina VARCHAR(255) AFTER nombre_reemplazo,
ADD COLUMN email_institucional VARCHAR(255) AFTER asignatura_domina,
ADD COLUMN telefono_reemplazo VARCHAR(20) AFTER email_institucional,
ADD COLUMN motivo_reemplazo TEXT AFTER telefono_reemplazo,
ADD COLUMN plan_compensacion TEXT AFTER motivo_reemplazo;

-- Hacer que los campos originales sean opcionales para compatibilidad
ALTER TABLE solicitudes_permisos 
MODIFY COLUMN fechas_originales VARCHAR(255) NULL,
MODIFY COLUMN fechas_propuestas VARCHAR(255) NULL,
MODIFY COLUMN horas INT NULL,
MODIFY COLUMN justificacion_permiso TEXT NULL;

-- Verificar la estructura actualizada
DESCRIBE solicitudes_permisos;