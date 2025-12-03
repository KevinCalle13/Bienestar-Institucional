<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

$sql = "SELECT c.*, u.nombre_usuario as profesional_nombre 
        FROM citas c 
        LEFT JOIN usuarios u ON c.profesional_id = u.id 
        WHERE c.estado != 'Cancelada'";
$resultado = $conex->query($sql);

$eventos = [];
while ($cita = $resultado->fetch_assoc()) {
    $color = '';
    switch ($cita['estado']) {
        case 'Pendiente':
            $color = '#ffc107'; // amarillo
            break;
        case 'Aprobada':
            $color = '#28a745'; // verde
            break;
    }

    $eventos[] = [
        'id' => $cita['id'],
        'title' => 'Reservado - ' . $cita['profesional_nombre'],
        'start' => $cita['fecha_hora'],
        'end' => date('Y-m-d H:i:s', strtotime($cita['fecha_hora'] . '+60 minutes')),  // Cambiado de '+30 minutes' a '+60 minutes'
        'backgroundColor' => $color,
        'borderColor' => $color
    ];
}

header('Content-Type: application/json');
echo json_encode($eventos);