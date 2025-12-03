<?php
// Incluir archivo de conexión a la base de datos
require_once 'db.php';

// Crear conexión
$conexion = conectarDB();

// Verificar conexión
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Consulta para obtener la estructura de la columna fecha_contrato
$sql = "SHOW COLUMNS FROM usuario WHERE Field = 'fecha_contrato'";
$resultado = $conexion->query($sql);

if ($resultado && $resultado->num_rows > 0) {
    $fila = $resultado->fetch_assoc();
    echo "<h2>Estructura de la columna fecha_contrato:</h2>";
    echo "<pre>";
    print_r($fila);
    echo "</pre>";
} else {
    echo "No se encontró la columna fecha_contrato en la tabla usuario";
}

// Cerrar conexión
$conexion->close();
?>