<?php
require_once 'config/db.php';

try {
    $conexion = conectarDB();
    
    // Leer el archivo SQL
    $sql = file_get_contents('crear_tabla_solicitudes_vacaciones.sql');
    
    // Dividir en consultas individuales
    $consultas = explode(';', $sql);
    
    foreach ($consultas as $consulta) {
        $consulta = trim($consulta);
        if (!empty($consulta) && !preg_match('/^--/', $consulta) && !preg_match('/^USE/', $consulta)) {
            echo "Ejecutando: " . substr($consulta, 0, 50) . "...\n";
            $resultado = $conexion->query($consulta);
            if ($resultado) {
                echo "✓ Consulta ejecutada exitosamente\n";
            } else {
                echo "✗ Error: " . $conexion->error . "\n";
            }
        }
    }
    
    echo "\n=== Verificando estructura de la tabla ===\n";
    $result = $conexion->query('DESCRIBE solicitudes_vacaciones');
    
    if ($result) {
        echo "Estructura de la tabla solicitudes_vacaciones:\n";
        echo "Campo | Tipo | Null | Key | Default | Extra\n";
        echo "------|------|------|-----|---------|------\n";
        
        while($row = $result->fetch_assoc()) {
            echo $row['Field'] . " | " . $row['Type'] . " | " . $row['Null'] . " | " . $row['Key'] . " | " . $row['Default'] . " | " . $row['Extra'] . "\n";
        }
    } else {
        echo "Error al verificar la estructura: " . $conexion->error . "\n";
    }
    
    $conexion->close();
    echo "\n=== Proceso completado ===\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>