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
echo "<h2>Estructura actual de la tabla usuario:</h2>";
$query = "DESCRIBE usuario";
$resultado = $conexion->query($query);
if ($resultado) {
    mostrarTabla($resultado);
} else {
    echo "<p>Error al obtener la estructura de la tabla: " . $conexion->error . "</p>";
}

// Verificar si existe la columna numero_contrato_trabajo en la tabla usuario
$query = "SHOW COLUMNS FROM usuario LIKE 'numero_contrato_trabajo'";
$resultado = $conexion->query($query);

if ($resultado && $resultado->num_rows > 0) {
    echo "<h3>La columna numero_contrato_trabajo ya existe en la tabla usuario</h3>";
} else {
    echo "<h3>La columna numero_contrato_trabajo NO existe en la tabla usuario</h3>";
    
    // Formulario para agregar la columna
    echo "<form method='post' action=''>";
    echo "<input type='hidden' name='accion' value='agregar_columna'>";
    echo "<p><button type='submit'>Agregar columna numero_contrato_trabajo a la tabla usuario</button></p>";
    echo "</form>";
}

// Verificar si existe la restricción UNIQUE en ci_pass
echo "<h2>Verificando restricción UNIQUE en ci_pass:</h2>";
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

// Verificar el código de procesar_usuario.php
echo "<h2>Análisis del problema en procesar_usuario.php:</h2>";
echo "<p>El problema principal es que en procesar_usuario.php se está intentando insertar datos en una tabla dinámica (\$tabla) que no está definida correctamente. La variable \$tabla no está definida antes de usarla en la consulta:</p>";
echo "<pre>\$result = \$conexion->query(\"DESCRIBE \$tabla\");</pre>";

echo "<p>Esto causa que los campos como numero_contrato_trabajo no se guarden correctamente en la base de datos.</p>";

echo "<h3>Solución propuesta:</h3>";
echo "<p>1. Modificar la tabla usuario para incluir todos los campos necesarios</p>";
echo "<p>2. Actualizar el script procesar_usuario.php para guardar correctamente los datos en la tabla usuario</p>";

// Procesar acciones
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion'])) {
    if ($_POST['accion'] == 'agregar_columna') {
        // Agregar la columna numero_contrato_trabajo a la tabla usuario
        $query = "ALTER TABLE usuario ADD COLUMN numero_contrato_trabajo VARCHAR(100) NULL AFTER ci_pass, 
                                     ADD COLUMN fecha_contrato VARCHAR(100) NULL AFTER numero_contrato_trabajo, 
                                     ADD COLUMN relacion_iess VARCHAR(100) NULL AFTER fecha_contrato, 
                                     ADD COLUMN actividad VARCHAR(100) NULL AFTER relacion_iess";
        
        if ($conexion->query($query)) {
            echo "<h3 style='color:green'>¡Las columnas han sido agregadas con éxito!</h3>";
            
            // Mostrar la estructura actualizada
            echo "<h3>Estructura actualizada de la tabla usuario:</h3>";
            $query = "DESCRIBE usuario";
            $resultado = $conexion->query($query);
            if ($resultado) {
                mostrarTabla($resultado);
            }
        } else {
            echo "<h3 style='color:red'>Error al agregar las columnas: " . $conexion->error . "</h3>";
        }
    } elseif ($_POST['accion'] == 'eliminar_unique') {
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
}

// Cerrar la conexión
$conexion->close();
?>