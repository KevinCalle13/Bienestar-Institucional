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
    
    // Mostrar las variables
    echo "<h1>Variables en la plantilla de vacaciones</h1>";
    echo "<p>Plantilla: $templatePath</p>";
    echo "<ul>";
    foreach ($variables as $variable) {
        echo "<li>$variable</li>";
    }
    echo "</ul>";
    
    // Verificar específicamente las variables problemáticas
    echo "<h2>Verificación de variables específicas</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Variable</th><th>Presente en la plantilla</th></tr>";
    
    $variablesEspecificas = ['puesto', 'periodo', 'correo_vacaciones'];
    
    foreach ($variablesEspecificas as $var) {
        $presente = in_array($var, $variables) ? 'Sí' : 'No';
        echo "<tr><td>$var</td><td>$presente</td></tr>";
    }
    
    echo "</table>";
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>