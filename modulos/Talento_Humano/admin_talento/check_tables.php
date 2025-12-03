<?php
include 'config/db.php';

$conexion = conectarDB();

echo "=== ESTRUCTURA TABLA SUCURSAL ===\n";
$result = $conexion->query('DESCRIBE sucursal');
while($row = $result->fetch_assoc()) {
    print_r($row);
}

echo "\n=== DATOS TABLA SUCURSAL ===\n";
$result = $conexion->query('SELECT * FROM sucursal');
while($row = $result->fetch_assoc()) {
    print_r($row);
}

echo "\n=== ESTRUCTURA TABLA AREA ===\n";
$result = $conexion->query('DESCRIBE area');
while($row = $result->fetch_assoc()) {
    print_r($row);
}

echo "\n=== DATOS TABLA AREA ===\n";
$result = $conexion->query('SELECT * FROM area');
while($row = $result->fetch_assoc()) {
    print_r($row);
}
?>