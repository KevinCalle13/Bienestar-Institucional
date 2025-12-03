<?php
header('Content-Type: text/html; charset=utf-8');

require_once 'config/db.php';

try {
    // Conectar a la base de datos
    $conn = conectarDB();
    
    if (!$conn) {
        throw new Exception('Error al conectar con la base de datos');
    }
    
    echo "<h1>Conexión a la base de datos exitosa</h1>";
    
    // Verificar la estructura de la tabla solicitudes_vacaciones
    echo "<h2>Estructura de la tabla 'solicitudes_vacaciones'</h2>";
    $result = $conn->query("DESCRIBE solicitudes_vacaciones");
    
    if (!$result) {
        echo "<p style='color:red'>Error al consultar la estructura: " . $conn->error . "</p>";
    } else {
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
    }
    
    // Verificar si existe el campo periodo_academico en la tabla solicitudes_vacaciones
    echo "<h2>Verificación del campo 'periodo_academico' en solicitudes_vacaciones</h2>";
    $result = $conn->query("SHOW COLUMNS FROM solicitudes_vacaciones LIKE 'periodo_academico'");
    
    if ($result->num_rows > 0) {
        echo "<p style='color:green'>El campo 'periodo_academico' existe en la tabla 'solicitudes_vacaciones'.</p>";
    } else {
        echo "<p style='color:red'>El campo 'periodo_academico' NO existe en la tabla 'solicitudes_vacaciones'.</p>";
    }
    
    // Verificar la estructura de la tabla usuario
    echo "<h2>Estructura de la tabla 'usuario'</h2>";
    $result = $conn->query("DESCRIBE usuario");
    
    if (!$result) {
        echo "<p style='color:red'>Error al consultar la estructura: " . $conn->error . "</p>";
    } else {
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
    }
    
    // Verificar si existe el campo periodo_academico en la tabla usuario
    echo "<h2>Verificación del campo 'periodo_academico' en usuario</h2>";
    $result = $conn->query("SHOW COLUMNS FROM usuario LIKE 'periodo_academico'");
    
    if ($result->num_rows > 0) {
        echo "<p style='color:green'>El campo 'periodo_academico' existe en la tabla 'usuario'.</p>";
    } else {
        echo "<p style='color:red'>El campo 'periodo_academico' NO existe en la tabla 'usuario'.</p>";
    }
    
} catch (Exception $e) {
    echo "<h1 style='color:red'>Error</h1>";
    echo "<p>{$e->getMessage()}</p>";
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>