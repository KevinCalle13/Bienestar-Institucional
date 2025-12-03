<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config/db.php';

try {
    $conn = conectarDB();
    
    // Mostrar todas las tablas en la base de datos
    $result = $conn->query('SHOW TABLES');
    
    if (!$result) {
        throw new Exception('Error al consultar las tablas: ' . $conn->error);
    }
    
    echo "<h2>Tablas en la base de datos:</h2>";
    echo "<ul>";
    
    while ($row = $result->fetch_array()) {
        echo "<li>{$row[0]}</li>";
    }
    
    echo "</ul>";
    
    // Verificar si existe la tabla usuario o usuarios
    $result = $conn->query("SHOW TABLES LIKE 'usuario'");
    $existeUsuario = $result->num_rows > 0;
    
    $result = $conn->query("SHOW TABLES LIKE 'usuarios'");
    $existeUsuarios = $result->num_rows > 0;
    
    echo "<h3>Verificación de tablas específicas:</h3>";
    echo "<ul>";
    echo "<li>Tabla 'usuario' existe: " . ($existeUsuario ? 'SÍ' : 'NO') . "</li>";
    echo "<li>Tabla 'usuarios' existe: " . ($existeUsuarios ? 'SÍ' : 'NO') . "</li>";
    echo "</ul>";
    
    // Si existe la tabla usuario, mostrar su estructura
    if ($existeUsuario) {
        $result = $conn->query('DESCRIBE usuario');
        
        echo "<h3>Estructura de la tabla 'usuario':</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Predeterminado</th><th>Extra</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['Field']}</td>";
            echo "<td>{$row['Type']}</td>";
            echo "<td>{$row['Null']}</td>";
            echo "<td>{$row['Key']}</td>";
            echo "<td>{$row['Default']}</td>";
            echo "<td>{$row['Extra']}</td>";
            echo "</tr>";
        }
        
        echo "</table>";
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