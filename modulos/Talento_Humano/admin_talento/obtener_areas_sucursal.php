<?php
/**
 * Obtener áreas de una sucursal específica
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
    // Verificar que la sucursal existe
    $stmt_sucursal = $conexion->prepare("SELECT id_sucursal FROM sucursal WHERE id_sucursal = ?");
    $stmt_sucursal->bind_param("i", $sucursal_id);
    $stmt_sucursal->execute();
    $resultado_sucursal = $stmt_sucursal->get_result();
    
    if ($resultado_sucursal->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Sucursal no encontrada']);
        exit;
    }
    
    // Obtener áreas de la sucursal
    $stmt = $conexion->prepare("SELECT id_area, nombre FROM area WHERE id_sucursal = ? ORDER BY nombre");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    $areas = [];
    while ($fila = $resultado->fetch_assoc()) {
        $areas[] = $fila;
    }
    
    echo json_encode([
        'success' => true,
        'areas' => $areas
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener las áreas: ' . $e->getMessage()]);
} finally {
    $conexion->close();
}
?>