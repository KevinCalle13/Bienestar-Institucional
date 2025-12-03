<?php
/**
 * Script para crear las tablas necesarias para las nuevas secciones:
 * - OFERTA LABORAL
 * - EVALUACIÓN DOCENTE
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Leer el archivo SQL
$sql_file = 'crear_tablas_nuevas_secciones.sql';

if (!file_exists($sql_file)) {
    die("Error: No se encontró el archivo SQL: $sql_file");
}

$sql_content = file_get_contents($sql_file);

if ($sql_content === false) {
    die("Error: No se pudo leer el archivo SQL");
}

// Dividir el contenido en consultas individuales
$queries = explode(';', $sql_content);

$resultados = [];
$errores = [];
$consultas_ejecutadas = 0;

echo "<!DOCTYPE html>";
echo "<html lang='es'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Creación de Tablas - Nuevas Secciones</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }";
echo ".container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }";
echo ".success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin: 10px 0; }";
echo ".error { color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; margin: 10px 0; }";
echo ".info { color: #0c5460; background-color: #d1ecf1; border: 1px solid #bee5eb; padding: 10px; border-radius: 5px; margin: 10px 0; }";
echo ".query { background-color: #f8f9fa; border-left: 4px solid #007bff; padding: 10px; margin: 10px 0; font-family: monospace; font-size: 12px; }";
echo "h1 { color: #333; text-align: center; }";
echo "h2 { color: #666; border-bottom: 2px solid #eee; padding-bottom: 10px; }";
echo ".btn { display: inline-block; padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }";
echo ".btn:hover { background-color: #0056b3; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h1>🚀 Creación de Tablas para Nuevas Secciones</h1>";
echo "<div class='info'><strong>Proceso:</strong> Creando tablas para OFERTA LABORAL y EVALUACIÓN DOCENTE</div>";

// Ejecutar cada consulta
foreach ($queries as $query) {
    $query = trim($query);
    
    // Saltar consultas vacías o comentarios
    if (empty($query) || strpos($query, '--') === 0) {
        continue;
    }
    
    echo "<div class='query'>Ejecutando: " . htmlspecialchars(substr($query, 0, 100)) . "...</div>";
    
    if ($conexion->query($query)) {
        $consultas_ejecutadas++;
        echo "<div class='success'>✅ Consulta ejecutada exitosamente</div>";
        
        // Verificar si es una consulta CREATE TABLE
        if (stripos($query, 'CREATE TABLE') !== false) {
            preg_match('/CREATE TABLE.*?`?([a-zA-Z_]+)`?/i', $query, $matches);
            if (isset($matches[1])) {
                $tabla = $matches[1];
                echo "<div class='info'>📋 Tabla creada: <strong>$tabla</strong></div>";
            }
        }
        
        // Verificar si es una consulta INSERT
        if (stripos($query, 'INSERT INTO') !== false) {
            $filas_afectadas = $conexion->affected_rows;
            echo "<div class='info'>📝 Registros insertados: <strong>$filas_afectadas</strong></div>";
        }
        
    } else {
        $error = $conexion->error;
        $errores[] = $error;
        echo "<div class='error'>❌ Error: " . htmlspecialchars($error) . "</div>";
    }
    
    echo "<hr style='margin: 20px 0; border: none; border-top: 1px solid #eee;'>";
}

echo "<h2>📊 Resumen de Ejecución</h2>";
echo "<div class='info'>";
echo "<strong>Consultas ejecutadas exitosamente:</strong> $consultas_ejecutadas<br>";
echo "<strong>Errores encontrados:</strong> " . count($errores) . "<br>";
echo "</div>";

if (count($errores) > 0) {
    echo "<h3>⚠️ Errores Detallados:</h3>";
    foreach ($errores as $i => $error) {
        echo "<div class='error'><strong>Error " . ($i + 1) . ":</strong> " . htmlspecialchars($error) . "</div>";
    }
} else {
    echo "<div class='success'>🎉 <strong>¡Todas las tablas se crearon exitosamente!</strong></div>";
    echo "<div class='info'>";
    echo "<strong>Tablas creadas:</strong><br>";
    echo "• ofertas_laborales - Para gestionar publicaciones laborales<br>";
    echo "• cuestionarios - Para almacenar cuestionarios de evaluación<br>";
    echo "• preguntas - Para las preguntas de los cuestionarios<br>";
    echo "• opciones_respuesta - Para las opciones de cada pregunta<br>";
    echo "• respuestas_evaluacion - Para almacenar respuestas (funcionalidad futura)<br>";
    echo "</div>";
}

// Verificar que las tablas existan
echo "<h2>🔍 Verificación de Tablas</h2>";
$tablas_verificar = ['ofertas_laborales', 'cuestionarios', 'preguntas', 'opciones_respuesta', 'respuestas_evaluacion'];

foreach ($tablas_verificar as $tabla) {
    $resultado = $conexion->query("SHOW TABLES LIKE '$tabla'");
    if ($resultado && $resultado->num_rows > 0) {
        echo "<div class='success'>✅ Tabla <strong>$tabla</strong> existe</div>";
        
        // Contar registros
        $count_result = $conexion->query("SELECT COUNT(*) as total FROM $tabla");
        if ($count_result) {
            $count = $count_result->fetch_assoc()['total'];
            echo "<div class='info'>📊 Registros en <strong>$tabla</strong>: $count</div>";
        }
    } else {
        echo "<div class='error'>❌ Tabla <strong>$tabla</strong> NO existe</div>";
    }
}

echo "<h2>🎯 Próximos Pasos</h2>";
echo "<div class='info'>";
echo "1. Las nuevas secciones ya están disponibles en el menú principal<br>";
echo "2. Puedes acceder a <strong>OFERTA LABORAL</strong> para crear publicaciones laborales<br>";
echo "3. Puedes acceder a <strong>EVALUACIÓN DOCENTE</strong> para crear cuestionarios<br>";
echo "4. Las tablas incluyen datos de ejemplo para probar las funcionalidades<br>";
echo "</div>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='index.php' class='btn'>🏠 Volver al Menú Principal</a> ";
echo "<a href='oferta_laboral.php' class='btn'>💼 Ir a Oferta Laboral</a> ";
echo "<a href='evaluacion_docente.php' class='btn'>📋 Ir a Evaluación Docente</a>";
echo "</div>";

echo "</div>";
echo "</body>";
echo "</html>";

$conexion->close();
?>