<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

// Verificar que se recibió el ID
if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID no proporcionado']);
    exit;
}

$id = $_GET['id'];
$estudiante_id = $_SESSION['id'];

// Preparar la consulta para obtener los detalles de la justificación
$sql = "SELECT *, 
       CASE 
           WHEN estado IS NULL OR estado = '' THEN 'Pendiente'
           ELSE estado
       END as estado 
       FROM justificaciones WHERE id = ? AND estudiante_id = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("ii", $id, $estudiante_id);
$stmt->execute();
$resultado = $stmt->get_result();

// Verificar si se encontró la justificación
if ($resultado->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Justificación no encontrada']);
    exit;
}

// Obtener los datos y enviarlos como JSON
$justificacion = $resultado->fetch_assoc();

// Asegurarse de que los campos NULL se conviertan a cadenas vacías para JSON
$justificacion['observaciones'] = $justificacion['observaciones'] ?? '';
$justificacion['observacion_admin'] = $justificacion['observacion_admin'] ?? '';
$justificacion['fecha_revision'] = $justificacion['fecha_revision'] ?? '';

// Establecer el tipo de contenido como JSON
header('Content-Type: application/json');

// Enviar la respuesta
echo json_encode($justificacion);