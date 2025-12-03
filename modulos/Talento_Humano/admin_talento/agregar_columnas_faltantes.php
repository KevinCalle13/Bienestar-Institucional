<?php
require_once 'config/db.php';

try {
    $conexion = conectarDB();
    
    // Lista de columnas que necesitamos agregar
    $columnas_agregar = [
        // Para permisos personales (PERMISOS2_TEMPLATE)
        "ADD COLUMN fecha_permiso DATE NULL",
        "ADD COLUMN hora_hora VARCHAR(100) NULL",
        
        // Para reemplazo docente (PERMISOS3_TEMPLATE)
        "ADD COLUMN tipo_solicitud VARCHAR(255) NULL",
        "ADD COLUMN fecha_reemplazo DATE NULL",
        "ADD COLUMN hora_inicio TIME NULL",
        "ADD COLUMN hora_final TIME NULL",
        "ADD COLUMN dias_afectados TEXT NULL",
        "ADD COLUMN aula_asignada VARCHAR(100) NULL",
        "ADD COLUMN nombre_reemplazo VARCHAR(255) NULL",
        "ADD COLUMN asignatura_domina TEXT NULL",
        "ADD COLUMN email_institucional VARCHAR(255) NULL",
        "ADD COLUMN telefono_reemplazo VARCHAR(20) NULL",
        "ADD COLUMN motivo_reemplazo TEXT NULL",
        "ADD COLUMN plan_compensacion TEXT NULL"
    ];
    
    echo "Agregando columnas faltantes a la tabla solicitudes_permisos...\n\n";
    
    foreach ($columnas_agregar as $columna) {
        $sql = "ALTER TABLE solicitudes_permisos " . $columna;
        
        try {
            if ($conexion->query($sql)) {
                echo "✓ Columna agregada: " . $columna . "\n";
            } else {
                echo "✗ Error al agregar: " . $columna . " - " . $conexion->error . "\n";
            }
        } catch (Exception $e) {
            // Si la columna ya existe, continuamos
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "- Columna ya existe: " . $columna . "\n";
            } else {
                echo "✗ Error: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n\nEstructura actualizada de la tabla:\n";
    $result = $conexion->query('DESCRIBE solicitudes_permisos');
    
    while($row = $result->fetch_assoc()) {
        echo $row['Field'] . " | " . $row['Type'] . "\n";
    }
    
    $conexion->close();
    echo "\n\nProceso completado.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>