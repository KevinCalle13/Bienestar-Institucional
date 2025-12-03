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
    
    // Validar campo requerido
    if (!isset($data['solicitud_id'])) {
        throw new Exception('Campo requerido faltante: solicitud_id');
    }
    
    $solicitud_id = intval($data['solicitud_id']);
    
    if ($solicitud_id <= 0) {
        throw new Exception('ID de solicitud inválido');
    }
    
    // Primero verificar si la solicitud existe
    $sqlVerificar = "SELECT id, documento_pdf FROM solicitudes_vacaciones WHERE id = ?";
    $stmtVerificar = $conn->prepare($sqlVerificar);
    
    if (!$stmtVerificar) {
        throw new Exception('Error al preparar la consulta de verificación: ' . $conn->error);
    }
    
    $stmtVerificar->bind_param('i', $solicitud_id);
    $stmtVerificar->execute();
    $resultado = $stmtVerificar->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('No se encontró la solicitud con el ID especificado');
    }
    
    $solicitud = $resultado->fetch_assoc();
    $stmtVerificar->close();
    
    // Si hay un documento PDF asociado, eliminarlo del servidor
    if (!empty($solicitud['documento_pdf']) && file_exists($solicitud['documento_pdf'])) {
        unlink($solicitud['documento_pdf']);
    }
    
    // Eliminar la solicitud de la base de datos
    $sql = "DELETE FROM solicitudes_vacaciones WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta de eliminación: ' . $conn->error);
    }
    
    // Bind de parámetros
    $stmt->bind_param('i', $solicitud_id);
    
    // Ejecutar la consulta
    if (!$stmt->execute()) {
        throw new Exception('Error al ejecutar la consulta: ' . $stmt->error);
    }
    
    // Verificar si se eliminó algún registro
    if ($stmt->affected_rows === 0) {
        throw new Exception('No se pudo eliminar la solicitud');
    }
    
    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'message' => 'Solicitud de vacaciones eliminada exitosamente'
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