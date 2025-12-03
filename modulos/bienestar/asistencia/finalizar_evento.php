<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['evento_id'])) {
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida']);
    exit;
}

$evento_id = $_POST['evento_id'];

// Verificar que el evento existe y está activo
$query = "SELECT estado FROM eventos WHERE id = ?";
$stmt = $conex->prepare($query);
$stmt->bind_param("i", $evento_id);
$stmt->execute();
$evento = $stmt->get_result()->fetch_assoc();

if (!$evento || $evento['estado'] !== 'activo') {
    echo json_encode(['success' => false, 'message' => 'Evento no encontrado o ya finalizado']);
    exit;
}

// Finalizar el evento
$query = "UPDATE eventos SET estado = 'finalizado' WHERE id = ?";
$stmt = $conex->prepare($query);
$stmt->bind_param("i", $evento_id);

if ($stmt->execute()) {
    // Marcar todas las asistencias pendientes como no confirmadas
    $query = "UPDATE asistencias 
             SET estado = 'no_confirmado' 
             WHERE evento_id = ? AND estado = 'pendiente'";
    $stmt = $conex->prepare($query);
    $stmt->bind_param("i", $evento_id);
    $stmt->execute();

    echo json_encode(['success' => true, 'message' => 'Evento finalizado exitosamente']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al finalizar el evento']);
}