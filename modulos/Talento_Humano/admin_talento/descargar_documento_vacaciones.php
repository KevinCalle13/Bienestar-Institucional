<?php
require_once 'config/db.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

try {
    // Verificar que se proporcione el ID de la solicitud
    if (!isset($_GET['solicitud_id'])) {
        throw new Exception('ID de solicitud no proporcionado');
    }
    
    $solicitud_id = intval($_GET['solicitud_id']);
    
    if ($solicitud_id <= 0) {
        throw new Exception('ID de solicitud inválido');
    }
    
    // Obtener datos de la solicitud de vacaciones y datos completos del usuario
    $sql = "SELECT sv.*, u.primer_nombre, u.primer_apellido, u.segundo_nombre, u.segundo_apellido, 
            u.cargo, u.periodo_academico 
            FROM solicitudes_vacaciones sv 
            LEFT JOIN usuario u ON sv.id_usuario = u.id_usuario 
            WHERE sv.id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conn->error);
    }
    
    $stmt->bind_param('i', $solicitud_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('Solicitud no encontrada');
    }
    
    $solicitud = $resultado->fetch_assoc();
    $stmt->close();
    
    // Ruta de la plantilla
    $templatePath = __DIR__ . '/vacaciones/SOLICITUD_VACACIONES_TEMPLATE.docx';
    
    if (!file_exists($templatePath)) {
        throw new Exception('Plantilla de documento no encontrada: ' . $templatePath);
    }
    
    // Crear el procesador de plantillas
    $templateProcessor = new TemplateProcessor($templatePath);
    
    // Construir nombre completo
    $nombre_completo = trim($solicitud['primer_nombre'] . ' ' . 
                           ($solicitud['segundo_nombre'] ? $solicitud['segundo_nombre'] . ' ' : '') . 
                           $solicitud['primer_apellido'] . ' ' . 
                           ($solicitud['segundo_apellido'] ? $solicitud['segundo_apellido'] : ''));
    
    // Si no se pudo construir desde la tabla usuario, usar el nombre de la solicitud
    if (empty(trim($nombre_completo))) {
        $nombre_completo = $solicitud['nombre_completo'];
    }
    
    // Formatear fechas
    $fecha_solicitud = date('d/m/Y', strtotime($solicitud['fecha_solicitud']));
    $fecha_inicio = date('d/m/Y', strtotime($solicitud['fecha_inicio_vacaciones']));
    $fecha_final = date('d/m/Y', strtotime($solicitud['fecha_final_vacaciones']));
    $fecha_regreso = date('d/m/Y', strtotime($solicitud['fecha_regreso_vacaciones']));
    
    // Reemplazar las variables en la plantilla
    $templateProcessor->setValue('nombre_solicitante', $nombre_completo);
    $templateProcessor->setValue('cedula', $solicitud['cedula_identidad']);
    $templateProcessor->setValue('teléfono_vacaciones', $solicitud['telefono_contacto']);
    $templateProcessor->setValue('direccion_vacaciones', $solicitud['direccion_solicitud']);
    $templateProcessor->setValue('correo_vacaciones', $solicitud['correo_electronico']);
    $templateProcessor->setValue('fecha_vacaciones', $fecha_solicitud);
    
    // Usar el campo cargo del usuario como puesto
    $puesto = !empty($solicitud['cargo']) ? $solicitud['cargo'] : (!empty($solicitud['puesto']) ? $solicitud['puesto'] : 'No especificado');
    $templateProcessor->setValue('puesto', $puesto);
    
    $templateProcessor->setValue('tipo_sucursal', $solicitud['tipo_sucursal']);
    $templateProcessor->setValue('inicio_vacaciones', $fecha_inicio);
    
    // Asignar directamente el valor del periodo académico
    // Primero verificamos si existe y no está vacío
    if (isset($solicitud['periodo_academico']) && !empty(trim($solicitud['periodo_academico']))) {
        $periodo = trim($solicitud['periodo_academico']);
        
        // Limpiar cualquier carácter invisible
        $periodo = preg_replace('/[\x00-\x1F\x7F]/u', '', $periodo);
    } else {
        $periodo = 'No especificado';
    }
    
    // Forzar un valor específico para pruebas (comentar en producción)
    // $periodo = 'PERIODO ACADÉMICO 2023-2024';
    
    // Imprimir para depuración
    error_log('Periodo académico original: "' . (isset($solicitud['periodo_academico']) ? $solicitud['periodo_academico'] : 'NULL') . '"');
    error_log('Periodo académico asignado: "' . $periodo . '"');
    
    // Asegurarse de que el valor se asigne correctamente a la plantilla
    $templateProcessor->setValue('periodo', $periodo);
    
    $templateProcessor->setValue('fin_vacaciones', $fecha_final);
    $templateProcessor->setValue('total_vacaciones', $solicitud['total_dias_vacaciones']);
    $templateProcessor->setValue('fecha_regreso', $fecha_regreso);
    
    // Generar nombre del archivo
    $nombreArchivo = 'Solicitud_Vacaciones_' . str_replace(' ', '_', $nombre_completo) . '_' . date('Y-m-d') . '.docx';
    
    // Configurar headers para descarga
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: max-age=0');
    header('Cache-Control: max-age=1');
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    header('Cache-Control: cache, must-revalidate');
    header('Pragma: public');
    
    // Generar y enviar el documento
    $templateProcessor->saveAs('php://output');
    
} catch (Exception $e) {
    // En caso de error, mostrar mensaje
    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>Error al generar el documento</h1>';
    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><a href="javascript:history.back()">Volver</a></p>';
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>