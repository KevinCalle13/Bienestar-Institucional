<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'ID de cita no proporcionado']);
    exit;
}

$cita_id = $_GET['id'];

try {
    $sql = "SELECT c.*, 
            e.nombre_usuario as estudiante_nombre,
            e.cedula as estudiante_cedula,
            DATE(c.fecha_hora) as fecha,
            TIME(c.fecha_hora) as hora
            FROM citas c
            INNER JOIN usuarios e ON c.estudiante_id = e.id
            WHERE c.id = ?";

    $stmt = $conex->prepare($sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Error en la preparación de la consulta: ' . $conex->error]);
        exit;
    }
    
    $stmt->bind_param("i", $cita_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error en la consulta: ' . $e->getMessage()]);
    exit;
}

if ($cita = $resultado->fetch_assoc()) {
    echo json_encode([
        'success' => true,
        'cita' => $cita
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Cita no encontrada'
    ]);
}
?>