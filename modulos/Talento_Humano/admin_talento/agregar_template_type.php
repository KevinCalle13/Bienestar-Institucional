<?php
// Script simple para agregar la columna template_type

require_once 'conexion.php';

try {
    // Verificar si la columna ya existe
    $stmt = $pdo->query("SHOW COLUMNS FROM solicitudes_permisos LIKE 'template_type'");
    $exists = $stmt->fetch();
    
    if (!$exists) {
        echo "Agregando columna template_type...\n";
        $pdo->exec("ALTER TABLE solicitudes_permisos ADD COLUMN template_type VARCHAR(50) DEFAULT 'PERMISOS_TEMPLATE' AFTER motivo_permiso");
        echo "✓ Columna template_type agregada exitosamente\n";
    } else {
        echo "La columna template_type ya existe\n";
    }
    
    // Verificar la estructura actualizada
    echo "\n=== Columnas de la tabla ===\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM solicitudes_permisos");
    
    while ($row = $stmt->fetch()) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>