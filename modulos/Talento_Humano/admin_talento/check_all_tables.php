<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Obtener todas las tablas de la base de datos
echo "<h3>Tablas en la base de datos</h3>";
$result = $conexion->query("SHOW TABLES");
if ($result) {
    echo "<ul>";
    while($row = $result->fetch_row()) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
} else {
    echo "Error al obtener las tablas: " . $conexion->error . "<br>";
}

// Buscar columnas llamadas 'cedula' en todas las tablas
echo "<h3>Búsqueda de columnas llamadas 'cedula' en todas las tablas</h3>";
$result = $conexion->query("SHOW TABLES");
if ($result) {
    $found = false;
    while($row = $result->fetch_row()) {
        $table = $row[0];
        $columns = $conexion->query("SHOW COLUMNS FROM `$table` LIKE 'cedula'");
        if ($columns && $columns->num_rows > 0) {
            echo "La tabla '$table' tiene una columna llamada 'cedula'<br>";
            $found = true;
        }
    }
    if (!$found) {
        echo "No se encontraron columnas llamadas 'cedula' en ninguna tabla<br>";
    }
} else {
    echo "Error al obtener las tablas: " . $conexion->error . "<br>";
}

// Buscar columnas llamadas 'ci_pass' en todas las tablas
echo "<h3>Búsqueda de columnas llamadas 'ci_pass' en todas las tablas</h3>";
$result = $conexion->query("SHOW TABLES");
if ($result) {
    $found = false;
    while($row = $result->fetch_row()) {
        $table = $row[0];
        $columns = $conexion->query("SHOW COLUMNS FROM `$table` LIKE 'ci_pass'");
        if ($columns && $columns->num_rows > 0) {
            echo "La tabla '$table' tiene una columna llamada 'ci_pass'<br>";
            $found = true;
            
            // Verificar si hay índices en esta columna
            $indices = $conexion->query("SHOW INDEX FROM `$table` WHERE Column_name = 'ci_pass'");
            if ($indices && $indices->num_rows > 0) {
                echo "<ul>";
                while($index = $indices->fetch_assoc()) {
                    echo "<li>Índice: " . $index['Key_name'] . ", Tipo: " . ($index['Non_unique'] == 0 ? 'UNIQUE' : 'INDEX') . "</li>";
                }
                echo "</ul>";
            } else {
                echo "No hay índices en la columna 'ci_pass' de la tabla '$table'<br>";
            }
        }
    }
    if (!$found) {
        echo "No se encontraron columnas llamadas 'ci_pass' en ninguna tabla<br>";
    }
} else {
    echo "Error al obtener las tablas: " . $conexion->error . "<br>";
}

$conexion->close();
?>