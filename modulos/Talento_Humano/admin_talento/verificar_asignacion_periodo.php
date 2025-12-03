<?php
require_once 'vendor/autoload.php';
require_once 'conexion.php';

use PhpOffice\PhpWord\TemplateProcessor;

// Configuración de encabezados para descargar
header('Content-Type: text/html; charset=utf-8');

// Función para limpiar valores
function limpiarValor($valor) {
    if (isset($valor) && trim($valor) !== '') {
        // Eliminar caracteres invisibles y espacios extras
        $limpio = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $valor));
        return $limpio;
    }
    return 'No especificado';
}

// Crear una tabla HTML para mostrar los resultados
echo "<html><head><title>Verificación de Asignación de Periodo</title>
      <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .test-case { margin-bottom: 20px; }
        h2 { color: #333; }
      </style>
      </head><body>
      <h1>Verificación de Asignación de Periodo Académico</h1>";

// Casos de prueba
$casos = [
    ['valor' => 'Periodo 2023-2024', 'descripcion' => 'Valor normal'],
    ['valor' => ' Periodo con espacios ', 'descripcion' => 'Valor con espacios'],
    ['valor' => "\t\nPeriodo con caracteres invisibles\r\n", 'descripcion' => 'Valor con caracteres invisibles'],
    ['valor' => '', 'descripcion' => 'Valor vacío'],
    ['valor' => null, 'descripcion' => 'Valor null'],
    ['valor' => '   ', 'descripcion' => 'Solo espacios']
];

echo "<div class='test-case'>
      <h2>Casos de prueba</h2>
      <table>
        <tr>
          <th>Caso</th>
          <th>Valor Original</th>
          <th>Representación Hex</th>
          <th>Valor Limpio</th>
          <th>Resultado en Plantilla</th>
        </tr>";

foreach ($casos as $index => $caso) {
    $valorOriginal = $caso['valor'];
    $descripcion = $caso['descripcion'];
    
    // Obtener representación hexadecimal
    $hex = '';
    if ($valorOriginal !== null) {
        $hex = bin2hex($valorOriginal);
    } else {
        $hex = 'NULL';
    }
    
    // Aplicar la lógica de limpieza
    $valorLimpio = limpiarValor($valorOriginal);
    
    // Simular lo que se asignaría a la plantilla
    $valorPlantilla = $valorLimpio;
    
    echo "<tr>
          <td>{$descripcion}</td>
          <td>" . ($valorOriginal === null ? 'NULL' : htmlspecialchars($valorOriginal)) . "</td>
          <td>{$hex}</td>
          <td>{$valorLimpio}</td>
          <td>{$valorPlantilla}</td>
        </tr>";
}

echo "</table></div>";

// Verificar la plantilla real
echo "<div class='test-case'>
      <h2>Verificación de la Plantilla Real</h2>";

try {
    $templatePath = 'SOLICITUD_VACACIONES_TEMPLATE.docx';
    $templateProcessor = new TemplateProcessor($templatePath);
    
    // Obtener todas las variables de la plantilla
    $variables = $templateProcessor->getVariables();
    
    echo "<p>Variables encontradas en la plantilla:</p>
          <ul>";
    foreach ($variables as $variable) {
        echo "<li>{$variable}</li>";
    }
    echo "</ul>";
    
    // Verificar específicamente la variable 'periodo'
    if (in_array('periodo', $variables)) {
        echo "<p style='color: green;'>✓ La variable 'periodo' existe en la plantilla.</p>";
        
        // Probar asignación
        $periodoTest = "Periodo de Prueba 2023-2024";
        $templateProcessor->setValue('periodo', $periodoTest);
        
        // Guardar una copia temporal para verificación
        $tempFile = 'temp_verificacion_periodo.docx';
        $templateProcessor->saveAs($tempFile);
        
        echo "<p>Se ha creado un archivo temporal con el periodo asignado: '{$periodoTest}'</p>";
        echo "<p>Archivo guardado como: {$tempFile}</p>";
        echo "<p>Puede descargar este archivo para verificar que el periodo se ha asignado correctamente.</p>";
    } else {
        echo "<p style='color: red;'>✗ La variable 'periodo' NO existe en la plantilla.</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error al procesar la plantilla: " . $e->getMessage() . "</p>";
}

echo "</div>";

// Verificar la función de descarga real
echo "<div class='test-case'>
      <h2>Análisis del Código de Descarga</h2>";

// Mostrar el código relevante de descargar_documento_vacaciones.php
$filePath = 'descargar_documento_vacaciones.php';
if (file_exists($filePath)) {
    $fileContent = file_get_contents($filePath);
    
    // Buscar la sección relevante
    if (preg_match('/\/\/\s*Asignar periodo académico[\s\S]*?\$templateProcessor->setValue\([\'"]periodo[\'"],\s*\$periodo\);/m', $fileContent, $matches)) {
        echo "<p>Código de asignación de periodo encontrado:</p>";
        echo "<pre>" . htmlspecialchars($matches[0]) . "</pre>";
        
        // Verificar si hay duplicación
        $count = substr_count($fileContent, "\$templateProcessor->setValue('periodo', \$periodo);");
        if ($count > 1) {
            echo "<p style='color: red;'>⚠️ Se encontraron {$count} asignaciones a la variable 'periodo'. Esto podría causar problemas.</p>";
        } else {
            echo "<p style='color: green;'>✓ Solo hay una asignación a la variable 'periodo'.</p>";
        }
    } else {
        echo "<p>No se encontró el código de asignación de periodo.</p>";
    }
} else {
    echo "<p>No se pudo encontrar el archivo {$filePath}.</p>";
}

echo "</div>";

echo "</body></html>";
?>