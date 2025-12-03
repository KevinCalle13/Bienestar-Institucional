<?php
header('Content-Type: text/html; charset=utf-8');

require_once 'config/db.php';

try {
    // Conectar a la base de datos
    $conn = conectarDB();
    
    // Verificar la estructura de la tabla usuario
    echo "<h2>Estructura de la tabla 'usuario'</h2>";
    $result = $conn->query("DESCRIBE usuario");
    
    if (!$result) {
        throw new Exception("Error al consultar la estructura: " . $conn->error);
    }
    
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Llave</th><th>Default</th><th>Extra</th></tr>";
    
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
    
    // Verificar si existe el campo periodo_academico
    echo "<h2>Verificación del campo 'periodo_academico'</h2>";
    $result = $conn->query("SHOW COLUMNS FROM usuario LIKE 'periodo_academico'");
    
    if ($result->num_rows > 0) {
        echo "<p style='color:green'>El campo 'periodo_academico' existe en la tabla 'usuario'.</p>";
    } else {
        echo "<p style='color:red'>El campo 'periodo_academico' NO existe en la tabla 'usuario'.</p>";
    }
    
    // Mostrar los primeros 5 registros para ver si tienen periodo_academico
    echo "<h2>Primeros 5 registros de la tabla 'usuario'</h2>";
    $result = $conn->query("SELECT id_usuario, CONCAT(primer_nombre, ' ', primer_apellido) AS nombre, periodo_academico FROM usuario LIMIT 5");
    
    if (!$result) {
        throw new Exception("Error al consultar registros: " . $conn->error);
    }
    
    if ($result->num_rows > 0) {
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Periodo Académico</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['id_usuario']}</td>";
            echo "<td>{$row['nombre']}</td>";
            echo "<td>" . (isset($row['periodo_academico']) ? $row['periodo_academico'] : 'NULL') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<p>No hay registros en la tabla 'usuario'.</p>";
    }
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>{$e->getMessage()}</p>";
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>