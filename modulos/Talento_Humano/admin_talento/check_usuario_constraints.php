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

// Verificar índices y restricciones de la tabla usuario
echo "<h3>Índices y restricciones de la tabla: usuario</h3>";
$result = $conexion->query("SHOW INDEX FROM usuario");
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>Table</th><th>Non_unique</th><th>Key_name</th><th>Seq_in_index</th><th>Column_name</th><th>Collation</th><th>Cardinality</th><th>Sub_part</th><th>Packed</th><th>Null</th><th>Index_type</th><th>Comment</th><th>Index_comment</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Table'] . "</td>";
        echo "<td>" . $row['Non_unique'] . "</td>";
        echo "<td>" . $row['Key_name'] . "</td>";
        echo "<td>" . $row['Seq_in_index'] . "</td>";
        echo "<td>" . $row['Column_name'] . "</td>";
        echo "<td>" . $row['Collation'] . "</td>";
        echo "<td>" . $row['Cardinality'] . "</td>";
        echo "<td>" . ($row['Sub_part'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['Packed'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Index_type'] . "</td>";
        echo "<td>" . ($row['Comment'] ?? '') . "</td>";
        echo "<td>" . ($row['Index_comment'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No se pudieron obtener los índices de la tabla usuario<br>";
}

// Verificar si existe alguna columna llamada 'cedula'
echo "<h3>Verificación de columna 'cedula'</h3>";
$result = $conexion->query("SHOW COLUMNS FROM usuario LIKE 'cedula'");
if ($result && $result->num_rows > 0) {
    echo "La columna 'cedula' existe en la tabla usuario<br>";
} else {
    echo "La columna 'cedula' NO existe en la tabla usuario<br>";
}

// Verificar si hay registros con ci_pass = 'a'
echo "<h3>Verificación de registros con ci_pass = 'a'</h3>";
$result = $conexion->query("SELECT * FROM usuario WHERE ci_pass = 'a'");
if ($result) {
    if ($result->num_rows > 0) {
        echo "Se encontraron " . $result->num_rows . " registros con ci_pass = 'a'<br>";
        echo "<table border='1'>";
        echo "<tr>";
        $fields = $result->fetch_fields();
        foreach ($fields as $field) {
            echo "<th>" . $field->name . "</th>";
        }
        echo "</tr>";
        
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . $value . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No se encontraron registros con ci_pass = 'a'<br>";
    }
} else {
    echo "Error al buscar registros: " . $conexion->error . "<br>";
}

$conexion->close();
?>