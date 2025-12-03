<?php
// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Función para mostrar resultados en formato de tabla HTML
function mostrarTabla($resultado) {
    if (!$resultado || $resultado->num_rows == 0) {
        echo "<p>No se encontraron resultados</p>";
        return;
    }
    
    echo "<table border='1'>";
    
    // Encabezados
    echo "<tr>";
    $finfo = $resultado->fetch_fields();
    foreach ($finfo as $field) {
        echo "<th>" . htmlspecialchars($field->name) . "</th>";
    }
    echo "</tr>";
    
    // Datos
    while ($row = $resultado->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
        }
        echo "</tr>";
    }
    
    echo "</table>";
}

// Conectar a la base de datos
$conexion = conectarDB();

// Título de la página
echo "<h1>Recomendaciones para Mejorar la Calidad del Código y la Base de Datos</h1>";

// Sección 1: Estructura de la base de datos
echo "<h2>1. Estructura de la Base de Datos</h2>";

// Verificar la estructura de la tabla usuario
echo "<h3>1.1. Estructura actual de la tabla usuario:</h3>";
$query = "DESCRIBE usuario";
$resultado = $conexion->query($query);
if ($resultado) {
    mostrarTabla($resultado);
} else {
    echo "<p>Error al obtener la estructura de la tabla: " . $conexion->error . "</p>";
}

// Recomendaciones para la estructura de la base de datos
echo "<h3>1.2. Recomendaciones para la estructura de la base de datos:</h3>";
echo "<ol>";
echo "<li><strong>Tipos de datos adecuados:</strong> Revisar y ajustar los tipos de datos para cada columna según su contenido. Por ejemplo:";
echo "<ul>";
echo "<li>Para <code>numero_contrato_trabajo</code>: Si son solo números, usar <code>INT</code> o <code>BIGINT</code>. Si incluye caracteres especiales, mantener <code>VARCHAR</code>.</li>";
echo "<li>Para <code>fecha_contrato</code>: Considerar usar el tipo <code>DATE</code> en lugar de <code>VARCHAR</code> para facilitar operaciones con fechas.</li>";
echo "<li>Para <code>ci_pass</code>: Mantener como <code>VARCHAR</code> pero con una longitud adecuada.</li>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Restricciones y validaciones:</strong>";
echo "<ul>";
echo "<li>Agregar restricciones <code>NOT NULL</code> a campos obligatorios como <code>primer_nombre</code> y <code>primer_apellido</code>.</li>";
echo "<li>Considerar agregar una restricción <code>UNIQUE</code> a <code>numero_contrato_trabajo</code> si debe ser único.</li>";
echo "<li>Definir valores predeterminados para campos opcionales cuando sea apropiado.</li>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Normalización:</strong>";
echo "<ul>";
echo "<li>Considerar crear tablas separadas para datos relacionados como <code>contratos</code>, <code>relaciones_iess</code>, etc.</li>";
echo "<li>Usar claves foráneas para mantener la integridad referencial entre tablas.</li>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Índices:</strong>";
echo "<ul>";
echo "<li>Agregar índices a columnas frecuentemente utilizadas en consultas <code>WHERE</code>, <code>JOIN</code> o <code>ORDER BY</code>.</li>";
echo "<li>Ejemplo: <code>CREATE INDEX idx_ci_pass ON usuario(ci_pass);</code></li>";
echo "</ul>";
echo "</li>";
echo "</ol>";

// Sección 2: Calidad del código
echo "<h2>2. Mejoras en la Calidad del Código</h2>";

echo "<h3>2.1. Problemas identificados en procesar_usuario.php:</h3>";
echo "<ol>";
echo "<li><strong>Variable no definida:</strong> El uso de la variable <code>\$tabla</code> sin definirla previamente.</li>";
echo "<li><strong>Inserción incompleta:</strong> La inserción en la tabla usuario no incluía todos los campos necesarios.</li>";
echo "<li><strong>Código redundante:</strong> Construcción dinámica de consultas innecesaria.</li>";
echo "</ol>";

