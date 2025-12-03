<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Configurar respuesta JSON
header('Content-Type: application/json');

try {
    // Consultar todos los cargos
    $sql = "SELECT id_cargos, cargo_coordinacion FROM cargos ORDER BY cargo_coordinacion";
    $resultado = $conexion->query($sql);
    
    if (!$resultado) {
        throw new Exception('Error en la consulta: ' . $conexion->error);
    }
    
    $cargos = [];
    
    if ($resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            $cargos[] = [
                'id_cargo' => $fila['id_cargos'],
                'cargo_coordinacion' => $fila['cargo_coordinacion'],
                'nombre_cargo' => $fila['cargo_coordinacion'],
                'nombre' => $fila['cargo_coordinacion'] // Para compatibilidad con usuario_detalle.php
            ];
        }
    }
    
    // Agregar conteo para depuración
    echo json_encode([
        'success' => true,
        'cargos' => $cargos,
        'count' => count($cargos)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conexion->close();
?>