<?php
require_once 'config/db.php';

try {
    $conexion = conectarDB();
    $result = $conexion->query('DESCRIBE solicitudes_permisos');
    
    echo "Estructura de la tabla solicitudes_permisos:\n";
    echo "Campo | Tipo | Null | Key | Default | Extra\n";
    echo "------|------|------|-----|---------|------\n";
    
    while($row = $result->fetch_assoc()) {
        echo $row['Field'] . " | " . $row['Type'] . " | " . $row['Null'] . " | " . $row['Key'] . " | " . $row['Default'] . " | " . $row['Extra'] . "\n";
    }
    
    $conexion->close();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>