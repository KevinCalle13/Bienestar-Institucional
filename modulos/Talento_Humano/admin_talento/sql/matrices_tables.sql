-- Script SQL para crear las tablas necesarias para la gestión de matrices

-- Tabla para almacenar las matrices
CREATE TABLE IF NOT EXISTS matrices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla para almacenar los campos de cada matriz
CREATE TABLE IF NOT EXISTS campos_matriz (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matriz_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (matriz_id) REFERENCES matrices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar algunas matrices de ejemplo
INSERT INTO matrices (nombre) VALUES ('Cuenca'), ('Girón'), ('Gualaceo');

-- Insertar algunos campos de ejemplo para cada matriz
INSERT INTO campos_matriz (matriz_id, nombre) VALUES 
(1, 'Administración'),
(1, 'Docentes'),
(1, 'Facturación'),
(2, 'Administración'),
(2, 'Docentes'),
(2, 'Facturación'),
(3, 'Administración'),
(3, 'Docentes'),
(3, 'Facturación');