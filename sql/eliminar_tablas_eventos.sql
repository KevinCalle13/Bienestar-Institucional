USE sgi_inan;

-- Primero eliminar las tablas dependientes (con claves foráneas)
DROP TABLE IF EXISTS asistencias;
DROP TABLE IF EXISTS eventos_asistencia;
DROP TABLE IF EXISTS imagenes_eventos_inan;
DROP TABLE IF EXISTS imagenes_eventos;

-- Luego eliminar las tablas principales
DROP TABLE IF EXISTS eventos_inan;
DROP TABLE IF EXISTS eventos;