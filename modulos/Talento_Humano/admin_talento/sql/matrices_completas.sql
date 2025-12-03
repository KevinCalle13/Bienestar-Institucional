-- Script SQL para crear la estructura completa de gestión de matrices
-- Incluye tablas para matrices, campos e información adicional

-- Tabla para almacenar las matrices
CREATE TABLE IF NOT EXISTS matrices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    ubicacion VARCHAR(200),
    activa BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla para almacenar los campos de cada matriz
CREATE TABLE IF NOT EXISTS campos_matriz (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matriz_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    tipo_campo ENUM('texto', 'numero', 'fecha', 'email', 'telefono', 'select') DEFAULT 'texto',
    requerido BOOLEAN DEFAULT FALSE,
    orden INT DEFAULT 0,
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (matriz_id) REFERENCES matrices(id) ON DELETE CASCADE,
    INDEX idx_matriz_orden (matriz_id, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla para almacenar información adicional de las matrices (cuadros de información)
CREATE TABLE IF NOT EXISTS informacion_matrices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matriz_id INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    contenido TEXT,
    tipo ENUM('informacion', 'instruccion', 'advertencia', 'nota') DEFAULT 'informacion',
    posicion ENUM('superior', 'inferior', 'lateral') DEFAULT 'superior',
    orden INT DEFAULT 0,
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (matriz_id) REFERENCES matrices(id) ON DELETE CASCADE,
    INDEX idx_matriz_posicion_orden (matriz_id, posicion, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar matrices de ejemplo si no existen
INSERT IGNORE INTO matrices (nombre, descripcion, ubicacion) VALUES 
('Cuenca', 'Matriz principal de la ciudad de Cuenca', 'Cuenca, Azuay'),
('Girón', 'Matriz de la ciudad de Girón', 'Girón, Azuay'),
('Gualaceo', 'Matriz de la ciudad de Gualaceo', 'Gualaceo, Azuay');

-- Insertar campos de ejemplo para cada matriz
INSERT IGNORE INTO campos_matriz (matriz_id, nombre, tipo_campo, requerido, orden) VALUES 
-- Campos para Cuenca (ID 1)
(1, 'Administración', 'texto', true, 1),
(1, 'Docentes', 'texto', true, 2),
(1, 'Facturación', 'texto', true, 3),
-- Campos para Girón (ID 2)
(2, 'Administración', 'texto', true, 1),
(2, 'Docentes', 'texto', true, 2),
(2, 'Facturación', 'texto', true, 3),
-- Campos para Gualaceo (ID 3)
(3, 'Administración', 'texto', true, 1),
(3, 'Docentes', 'texto', true, 2),
(3, 'Facturación', 'texto', true, 3);

-- Insertar información de ejemplo
INSERT IGNORE INTO informacion_matrices (matriz_id, titulo, contenido, tipo, posicion, orden) VALUES 
(1, 'Información General', 'Esta es la matriz principal de Cuenca. Aquí se gestionan todos los registros del personal administrativo, docente y de facturación.', 'informacion', 'superior', 1),
(1, 'Instrucciones de Uso', 'Para registrar un nuevo usuario, complete todos los campos obligatorios y seleccione la categoría correspondiente.', 'instruccion', 'superior', 2),
(2, 'Información General', 'Matriz de Girón - Gestión de personal local', 'informacion', 'superior', 1),
(3, 'Información General', 'Matriz de Gualaceo - Gestión de personal local', 'informacion', 'superior', 1);