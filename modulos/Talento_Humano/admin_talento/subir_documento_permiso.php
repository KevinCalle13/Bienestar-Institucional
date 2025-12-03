<?php
// Script para subir documentos PDF de solicitudes de permisos

// Iniciar buffer de salida
ob_start();

require_once 'config/db.php';

// Limpiar cualquier salida previa
ob_clean();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

try {
    // Verificar que se haya enviado el ID de la solicitud
    if (!isset($_POST['solicitud_id']) || empty($_POST['solicitud_id'])) {
        throw new Exception('ID de solicitud requerido');
    }
    
    $solicitud_id = (int)$_POST['solicitud_id'];
    
    // Verificar que se haya enviado un archivo
    if (!isset($_FILES['documento_pdf']) || $_FILES['documento_pdf']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error al subir el archivo');
    }
    
    $archivo = $_FILES['documento_pdf'];
    
    // Validar tipo de archivo (solo PDF)
    $tipo_archivo = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if ($tipo_archivo !== 'pdf') {
        throw new Exception('Solo se permiten archivos PDF');
    }
    
    // Validar tamaño del archivo (máximo 10MB)
    $tamaño_maximo = 10 * 1024 * 1024; // 10MB en bytes
    if ($archivo['size'] > $tamaño_maximo) {
        throw new Exception('El archivo es demasiado grande. Máximo 10MB');
    }
    
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Verificar que la solicitud existe y obtener información del usuario
    $stmt = $conexion->prepare("SELECT s.id, s.usuario_id, u.ci_pass FROM solicitudes_permisos s JOIN usuario u ON s.usuario_id = u.id_usuario WHERE s.id = ?");
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta de verificación: ' . $conexion->error);
    }
    $stmt->bind_param('i', $solicitud_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('Solicitud no encontrada');
    }
    
    $solicitud = $resultado->fetch_assoc();
    $usuario_id = $solicitud['usuario_id'];
    $cedula = $solicitud['ci_pass'];
    
    // Crear directorio del usuario si no existe
    $directorio_usuario = "documentos_permisos/usuario_" . $usuario_id;
    if (!file_exists($directorio_usuario)) {
        if (!mkdir($directorio_usuario, 0755, true)) {
            throw new Exception('Error al crear directorio del usuario');
        }
    }
    
    // Generar nombre único para el archivo
    $timestamp = time();
    $nombre_archivo = "solicitud_" . $solicitud_id . "_" . $timestamp . ".pdf";
    $ruta_completa = $directorio_usuario . "/" . $nombre_archivo;
    
    // Mover el archivo subido
    if (!move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
        throw new Exception('Error al guardar el archivo');
    }
    
    // Actualizar la base de datos con la ruta del archivo
    $stmt = $conexion->prepare("UPDATE solicitudes_permisos SET documento_pdf = ? WHERE id = ?");
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta de actualización: ' . $conexion->error);
    }
    $stmt->bind_param('si', $ruta_completa, $solicitud_id);
    
    if (!$stmt->execute()) {
        // Si falla la actualización, eliminar el archivo subido
        unlink($ruta_completa);
        throw new Exception('Error al actualizar la base de datos');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Documento subido exitosamente',
        'archivo' => $nombre_archivo,
        'ruta' => $ruta_completa
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conexion)) {
        $conexion->close();
    }
}
?>