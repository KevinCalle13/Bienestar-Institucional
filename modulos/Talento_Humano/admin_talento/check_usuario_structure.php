<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Verificar la estructura de la tabla usuario
$query = "SHOW CREATE TABLE usuario";
$resultado = $conexion->query($query);

if ($resultado) {
    $row = $resultado->fetch_assoc();
    echo "<h2>Estructura de la tabla usuario:</h2>";
    echo "<pre>" . htmlspecialchars($row['Create Table']) . "</pre>";
} else {
    echo "<p>Error al obtener la estructura de la tabla: " . $conexion->error . "</p>";
}

// Verificar si hay registros con ci_pass = 'a'
$query = "SELECT * FROM usuario WHERE ci_pass = 'a'";
$resultado = $conexion->query($query);

echo "<h2>Registros con ci_pass = 'a':</h2>";
if ($resultado && $resultado->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr>";
    
    // Obtener los nombres de las columnas
    $finfo = $resultado->fetch_fields();
    foreach ($finfo as $field) {
        echo "<th>" . htmlspecialchars($field->name) . "</th>";
    }
    echo "</tr>";
    
    // Mostrar los datos
    while ($row = $resultado->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No se encontraron registros con ci_pass = 'a'</p>";
}

// Cerrar la conexión
$conexion->close();
?>