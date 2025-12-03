<?php
require_once 'config/db.php';

$conexion = conectarDB();
$resultado = $conexion->query('DESCRIBE cargos');

echo "<pre>";
while($fila = $resultado->fetch_assoc()) {
    print_r($fila);
}
echo "</pre>";

$conexion->close();
?>