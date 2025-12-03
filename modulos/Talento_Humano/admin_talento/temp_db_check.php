<?php
$conn = new mysqli('localhost', 'root', '', 'sgi_inan');
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}
$result = $conn->query('SHOW TABLES');
echo "<pre>";
while($row = $result->fetch_array()) {
    print_r($row);
}
echo "</pre>";

// Verificar estructura de tablas específicas
$tables = array('administracion_campos', 'docentes_campos', 'facturacion_campos');
foreach ($tables as $table) {
    echo "<h3>Estructura de la tabla: $table</h3>";
    echo "<pre>";
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while($row = $result->fetch_assoc()) {
            print_r($row);
        }
    } else {
        echo "La tabla $table no existe";
    }
    echo "</pre>";
}

$conn->close();
?>