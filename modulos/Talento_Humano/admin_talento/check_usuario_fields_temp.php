<?php
require_once 'config/db.php';

// Consultar estructura de la tabla usuario
$result = $conn->query('DESCRIBE usuario');

if ($result) {
    echo "<h2>Estructura de la tabla usuario</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Predeterminado</th><th>Extra</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "Error al consultar la estructura: " . $conn->error;
}

// Consultar estructura de la tabla solicitudes_vacaciones
$result2 = $conn->query('DESCRIBE solicitudes_vacaciones');

if ($result2) {
    echo "<h2>Estructura de la tabla solicitudes_vacaciones</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Predeterminado</th><th>Extra</th></tr>";
    
    while ($row = $result2->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "Error al consultar la estructura: " . $conn->error;
}

// Cerrar conexión
$conn->close();
?>