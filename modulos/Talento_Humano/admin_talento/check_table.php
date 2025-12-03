<?php
require_once 'config/db.php';

$conn = conectarDB();

if ($conn) {
    echo "Conexión exitosa a la base de datos<br>";
    
    // Verificar estructura de la tabla usuario
    $result = $conn->query('DESCRIBE usuario');
    
    if ($result) {
        echo "<h3>Estructura de la tabla usuario:</h3>";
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
    } else {
        echo "Error al consultar la estructura de la tabla: " . $conn->error;
    }
    
    $conn->close();
} else {
    echo "Error de conexión a la base de datos";
}
?>