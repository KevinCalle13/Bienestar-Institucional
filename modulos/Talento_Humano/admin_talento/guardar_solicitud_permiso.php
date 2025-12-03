<?php
require_once 'config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

try {
    // Obtener datos JSON del cuerpo de la petición
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos JSON inválidos');
    }
    
    // Validar campos requeridos básicos
    $camposRequeridos = [
        'nombre_completo',
        'coordinacion_asignatura', 
        'cedula_identidad',
        'telefono_contacto',
        'motivo_permiso',
        'template_type'
    ];
    
    foreach ($camposRequeridos as $campo) {
        if (empty($input[$campo])) {
            throw new Exception("El campo {$campo} es requerido");
        }
    }
    
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Limpiar y validar datos básicos
    $nombre_completo = limpiarDato($input['nombre_completo'], $conexion);
    $coordinacion_asignatura = limpiarDato($input['coordinacion_asignatura'], $conexion);
    $cedula_identidad = limpiarDato($input['cedula_identidad'], $conexion);
    $telefono_contacto = limpiarDato($input['telefono_contacto'], $conexion);
    $motivo_permiso = limpiarDato($input['motivo_permiso'], $conexion);
    $template_type = limpiarDato($input['template_type'], $conexion);
    
    // Preparar campos dinámicos según el tipo de template
    $campos_dinamicos = [];
    $valores_dinamicos = [];
    $tipos_dinamicos = '';
    
    if ($template_type === 'PERMISOS_TEMPLATE') {
        // Campos para reposición de horas y cambio de día
        $campos_dinamicos = ['fechas_originales', 'fechas_propuestas', 'horas', 'justificacion_permiso'];
        $valores_dinamicos = [
            limpiarDato($input['fechas_originales'] ?? '', $conexion),
            isset($input['fechas_propuestas']) ? limpiarDato($input['fechas_propuestas'], $conexion) : null,
            (int)($input['horas'] ?? 0),
            limpiarDato($input['justificacion_permiso'] ?? '', $conexion)
        ];
        $tipos_dinamicos = 'ssis';
        
    } elseif ($template_type === 'PERMISOS2_TEMPLATE') {
        // Campos para permisos personales
        $campos_dinamicos = ['fecha_permiso', 'fecha_fin_permiso', 'hora_hora', 'justificacion_permiso'];
        $valores_dinamicos = [
            limpiarDato($input['fecha_permiso'] ?? '', $conexion),
            limpiarDato($input['fecha_fin_permiso'] ?? '', $conexion),
            limpiarDato($input['hora_hora'] ?? '', $conexion),
            limpiarDato($input['justificacion_permiso'] ?? '', $conexion)
        ];
        $tipos_dinamicos = 'ssss';
        
    } elseif ($template_type === 'PERMISOS3_TEMPLATE') {
        // Campos para reemplazo docente
        $campos_dinamicos = [
            'tipo_solicitud', 'fecha_reemplazo', 'hora_inicio', 'hora_final', 
            'dias_afectados', 'aula_asignada', 'nombre_reemplazo', 'asignatura_domina',
            'email_institucional', 'telefono_reemplazo', 'motivo_reemplazo', 'plan_compensacion'
        ];
        $valores_dinamicos = [
            limpiarDato($input['tipo_solicitud'] ?? '', $conexion),
            limpiarDato($input['fecha_reemplazo'] ?? '', $conexion),
            limpiarDato($input['hora_inicio'] ?? '', $conexion),
            limpiarDato($input['hora_final'] ?? '', $conexion),
            limpiarDato($input['dias_afectados'] ?? '', $conexion),
            limpiarDato($input['aula_asignada'] ?? '', $conexion),
            limpiarDato($input['nombre_reemplazo'] ?? '', $conexion),
            limpiarDato($input['asignatura_domina'] ?? '', $conexion),
            limpiarDato($input['email_institucional'] ?? '', $conexion),
            limpiarDato($input['telefono_reemplazo'] ?? '', $conexion),
            limpiarDato($input['motivo_reemplazo'] ?? '', $conexion),
            limpiarDato($input['plan_compensacion'] ?? '', $conexion)
        ];
        $tipos_dinamicos = 'ssssssssssss';
    }
    
    // Construir la consulta SQL dinámicamente
    $campos_base = [
        'usuario_id', 'nombre_completo', 'coordinacion_asignatura', 'cedula_identidad',
        'telefono_contacto', 'motivo_permiso', 'template_type', 'estado'
    ];
    
    $todos_campos = array_merge($campos_base, $campos_dinamicos);
    $placeholders = str_repeat('?,', count($todos_campos) - 1) . '?';
    
    $sql = "INSERT INTO solicitudes_permisos (" . implode(', ', $todos_campos) . ") VALUES (" . $placeholders . ")";
    
    $stmt = $conexion->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conexion->error);
    }
    
    // Obtener usuario_id directamente del input o buscar por cédula como fallback
    $usuario_id = isset($input['usuario_id']) ? (int)$input['usuario_id'] : null;
    
    // Si no se proporciona usuario_id, buscar por cédula como fallback
    if (!$usuario_id && !empty($cedula_identidad)) {
        $sql_usuario = "SELECT id_usuario FROM usuario WHERE ci_pass = ? LIMIT 1";
        $stmt_usuario = $conexion->prepare($sql_usuario);
        $stmt_usuario->bind_param('s', $cedula_identidad);
        $stmt_usuario->execute();
        $resultado_usuario = $stmt_usuario->get_result();
        if ($fila_usuario = $resultado_usuario->fetch_assoc()) {
            $usuario_id = $fila_usuario['id_usuario'];
        }
        $stmt_usuario->close();
    }
    
    // Preparar todos los valores para bind_param
    $valores_base = [
        $usuario_id,
        $nombre_completo,
        $coordinacion_asignatura,
        $cedula_identidad,
        $telefono_contacto,
        $motivo_permiso,
        $template_type,
        'pendiente'
    ];
    
    $todos_valores = array_merge($valores_base, $valores_dinamicos);
    $tipos_base = 'isssssss';
    $todos_tipos = $tipos_base . $tipos_dinamicos;
    
    // Ejecutar la consulta
    $stmt->bind_param($todos_tipos, ...$todos_valores);
    
    if ($stmt->execute()) {
        $solicitud_id = $conexion->insert_id;
        
        // Obtener la solicitud recién creada
        $sql_select = "SELECT * FROM solicitudes_permisos WHERE id = ?";
        $stmt_select = $conexion->prepare($sql_select);
        $stmt_select->bind_param('i', $solicitud_id);
        $stmt_select->execute();
        $resultado = $stmt_select->get_result();
        $solicitud = $resultado->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'message' => 'Solicitud guardada exitosamente',
            'solicitud' => $solicitud
        ]);
        
        $stmt_select->close();
    } else {
        throw new Exception('Error al guardar la solicitud: ' . $stmt->error);
    }
    
    $stmt->close();
    $conexion->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>