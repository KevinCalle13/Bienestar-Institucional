<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if (!isset($_POST['id'], $_POST['estado'])) {
    echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
    exit;
}

// Validar que el estado sea válido
if (!in_array($_POST['estado'], ['pendiente', 'confirmada', 'cancelada', 'completada'])) {
    echo json_encode(['success' => false, 'error' => 'Estado no válido']);
    exit;
}

try {
    // Verificar que la cita exista y esté pendiente
    $sql = "SELECT estado FROM citas WHERE id = ?";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("i", $_POST['id']);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $cita = $resultado->fetch_assoc();

    if (!$cita) {
        echo json_encode(['success' => false, 'error' => 'Cita no encontrada']);
        exit;
    }

    if (strtolower($cita['estado']) !== 'pendiente') {
        echo json_encode(['success' => false, 'error' => 'Solo se pueden modificar citas pendientes']);
        exit;
    }

    // Actualizar el estado
    $sql = "UPDATE citas SET estado = ? WHERE id = ?";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("si", $_POST['estado'], $_POST['id']);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al actualizar el estado']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error en la base de datos: ' . $e->getMessage()]);
}