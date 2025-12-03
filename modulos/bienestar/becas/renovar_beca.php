<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

if (!isset($_POST['solicitudId']) || !isset($_POST['nueva_fecha_fin']) || !isset($_POST['observaciones'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

$solicitudId = $_POST['solicitudId'];
$nuevaFechaFin = $_POST['nueva_fecha_fin'];
$observaciones = $_POST['observaciones'];

// Verificar que la solicitud existe y está aprobada
$stmt = $conn->prepare("SELECT estado, fecha_fin FROM becas_estudiantes WHERE id = ? AND estado = 'Aprobada'");
$stmt->bind_param("i", $solicitudId);
$stmt->execute();
$resultado = $stmt->get_result();
$stmt->close();

if ($resultado->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Solicitud no encontrada o no está en estado aprobada']);
    exit;
}

$solicitud = $resultado->fetch_assoc();

// Verificar que la nueva fecha es posterior a la fecha actual
$fechaActual = date('Y-m-d');
if ($nuevaFechaFin <= $fechaActual) {
    echo json_encode(['success' => false, 'message' => 'La nueva fecha de finalización debe ser posterior a la fecha actual']);
    exit;
}

// Actualizar la fecha de finalización y agregar observación sobre la renovación
$observacionRenovacion = date('Y-m-d H:i:s') . " - Beca renovada. Nueva fecha de finalización: $nuevaFechaFin\n" . $observaciones;

$stmt = $conn->prepare("UPDATE becas_estudiantes SET fecha_fin = ?, observaciones = CONCAT(IFNULL(observaciones, ''), ?) WHERE id = ?");
$stmt->bind_param("ssi", $nuevaFechaFin, $observacionRenovacion, $solicitudId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Beca renovada exitosamente']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al renovar la beca']);
}

$stmt->close();
?>