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

// Buscar tablas que contengan 'contrato' en su nombre
echo "<h2>Tablas relacionadas con contratos:</h2>";
$query = "SHOW TABLES LIKE '%contrato%'";
$resultado = $conexion->query($query);
if ($resultado) {
    $tablas_contrato = [];
    while ($row = $resultado->fetch_row()) {
        $tablas_contrato[] = $row[0];
        echo "<p>Tabla encontrada: " . htmlspecialchars($row[0]) . "</p>";
    }
    
    // Mostrar estructura y datos de cada tabla encontrada
    foreach ($tablas_contrato as $tabla) {
        echo "<h3>Estructura de la tabla $tabla:</h3>";
        $query = "DESCRIBE $tabla";
        $resultado = $conexion->query($query);
        if ($resultado) {
            mostrarTabla($resultado);
        } else {
            echo "<p>Error al obtener la estructura de la tabla: " . $conexion->error . "</p>";
        }
        
        echo "<h3>Datos de la tabla $tabla:</h3>";
        $query = "SELECT * FROM $tabla LIMIT 10";
        $resultado = $conexion->query($query);
        if ($resultado) {
            mostrarTabla($resultado);
        } else {
            echo "<p>Error al obtener los datos de la tabla: " . $conexion->error . "</p>";
        }
    }
} else {
    echo "<p>Error al buscar tablas: " . $conexion->error . "</p>";
}

// Buscar columnas relacionadas con contratos en todas las tablas
echo "<h2>Columnas relacionadas con contratos en todas las tablas:</h2>";
$query = "SHOW TABLES";
$resultado = $conexion->query($query);
if ($resultado) {
    while ($row = $resultado->fetch_row()) {
        $tabla = $row[0];
        $query_columnas = "SHOW COLUMNS FROM $tabla LIKE '%contrato%'";
        $resultado_columnas = $conexion->query($query_columnas);
        
        if ($resultado_columnas && $resultado_columnas->num_rows > 0) {
            echo "<h3>Columnas relacionadas con contratos en la tabla $tabla:</h3>";
            mostrarTabla($resultado_columnas);
            
            // Mostrar algunos datos de esta tabla
            echo "<h4>Datos de la tabla $tabla:</h4>";
            $query_datos = "SELECT * FROM $tabla LIMIT 10";
            $resultado_datos = $conexion->query($query_datos);
            if ($resultado_datos) {
                mostrarTabla($resultado_datos);
            } else {
                echo "<p>Error al obtener los datos de la tabla: " . $conexion->error . "</p>";
            }
        }
    }
} else {
    echo "<p>Error al obtener las tablas: " . $conexion->error . "</p>";
}

// Buscar específicamente la columna numero_contrato_trabajo
echo "<h2>Tablas con la columna numero_contrato_trabajo:</h2>";
$query = "SHOW TABLES";
$resultado = $conexion->query($query);
if ($resultado) {
    $encontrado = false;
    while ($row = $resultado->fetch_row()) {
        $tabla = $row[0];
        $query_columnas = "SHOW COLUMNS FROM $tabla LIKE 'numero_contrato_trabajo'";
        $resultado_columnas = $conexion->query($query_columnas);
        
        if ($resultado_columnas && $resultado_columnas->num_rows > 0) {
            $encontrado = true;
            echo "<h3>La tabla $tabla contiene la columna numero_contrato_trabajo:</h3>";
            mostrarTabla($resultado_columnas);
            
            // Mostrar algunos datos de esta tabla
            echo "<h4>Datos de la tabla $tabla:</h4>";
            $query_datos = "SELECT * FROM $tabla LIMIT 10";
            $resultado_datos = $conexion->query($query_datos);
            if ($resultado_datos) {
                mostrarTabla($resultado_datos);
            } else {
                echo "<p>Error al obtener los datos de la tabla: " . $conexion->error . "</p>";
            }
        }
    }
    
    if (!$encontrado) {
        echo "<p>No se encontró ninguna tabla con la columna numero_contrato_trabajo</p>";
    }
} else {
    echo "<p>Error al obtener las tablas: " . $conexion->error . "</p>";
}

// Cerrar la conexión
$conexion->close();
?>