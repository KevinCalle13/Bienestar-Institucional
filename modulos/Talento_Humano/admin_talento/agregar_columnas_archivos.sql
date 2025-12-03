-- Script para agregar las nuevas columnas para archivos PDF en la tabla usuario
-- Ejecutar este script en la base de datos para agregar las columnas necesarias

ALTER TABLE usuario 
ADD COLUMN trayectoria_profesional VARCHAR(500) NULL COMMENT 'Ruta del archivo PDF de trayectoria profesional',
ADD COLUMN trayectoria_educativa VARCHAR(500) NULL COMMENT 'Ruta del archivo PDF de trayectoria educativa',
ADD COLUMN idiomas VARCHAR(500) NULL COMMENT 'Ruta del archivo PDF de idiomas',
ADD COLUMN instruccion VARCHAR(500) NULL COMMENT 'Ruta del archivo PDF de instrucción';

-- Verificar que las columnas se agregaron correctamente
SHOW COLUMNS FROM usuario LIKE '%trayectoria%';
SHOW COLUMNS FROM usuario LIKE '%idiomas%';
SHOW COLUMNS FROM usuario LIKE '%instruccion%';