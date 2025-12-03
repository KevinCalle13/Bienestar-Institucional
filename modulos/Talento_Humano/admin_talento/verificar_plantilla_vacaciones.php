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
    
    // Obtener todas las variables de la plantilla
    $variables = $templateProcessor->getVariables();
    
    // Mostrar información de la plantilla
    echo '<h1>Variables en la plantilla de vacaciones</h1>';
    echo '<ul>';
    foreach ($variables as $variable) {
        echo '<li>' . htmlspecialchars($variable) . '</li>';
    }
    echo '</ul>';
    
    // Verificar específicamente las variables que nos interesan
    echo '<h2>Verificación de variables específicas</h2>';
    echo '<ul>';
    $variablesEspecificas = ['periodo', 'puesto', 'correo_vacaciones'];
    foreach ($variablesEspecificas as $variable) {
        $encontrada = in_array($variable, $variables);
        echo '<li>' . htmlspecialchars($variable) . ': ' . ($encontrada ? 'Encontrada' : 'No encontrada') . '</li>';
    }
    echo '</ul>';
    
    // Crear una versión de prueba del documento
    echo '<h2>Crear documento de prueba</h2>';
    
    // Asignar valores de prueba a todas las variables
    foreach ($variables as $variable) {
        $templateProcessor->setValue($variable, "TEST_{$variable}");
    }
    
    // Asignar valores específicos a las variables que nos interesan
    $templateProcessor->setValue('periodo', 'PERIODO_ACADEMICO_TEST');
    $templateProcessor->setValue('puesto', 'PUESTO_TEST');
    $templateProcessor->setValue('correo_vacaciones', 'correo@test.com');
    
    // Generar nombre del archivo
    $nombreArchivo = 'Plantilla_Vacaciones_Test_' . date('Y-m-d_H-i-s') . '.docx';
    $rutaArchivo = __DIR__ . '/vacaciones/' . $nombreArchivo;
    
    // Guardar el documento
    $templateProcessor->saveAs($rutaArchivo);
    
    echo '<p>Documento de prueba creado: ' . htmlspecialchars($nombreArchivo) . '</p>';
    echo '<p><a href="vacaciones/' . htmlspecialchars($nombreArchivo) . '" download>Descargar documento de prueba</a></p>';
    
} catch (Exception $e) {
    // En caso de error, mostrar mensaje
    echo '<h1>Error al verificar la plantilla</h1>';
    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>