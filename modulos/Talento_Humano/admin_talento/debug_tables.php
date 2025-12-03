<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h2>Verificación de estructura de tablas</h2>";

// Verificar estructura de las tablas de campos
$tables = ['administracion_campos', 'docentes_campos', 'facturacion_campos'];
foreach ($tables as $table) {
    echo "<h3>Estructura de la tabla: $table</h3>";
    $result = $conexion->query("DESCRIBE $table");
    if ($result) {
        echo "<table border='1'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        $count = 0;
        while($row = $result->fetch_assoc()) {
            $count++;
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
        echo "<p><strong>Total de columnas: $count</strong></p>";
    } else {
        echo "La tabla $table no existe<br>";
    }
}

$conexion->close();
?>