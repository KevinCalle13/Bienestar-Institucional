<?php
// Script para verificar la estructura de la tabla usuario y mostrar datos del usuario
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Configurar respuesta HTML
header('Content-Type: text/html; charset=UTF-8');

// Consultar la estructura de la tabla usuario
$query = "DESCRIBE usuario";
$result = $conexion->query($query);

echo "<h2>Estructura de la Tabla Usuario</h2>";
echo "<table border='1'>";
echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

while ($row = $result->fetch_assoc()) {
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

// Consultar datos del usuario con ID 20
$id_usuario = 20;
$sql = "SELECT * FROM usuario WHERE id_usuario = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    echo "<h2>Datos del Usuario con ID $id_usuario</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Valor</th></tr>";
    
    foreach ($user as $field => $value) {
        echo "<tr>";
        echo "<td>" . $field . "</td>";
        echo "<td>" . $value . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No se encontró ningún usuario con ID $id_usuario</p>";
}

// Cerrar la conexión
$conexion->close();
?>