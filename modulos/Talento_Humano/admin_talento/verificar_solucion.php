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

// Verificar el código actual de procesar_usuario.php
echo "<h2>Verificación del código actual de procesar_usuario.php:</h2>";
$archivo = file_get_contents('procesar_usuario.php');

// Verificar si la solución ya ha sido aplicada
$solucion_aplicada = false;

// Buscar la consulta SQL corregida
if (strpos($archivo, "INSERT INTO usuario (ci_pass, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido, numero_contrato_trabajo, fecha_contrato, relacion_iess, actividad)") !== false) {
    echo "<p style='color:green'>✓ La consulta SQL ha sido corregida para incluir todos los campos necesarios.</p>";
    $solucion_aplicada = true;
} else {
    echo "<p style='color:red'>✗ La consulta SQL no ha sido corregida. Todavía no incluye todos los campos necesarios.</p>";
}

// Buscar el bind_param corregido
if (strpos($archivo, "bind_param(\"sssssssss\", \$ci_pass, \$primer_nombre, \$primer_apellido, \$segundo_nombre, \$segundo_apellido, \$num_contrato, \$fecha_contrato, \$relacion_iess, \$actividad)") !== false) {
    echo "<p style='color:green'>✓ El bind_param ha sido corregido para incluir todos los campos necesarios.</p>";
    $solucion_aplicada = true;
} else {
    echo "<p style='color:red'>✗ El bind_param no ha sido corregido. Todavía no incluye todos los campos necesarios.</p>";
}

// Verificar si el código problemático ha sido eliminado
if (strpos($archivo, "Verificar estructura de tabla y construir consulta dinámicamente") === false || 
    strpos($archivo, "Código de construcción dinámica de consulta eliminado por causar errores") !== false) {
    echo "<p style='color:green'>✓ El código problemático que usaba la variable \$tabla no definida ha sido eliminado.</p>";
    $solucion_aplicada = true;
} else {
    echo "<p style='color:red'>✗ El código problemático que usa la variable \$tabla no definida todavía está presente.</p>";
}

// Mostrar estado general de la solución
if ($solucion_aplicada) {
    echo "<h3 style='color:green'>La solución ha sido aplicada correctamente.</h3>";
} else {
    echo "<h3 style='color:red'>La solución no ha sido aplicada completamente.</h3>";
    echo "<p>Por favor, ejecute el script fix_procesar_usuario.php para aplicar la solución.</p>";
    echo "<a href='fix_procesar_usuario.php' class='button'>Ir a fix_procesar_usuario.php</a>";
}

// Mostrar los registros actuales en la tabla usuario
echo "<h2>Registros actuales en la tabla usuario:</h2>";
$query = "SELECT * FROM usuario";
$resultado = $conexion->query($query);
if ($resultado) {
    mostrarTabla($resultado);
} else {
    echo "<p>Error al obtener los registros: " . $conexion->error . "</p>";
}

// Mostrar formulario para probar la inserción de un nuevo usuario
echo "<h2>Probar inserción de un nuevo usuario:</h2>";
echo "<p>Este formulario le permitirá probar si la solución funciona correctamente insertando un nuevo usuario con todos los campos.</p>";
echo "<form method='post' action=''>";
echo "<input type='hidden' name='accion' value='probar_insercion'>";
echo "<table>";
echo "<tr><td>Primer Nombre:</td><td><input type='text' name='primer_nombre' required></td></tr>";
echo "<tr><td>Primer Apellido:</td><td><input type='text' name='primer_apellido' required></td></tr>";
echo "<tr><td>Segundo Nombre:</td><td><input type='text' name='segundo_nombre'></td></tr>";
echo "<tr><td>Segundo Apellido:</td><td><input type='text' name='segundo_apellido'></td></tr>";
echo "<tr><td>CI/PASS:</td><td><input type='text' name='ci_pass' required></td></tr>";
echo "<tr><td>Número de Contrato:</td><td><input type='text' name='num_contrato'></td></tr>";
echo "<tr><td>Fecha de Contrato:</td><td><input type='date' name='fecha_contrato'></td></tr>";
echo "<tr><td>Relación IESS:</td><td><input type='text' name='relacion_iess'></td></tr>";
echo "<tr><td>Actividad:</td><td><input type='text' name='actividad'></td></tr>";
echo "<tr><td colspan='2'><button type='submit'>Probar Inserción</button></td></tr>";
echo "</table>";
echo "</form>";

// Procesar la acción de probar inserción
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'probar_insercion') {
    // Obtener los datos del formulario
    $primer_nombre = $_POST['primer_nombre'];
    $primer_apellido = $_POST['primer_apellido'];
    $segundo_nombre = $_POST['segundo_nombre'] ?? '';
    $segundo_apellido = $_POST['segundo_apellido'] ?? '';
    $ci_pass = $_POST['ci_pass'];
    $num_contrato = $_POST['num_contrato'] ?? '';
    $fecha_contrato = $_POST['fecha_contrato'] ?? '';
    $relacion_iess = $_POST['relacion_iess'] ?? '';
    $actividad = $_POST['actividad'] ?? '';
    
    // Insertar en la tabla usuario
    $sql_usuario = "INSERT INTO usuario (ci_pass, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido, numero_contrato_trabajo, fecha_contrato, relacion_iess, actividad) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_usuario = $conexion->prepare($sql_usuario);
    
    if (!$stmt_usuario) {
        echo "<h3 style='color:red'>Error en prepare usuario: " . $conexion->error . "</h3>";
    } else {
        $stmt_usuario->bind_param("sssssssss", $ci_pass, $primer_nombre, $primer_apellido, $segundo_nombre, $segundo_apellido, $num_contrato, $fecha_contrato, $relacion_iess, $actividad);
        
        if (!$stmt_usuario->execute()) {
            echo "<h3 style='color:red'>Error al insertar usuario: " . $stmt_usuario->error . "</h3>";
        } else {
            echo "<h3 style='color:green'>¡Usuario insertado con éxito!</h3>";
            
            // Mostrar los registros actualizados
            echo "<h3>Registros actualizados en la tabla usuario:</h3>";
            $query = "SELECT * FROM usuario";
            $resultado = $conexion->query($query);
            if ($resultado) {
                mostrarTabla($resultado);
            }
        }
        
        $stmt_usuario->close();
    }
}

// Cerrar la conexión
$conexion->close();
?>

<style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
        line-height: 1.6;
    }
    h2 {
        background-color: #f0f0f0;
        padding: 10px;
        border-left: 5px solid #007bff;
    }
    table {
        border-collapse: collapse;
        width: 100%;
        margin-bottom: 20px;
    }
    th, td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }
    th {
        background-color: #f2f2f2;
    }
    tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    .button {
        display: inline-block;
        background-color: #007bff;
        color: white;
        padding: 10px 15px;
        text-decoration: none;
        border-radius: 4px;
        margin-top: 10px;
    }
    form {
        background-color: #f9f9f9;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
    input[type="text"], input[type="date"] {
        padding: 8px;
        width: 100%;
        box-sizing: border-box;
        margin-bottom: 5px;
    }
    button[type="submit"] {
        background-color: #28a745;
        color: white;
        padding: 10px 15px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }
</style>