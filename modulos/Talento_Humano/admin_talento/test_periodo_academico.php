<?php
require_once 'vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

try {
    // Ruta de la plantilla
    $templatePath = __DIR__ . '/vacaciones/SOLICITUD_VACACIONES_TEMPLATE.docx';
    
    if (!file_exists($templatePath)) {
        throw new Exception('Plantilla de documento no encontrada: ' . $templatePath);
    }
    
    // Crear el procesador de plantillas
    $templateProcessor = new TemplateProcessor($templatePath);
    
    // Valores de prueba para el periodo académico
    $periodos_prueba = [
        'Periodo 2023-2024',
        'Semestre 2023-B',
        'Año lectivo 2023-2024',
        'Periodo Académico 2023-2024',
        'PERIODO ACADÉMICO 2023-2024',
        '2023-2024',
        '2023-B',
        'No especificado'
    ];
    
    echo '<h1>Prueba de Periodo Académico en Plantilla</h1>';
    echo '<p>Esta página genera múltiples documentos de prueba con diferentes valores para el periodo académico.</p>';
    
    echo '<h2>Documentos generados:</h2>';
    echo '<ul>';
    
    // Generar un documento para cada valor de prueba
    foreach ($periodos_prueba as $index => $periodo) {
        // Asignar valores de prueba a las variables principales
        $templateProcessor->setValue('nombre_solicitante', 'Usuario de Prueba');
        $templateProcessor->setValue('cedula', '1234567890');
        $templateProcessor->setValue('teléfono_vacaciones', '0987654321');
        $templateProcessor->setValue('direccion_vacaciones', 'Dirección de prueba');
        $templateProcessor->setValue('correo_vacaciones', 'correo@test.com');
        $templateProcessor->setValue('fecha_vacaciones', date('d/m/Y'));
        $templateProcessor->setValue('puesto', 'Puesto de Prueba');
        $templateProcessor->setValue('tipo_sucursal', 'Sucursal de Prueba');
        $templateProcessor->setValue('inicio_vacaciones', date('d/m/Y'));
        $templateProcessor->setValue('fin_vacaciones', date('d/m/Y', strtotime('+15 days')));
        $templateProcessor->setValue('total_vacaciones', '15');
        $templateProcessor->setValue('fecha_regreso', date('d/m/Y', strtotime('+16 days')));
        
        // Asignar el valor de prueba para el periodo académico
        $templateProcessor->setValue('periodo', $periodo);
        
        // Generar nombre del archivo
        $nombreArchivo = 'Test_Periodo_' . ($index + 1) . '_' . date('YmdHis') . '.docx';
        $rutaArchivo = __DIR__ . '/vacaciones/' . $nombreArchivo;
        
        // Guardar el documento
        $templateProcessor->saveAs($rutaArchivo);
        
        echo '<li>Documento con periodo "' . htmlspecialchars($periodo) . '": <a href="vacaciones/' . htmlspecialchars($nombreArchivo) . '" download>' . htmlspecialchars($nombreArchivo) . '</a></li>';
        
        // Recargar la plantilla para el siguiente documento
        $templateProcessor = new TemplateProcessor($templatePath);
    }
    
    echo '</ul>';
    
    echo '<h2>Instrucciones:</h2>';
    echo '<p>1. Descargue los documentos generados.</p>';
    echo '<p>2. Abra cada documento y verifique cómo se muestra el valor del periodo académico.</p>';
    echo '<p>3. Compare los resultados para identificar si hay algún problema con valores específicos.</p>';
    
} catch (Exception $e) {
    // En caso de error, mostrar mensaje
    echo '<h1>Error al generar los documentos de prueba</h1>';
    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>