-- Script SQL para modificar la numeración por matriz
-- Agregar campos necesarios para numeración por matriz

-- Modificar tabla administracion_campos
ALTER TABLE administracion_campos 
ADD COLUMN matriz VARCHAR(50) NOT NULL DEFAULT 'Sin Matriz' AFTER numero,
ADD COLUMN id_local INT NOT NULL DEFAULT 0 AFTER matriz,
ADD UNIQUE KEY unique_id_local_matriz (id_local, matriz);

-- Modificar tabla docentes_campos
ALTER TABLE docentes_campos 
ADD COLUMN matriz VARCHAR(50) NOT NULL DEFAULT 'Sin Matriz' AFTER numero,
ADD COLUMN id_local INT NOT NULL DEFAULT 0 AFTER matriz,
ADD UNIQUE KEY unique_id_local_matriz (id_local, matriz);

-- Modificar tabla facturacion_campos
ALTER TABLE facturacion_campos 
ADD COLUMN matriz VARCHAR(50) NOT NULL DEFAULT 'Sin Matriz' AFTER numero,
ADD COLUMN id_local INT NOT NULL DEFAULT 0 AFTER matriz,
ADD UNIQUE KEY unique_id_local_matriz (id_local, matriz);

-- Actualizar registros existentes con id_local secuencial por matriz
-- Primero, asignar id_local = 1 a todos los registros como valor inicial
UPDATE administracion_campos SET id_local = 1;
UPDATE docentes_campos SET id_local = 1;
UPDATE facturacion_campos SET id_local = 1;

-- Función para actualizar id_local por matriz usando ROW_NUMBER()
-- Para administracion_campos
UPDATE administracion_campos a1 
JOIN (
    SELECT id, 
           ROW_NUMBER() OVER (PARTITION BY matriz ORDER BY numero) as nuevo_id_local
    FROM administracion_campos
) a2 ON a1.id = a2.id
SET a1.id_local = a2.nuevo_id_local;

-- Para docentes_campos
UPDATE docentes_campos d1 
JOIN (
    SELECT id, 
           ROW_NUMBER() OVER (PARTITION BY matriz ORDER BY numero) as nuevo_id_local
    FROM docentes_campos
) d2 ON d1.id = d2.id
SET d1.id_local = d2.nuevo_id_local;

-- Para facturacion_campos
UPDATE facturacion_campos f1 
JOIN (
    SELECT id, 
           ROW_NUMBER() OVER (PARTITION BY matriz ORDER BY numero) as nuevo_id_local
    FROM facturacion_campos
) f2 ON f1.id = f2.id
SET f1.id_local = f2.nuevo_id_local;