-- Script para agregar columna documento_pdf a la tabla solicitudes_permisos
-- Esta columna almacenará la ruta del archivo PDF subido para cada solicitud

USE sig;

-- Agregar columna documento_pdf
ALTER TABLE solicitudes_permisos 
ADD COLUMN documento_pdf VARCHAR(500) NULL AFTER plan_compensacion;

-- Verificar la estructura actualizada
DESCRIBE solicitudes_permisos;