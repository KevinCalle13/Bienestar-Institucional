<?php
require_once 'config/db.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

try {
    // ID de solicitud para probar (puedes cambiarlo según necesites)
    $solicitud_id = isset($_GET['id']) ? intval($_GET['id']) : 1; // Por defecto solicitud 1
    
    echo "<h1>Prueba de Generación de Documento de Vacaciones</h1>";
    echo "<p>Solicitud ID: $solicitud_id</p>";
    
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
    
    // Mostrar datos que se usarán en la plantilla
    echo "<h2>Datos para la plantilla</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Valor</th></tr>";
    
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
    
    // Usar el campo cargo del usuario como puesto
    $puesto = !empty($solicitud['cargo']) ? $solicitud['cargo'] : (!empty($solicitud['puesto']) ? $solicitud['puesto'] : 'No especificado');
    
    // Usar el periodo_academico del usuario
    $periodo = !empty($solicitud['periodo_academico']) ? $solicitud['periodo_academico'] : 'No especificado';
    
    // Mostrar los valores que se usarán
    $campos = [
        'nombre_solicitante' => $nombre_completo,
        'cedula' => $solicitud['cedula_identidad'],
        'teléfono_vacaciones' => $solicitud['telefono_contacto'],
        'direccion_vacaciones' => $solicitud['direccion_solicitud'],
        'correo_vacaciones' => $solicitud['correo_electronico'],
        'fecha_vacaciones' => $fecha_solicitud,
        'puesto' => $puesto,
        'tipo_sucursal' => $solicitud['tipo_sucursal'],
        'inicio_vacaciones' => $fecha_inicio,
        'periodo' => $periodo,
        'fin_vacaciones' => $fecha_final,
        'total_vacaciones' => $solicitud['total_dias_vacaciones'],
        'fecha_regreso' => $fecha_regreso
    ];
    
    foreach ($campos as $campo => $valor) {
        echo "<tr>";
        echo "<td>$campo</td>";
        echo "<td>" . (is_null($valor) ? "<em>NULL</em>" : htmlspecialchars($valor)) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Mostrar datos originales de la solicitud
    echo "<h2>Datos originales de la solicitud</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Valor</th></tr>";
    
    foreach ($solicitud as $campo => $valor) {
        echo "<tr>";
        echo "<td>$campo</td>";
        echo "<td>" . (is_null($valor) ? "<em>NULL</em>" : htmlspecialchars($valor)) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Enlace para descargar el documento
    echo "<p><a href='descargar_documento_vacaciones.php?solicitud_id=$solicitud_id' target='_blank'>Descargar Documento de Vacaciones</a></p>";
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>