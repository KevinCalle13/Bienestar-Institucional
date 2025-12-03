<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

try {
    // Obtener datos del cuerpo de la petición
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id']) || empty($input['id'])) {
        throw new Exception('ID de solicitud requerido');
    }
    
    $solicitud_id = intval($input['id']);
    
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Verificar que la solicitud existe
    $verificar_sql = "SELECT id FROM solicitudes_permisos WHERE id = ?";
    $stmt_verificar = $conexion->prepare($verificar_sql);
    $stmt_verificar->bind_param('i', $solicitud_id);
    $stmt_verificar->execute();
    $resultado_verificar = $stmt_verificar->get_result();
    
    if ($resultado_verificar->num_rows === 0) {
        throw new Exception('Solicitud no encontrada');
    }
    
    // Eliminar la solicitud
    $eliminar_sql = "DELETE FROM solicitudes_permisos WHERE id = ?";
    $stmt_eliminar = $conexion->prepare($eliminar_sql);
    $stmt_eliminar->bind_param('i', $solicitud_id);
    
    if (!$stmt_eliminar->execute()) {
        throw new Exception('Error al eliminar la solicitud: ' . $conexion->error);
    }
    
    if ($stmt_eliminar->affected_rows === 0) {
        throw new Exception('No se pudo eliminar la solicitud');
    }
    
    $stmt_verificar->close();
    $stmt_eliminar->close();
    $conexion->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Solicitud eliminada exitosamente',
        'id' => $solicitud_id
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>