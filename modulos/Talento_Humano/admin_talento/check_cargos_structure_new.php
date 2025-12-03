<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Configurar respuesta JSON
header('Content-Type: application/json');

try {
    // Verificar la estructura de la tabla cargos
    $sql = "DESCRIBE cargos";
    $resultado = $conexion->query($sql);
    
    $estructura = [];
    
    if ($resultado && $resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            $estructura[] = $fila;
        }
    }
    
    // Obtener algunos registros de ejemplo
    $sql = "SELECT * FROM cargos LIMIT 5";
    $resultado = $conexion->query($sql);
    
    $registros = [];
    
    if ($resultado && $resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            $registros[] = $fila;
        }
    }
    
    echo json_encode([
        'success' => true,
        'estructura' => $estructura,
        'registros' => $registros
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conexion->close();
?>