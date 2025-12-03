-- Script SQL para crear las tablas necesarias para las nuevas secciones
-- OFERTA LABORAL y EVALUACIÓN DOCENTE

-- Tabla para ofertas laborales
CREATE TABLE IF NOT EXISTS ofertas_laborales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    fecha_publicacion DATE NOT NULL,
    detalles TEXT NOT NULL,
    imagen VARCHAR(255) DEFAULT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo BOOLEAN DEFAULT TRUE
);

-- Tabla para cuestionarios de evaluación docente
CREATE TABLE IF NOT EXISTS cuestionarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo BOOLEAN DEFAULT TRUE
);

-- Tabla para preguntas de los cuestionarios
CREATE TABLE IF NOT EXISTS preguntas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cuestionario_id INT NOT NULL,
    pregunta TEXT NOT NULL,
    orden INT NOT NULL,
    FOREIGN KEY (cuestionario_id) REFERENCES cuestionarios(id) ON DELETE CASCADE
);

-- Tabla para opciones de respuesta de las preguntas
CREATE TABLE IF NOT EXISTS opciones_respuesta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pregunta_id INT NOT NULL,
    opcion TEXT NOT NULL,
    valor INT NOT NULL,
    FOREIGN KEY (pregunta_id) REFERENCES preguntas(id) ON DELETE CASCADE
);

-- Tabla para respuestas de evaluaciones (opcional, para futuras funcionalidades)
CREATE TABLE IF NOT EXISTS respuestas_evaluacion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cuestionario_id INT NOT NULL,
    pregunta_id INT NOT NULL,
    opcion_id INT NOT NULL,
    usuario_evaluado_id INT DEFAULT NULL,
    usuario_evaluador_id INT DEFAULT NULL,
    fecha_respuesta TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cuestionario_id) REFERENCES cuestionarios(id) ON DELETE CASCADE,
    FOREIGN KEY (pregunta_id) REFERENCES preguntas(id) ON DELETE CASCADE,
    FOREIGN KEY (opcion_id) REFERENCES opciones_respuesta(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_evaluado_id) REFERENCES usuario(id_usuario) ON DELETE SET NULL,
    FOREIGN KEY (usuario_evaluador_id) REFERENCES usuario(id_usuario) ON DELETE SET NULL
);

-- Índices para mejorar el rendimiento
CREATE INDEX idx_ofertas_fecha ON ofertas_laborales(fecha_publicacion);
CREATE INDEX idx_ofertas_activo ON ofertas_laborales(activo);
CREATE INDEX idx_cuestionarios_fecha ON cuestionarios(fecha_creacion);
CREATE INDEX idx_cuestionarios_activo ON cuestionarios(activo);
CREATE INDEX idx_preguntas_cuestionario ON preguntas(cuestionario_id);
CREATE INDEX idx_preguntas_orden ON preguntas(orden);
CREATE INDEX idx_opciones_pregunta ON opciones_respuesta(pregunta_id);
CREATE INDEX idx_respuestas_cuestionario ON respuestas_evaluacion(cuestionario_id);
CREATE INDEX idx_respuestas_fecha ON respuestas_evaluacion(fecha_respuesta);

-- Insertar datos de ejemplo para ofertas laborales
INSERT INTO ofertas_laborales (titulo, fecha_publicacion, detalles) VALUES 
('Docente de Programación', '2025-01-20', 'Se requiere docente con experiencia en programación para dictar clases de desarrollo web y aplicaciones móviles. Requisitos: Título en Ingeniería en Sistemas o afines, mínimo 2 años de experiencia docente, conocimientos en JavaScript, PHP, Python.'),
('Coordinador Académico', '2025-01-22', 'Buscamos coordinador académico para supervisar programas de tecnología. Requisitos: Título de cuarto nivel, experiencia en gestión académica, liderazgo de equipos, conocimiento en planificación curricular.'),
('Asistente Administrativo', '2025-01-25', 'Se necesita asistente administrativo para el área de talento humano. Funciones: manejo de documentación, atención al público, apoyo en procesos de selección. Requisitos: Título en Administración o afines, manejo de Office, excelente comunicación.');

-- Insertar datos de ejemplo para cuestionarios
INSERT INTO cuestionarios (titulo, descripcion) VALUES 
('Evaluación Docente Semestre 2025-1', 'Cuestionario para evaluar el desempeño docente durante el primer semestre del año 2025. Incluye aspectos pedagógicos, metodológicos y de relación con estudiantes.'),
('Autoevaluación Institucional', 'Cuestionario de autoevaluación para el personal docente y administrativo sobre el clima laboral y satisfacción institucional.');

-- Insertar preguntas de ejemplo para el primer cuestionario
INSERT INTO preguntas (cuestionario_id, pregunta, orden) VALUES 
(1, '¿Cómo califica la preparación de las clases por parte del docente?', 1),
(1, '¿El docente utiliza metodologías didácticas apropiadas?', 2),
(1, '¿La comunicación del docente con los estudiantes es efectiva?', 3),
(1, '¿El docente demuestra dominio de la materia que enseña?', 4);

-- Insertar opciones de respuesta para las preguntas
INSERT INTO opciones_respuesta (pregunta_id, opcion, valor) VALUES 
-- Pregunta 1
(1, 'Excelente', 5),
(1, 'Muy bueno', 4),
(1, 'Bueno', 3),
(1, 'Regular', 2),
(1, 'Deficiente', 1),
-- Pregunta 2
(2, 'Siempre', 5),
(2, 'Frecuentemente', 4),
(2, 'A veces', 3),
(2, 'Raramente', 2),
(2, 'Nunca', 1),
-- Pregunta 3
(3, 'Muy efectiva', 5),
(3, 'Efectiva', 4),
(3, 'Moderadamente efectiva', 3),
(3, 'Poco efectiva', 2),
(3, 'Inefectiva', 1),
-- Pregunta 4
(4, 'Excelente dominio', 5),
(4, 'Buen dominio', 4),
(4, 'Dominio aceptable', 3),
(4, 'Dominio limitado', 2),
(4, 'Sin dominio', 1);

-- Insertar preguntas para el segundo cuestionario
INSERT INTO preguntas (cuestionario_id, pregunta, orden) VALUES 
(2, '¿Cómo califica el ambiente laboral en la institución?', 1),
(2, '¿Se siente satisfecho con su trabajo actual?', 2),
(2, '¿Considera que tiene oportunidades de crecimiento profesional?', 3);

-- Insertar opciones para el segundo cuestionario
INSERT INTO opciones_respuesta (pregunta_id, opcion, valor) VALUES 
-- Pregunta 5
(5, 'Excelente', 5),
(5, 'Muy bueno', 4),
(5, 'Bueno', 3),
(5, 'Regular', 2),
(5, 'Malo', 1),
-- Pregunta 6
(6, 'Muy satisfecho', 5),
(6, 'Satisfecho', 4),
(6, 'Neutral', 3),
(6, 'Insatisfecho', 2),
(6, 'Muy insatisfecho', 1),
-- Pregunta 7
(7, 'Muchas oportunidades', 5),
(7, 'Algunas oportunidades', 4),
(7, 'Pocas oportunidades', 3),
(7, 'Muy pocas oportunidades', 2),
(7, 'Ninguna oportunidad', 1);