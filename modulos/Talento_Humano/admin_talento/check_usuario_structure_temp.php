<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Verificar la estructura de la tabla usuario
echo "Campos fecha_contrato y tipo_contrato de la tabla usuario:\n";
$result = $conexion->query("DESCRIBE usuario");
if ($result) {
    while($row = $result->fetch_assoc()) {
        if ($row['Field'] == 'fecha_contrato' || $row['Field'] == 'tipo_contrato') {
            echo "Campo: " . $row['Field'] . "\n";
            echo "Tipo: " . $row['Type'] . "\n";
            echo "Null: " . $row['Null'] . "\n";
            echo "Key: " . $row['Key'] . "\n";
            echo "Default: " . $row['Default'] . "\n";
            echo "Extra: " . $row['Extra'] . "\n";
            echo "-------------------\n";
        }
    }
} else {
    echo "Error al consultar la estructura de la tabla: " . $conexion->error . "\n";
}

// Cerrar la conexión
$conexion->close();
?>