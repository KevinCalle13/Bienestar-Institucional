<?php
// Script para descargar documentos PDF de solicitudes de permisos

// Iniciar buffer de salida
ob_start();

require_once 'config/db.php';

// Limpiar cualquier salida previa
ob_clean();

// Verificar que se haya enviado el ID de la solicitud
if (!isset($_GET['solicitud_id']) || empty($_GET['solicitud_id'])) {
    http_response_code(400);
    die('ID de solicitud requerido');
}

try {
    $solicitud_id = (int)$_GET['solicitud_id'];
    
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Obtener información de la solicitud y el documento
    $stmt = $conexion->prepare("
        SELECT s.documento_pdf, s.usuario_id, CONCAT(u.primer_nombre, ' ', u.primer_apellido) as nombre_completo, u.ci_pass 
        FROM solicitudes_permisos s 
        JOIN usuario u ON s.usuario_id = u.id_usuario 
        WHERE s.id = ?
    ");
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conexion->error);
    }
    $stmt->bind_param('i', $solicitud_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        http_response_code(404);
        die('Solicitud no encontrada');
    }
    
    $solicitud = $resultado->fetch_assoc();
    
    // Verificar que existe un documento PDF
    if (empty($solicitud['documento_pdf'])) {
        http_response_code(404);
        die('No hay documento PDF para esta solicitud');
    }
    
    $ruta_archivo = $solicitud['documento_pdf'];
    
    // Verificar que el archivo existe físicamente
    if (!file_exists($ruta_archivo)) {
        http_response_code(404);
        die('Archivo no encontrado en el servidor');
    }
    
    // Obtener información del archivo
    $nombre_original = basename($ruta_archivo);
    $tamaño_archivo = filesize($ruta_archivo);
    
    // Generar nombre descriptivo para la descarga
    $nombre_descarga = "solicitud_" . $solicitud_id . "_" . 
                      preg_replace('/[^a-zA-Z0-9]/', '_', $solicitud['nombre_completo']) . 
                      "_" . $solicitud['ci_pass'] . ".pdf";
    
    // Configurar headers para la descarga
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nombre_descarga . '"');
    header('Content-Length: ' . $tamaño_archivo);
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Leer y enviar el archivo
    if (readfile($ruta_archivo) === false) {
        http_response_code(500);
        die('Error al leer el archivo');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    die('Error del servidor: ' . $e->getMessage());
} finally {
    if (isset($conexion)) {
        $conexion->close();
    }
}
?>