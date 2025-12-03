<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

// Verificar que se recibieron todos los datos necesarios
if (!isset($_POST['estudiante_id'], $_POST['fecha_hora'], $_POST['motivo'])) {
    echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
    exit;
}

// Verificar si ya existe una cita en ese horario
$sql = "SELECT COUNT(*) as total FROM citas 
        WHERE fecha_hora = ? AND estado != 'Cancelada'";
$stmt = $conex->prepare($sql);
$stmt->bind_param("s", $_POST['fecha_hora']);
$stmt->execute();
$resultado = $stmt->get_result();
$row = $resultado->fetch_assoc();

if ($row['total'] > 0) {
    echo json_encode(['success' => false, 'error' => 'Este horario ya está reservado']);
    exit;
}

// Insertar la nueva cita
$sql = "INSERT INTO citas (estudiante_id, fecha_hora, motivo, estado) 
        VALUES (?, ?, ?, 'Pendiente')";
$stmt = $conex->prepare($sql);
$stmt->bind_param("iss", 
    $_POST['estudiante_id'],
    $_POST['fecha_hora'],
    $_POST['motivo']
);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Error al guardar la cita']);
}