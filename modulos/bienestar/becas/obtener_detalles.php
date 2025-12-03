<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de solicitud no proporcionado']);
    exit;
}

$solicitudId = $_GET['id'];

$query = "SELECT 
    b.*, 
    e.cedula,
    e.nombres,
    e.apellidos,
    e.correo,
    e.telefono,
    f.ingresos_familiares,
    f.gastos_familiares,
    f.num_hermanos,
    f.situacion_laboral_padres
FROM becas_estudiantes b
LEFT JOIN estudiantes e ON b.estudiante_id = e.id
LEFT JOIN fichas_socioeconomicas f ON e.id = f.estudiante_id
WHERE b.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $solicitudId);
$stmt->execute();
$resultado = $stmt->get_result();
$stmt->close();

if ($resultado->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Solicitud no encontrada']);
    exit;
}

$solicitud = $resultado->fetch_assoc();

// Formatear fechas
$solicitud['fecha_solicitud'] = date('d/m/Y', strtotime($solicitud['fecha_solicitud']));
$solicitud['fecha_inicio'] = date('d/m/Y', strtotime($solicitud['fecha_inicio']));
$solicitud['fecha_fin'] = date('d/m/Y', strtotime($solicitud['fecha_fin']));

// Formatear valores monetarios
$solicitud['ingresos_familiares'] = number_format($solicitud['ingresos_familiares'], 2, ',', '.');
$solicitud['gastos_familiares'] = number_format($solicitud['gastos_familiares'], 2, ',', '.');

// Obtener el historial de cambios de estado
$queryHistorial = "SELECT fecha_cambio, estado_anterior, estado_nuevo, observaciones 
FROM historial_becas 
WHERE beca_id = ? 
ORDER BY fecha_cambio DESC";

$stmt = $conn->prepare($queryHistorial);
$stmt->bind_param("i", $solicitudId);
$stmt->execute();
$resultadoHistorial = $stmt->get_result();
$stmt->close();

$historial = [];
while ($cambio = $resultadoHistorial->fetch_assoc()) {
    $cambio['fecha_cambio'] = date('d/m/Y H:i:s', strtotime($cambio['fecha_cambio']));
    $historial[] = $cambio;
}

$solicitud['historial'] = $historial;

echo json_encode([
    'success' => true,
    'data' => $solicitud
]);
?>