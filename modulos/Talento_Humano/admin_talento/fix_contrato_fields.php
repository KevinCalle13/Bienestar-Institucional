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

// Verificar si existe la columna numero_contrato_trabajo en la tabla usuario
$query = "SHOW COLUMNS FROM usuario LIKE 'numero_contrato_trabajo'";
$resultado = $conexion->query($query);

if ($resultado && $resultado->num_rows > 0) {
    echo "<h3>La columna numero_contrato_trabajo existe en la tabla usuario</h3>";
} else {
    echo "<h3>La columna numero_contrato_trabajo NO existe en la tabla usuario</h3>";
    
    // Formulario para agregar la columna
    echo "<form method='post' action=''>";
    echo "<input type='hidden' name='accion' value='agregar_columna'>";
    echo "<p><button type='submit'>Agregar columna numero_contrato_trabajo a la tabla usuario</button></p>";
    echo "</form>";
}

// Buscar tablas que podrían contener datos de contrato
echo "<h2>Tablas que podrían contener datos de contrato:</h2>";
$query = "SHOW TABLES";
$resultado = $conexion->query($query);

if ($resultado) {
    $tablas_encontradas = [];
    
    while ($row = $resultado->fetch_row()) {
        $tabla = $row[0];
        
        // Verificar si la tabla tiene columnas relacionadas con contratos
        $query_columnas = "SHOW COLUMNS FROM $tabla LIKE '%contrato%'";
        $resultado_columnas = $conexion->query($query_columnas);
        
        if ($resultado_columnas && $resultado_columnas->num_rows > 0) {
            $tablas_encontradas[] = $tabla;
            
            echo "<h3>Tabla: $tabla</h3>";
            echo "<h4>Columnas relacionadas con contratos:</h4>";
            mostrarTabla($resultado_columnas);
            
            // Mostrar algunos datos de esta tabla
            echo "<h4>Datos de la tabla $tabla (primeros 10 registros):</h4>";
            $query_datos = "SELECT * FROM $tabla LIMIT 10";
            $resultado_datos = $conexion->query($query_datos);
            if ($resultado_datos) {
                mostrarTabla($resultado_datos);
            } else {
                echo "<p>Error al obtener los datos de la tabla: " . $conexion->error . "</p>";
            }
        }
    }
    
    if (empty($tablas_encontradas)) {
        echo "<p>No se encontraron tablas con columnas relacionadas con contratos</p>";
    }
} else {
    echo "<p>Error al obtener las tablas: " . $conexion->error . "</p>";
}

// Examinar el código de procesar_usuario.php para entender cómo se procesan los datos
echo "<h2>Análisis del código de procesamiento:</h2>";

// Verificar si el campo num_contrato se está procesando correctamente
echo "<p>En el archivo procesar_usuario.php, se encontró que el campo 'num_contrato' se obtiene del formulario con:</p>";
echo "<pre>\$num_contrato = limpiarDato(\$_POST['num_contrato'] ?? '', \$conexion);</pre>";

echo "<p>Y luego se asigna a la columna 'numero_contrato_trabajo' en la construcción dinámica de la consulta SQL:</p>";
echo "<pre>case 'numero_contrato_trabajo':\n    \$values[] = \$num_contrato;\n    \$types .= 's';\n    break;</pre>";

// Verificar si el formulario tiene el campo num_contrato
echo "<h3>Verificación del formulario:</h3>";
echo "<p>Para que los datos se guarden correctamente, el formulario debe tener un campo con name='num_contrato'</p>";

// Procesar la acción de agregar la columna si se envió el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'agregar_columna') {
    // Agregar la columna numero_contrato_trabajo a la tabla usuario
    $query = "ALTER TABLE usuario ADD COLUMN numero_contrato_trabajo VARCHAR(100) NULL AFTER ci_pass";
    
    if ($conexion->query($query)) {
        echo "<h3 style='color:green'>¡La columna numero_contrato_trabajo ha sido agregada con éxito!</h3>";
        
        // Mostrar la estructura actualizada
        echo "<h3>Estructura actualizada de la tabla usuario:</h3>";
        $query = "DESCRIBE usuario";
        $resultado = $conexion->query($query);
        if ($resultado) {
            mostrarTabla($resultado);
        }
    } else {
        echo "<h3 style='color:red'>Error al agregar la columna: " . $conexion->error . "</h3>";
    }
}

// Cerrar la conexión
$conexion->close();
?>