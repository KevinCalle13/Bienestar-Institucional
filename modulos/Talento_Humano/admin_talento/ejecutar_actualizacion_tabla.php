<?php
// Script para ejecutar la actualización de la tabla solicitudes_permisos

require_once 'conexion.php';

try {
    // Leer el archivo SQL
    $sql_content = file_get_contents('actualizar_tabla_solicitudes_permisos.sql');
    
    // Dividir en comandos individuales
    $commands = explode(';', $sql_content);
    
    foreach ($commands as $command) {
        $command = trim($command);
        
        // Saltar comandos vacíos y comentarios
        if (empty($command) || strpos($command, '--') === 0 || strpos($command, 'USE') === 0) {
            continue;
        }
        
        echo "Ejecutando: " . substr($command, 0, 50) . "...\n";
        
        try {
            $pdo->exec($command);
            echo "✓ Comando ejecutado exitosamente\n";
        } catch (PDOException $e) {
            echo "✗ Error: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n=== Estructura actualizada de la tabla ===\n";
    $stmt = $pdo->query("DESCRIBE solicitudes_permisos");
    
    if ($stmt) {
        while ($row = $stmt->fetch()) {
            echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . " - " . $row['Default'] . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>