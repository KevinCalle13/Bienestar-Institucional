<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

if (!isset($_POST['solicitudId']) || !isset($_POST['accion']) || !isset($_POST['observaciones'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

$solicitudId = $_POST['solicitudId'];
$accion = $_POST['accion'];
$observaciones = $_POST['observaciones'];

// Verificar que la solicitud existe
$stmt = $conex->prepare("SELECT estado FROM becas_estudiantes WHERE id = ?");
$stmt->bind_param("i", $solicitudId);
$stmt->execute();
$resultado = $stmt->get_result();
$stmt->close();

if ($resultado->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Solicitud no encontrada']);
    exit;
}

$solicitud = $resultado->fetch_assoc();

// Validar la transición de estado
$estadoValido = false;
$nuevoEstado = '';
$mensaje = '';

switch ($accion) {
    case 'aprobar':
        if ($solicitud['estado'] === 'Pendiente') {
            $estadoValido = true;
            $nuevoEstado = 'Aprobada';
            $mensaje = 'Solicitud aprobada exitosamente';
        }
        break;
    
    case 'rechazar':
        if ($solicitud['estado'] === 'Pendiente') {
            $estadoValido = true;
            $nuevoEstado = 'Rechazada';
            $mensaje = 'Solicitud rechazada';
        }
        break;
    
    case 'finalizar':
        if ($solicitud['estado'] === 'Aprobada') {
            $estadoValido = true;
            $nuevoEstado = 'Finalizada';
            $mensaje = 'Beca finalizada exitosamente';
        }
        break;
    
    case 'baja':
        if ($solicitud['estado'] === 'Aprobada') {
            $estadoValido = true;
            $nuevoEstado = 'Baja';
            $mensaje = 'Beca dada de baja exitosamente';
        }
        break;
}

if (!$estadoValido) {
    echo json_encode(['success' => false, 'message' => 'Transición de estado no válida']);
    exit;
}

// Actualizar el estado de la solicitud
$stmt = $conex->prepare("UPDATE becas_estudiantes SET estado = ?, observaciones = ? WHERE id = ?");
$stmt->bind_param("ssi", $nuevoEstado, $observaciones, $solicitudId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => $mensaje]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar la solicitud']);
}

$stmt->close();
?>