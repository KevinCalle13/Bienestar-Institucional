<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Asegurarse de que los errores PHP no se muestren en la salida JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'config/db.php';

// Establecer conexión a la base de datos
$conn = conectarDB();

try {
    // Obtener datos JSON del cuerpo de la solicitud
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Datos JSON inválidos: ' . json_last_error_msg());
    }
    
    // Validar campos requeridos
    $camposRequeridos = [
        'id_usuario', 'nombre_completo', 'coordinacion_asignatura', 'cedula_identidad',
        'telefono_contacto', 'periodo_academico', 'direccion_solicitud', 'correo_electronico',
        'fecha_solicitud', 'puesto', 'tipo_sucursal', 'fecha_inicio_vacaciones',
        'fecha_final_vacaciones', 'total_dias_vacaciones', 'fecha_regreso_vacaciones'
    ];
    
    foreach ($camposRequeridos as $campo) {
        if (!isset($data[$campo]) || empty($data[$campo])) {
            throw new Exception("Campo requerido faltante: $campo");
        }
    }
    
    // Preparar la consulta SQL
    $sql = "INSERT INTO solicitudes_vacaciones (
        id_usuario, nombre_completo, coordinacion_asignatura, cedula_identidad,
        telefono_contacto, periodo_academico, direccion_solicitud, correo_electronico,
        fecha_solicitud, puesto, tipo_sucursal, fecha_inicio_vacaciones,
        fecha_final_vacaciones, total_dias_vacaciones, fecha_regreso_vacaciones,
        estado, fecha_creacion
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', NOW()
    )";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conn->error);
    }
    
    // Bind de parámetros
    $stmt->bind_param(
        'issssssssssssis',
        $data['id_usuario'],
        $data['nombre_completo'],
        $data['coordinacion_asignatura'],
        $data['cedula_identidad'],
        $data['telefono_contacto'],
        $data['periodo_academico'],
        $data['direccion_solicitud'],
        $data['correo_electronico'],
        $data['fecha_solicitud'],
        $data['puesto'],
        $data['tipo_sucursal'],
        $data['fecha_inicio_vacaciones'],
        $data['fecha_final_vacaciones'],
        $data['total_dias_vacaciones'],
        $data['fecha_regreso_vacaciones']
    );
    
    // Ejecutar la consulta
    if (!$stmt->execute()) {
        throw new Exception('Error al ejecutar la consulta: ' . $stmt->error);
    }
    
    $solicitud_id = $conn->insert_id;
    
    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'message' => 'Solicitud de vacaciones guardada exitosamente',
        'solicitud_id' => $solicitud_id
    ]);
    
} catch (Exception $e) {
    // Respuesta de error
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?>