<?php
require_once 'config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT');
header('Access-Control-Allow-Headers: Content-Type');

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'])) {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

try {
    // Obtener datos JSON del cuerpo de la petición
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos JSON inválidos');
    }
    
    // Validar campos requeridos
    if (empty($input['id']) || empty($input['estado'])) {
        throw new Exception('Los campos id y estado son requeridos');
    }
    
    $solicitud_id = (int)$input['id'];
    $nuevo_estado = $input['estado'];
    
    // Validar que el estado sea válido
    $estados_validos = ['pendiente', 'aprobado', 'no-aprobado'];
    if (!in_array($nuevo_estado, $estados_validos)) {
        throw new Exception('Estado inválido. Estados permitidos: ' . implode(', ', $estados_validos));
    }
    
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Verificar que la solicitud existe
    $sql_verificar = "SELECT id, estado FROM solicitudes_permisos WHERE id = ?";
    $stmt_verificar = $conexion->prepare($sql_verificar);
    
    if (!$stmt_verificar) {
        throw new Exception('Error al preparar la consulta de verificación: ' . $conexion->error);
    }
    
    $stmt_verificar->bind_param('i', $solicitud_id);
    $stmt_verificar->execute();
    $resultado_verificar = $stmt_verificar->get_result();
    
    if ($resultado_verificar->num_rows === 0) {
        throw new Exception('Solicitud no encontrada');
    }
    
    $solicitud_actual = $resultado_verificar->fetch_assoc();
    $stmt_verificar->close();
    
    // Actualizar el estado de la solicitud
    $sql_actualizar = "UPDATE solicitudes_permisos SET estado = ?, fecha_actualizacion = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt_actualizar = $conexion->prepare($sql_actualizar);
    
    if (!$stmt_actualizar) {
        throw new Exception('Error al preparar la consulta de actualización: ' . $conexion->error);
    }
    
    $stmt_actualizar->bind_param('si', $nuevo_estado, $solicitud_id);
    
    if ($stmt_actualizar->execute()) {
        // Obtener la solicitud actualizada
        $sql_obtener = "SELECT * FROM solicitudes_permisos WHERE id = ?";
        $stmt_obtener = $conexion->prepare($sql_obtener);
        $stmt_obtener->bind_param('i', $solicitud_id);
        $stmt_obtener->execute();
        $resultado_obtener = $stmt_obtener->get_result();
        $solicitud_actualizada = $resultado_obtener->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'message' => 'Estado actualizado exitosamente',
            'solicitud' => $solicitud_actualizada,
            'estado_anterior' => $solicitud_actual['estado'],
            'estado_nuevo' => $nuevo_estado
        ]);
        
        $stmt_obtener->close();
    } else {
        throw new Exception('Error al actualizar el estado: ' . $stmt_actualizar->error);
    }
    
    $stmt_actualizar->close();
    $conexion->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>