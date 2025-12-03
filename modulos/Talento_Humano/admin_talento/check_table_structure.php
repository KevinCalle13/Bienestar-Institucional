<?php
require_once 'config/db.php';

try {
    $conexion = conectarDB();
    $result = $conexion->query('DESCRIBE solicitudes_permisos');
    
    echo "<h2>Estructura de la tabla solicitudes_permisos:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    $conexion->close();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>