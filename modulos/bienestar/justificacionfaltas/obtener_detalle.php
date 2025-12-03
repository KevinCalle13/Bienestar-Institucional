<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "SELECT j.*, u.nombre_usuario as nombre_estudiante,
            CASE 
                WHEN j.estado IS NULL OR j.estado = '' THEN 'Pendiente'
                ELSE j.estado
            END as estado
            FROM justificaciones j 
            LEFT JOIN usuarios u ON j.estudiante_id = u.id 
            WHERE j.id = ?";
    
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($fila = $resultado->fetch_assoc()) {
        header('Content-Type: application/json');
        echo json_encode($fila);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Justificación no encontrada']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'ID no proporcionado']);
}