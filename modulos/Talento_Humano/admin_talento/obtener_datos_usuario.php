<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Asegurarse de que los errores PHP no se muestren en la salida JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'config/db.php';

try {
    // Verificar que se proporcione el ID del usuario
    if (!isset($_GET['id_usuario'])) {
        throw new Exception('ID de usuario no proporcionado');
    }
    
    $id_usuario = intval($_GET['id_usuario']);
    
    if ($id_usuario <= 0) {
        throw new Exception('ID de usuario inválido');
    }
    
    // Consultar datos completos del usuario
    $sql = "SELECT 
                id_usuario,
                CONCAT(primer_nombre, ' ', 
                       IFNULL(CONCAT(segundo_nombre, ' '), ''), 
                       primer_apellido, ' ', 
                       IFNULL(segundo_apellido, '')) AS nombre_completo,
                primer_nombre,
                segundo_nombre,
                primer_apellido,
                segundo_apellido,
                cedula_identidad,
                telefono_contacto,
                coordinacion_asignatura,
                periodo_academico,
                email_institucional,
                fecha_contrato,
                fecha_ingreso,
                cargo,
                sucursal
            FROM usuario 
             WHERE id_usuario = ?";
     // Usando la tabla correcta 'usuario'
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conn->error);
    }
    
    $stmt->bind_param('i', $id_usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('Usuario no encontrado');
    }
    
    $usuario = $resultado->fetch_assoc();
    $stmt->close();
    
    // Asegurarse de que periodo_academico siempre tenga un valor
    if (!isset($usuario['periodo_academico']) || is_null($usuario['periodo_academico']) || $usuario['periodo_academico'] === '') {
        $usuario['periodo_academico'] = 'No especificado';
    }
    
    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'usuario' => $usuario
    ]);
    
} catch (Exception $e) {
    // Respuesta de error
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (Error $e) {
    // Capturar errores de PHP
    echo json_encode([
        'success' => false,
        'message' => 'Error interno: ' . $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>