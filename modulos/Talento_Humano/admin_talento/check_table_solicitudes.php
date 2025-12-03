<?php
require_once 'config/db.php';

try {
    $conn = conectarDB();
    $result = $conn->query('DESCRIBE solicitudes_permisos');
    
    echo "Estructura de la tabla solicitudes_permisos:\n";
    echo "Campo - Tipo\n";
    echo "===================\n";
    
    while($row = $result->fetch_assoc()) {
        echo $row['Field'] . ' - ' . $row['Type'] . "\n";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>