<?php
require_once 'vendor/autoload.php';
require_once 'config/db.php';

use PhpOffice\PhpWord\TemplateProcessor;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Obtener el ID de la solicitud
        $solicitud_id = $_POST['solicitud_id'] ?? null;
        
        if (!$solicitud_id) {
            throw new Exception('ID de solicitud no proporcionado');
        }
        
        // Conectar a la base de datos y obtener los datos de la solicitud
        $conexion = conectarDB();
        $sql = "SELECT * FROM solicitudes_permisos WHERE id = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('i', $solicitud_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $solicitud = $resultado->fetch_assoc();
        
        if (!$solicitud) {
            throw new Exception('Solicitud no encontrada');
        }
        
        // Determinar qué template usar
        $template_type = $solicitud['template_type'] ?? 'PERMISOS_TEMPLATE';
        $templatePath = __DIR__ . '/permisos/' . $template_type . '.docx';
        
        // Verificar que la plantilla existe
        if (!file_exists($templatePath)) {
            throw new Exception('La plantilla ' . $template_type . '.docx no existe.');
        }
        
        // Crear el procesador de plantillas
        $templateProcessor = new TemplateProcessor($templatePath);
        
        // Datos básicos comunes a todos los templates
        $datos_basicos = [
            'Nombre completo' => $solicitud['nombre_completo'] ?? '',
            'Coordinación - Asignatura' => $solicitud['coordinacion_asignatura'] ?? '',
            'Cédula de identidad' => $solicitud['cedula_identidad'] ?? '',
            'Teléfono de contacto' => $solicitud['telefono_contacto'] ?? '',
            'Motivo de solicitud' => $solicitud['motivo_permiso'] ?? ''
        ];
        
        // Reemplazar datos básicos
        foreach ($datos_basicos as $variable => $valor) {
            $templateProcessor->setValue($variable, $valor);
        }
        
        // Reemplazar datos específicos según el tipo de template
        if ($template_type === 'PERMISOS_TEMPLATE') {
            // Template para reposición de horas y cambio de día
            $datos_especificos = [
                'Fecha(s) original(es) programada(s)' => $solicitud['fechas_originales'] ?? '',
                'Fecha(s) propuesta(s) para reposición o cambio' => $solicitud['fechas_propuestas'] ?? '',
                'Horas' => $solicitud['horas'] ?? '',
                'Justificación del permiso' => $solicitud['justificacion_permiso'] ?? ''
            ];
            
        } elseif ($template_type === 'PERMISOS2_TEMPLATE') {
            // Template para permisos personales
            $fecha_permiso = $solicitud['fecha_permiso'] ?? '';
            $fecha_fin = $solicitud ['fecha_fin_permiso'] ?? '';
           
            
            if (strpos($fecha_permiso, ' - ') !== false) {
                // Si hay un rango de fechas separado por " - "
                $fechas = explode(' - ', $fecha_permiso);
                $fecha_inicio = trim($fechas[0]);
                $fecha_fin = trim($fechas[1]);
            } else {
                // Solo hay una fecha
                $fecha_inicio = $fecha_permiso;
            }
            
            $datos_especificos = [
                'Fecha_permiso' => $fecha_inicio, // Solo fecha de inicio
                'Fecha_fin_permiso' => $fecha_fin, // Solo fecha de fin (opcional)
                'hora_hora' => $solicitud['hora_hora'] ?? '',
                'Justificación del permiso' => $solicitud['justificacion_permiso'] ?? ''
            ];
            
        } elseif ($template_type === 'PERMISOS3_TEMPLATE') {
            // Template para reemplazo docente
            $datos_especificos = [
                'Tipo_solicitud1' => $solicitud['tipo_solicitud'] ?? '',
                'fecha_reemplazo' => $solicitud['fecha_reemplazo'] ?? '',
                'hora_inicio' => $solicitud['hora_inicio'] ?? '',
                'hora_final' => $solicitud['hora_final'] ?? '',
                'dias_afectados' => $solicitud['dias_afectados'] ?? '',
                'asignada' => $solicitud['aula_asignada'] ?? '',
                'nombre_reemplazo' => $solicitud['nombre_reemplazo'] ?? '',
                'asignatura_domina' => $solicitud['asignatura_domina'] ?? '',
                'email_institucional' => $solicitud['email_institucional'] ?? '',
                'telefono_reemplazo' => $solicitud['telefono_reemplazo'] ?? '',
                'motivo_reemplazo' => $solicitud['motivo_reemplazo'] ?? '',
                'compesacion' => $solicitud['plan_compensacion'] ?? ''
            ];
        } else {
            $datos_especificos = [];
        }
        
        // Reemplazar datos específicos
        foreach ($datos_especificos as $variable => $valor) {
            $templateProcessor->setValue($variable, $valor);
        }
        
        // Generar nombre único para el archivo
        $tipo_documento = '';
        if ($template_type === 'PERMISOS_TEMPLATE') {
            $tipo_documento = 'Reposicion';
        } elseif ($template_type === 'PERMISOS2_TEMPLATE') {
            $tipo_documento = 'Personal';
        } elseif ($template_type === 'PERMISOS3_TEMPLATE') {
            $tipo_documento = 'Reemplazo';
        }
        
        $nombreArchivo = 'Permiso_' . $tipo_documento . '_' . date('Y-m-d_H-i-s') . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $solicitud['nombre_completo']) . '.docx';
        
        // Configurar headers para descarga
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Cache-Control: max-age=0');
        
        // Generar y enviar el documento
        $templateProcessor->saveAs('php://output');
        
        $stmt->close();
        $conexion->close();
        
    } catch (Exception $e) {
        // En caso de error, mostrar mensaje
        http_response_code(500);
        echo 'Error al generar el documento: ' . $e->getMessage();
    }
} else {
    // Si no es POST, redirigir
    header('Location: permisos.php');
    exit;
}
?>