echo "<h3>2.2. Recomendaciones para mejorar la calidad del código:</h3>";
echo "<ol>";
echo "<li><strong>Validación de datos:</strong>";
echo "<ul>";
echo "<li>Implementar validación completa para todos los campos del formulario.</li>";
echo "<li>Utilizar funciones de validación específicas para cada tipo de dato (fechas, números, etc.).</li>";
echo "<li>Ejemplo de validación para número de contrato:</li>";
echo "<pre>";
echo htmlspecialchars("function validarNumeroContrato(\$num_contrato) {\n    // Eliminar espacios en blanco\n    \$num_contrato = trim(\$num_contrato);\n    \n    // Verificar si está vacío\n    if (empty(\$num_contrato)) {\n        return true; // Permitir vacío si no es obligatorio\n    }\n    \n    // Verificar formato (ejemplo: solo números y guiones)\n    if (!preg_match('/^[0-9\\-]+\$/', \$num_contrato)) {\n        return false;\n    }\n    \n    return true;\n}");
echo "</pre>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Estructura del código:</strong>";
echo "<ul>";
echo "<li>Organizar el código en funciones más pequeñas y específicas.</li>";
echo "<li>Separar la lógica de validación, procesamiento y respuesta.</li>";
echo "<li>Utilizar constantes para valores fijos.</li>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Manejo de errores:</strong>";
echo "<ul>";
echo "<li>Implementar un sistema consistente de manejo de errores.</li>";
echo "<li>Registrar errores en un archivo de log para facilitar la depuración.</li>";
echo "<li>Mostrar mensajes de error amigables para el usuario.</li>";
echo "<li>Ejemplo:</li>";
echo "<pre>";
echo htmlspecialchars("function registrarError(\$mensaje, \$tipo = 'ERROR') {\n    \$fecha = date('Y-m-d H:i:s');\n    \$log = "\$fecha [\$tipo]: \$mensaje\n";\n    file_put_contents('logs/errores.log', \$log, FILE_APPEND);\n}\n\ntry {\n    // Código que puede generar errores\n    \$stmt_usuario->execute();\n} catch (Exception \$e) {\n    registrarError('Error al insertar usuario: ' . \$e->getMessage());\n    echo json_encode(['error' => 'Error al procesar la solicitud. Por favor, inténtelo de nuevo.']);\n    exit;\n}");
echo "</pre>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Seguridad:</strong>";
echo "<ul>";
echo "<li>Utilizar consultas preparadas para todas las operaciones de base de datos (ya implementado).</li>";
echo "<li>Validar y sanitizar todas las entradas de usuario.</li>";
echo "<li>Implementar protección contra CSRF (Cross-Site Request Forgery).</li>";
echo "<li>Ejemplo de token CSRF:</li>";
echo "<pre>";
echo htmlspecialchars("// Generar token CSRF\nsession_start();\nif (empty(\$_SESSION['csrf_token'])) {\n    \$_SESSION['csrf_token'] = bin2hex(random_bytes(32));\n}\n\n// En el formulario HTML\necho '<input type="hidden" name="csrf_token" value="' . \$_SESSION['csrf_token'] . '">';\n\n// Validar token en el procesamiento\nif (!isset(\$_POST['csrf_token']) || \$_POST['csrf_token'] !== \$_SESSION['csrf_token']) {\n    echo json_encode(['error' => 'Error de validación CSRF']);\n    exit;\n}");
echo "</pre>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Documentación:</strong>";
echo "<ul>";
echo "<li>Agregar comentarios descriptivos a funciones y secciones importantes del código.</li>";
echo "<li>Documentar la estructura de la base de datos y las relaciones entre tablas.</li>";
echo "<li>Mantener un registro de cambios (changelog) para seguir la evolución del código.</li>";
echo "</ul>";
echo "</li>";
echo "</ol>";

// Sección 3: Pruebas y mantenimiento
echo "<h2>3. Pruebas y Mantenimiento</h2>";

