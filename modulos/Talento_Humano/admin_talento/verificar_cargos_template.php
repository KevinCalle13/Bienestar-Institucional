<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h1>Verificación de Cargos vs Template del Manual</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { border-collapse: collapse; width: 100%; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    .match { background-color: #d4edda; }
    .no-match { background-color: #f8d7da; }
    .section { margin: 30px 0; }
    .count { font-weight: bold; color: #007bff; }
</style>";

// 1. Obtener todos los cargos de la base de datos
echo "<div class='section'>";
echo "<h2>1. Cargos en la Base de Datos</h2>";

$sql_cargos = "SELECT id_cargos, cargo_coordinacion FROM cargos ORDER BY cargo_coordinacion";
$result_cargos = $conexion->query($sql_cargos);

$cargos_db = [];
if ($result_cargos && $result_cargos->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Cargo</th></tr>";
    while ($row = $result_cargos->fetch_assoc()) {
        $cargos_db[] = $row['cargo_coordinacion'];
        echo "<tr><td>" . $row['id_cargos'] . "</td><td>" . htmlspecialchars($row['cargo_coordinacion']) . "</td></tr>";
    }
    echo "</table>";
    echo "<p class='count'>Total de cargos en BD: " . count($cargos_db) . "</p>";
} else {
    echo "<p>No se encontraron cargos en la base de datos.</p>";
}
echo "</div>";

// 2. Secciones del template (basado en el debug_manual.log)
$secciones_template = [
    'introduccion',
    'Consejo de Regentes',
    'Asesoría Jurídica',
    'Rectorado',
    'Comisión de Aseguramiento Interno de la Calidad',
    'Vicerrectorado Académico',
    'Vicerrectorado Administrativo y Financiero',
    'Coordinación de Planificación Estratégica y Control de Gestión',
    'Secretarías Auxiliares',
    'Secretaría Girón',
    'Coordinación de Marketing',
    'Coordinación de Contabilidad',
    'Coordinación Talento Humano',
    'Coordinador/a de Carrera',
    'Biblioteca',
    'Coordinadora de Vinculación con la Sociedad',
    'Unidad de Integración Curricular',
    'Coordinador/a de Bienestar Institucional',
    'Coordinadora de Unidad de Investigación e Innovación',
    'Coordinación de Mantenimiento de Laboratorios y Recursos Tecnológicos',
    'Servicios Generales',
    'Consejo Académico Superior',
    'Coordinación de Recursos e Infraestructura',
    'Coordinador de Contabilidad',
    'Personal Académico (Docentes)',
    'Coordinador/a Plataforma Virtual',
    'Coordinación de Informática',
    'Coordinador de Gestión de Riesgos',
    'Plataformas de Tecnología',
    'Mantenimiento de Redes',
    'Mantenimiento de Hardware y Software',
    'Coordinador/a Académica Extensión Girón',
    'Coordinador/a Administrativo Extensión Girón',
    'firmas'
];

echo "<div class='section'>";
echo "<h2>2. Secciones en el Template</h2>";
echo "<table>";
echo "<tr><th>#</th><th>Sección del Template</th></tr>";
foreach ($secciones_template as $index => $seccion) {
    echo "<tr><td>" . ($index + 1) . "</td><td>" . htmlspecialchars($seccion) . "</td></tr>";
}
echo "</table>";
echo "<p class='count'>Total de secciones en template: " . count($secciones_template) . "</p>";
echo "</div>";

// 3. Comparación: Cargos que coinciden con secciones
echo "<div class='section'>";
echo "<h2>3. Cargos que SÍ tienen sección en el template</h2>";

$cargos_con_seccion = [];
echo "<table>";
echo "<tr><th>Cargo en BD</th><th>Sección en Template</th><th>Estado</th></tr>";

foreach ($cargos_db as $cargo) {
    if (in_array($cargo, $secciones_template)) {
        $cargos_con_seccion[] = $cargo;
        echo "<tr class='match'><td>" . htmlspecialchars($cargo) . "</td><td>" . htmlspecialchars($cargo) . "</td><td>✅ COINCIDE</td></tr>";
    }
}
echo "</table>";
echo "<p class='count'>Cargos con sección: " . count($cargos_con_seccion) . "</p>";
echo "</div>";

// 4. Cargos SIN sección en el template
echo "<div class='section'>";
echo "<h2>4. Cargos que NO tienen sección en el template</h2>";

$cargos_sin_seccion = [];
echo "<table>";
echo "<tr><th>Cargo en BD</th><th>Estado</th><th>Posibles coincidencias</th></tr>";

foreach ($cargos_db as $cargo) {
    if (!in_array($cargo, $secciones_template)) {
        $cargos_sin_seccion[] = $cargo;
        
        // Buscar coincidencias parciales
        $posibles_coincidencias = [];
        foreach ($secciones_template as $seccion) {
            // Buscar coincidencias parciales (ignorando mayúsculas/minúsculas)
            if (stripos($seccion, $cargo) !== false || stripos($cargo, $seccion) !== false) {
                $posibles_coincidencias[] = $seccion;
            }
        }
        
        echo "<tr class='no-match'>";
        echo "<td>" . htmlspecialchars($cargo) . "</td>";
        echo "<td>❌ SIN SECCIÓN</td>";
        echo "<td>" . (empty($posibles_coincidencias) ? 'Ninguna' : implode('<br>', array_map('htmlspecialchars', $posibles_coincidencias))) . "</td>";
        echo "</tr>";
    }
}
echo "</table>";
echo "<p class='count'>Cargos sin sección: " . count($cargos_sin_seccion) . "</p>";
echo "</div>";

// 5. Secciones del template que NO tienen cargo en BD
echo "<div class='section'>";
echo "<h2>5. Secciones del template que NO tienen cargo en la BD</h2>";

$secciones_sin_cargo = [];
echo "<table>";
echo "<tr><th>Sección en Template</th><th>Estado</th></tr>";

// Excluir secciones especiales
$secciones_especiales = ['introduccion', 'firmas'];

foreach ($secciones_template as $seccion) {
    if (!in_array($seccion, $secciones_especiales) && !in_array($seccion, $cargos_db)) {
        $secciones_sin_cargo[] = $seccion;
        echo "<tr class='no-match'><td>" . htmlspecialchars($seccion) . "</td><td>❌ SIN CARGO EN BD</td></tr>";
    }
}
echo "</table>";
echo "<p class='count'>Secciones sin cargo: " . count($secciones_sin_cargo) . "</p>";
echo "</div>";

// 6. Resumen y recomendaciones
echo "<div class='section'>";
echo "<h2>6. Resumen y Recomendaciones</h2>";

echo "<div style='background-color: #e9ecef; padding: 15px; border-radius: 5px;'>";
echo "<h3>📊 Estadísticas:</h3>";
echo "<ul>";
echo "<li><strong>Total cargos en BD:</strong> " . count($cargos_db) . "</li>";
echo "<li><strong>Total secciones en template:</strong> " . count($secciones_template) . "</li>";
echo "<li><strong>Cargos con sección:</strong> " . count($cargos_con_seccion) . " (" . round((count($cargos_con_seccion) / count($cargos_db)) * 100, 1) . "%)</li>";
echo "<li><strong>Cargos sin sección:</strong> " . count($cargos_sin_seccion) . " (" . round((count($cargos_sin_seccion) / count($cargos_db)) * 100, 1) . "%)</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background-color: #fff3cd; padding: 15px; border-radius: 5px; margin-top: 15px;'>";
echo "<h3>💡 Recomendaciones:</h3>";
echo "<ol>";
echo "<li><strong>Actualizar nombres de cargos:</strong> Modifica los cargos en la BD para que coincidan exactamente con las secciones del template.</li>";
echo "<li><strong>Agregar secciones al template:</strong> Añade marcadores \${nombre_cargo} en el documento Word para los cargos que no tienen sección.</li>";
echo "<li><strong>Estandarizar formato:</strong> Usa el mismo formato para nombres (ej: 'Coordinador/a' vs 'Coordinador').</li>";
echo "<li><strong>Verificar mayúsculas:</strong> Asegúrate de que coincidan exactamente las mayúsculas y minúsculas.</li>";
echo "</ol>";
echo "</div>";

if (count($cargos_sin_seccion) > 0) {
    echo "<div style='background-color: #f8d7da; padding: 15px; border-radius: 5px; margin-top: 15px;'>";
    echo "<h3>⚠️ Acción Requerida:</h3>";
    echo "<p>Los siguientes cargos NO aparecerán en los manuales personalizados porque no tienen sección en el template:</p>";
    echo "<ul>";
    foreach ($cargos_sin_seccion as $cargo) {
        echo "<li>" . htmlspecialchars($cargo) . "</li>";
    }
    echo "</ul>";
    echo "</div>";
}
echo "</div>";

// 7. Script SQL para correcciones sugeridas
echo "<div class='section'>";
echo "<h2>7. Scripts SQL Sugeridos</h2>";

if (count($cargos_sin_seccion) > 0) {
    echo "<h3>Actualizar cargos para que coincidan con el template:</h3>";
    echo "<pre style='background-color: #f8f9fa; padding: 10px; border-radius: 5px;'>";
    echo "-- Ejemplos de correcciones sugeridas\n";
    echo "-- Revisa y ajusta según sea necesario\n\n";
    
    foreach ($cargos_sin_seccion as $cargo) {
        // Buscar la sección más similar
        $mejor_coincidencia = '';
        $mejor_similitud = 0;
        
        foreach ($secciones_template as $seccion) {
            if (in_array($seccion, $secciones_especiales)) continue;
            
            $similitud = similar_text(strtolower($cargo), strtolower($seccion));
            if ($similitud > $mejor_similitud) {
                $mejor_similitud = $similitud;
                $mejor_coincidencia = $seccion;
            }
        }
        
        if ($mejor_similitud > 5) { // Si hay alguna similitud
            echo "UPDATE cargos SET cargo_coordinacion = '" . addslashes($mejor_coincidencia) . "' WHERE cargo_coordinacion = '" . addslashes($cargo) . "';\n";
        } else {
            echo "-- REVISAR MANUALMENTE: '" . addslashes($cargo) . "' (no se encontró coincidencia similar)\n";
        }
    }
    echo "</pre>";
}
echo "</div>";

$conexion->close();
?>