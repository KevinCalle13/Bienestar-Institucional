<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Asegurarse de que los errores PHP no se muestren en la salida JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'config/db.php';

try {
    // Conectar a la base de datos
    $conn = conectarDB();
    
    if (!$conn) {
        throw new Exception('Error al conectar con la base de datos');
    }
    
    // Consulta para obtener todas las solicitudes de vacaciones con datos del usuario
    $sql = "SELECT 
                sv.id,
                sv.id_usuario,
                sv.nombre_completo,
                sv.coordinacion_asignatura,
                sv.cedula_identidad,
                sv.telefono_contacto,
                sv.periodo_academico,
                sv.direccion_solicitud,
                sv.correo_electronico,
                sv.fecha_solicitud,
                sv.puesto,
                sv.tipo_sucursal,
                sv.fecha_inicio_vacaciones,
                sv.fecha_final_vacaciones,
                sv.total_dias_vacaciones,
                sv.fecha_regreso_vacaciones,
                sv.estado,
                sv.documento_pdf,
                sv.fecha_creacion,
                u.primer_nombre,
                u.primer_apellido,
                u.segundo_nombre,
                u.segundo_apellido
            FROM solicitudes_vacaciones sv
            LEFT JOIN usuario u ON sv.id_usuario = u.id_usuario
            ORDER BY sv.fecha_creacion DESC";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        throw new Exception('Error al ejecutar la consulta: ' . $conn->error);
    }
    
    $solicitudes = [];
    
    while ($row = $result->fetch_assoc()) {
        // Construir nombre completo desde la tabla usuario si está disponible
        $nombre_usuario = '';
        if (!empty($row['primer_nombre']) || !empty($row['primer_apellido'])) {
            $nombre_usuario = trim(
                ($row['primer_nombre'] ?? '') . ' ' . 
                ($row['segundo_nombre'] ?? '') . ' ' . 
                ($row['primer_apellido'] ?? '') . ' ' . 
                ($row['segundo_apellido'] ?? '')
            );
        }
        
        // Usar el nombre de la tabla usuario si está disponible, sino el de la solicitud
        $nombre_final = !empty($nombre_usuario) ? $nombre_usuario : $row['nombre_completo'];
        
        $solicitudes[] = [
            'id' => (int)$row['id'],
            'id_usuario' => (int)$row['id_usuario'],
            'nombre_completo' => $row['nombre_completo'],
            'coordinacion_asignatura' => $row['coordinacion_asignatura'],
            'cedula_identidad' => $row['cedula_identidad'],
            'telefono_contacto' => $row['telefono_contacto'],
            'periodo_academico' => $row['periodo_academico'],
            'direccion_solicitud' => $row['direccion_solicitud'],
            'correo_electronico' => $row['correo_electronico'],
            'fecha_solicitud' => $row['fecha_solicitud'],
            'puesto' => $row['puesto'],
            'tipo_sucursal' => $row['tipo_sucursal'],
            'fecha_inicio_vacaciones' => $row['fecha_inicio_vacaciones'],
            'fecha_final_vacaciones' => $row['fecha_final_vacaciones'],
            'total_dias_vacaciones' => (int)$row['total_dias_vacaciones'],
            'fecha_regreso_vacaciones' => $row['fecha_regreso_vacaciones'],
            'estado' => $row['estado'],
            'documento_pdf' => $row['documento_pdf'],
            'fecha_creacion' => $row['fecha_creacion'],
            'usuario' => [
                'nombre' => $nombre_final,
                'primer_nombre' => $row['primer_nombre'],
                'segundo_nombre' => $row['segundo_nombre'],
                'primer_apellido' => $row['primer_apellido'],
                'segundo_apellido' => $row['segundo_apellido']
            ]
        ];
    }
    
    // Cerrar conexión
    $conn->close();
    
    // Devolver respuesta exitosa
    echo json_encode([
        'success' => true,
        'data' => $solicitudes,
        'total' => count($solicitudes)
    ]);
    
} catch (Exception $e) {
    // Manejo de errores
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>