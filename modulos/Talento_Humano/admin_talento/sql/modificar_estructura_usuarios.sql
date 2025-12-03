-- Script SQL para modificar la estructura de las tablas de usuarios
-- Aplicar estos cambios a las tablas: administracion_campos, docentes_campos, facturacion_campos

-- Modificar tabla administracion_campos
ALTER TABLE administracion_campos 
-- Eliminar columna apellidos_nombres
DROP COLUMN apellidos_nombres,
-- Agregar nuevas columnas para nombres y apellidos
ADD COLUMN primer_nombre VARCHAR(50) NOT NULL AFTER numero,
ADD COLUMN primer_apellido VARCHAR(50) NOT NULL AFTER primer_nombre,
ADD COLUMN segundo_nombre VARCHAR(50) AFTER primer_apellido,
ADD COLUMN segundo_apellido VARCHAR(50) AFTER segundo_nombre,
-- Eliminar columnas de fechas de contrato
DROP COLUMN fecha_inicio_contrato,
DROP COLUMN fecha_fin_contrato,
-- Agregar nueva columna para fecha de contrato
ADD COLUMN fecha_contrato VARCHAR(100) AFTER numero_contrato_trabajo;

-- Modificar tabla docentes_campos
ALTER TABLE docentes_campos 
-- Eliminar columna apellidos_nombres
DROP COLUMN apellidos_nombres,
-- Agregar nuevas columnas para nombres y apellidos
ADD COLUMN primer_nombre VARCHAR(50) NOT NULL AFTER numero,
ADD COLUMN primer_apellido VARCHAR(50) NOT NULL AFTER primer_nombre,
ADD COLUMN segundo_nombre VARCHAR(50) AFTER primer_apellido,
ADD COLUMN segundo_apellido VARCHAR(50) AFTER segundo_nombre,
-- Eliminar columnas de fechas de contrato
DROP COLUMN fecha_inicio_contrato,
DROP COLUMN fecha_fin_contrato,
-- Agregar nueva columna para fecha de contrato
ADD COLUMN fecha_contrato VARCHAR(100) AFTER numero_contrato_trabajo;

-- Modificar tabla facturacion_campos
ALTER TABLE facturacion_campos 
-- Eliminar columna apellidos_nombres
DROP COLUMN apellidos_nombres,
-- Agregar nuevas columnas para nombres y apellidos
ADD COLUMN primer_nombre VARCHAR(50) NOT NULL AFTER numero,
ADD COLUMN primer_apellido VARCHAR(50) NOT NULL AFTER primer_nombre,
ADD COLUMN segundo_nombre VARCHAR(50) AFTER primer_apellido,
ADD COLUMN segundo_apellido VARCHAR(50) AFTER segundo_nombre,
-- Eliminar columnas de fechas de contrato
DROP COLUMN fecha_inicio_contrato,
DROP COLUMN fecha_fin_contrato,
-- Agregar nueva columna para fecha de contrato
ADD COLUMN fecha_contrato VARCHAR(100) AFTER numero_contrato_trabajo;

-- Nota: Los campos tiempo_dedicacion, relacion_iess y nacionalidad se mantendrán como VARCHAR
-- para permitir tanto valores predefinidos como valores personalizados según los requerimientos