echo "<h3>3.1. Recomendaciones para pruebas:</h3>";
echo "<ol>";
echo "<li><strong>Pruebas unitarias:</strong> Implementar pruebas para funciones críticas como validación de datos y procesamiento de formularios.</li>";
echo "<li><strong>Pruebas de integración:</strong> Verificar que los diferentes componentes del sistema funcionen correctamente juntos.</li>";
echo "<li><strong>Pruebas de usuario:</strong> Realizar pruebas con usuarios reales para identificar problemas de usabilidad.</li>";
echo "</ol>";

echo "<h3>3.2. Plan de mantenimiento:</h3>";
echo "<ol>";
echo "<li><strong>Respaldo regular:</strong> Implementar un sistema de respaldo automático de la base de datos.</li>";
echo "<li><strong>Monitoreo:</strong> Configurar alertas para errores críticos y problemas de rendimiento.</li>";
echo "<li><strong>Actualizaciones:</strong> Mantener actualizado el software base (PHP, MySQL, etc.) para evitar vulnerabilidades de seguridad.</li>";
echo "<li><strong>Revisión de código:</strong> Realizar revisiones periódicas del código para identificar áreas de mejora.</li>";
echo "</ol>";

// Sección 4: Implementación de las recomendaciones
echo "<h2>4. Implementación de las Recomendaciones</h2>";

echo "<h3>4.1. Priorización:</h3>";
echo "<ol>";
echo "<li><strong>Alta prioridad:</strong>";
echo "<ul>";
echo "<li>Corregir errores críticos (como la variable \$tabla no definida) - <span style='color:green'>✓ Completado</span></li>";
echo "<li>Implementar validación completa de datos</li>";
echo "<li>Mejorar la estructura de la base de datos</li>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Media prioridad:</strong>";
echo "<ul>";
echo "<li>Refactorizar el código para mejorar su estructura</li>";
echo "<li>Implementar manejo de errores más robusto</li>";
echo "<li>Agregar documentación</li>";
echo "</ul>";
echo "</li>";

echo "<li><strong>Baja prioridad:</strong>";
echo "<ul>";
echo "<li>Implementar pruebas automatizadas</li>";
echo "<li>Optimizar consultas de base de datos</li>";
echo "<li>Mejorar la interfaz de usuario</li>";
echo "</ul>";
echo "</li>";
echo "</ol>";

echo "<h3>4.2. Plan de acción:</h3>";
echo "<ol>";
echo "<li>Revisar y actualizar la estructura de la tabla usuario</li>";
echo "<li>Implementar validación completa para todos los campos del formulario</li>";
echo "<li>Refactorizar procesar_usuario.php para mejorar su estructura</li>";
echo "<li>Implementar un sistema de manejo de errores</li>";
echo "<li>Agregar documentación al código</li>";
echo "<li>Implementar pruebas básicas</li>";
echo "<li>Configurar un sistema de respaldo</li>";
echo "</ol>";

// Cerrar la conexión
$conexion->close();
?>

<style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
        line-height: 1.6;
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    h1 {
        color: #2c3e50;
        border-bottom: 2px solid #3498db;
        padding-bottom: 10px;
    }
    h2 {
        background-color: #f8f9fa;
        padding: 10px;
        border-left: 5px solid #3498db;
        margin-top: 30px;
    }
    h3 {
        color: #2c3e50;
        border-bottom: 1px solid #ddd;
        padding-bottom: 5px;
        margin-top: 20px;
    }
    table {
        border-collapse: collapse;
        width: 100%;
        margin-bottom: 20px;
    }
    th, td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }
    th {
        background-color: #f2f2f2;
    }
    tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    pre {
        background-color: #f8f9fa;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 10px;
        overflow-x: auto;
    }
    code {
        background-color: #f8f9fa;
        padding: 2px 4px;
        border-radius: 4px;
    }
    ol, ul {
        padding-left: 20px;
    }
    li {
        margin-bottom: 10px;
    }
    .button {
        display: inline-block;
        background-color: #3498db;
        color: white;
        padding: 10px 15px;
        text-decoration: none;
        border-radius: 4px;
        margin-top: 10px;
    }
</style>