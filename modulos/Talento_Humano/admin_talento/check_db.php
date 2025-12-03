<?php
// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Función para mostrar resultados en formato de tabla HTML
function mostrarTabla($resultado) {
    if (!$resultado || $resultado->num_rows == 0) {
        echo "<p>No se encontraron resultados</p>";
        return;
    }
    
    echo "<table border='1'>";
    
    // Encabezados
    echo "<tr>";
    $finfo = $resultado->fetch_fields();
    foreach ($finfo as $field) {
        echo "<th>" . htmlspecialchars($field->name) . "</th>";
    }
    echo "</tr>";
    
    // Datos
    while ($row = $resultado->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
        }
        echo "</tr>";
    }
    
    echo "</table>";
}

// Conectar a la base de datos
$conexion = conectarDB();

// Verificar la estructura de la tabla usuario
echo "<h2>Estructura de la tabla usuario:</h2>";
$query = "DESCRIBE usuario";
$resultado = $conexion->query($query);
if ($resultado) {
    mostrarTabla($resultado);
} else {
    echo "<p>Error al obtener la estructura de la tabla: " . $conexion->error . "</p>";
}

// Verificar índices en la tabla usuario
echo "<h2>Índices de la tabla usuario:</h2>";
$query = "SHOW INDEX FROM usuario";
$resultado = $conexion->query($query);
if ($resultado) {
    mostrarTabla($resultado);
} else {
    echo "<p>Error al obtener los índices de la tabla: " . $conexion->error . "</p>";
}

// Verificar si hay registros con ci_pass = 'a'
echo "<h2>Registros con ci_pass = 'a':</h2>";
$query = "SELECT * FROM usuario WHERE ci_pass = 'a'";
$resultado = $conexion->query($query);
if ($resultado) {
    if ($resultado->num_rows > 0) {
        echo "<p>Se encontraron " . $resultado->num_rows . " registros con ci_pass = 'a'</p>";
        mostrarTabla($resultado);
    } else {
        echo "<p>No se encontraron registros con ci_pass = 'a'</p>";
    }
} else {
    echo "<p>Error al buscar registros: " . $conexion->error . "</p>";
}

// Cerrar la conexión
$conexion->close();
?>