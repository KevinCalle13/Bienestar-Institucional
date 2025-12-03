<?php
require_once 'config/db.php';

try {
    $conn = conectarDB();
    
    // Verificar si la columna ya existe
    $result = $conn->query("SHOW COLUMNS FROM solicitudes_permisos LIKE 'documento_pdf'");
    
    if ($result->num_rows == 0) {
        // La columna no existe, agregarla
        $sql = "ALTER TABLE solicitudes_permisos ADD COLUMN documento_pdf VARCHAR(500) NULL";
        
        if ($conn->query($sql)) {
            echo "Columna documento_pdf agregada exitosamente\n";
        } else {
            echo "Error al agregar la columna: " . $conn->error . "\n";
        }
    } else {
        echo "La columna documento_pdf ya existe\n";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>