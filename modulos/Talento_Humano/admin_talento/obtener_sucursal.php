<?php
/**
 * Obtener datos de una sucursal específica
 * Sistema de Gestión y Administración - Talento Humano
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Verificar que la solicitud sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener el ID de la sucursal
$sucursal_id = intval($_POST['sucursal_id'] ?? 0);

if ($sucursal_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de sucursal no válido']);
    exit;
}

// Conectar a la base de datos
$conexion = conectarDB();

try {
    // Obtener datos de la sucursal con todos los campos
    $stmt = $conexion->prepare("SELECT id_sucursal, nombre, tipo, telefono, mail, direccion FROM sucursal WHERE id_sucursal = ?");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Sucursal no encontrada']);
        exit;
    }
    
    $sucursal = $resultado->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'sucursal' => $sucursal
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener la sucursal: ' . $e->getMessage()]);
} finally {
    $conexion->close();
}
?>