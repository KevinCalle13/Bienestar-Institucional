<?php
require_once 'config/db.php';

// Configurar respuesta JSON
header('Content-Type: application/json');

// Conectar a la base de datos
$conexion = conectarDB();

try {
    // Obtener un ID de cargo existente para probar
    $sql = "SELECT id_cargos FROM cargos LIMIT 1";
    $resultado = $conexion->query($sql);
    
    if (!$resultado || $resultado->num_rows === 0) {
        throw new Exception('No hay cargos disponibles para probar');
    }
    
    $fila = $resultado->fetch_assoc();
    $id_cargo = $fila['id_cargos'];
    
    // Verificar que el cargo existe
    $stmt = $conexion->prepare("SELECT id_cargos FROM cargos WHERE id_cargos = ?");
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta de verificación: ' . $conexion->error);
    }
    
    $stmt->bind_param("i", $id_cargo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('El cargo con ID ' . $id_cargo . ' no existe');
    }
    
    // Simular la eliminación (sin ejecutarla realmente)
    echo json_encode([
        'success' => true,
        'message' => 'Prueba exitosa: El cargo con ID ' . $id_cargo . ' existe y podría ser eliminado',
        'id_cargo' => $id_cargo
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conexion->close();
?>