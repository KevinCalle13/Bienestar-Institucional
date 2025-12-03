<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config/db.php';

// Establecer conexión a la base de datos
$conn = conectarDB();

// Verificar la estructura de la tabla usuario
$sql = "DESCRIBE usuario";
$result = $conn->query($sql);

// Verificar si la columna fecha_ingreso ya existe
$columnaExiste = false;

echo "<h2>Estructura de la tabla usuario</h2>";
echo "<table border='1'>";
echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Predeterminado</th><th>Extra</th></tr>";

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
        
        if ($row['Field'] == 'fecha_ingreso') {
            $columnaExiste = true;
        }
    }
}

echo "</table>";

// Si la columna no existe, agregarla
if (!$columnaExiste) {
    echo "<h3>La columna 'fecha_ingreso' no existe. Agregando...</h3>";
    
    $sqlAgregar = "ALTER TABLE usuario ADD COLUMN fecha_ingreso DATE NULL AFTER fecha_contrato";
    
    if ($conn->query($sqlAgregar) === TRUE) {
        echo "<p style='color:green'>Columna 'fecha_ingreso' agregada correctamente.</p>";
    } else {
        echo "<p style='color:red'>Error al agregar la columna: " . $conn->error . "</p>";
    }
} else {
    echo "<h3>La columna 'fecha_ingreso' ya existe en la tabla.</h3>";
}

$conn->close();
?>