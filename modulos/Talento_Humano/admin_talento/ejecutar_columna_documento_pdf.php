<?php
// Script para ejecutar la actualización de la tabla solicitudes_permisos
// Agregar columna documento_pdf

require_once 'conexion.php';

try {
    // Leer el archivo SQL
    $sql_content = file_get_contents('agregar_columna_documento_pdf.sql');
    
    if ($sql_content === false) {
        throw new Exception('No se pudo leer el archivo SQL');
    }
    
    // Dividir en consultas individuales
    $queries = explode(';', $sql_content);
    
    echo "Ejecutando actualización de la tabla solicitudes_permisos...\n";
    
    foreach ($queries as $query) {
        $query = trim($query);
        
        // Saltar consultas vacías y comentarios
        if (empty($query) || strpos($query, '--') === 0 || strpos($query, 'USE') === 0) {
            continue;
        }
        
        echo "Ejecutando: " . substr($query, 0, 50) . "...\n";
        
        if ($conexion->query($query) === TRUE) {
            echo "✓ Consulta ejecutada correctamente\n";
        } else {
            // Si es error de columna duplicada, no es crítico
            if (strpos($conexion->error, 'Duplicate column name') !== false) {
                echo "⚠ Columna ya existe: " . $conexion->error . "\n";
            } else {
                throw new Exception('Error en la consulta: ' . $conexion->error);
            }
        }
    }
    
    echo "\n✓ Actualización completada exitosamente\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
} finally {
    if (isset($conexion)) {
        $conexion->close();
    }
}
?>