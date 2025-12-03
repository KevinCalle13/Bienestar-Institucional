<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h2>Verificando estructura actual de la tabla usuario:</h2>";

// Verificar estructura actual
$result = $conexion->query("DESCRIBE usuario");
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    $campos_existentes = [];
    while($row = $result->fetch_assoc()) {
        $campos_existentes[] = $row['Field'];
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
    
    // Verificar si la columna contraseña ya existe
    if (in_array('contrasena', $campos_existentes)) {
        echo "<p style='color: orange;'>La columna 'contrasena' ya existe en la tabla usuario.</p>";
    } else {
        echo "<h3>Agregando columna 'contrasena' a la tabla usuario:</h3>";
        
        // Agregar la columna contraseña al final de la tabla
        $sql_agregar = "ALTER TABLE usuario ADD COLUMN contrasena VARCHAR(255) NULL";
        
        if ($conexion->query($sql_agregar) === TRUE) {
            echo "<p style='color: green;'>Columna 'contrasena' agregada exitosamente.</p>";
            
            // Verificar la nueva estructura
            echo "<h3>Nueva estructura de la tabla usuario:</h3>";
            $result_nuevo = $conexion->query("DESCRIBE usuario");
            if ($result_nuevo) {
                echo "<table border='1'>";
                echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
                while($row = $result_nuevo->fetch_assoc()) {
                    $estilo = ($row['Field'] == 'contrasena') ? 'background-color: #90EE90;' : '';
                    echo "<tr style='$estilo'>";
                    echo "<td>" . $row['Field'] . "</td>";
                    echo "<td>" . $row['Type'] . "</td>";
                    echo "<td>" . $row['Null'] . "</td>";
                    echo "<td>" . $row['Key'] . "</td>";
                    echo "<td>" . $row['Default'] . "</td>";
                    echo "<td>" . $row['Extra'] . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        } else {
            echo "<p style='color: red;'>Error al agregar la columna: " . $conexion->error . "</p>";
        }
    }
} else {
    echo "<p style='color: red;'>Error al obtener la estructura de la tabla: " . $conexion->error . "</p>";
}

$conexion->close();
?>