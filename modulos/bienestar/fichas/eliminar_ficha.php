<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

$ficha_id = $_GET['id'];

// Verificar si la ficha existe
$check_sql = "SELECT id FROM fichas_estudiantes WHERE id = ?";
$check_stmt = $conex->prepare($check_sql);
$check_stmt->bind_param("i", $ficha_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Ficha no encontrada']);
    exit;
}

// En lugar de eliminar, marcar como inactivo
$update_sql = "UPDATE fichas_estudiantes SET estado = 'inactivo', updated_by = ? WHERE id = ?";
$update_stmt = $conex->prepare($update_sql);
$update_stmt->bind_param("ii", $_SESSION['id'], $ficha_id);

if ($update_stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Ficha marcada como inactiva correctamente']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al actualizar la ficha']);
}