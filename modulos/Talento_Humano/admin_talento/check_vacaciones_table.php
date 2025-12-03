<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conn = conectarDB();

// Verificar la estructura de la tabla
$result = $conn->query('DESCRIBE solicitudes_vacaciones');

echo "<h2>Estructura de la tabla solicitudes_vacaciones</h2>";
echo "<table border='1'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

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

// Verificar los datos en la tabla
$result = $conn->query('SELECT * FROM solicitudes_vacaciones');

echo "<h2>Datos en la tabla solicitudes_vacaciones</h2>";

if ($result->num_rows > 0) {
    echo "<table border='1'>";
    
    // Encabezados de la tabla
    $firstRow = $result->fetch_assoc();
    $result->data_seek(0); // Volver al principio
    
    echo "<tr>";
    foreach (array_keys($firstRow) as $column) {
        echo "<th>{$column}</th>";
    }
    echo "</tr>";
    
    // Datos
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . (is_null($value) ? "NULL" : htmlspecialchars($value)) . "</td>";
        }
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No hay datos en la tabla.</p>";
}

$conn->close();
?>