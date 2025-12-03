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

// Verificar índices en la tabla usuario
echo "<h2>Índices actuales de la tabla usuario:</h2>";
$query = "SHOW INDEX FROM usuario";
$resultado = $conexion->query($query);
if ($resultado) {
    mostrarTabla($resultado);
} else {
    echo "<p>Error al obtener los índices de la tabla: " . $conexion->error . "</p>";
}

// Verificar si existe el índice UNIQUE en ci_pass
$query = "SHOW INDEX FROM usuario WHERE Column_name = 'ci_pass' AND Non_unique = 0";
$resultado = $conexion->query($query);

if ($resultado && $resultado->num_rows > 0) {
    echo "<h3>Se encontró una restricción UNIQUE en el campo ci_pass</h3>";
    
    // Mostrar el nombre del índice
    $row = $resultado->fetch_assoc();
    $nombre_indice = $row['Key_name'];
    
    echo "<p>Nombre del índice: " . htmlspecialchars($nombre_indice) . "</p>";
    
    // Formulario para eliminar la restricción UNIQUE
    echo "<form method='post' action=''>";
    echo "<input type='hidden' name='accion' value='eliminar_unique'>";
    echo "<input type='hidden' name='nombre_indice' value='" . htmlspecialchars($nombre_indice) . "'>";
    echo "<p><button type='submit'>Eliminar restricción UNIQUE de ci_pass</button></p>";
    echo "</form>";
} else {
    echo "<h3>No se encontró una restricción UNIQUE en el campo ci_pass</h3>";
}

// Procesar la eliminación de la restricción UNIQUE si se envió el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'eliminar_unique') {
    $nombre_indice = $_POST['nombre_indice'];
    
    // Eliminar el índice
    $query = "ALTER TABLE usuario DROP INDEX `" . $conexion->real_escape_string($nombre_indice) . "`";
    
    if ($conexion->query($query)) {
        echo "<h3 style='color:green'>¡La restricción UNIQUE ha sido eliminada con éxito!</h3>";
        
        // Mostrar los índices actualizados
        echo "<h3>Índices actualizados de la tabla usuario:</h3>";
        $query = "SHOW INDEX FROM usuario";
        $resultado = $conexion->query($query);
        if ($resultado) {
            mostrarTabla($resultado);
        }
    } else {
        echo "<h3 style='color:red'>Error al eliminar la restricción UNIQUE: " . $conexion->error . "</h3>";
    }
}

// Cerrar la conexión
$conexion->close();
?>