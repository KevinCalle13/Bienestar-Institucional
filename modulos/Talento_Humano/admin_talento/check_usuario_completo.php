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

// Mostrar todos los registros de la tabla usuario
echo "<h2>Todos los registros de la tabla usuario:</h2>";
$query = "SELECT * FROM usuario";
$resultado = $conexion->query($query);
if ($resultado) {
    mostrarTabla($resultado);
} else {
    echo "<p>Error al obtener los registros: " . $conexion->error . "</p>";
}

// Verificar si existe la tabla administracion
echo "<h2>Verificando tabla administracion:</h2>";
$query = "SHOW TABLES LIKE 'administracion'";
$resultado = $conexion->query($query);
if ($resultado && $resultado->num_rows > 0) {
    echo "<p>La tabla administracion existe</p>";
    
    // Mostrar estructura de la tabla administracion
    echo "<h3>Estructura de la tabla administracion:</h3>";
    $query = "DESCRIBE administracion";
    $resultado = $conexion->query($query);
    if ($resultado) {
        mostrarTabla($resultado);
    } else {
        echo "<p>Error al obtener la estructura de la tabla: " . $conexion->error . "</p>";
    }
    
    // Mostrar registros de la tabla administracion
    echo "<h3>Registros de la tabla administracion:</h3>";
    $query = "SELECT * FROM administracion";
    $resultado = $conexion->query($query);
    if ($resultado) {
        mostrarTabla($resultado);
    } else {
        echo "<p>Error al obtener los registros: " . $conexion->error . "</p>";
    }
} else {
    echo "<p>La tabla administracion no existe</p>";
}

// Listar todas las tablas de la base de datos
echo "<h2>Todas las tablas de la base de datos:</h2>";
$query = "SHOW TABLES";
$resultado = $conexion->query($query);
if ($resultado) {
    echo "<ul>";
    while ($row = $resultado->fetch_row()) {
        echo "<li>" . htmlspecialchars($row[0]) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>Error al obtener las tablas: " . $conexion->error . "</p>";
}

// Cerrar la conexión
$conexion->close();
?>