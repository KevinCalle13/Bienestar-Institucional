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

// Problema identificado en procesar_usuario.php
echo "<h2>Problema identificado en procesar_usuario.php:</h2>";
echo "<p>El problema principal es que en procesar_usuario.php se está intentando insertar datos en una tabla dinámica (\$tabla) que no está definida correctamente. La variable \$tabla no está definida antes de usarla en la consulta:</p>";
echo "<pre>\$result = \$conexion->query(\"DESCRIBE \$tabla\");</pre>";

echo "<p>Además, la inserción inicial en la tabla usuario solo incluye los campos básicos:</p>";
echo "<pre>\$sql_usuario = \"INSERT INTO usuario (ci_pass, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido) 
               VALUES (?, ?, ?, ?, ?)\";\n\$stmt_usuario->bind_param(\"sssss\", \$ci_pass, \$primer_nombre, \$primer_apellido, \$segundo_nombre, \$segundo_apellido);</pre>";

echo "<p>Esto causa que los campos como numero_contrato_trabajo no se guarden correctamente en la base de datos.</p>";

echo "<h2>Solución propuesta:</h2>";
echo "<p>Modificar el script procesar_usuario.php para incluir todos los campos necesarios en la inserción inicial en la tabla usuario.</p>";

// Mostrar el código corregido
echo "<h3>Código corregido para procesar_usuario.php:</h3>";
echo "<pre>\$sql_usuario = \"INSERT INTO usuario (ci_pass, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido, numero_contrato_trabajo, fecha_contrato, relacion_iess, actividad) 
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)\";\n\$stmt_usuario = \$conexion->prepare(\$sql_usuario);\n\nif (!\$stmt_usuario) {\n    echo json_encode(['error' => 'Error en prepare usuario: ' . \$conexion->error]);\n    exit;\n}\n\n\$stmt_usuario->bind_param(\"sssssssss\", \$ci_pass, \$primer_nombre, \$primer_apellido, \$segundo_nombre, \$segundo_apellido, \$num_contrato, \$fecha_contrato, \$relacion_iess, \$actividad);</pre>";

// Formulario para aplicar la corrección
echo "<form method='post' action=''>";
echo "<input type='hidden' name='accion' value='corregir_script'>";
echo "<p><button type='submit'>Aplicar corrección a procesar_usuario.php</button></p>";
echo "</form>";

// Procesar la acción de corregir el script
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'corregir_script') {
    // Leer el archivo original
    $archivo_original = file_get_contents('procesar_usuario.php');
    
    if ($archivo_original === false) {
        echo "<h3 style='color:red'>Error al leer el archivo procesar_usuario.php</h3>";
    } else {
        // Crear una copia de seguridad
        $backup_file = 'procesar_usuario_backup_' . date('Y-m-d_H-i-s') . '.php';
        if (file_put_contents($backup_file, $archivo_original) === false) {
            echo "<h3 style='color:red'>Error al crear la copia de seguridad</h3>";
        } else {
            echo "<h3 style='color:green'>Copia de seguridad creada: $backup_file</h3>";
            
            // Buscar y reemplazar la consulta SQL de inserción
            $patron_busqueda = "/\\\$sql_usuario = \"INSERT INTO usuario \(ci_pass, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido\) \s*VALUES \(\?, \?, \?, \?, \?\)\";/";
            $reemplazo = "\$sql_usuario = \"INSERT INTO usuario (ci_pass, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido, numero_contrato_trabajo, fecha_contrato, relacion_iess, actividad) \n                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)\";";
            
            $archivo_modificado = preg_replace($patron_busqueda, $reemplazo, $archivo_original);
            
            // Buscar y reemplazar el bind_param
            $patron_busqueda2 = "/\\\$stmt_usuario->bind_param\(\"sssss\", \\\$ci_pass, \\\$primer_nombre, \\\$primer_apellido, \\\$segundo_nombre, \\\$segundo_apellido\);/";
            $reemplazo2 = "\$stmt_usuario->bind_param(\"sssssssss\", \$ci_pass, \$primer_nombre, \$primer_apellido, \$segundo_nombre, \$segundo_apellido, \$num_contrato, \$fecha_contrato, \$relacion_iess, \$actividad);";
            
            $archivo_modificado = preg_replace($patron_busqueda2, $reemplazo2, $archivo_modificado);
            
            // Eliminar el código problemático que usa la variable $tabla no definida
            $patron_busqueda3 = "/\s*\/\/\s*Verificar estructura de tabla y construir consulta dinámicamente[\s\S]*?\s*foreach\(\\\$columns as \\\$column\) \{[\s\S]*?\s*\}/";
            $reemplazo3 = "\n    // Código de construcción dinámica de consulta eliminado por causar errores\n    // La inserción ahora se realiza directamente en la tabla usuario\n";
            
            $archivo_modificado = preg_replace($patron_busqueda3, $reemplazo3, $archivo_modificado);
            
            // Guardar el archivo modificado
            if (file_put_contents('procesar_usuario.php', $archivo_modificado) === false) {
                echo "<h3 style='color:red'>Error al guardar el archivo modificado</h3>";
            } else {
                echo "<h3 style='color:green'>¡El archivo procesar_usuario.php ha sido corregido con éxito!</h3>";
                echo "<p>Se ha eliminado el código problemático que usaba la variable \$tabla no definida y se ha actualizado la consulta SQL para incluir todos los campos necesarios.</p>";
            }
        }
    }
}

// Cerrar la conexión
$conexion->close();
?>