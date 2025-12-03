<?php
/**
 * Verificar usuarios asociados a una sucursal
 * Sistema de Gestión y Administración - Talento Humano
 */

require_once 'config/db.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit();
}

// Verificar que se haya enviado el ID de la sucursal
if (!isset($_POST['sucursal_id']) || empty($_POST['sucursal_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de sucursal requerido']);
    exit();
}

$sucursal_id = intval($_POST['sucursal_id']);

// Conectar a la base de datos
$conexion = conectarDB();

try {
    // Obtener información de la sucursal
    $stmt = $conexion->prepare("SELECT nombre FROM sucursal WHERE id_sucursal = ?");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('La sucursal no existe.');
    }
    
    $sucursal = $result->fetch_assoc();
    $nombre_sucursal = $sucursal['nombre'];
    $stmt->close();
    
    // Obtener usuarios asociados a áreas de esta sucursal
    $stmt = $conexion->prepare("
        SELECT 
            u.id_usuario,
            u.primer_nombre,
            u.primer_apellido,
            u.segundo_nombre,
            u.segundo_apellido,
            a.nombre as area_nombre,
            a.id_area
        FROM area_usuario au 
        INNER JOIN area a ON au.id_area = a.id_area 
        INNER JOIN usuario u ON au.id_usuario = u.id_usuario
        WHERE a.id_sucursal = ?
        ORDER BY u.primer_apellido, u.primer_nombre
    ");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $usuarios_asociados = [];
    while ($row = $result->fetch_assoc()) {
        $nombre_completo = trim($row['primer_nombre'] . ' ' . 
                              ($row['segundo_nombre'] ? $row['segundo_nombre'] . ' ' : '') . 
                              $row['primer_apellido'] . ' ' . 
                              ($row['segundo_apellido'] ? $row['segundo_apellido'] : ''));
        
        $usuarios_asociados[] = [
            'id_usuario' => $row['id_usuario'],
            'nombre_completo' => $nombre_completo,
            'area_nombre' => $row['area_nombre'],
            'id_area' => $row['id_area']
        ];
    }
    $stmt->close();
    
    // Obtener otras sucursales disponibles para reasignación
    $stmt = $conexion->prepare("SELECT id_sucursal, nombre FROM sucursal WHERE id_sucursal != ? ORDER BY nombre");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $otras_sucursales = [];
    while ($row = $result->fetch_assoc()) {
        $otras_sucursales[] = [
            'id_sucursal' => $row['id_sucursal'],
            'nombre' => $row['nombre']
        ];
    }
    $stmt->close();
    
    // Preparar respuesta
    $response = [
        'success' => true,
        'sucursal_nombre' => $nombre_sucursal,
        'usuarios_count' => count($usuarios_asociados),
        'usuarios_asociados' => $usuarios_asociados,
        'otras_sucursales' => $otras_sucursales
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    $conexion->close();
}
?>