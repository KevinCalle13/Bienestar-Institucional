<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h2>Prueba de Numeración por Matriz</h2>";

// Verificar estructura de las tablas
$tables = ['administracion_campos', 'docentes_campos', 'facturacion_campos'];

foreach ($tables as $table) {
    echo "<h3>Tabla: $table</h3>";
    
    // Verificar si existe la columna matriz
    $check_matriz = "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = '$table' AND COLUMN_NAME = 'matriz'";
    $result_matriz = $conexion->query($check_matriz);
    $row_matriz = $result_matriz->fetch_assoc();
    
    // Verificar si existe la columna id_local
    $check_id_local = "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = '$table' AND COLUMN_NAME = 'id_local'";
    $result_id_local = $conexion->query($check_id_local);
    $row_id_local = $result_id_local->fetch_assoc();
    
    echo "<p>Columna 'matriz': " . ($row_matriz['count'] > 0 ? "✓ Existe" : "✗ No existe") . "</p>";
    echo "<p>Columna 'id_local': " . ($row_id_local['count'] > 0 ? "✓ Existe" : "✗ No existe") . "</p>";
    
    // Mostrar algunos registros de ejemplo
    if ($row_matriz['count'] > 0 && $row_id_local['count'] > 0) {
        echo "<h4>Registros de ejemplo:</h4>";
        $sql = "SELECT id, numero, matriz, id_local, primer_nombre, primer_apellido FROM $table LIMIT 5";
        $result = $conexion->query($sql);
        
        if ($result && $result->num_rows > 0) {
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Número</th><th>Matriz</th><th>ID Local</th><th>Nombre</th><th>Apellido</th></tr>";
            while($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . $row['numero'] . "</td>";
                echo "<td>" . $row['matriz'] . "</td>";
                echo "<td>" . $row['id_local'] . "</td>";
                echo "<td>" . $row['primer_nombre'] . "</td>";
                echo "<td>" . $row['primer_apellido'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No hay registros en esta tabla.</p>";
        }
    }
    
    echo "<hr>";
}

// Probar la función de obtener siguiente número
echo "<h3>Prueba de función obtenerSiguienteIdLocal</h3>";

// Función para obtener el siguiente ID local disponible por matriz
function obtenerSiguienteIdLocal($conexion, $campo, $matriz) {
    switch($campo) {
        case 'Administracion':
            $tabla = 'administracion_campos';
            break;
        case 'Docentes':
            $tabla = 'docentes_campos';
            break;
        case 'Facturacion':
            $tabla = 'facturacion_campos';
            break;
        default:
            return 1; // Valor por defecto
    }
    
    // Verificar si la columna id_local existe en la tabla
    $check_column = "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = '$tabla' AND COLUMN_NAME = 'id_local'";
    $result_check = $conexion->query($check_column);
    $row_check = $result_check->fetch_assoc();
    
    if ($row_check['count'] == 0) {
        // Si la columna id_local no existe, usar el número tradicional
        $sql = "SELECT MAX(numero) as max_numero FROM $tabla";
        $result = $conexion->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            $max_numero = $row['max_numero'];
            return ($max_numero === null) ? 1 : $max_numero + 1;
        }
        return 1;
    }
    
    // Obtener el id_local más alto actual para la matriz específica
    $sql = "SELECT MAX(id_local) as max_id_local FROM $tabla WHERE matriz = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $matriz);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $row = $result->fetch_assoc()) {
        $max_id_local = $row['max_id_local'];
        // Si no hay registros o el máximo es null, empezar desde 1
        return ($max_id_local === null) ? 1 : $max_id_local + 1;
    }
    
    return 1; // Valor por defecto si hay error
}

$matrices = ['Cuenca', 'Giron', 'Gualaceo'];
$campos = ['Administracion', 'Docentes', 'Facturacion'];

echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Campo</th><th>Matriz</th><th>Siguiente ID Local</th></tr>";

foreach ($campos as $campo) {
    foreach ($matrices as $matriz) {
        $siguiente_id = obtenerSiguienteIdLocal($conexion, $campo, $matriz);
        echo "<tr>";
        echo "<td>$campo</td>";
        echo "<td>$matriz</td>";
        echo "<td>$siguiente_id</td>";
        echo "</tr>";
    }
}

echo "</table>";

$conexion->close();
?>

<style>
table {
    margin: 10px 0;
}
th, td {
    padding: 8px;
    text-align: left;
}
th {
    background-color: #f2f2f2;
}
</style>