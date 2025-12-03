<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Verificar estructura de la tabla usuario
echo "<h3>Estructura de la tabla: usuario</h3>";
$result = $conexion->query("DESCRIBE usuario");
if ($result) {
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
} else {
    echo "La tabla usuario no existe<br>";
}

// Verificar si hay registros con periodo_academico no vacío
$sql = "SELECT id_usuario, primer_nombre, primer_apellido, periodo_academico FROM usuario WHERE periodo_academico IS NOT NULL AND periodo_academico != '' LIMIT 10";
$result = $conexion->query($sql);

echo "<h2>Usuarios con periodo_academico no vacío</h2>";

if ($result && $result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Periodo Académico</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id_usuario']) . "</td>";
        echo "<td>" . htmlspecialchars($row['primer_nombre'] . ' ' . $row['primer_apellido']) . "</td>";
        echo "<td>" . htmlspecialchars($row['periodo_academico']) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No se encontraron usuarios con periodo_academico definido.</p>";
}

// Verificar si hay registros con periodo_academico vacío o NULL
$sql = "SELECT id_usuario, primer_nombre, primer_apellido, periodo_academico FROM usuario WHERE periodo_academico IS NULL OR periodo_academico = '' LIMIT 10";
$result = $conexion->query($sql);

echo "<h2>Usuarios con periodo_academico vacío o NULL</h2>";

if ($result && $result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Periodo Académico</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id_usuario']) . "</td>";
        echo "<td>" . htmlspecialchars($row['primer_nombre'] . ' ' . $row['primer_apellido']) . "</td>";
        echo "<td>" . (is_null($row['periodo_academico']) ? 'NULL' : "'" . htmlspecialchars($row['periodo_academico']) . "'") . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No se encontraron usuarios con periodo_academico vacío o NULL.</p>";
}

$conexion->close();
?>