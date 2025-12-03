<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config/db.php';

try {
    $conn = conectarDB();
    
    // Verificar estructura de la tabla usuario
    $result = $conn->query('DESCRIBE usuario');
    
    if (!$result) {
        throw new Exception('Error al consultar la estructura de la tabla: ' . $conn->error);
    }
    
    echo "<h2>Estructura de la tabla usuario:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Clave</th></tr>";
    
    $campos = [];
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "</tr>";
        
        $campos[] = $row['Field'];
    }
    
    echo "</table>";
    
    // Verificar si existe la columna id o id_usuario
    echo "<h3>Verificación de columnas clave:</h3>";
    echo "<ul>";
    echo "<li>Columna 'id' existe: " . (in_array('id', $campos) ? 'SÍ' : 'NO') . "</li>";
    echo "<li>Columna 'id_usuario' existe: " . (in_array('id_usuario', $campos) ? 'SÍ' : 'NO') . "</li>";
    echo "</ul>";
    
    // Mostrar los primeros 5 registros para verificar
    $result = $conn->query('SELECT * FROM usuario LIMIT 5');
    
    if (!$result) {
        throw new Exception('Error al consultar datos: ' . $conn->error);
    }
    
    echo "<h2>Primeros 5 registros de la tabla usuario:</h2>";
    
    if ($result->num_rows > 0) {
        echo "<table border='1'>";
        
        // Encabezados de tabla
        echo "<tr>";
        $finfo = $result->fetch_fields();
        foreach ($finfo as $field) {
            echo "<th>{$field->name}</th>";
        }
        echo "</tr>";
        
        // Datos
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            foreach ($row as $key => $value) {
                echo "<td>" . (is_null($value) ? 'NULL' : htmlspecialchars($value)) . "</td>";
            }
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<p>No hay registros en la tabla.</p>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold;'>";
    echo "Error: " . $e->getMessage();
    echo "</div>";
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>