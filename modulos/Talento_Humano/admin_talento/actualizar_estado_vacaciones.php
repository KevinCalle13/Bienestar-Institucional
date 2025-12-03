<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config/db.php';

try {
    // Obtener datos JSON del cuerpo de la solicitud
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Datos JSON inválidos');
    }
    
    // Validar campos requeridos
    if (!isset($data['solicitud_id']) || !isset($data['estado'])) {
        throw new Exception('Faltan campos requeridos: solicitud_id y estado');
    }
    
    $solicitud_id = intval($data['solicitud_id']);
    $estado = $data['estado'];
    
    // Validar estados permitidos
    $estadosPermitidos = ['pendiente', 'aprobado', 'rechazado'];
    if (!in_array($estado, $estadosPermitidos)) {
        throw new Exception('Estado no válido. Estados permitidos: ' . implode(', ', $estadosPermitidos));
    }
    
    // Preparar la consulta SQL
    $sql = "UPDATE solicitudes_vacaciones SET estado = ?, fecha_actualizacion = NOW() WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conn->error);
    }
    
    // Bind de parámetros
    $stmt->bind_param('si', $estado, $solicitud_id);
    
    // Ejecutar la consulta
    if (!$stmt->execute()) {
        throw new Exception('Error al ejecutar la consulta: ' . $stmt->error);
    }
    
    // Verificar si se actualizó algún registro
    if ($stmt->affected_rows === 0) {
        throw new Exception('No se encontró la solicitud con el ID especificado');
    }
    
    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'message' => 'Estado de la solicitud actualizado exitosamente',
        'nuevo_estado' => $estado
    ]);
    
} catch (Exception $e) {
    // Respuesta de error
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?>