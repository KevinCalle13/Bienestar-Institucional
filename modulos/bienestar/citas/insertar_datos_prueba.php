<?php
require_once '../../../conexion.php';

// Insertar un usuario de prueba si no existe
$sql_usuario = "INSERT IGNORE INTO usuarios (id, nombre_usuario, email, password, rol) VALUES (1, 'Juan Pérez', 'juan.perez@estudiante.edu', 'password123', 'estudiante')";
$conex->query($sql_usuario);

// Insertar citas de prueba
$citas_prueba = [
    [
        'estudiante_id' => 1,
        'fecha_hora' => '2024-01-15 10:00:00',
        'motivo' => 'Consulta psicológica por estrés académico',
        'estado' => 'pendiente'
    ],
    [
        'estudiante_id' => 1,
        'fecha_hora' => '2024-01-16 14:30:00',
        'motivo' => 'Seguimiento de bienestar estudiantil',
        'estado' => 'confirmada'
    ],
    [
        'estudiante_id' => 1,
        'fecha_hora' => '2024-01-17 09:15:00',
        'motivo' => 'Orientación vocacional',
        'estado' => 'pendiente'
    ]
];

foreach ($citas_prueba as $cita) {
    $sql = "INSERT INTO citas (estudiante_id, fecha_hora, motivo, estado, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("isss", $cita['estudiante_id'], $cita['fecha_hora'], $cita['motivo'], $cita['estado']);
    $stmt->execute();
}

echo "Datos de prueba insertados correctamente.\n";
echo "Se han creado 3 citas de prueba para el usuario Juan Pérez.\n";
?>