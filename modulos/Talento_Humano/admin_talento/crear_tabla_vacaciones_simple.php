<?php
require_once 'config/db.php';

try {
    $conexion = conectarDB();
    
    // Crear tabla solicitudes_vacaciones
    $sql = "CREATE TABLE IF NOT EXISTS solicitudes_vacaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_usuario INT NOT NULL,
        
        -- Datos del solicitante
        nombre_completo VARCHAR(255) NOT NULL,
        coordinacion_asignatura VARCHAR(255),
        cedula_identidad VARCHAR(20),
        telefono_contacto VARCHAR(20),
        periodo_academico VARCHAR(100),
        
        -- Detalle de la solicitud de vacaciones
        direccion_solicitud VARCHAR(500),
        correo_electronico VARCHAR(255),
        fecha_solicitud DATE,
        puesto VARCHAR(255),
        tipo_sucursal VARCHAR(255),
        fecha_inicio_vacaciones DATE NOT NULL,
        fecha_final_vacaciones DATE NOT NULL,
        total_dias_vacaciones INT,
        fecha_regreso_vacaciones DATE,
        
        -- Campos de control
        estado ENUM('pendiente', 'aprobado', 'no-aprobado') DEFAULT 'pendiente',
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        documento_pdf VARCHAR(500) NULL,
        
        -- Clave foránea
        FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
    )";
    
    echo "Creando tabla solicitudes_vacaciones...\n";
    $resultado = $conexion->query($sql);
    
    if ($resultado) {
        echo "✓ Tabla solicitudes_vacaciones creada exitosamente\n";
        
        // Verificar estructura
        echo "\n=== Verificando estructura de la tabla ===\n";
        $result = $conexion->query('DESCRIBE solicitudes_vacaciones');
        
        if ($result) {
            echo "Estructura de la tabla solicitudes_vacaciones:\n";
            echo "Campo | Tipo | Null | Key | Default | Extra\n";
            echo "------|------|------|-----|---------|------\n";
            
            while($row = $result->fetch_assoc()) {
                echo $row['Field'] . " | " . $row['Type'] . " | " . $row['Null'] . " | " . $row['Key'] . " | " . $row['Default'] . " | " . $row['Extra'] . "\n";
            }
        }
    } else {
        echo "✗ Error al crear la tabla: " . $conexion->error . "\n";
    }
    
    $conexion->close();
    echo "\n=== Proceso completado ===\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>