<?php
require_once 'config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

try {
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Obtener parámetros opcionales
    $usuario_id = isset($_GET['usuario_id']) ? (int)$_GET['usuario_id'] : null;
    $estado = isset($_GET['estado']) ? $_GET['estado'] : null;
    $limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 100;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    // Construir la consulta SQL
    $sql = "SELECT * FROM solicitudes_permisos WHERE 1=1";
    $params = [];
    $types = '';
    
    // Filtrar por usuario si se especifica
    if ($usuario_id) {
        $sql .= " AND usuario_id = ?";
        $params[] = $usuario_id;
        $types .= 'i';
    }
    
    // Filtrar por estado si se especifica
    if ($estado && in_array($estado, ['pendiente', 'aprobado', 'no-aprobado'])) {
        $sql .= " AND estado = ?";
        $params[] = $estado;
        $types .= 's';
    }
    
    // Ordenar por fecha de creación (más recientes primero)
    $sql .= " ORDER BY fecha_creacion DESC";
    
    // Aplicar límite y offset
    $sql .= " LIMIT ? OFFSET ?";
    $params[] = $limite;
    $params[] = $offset;
    $types .= 'ii';
    
    // Preparar y ejecutar la consulta
    $stmt = $conexion->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conexion->error);
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    $solicitudes = [];
    while ($fila = $resultado->fetch_assoc()) {
        $solicitudes[] = $fila;
    }
    
    // Obtener el total de registros para paginación
    $sql_count = "SELECT COUNT(*) as total FROM solicitudes_permisos WHERE 1=1";
    $params_count = [];
    $types_count = '';
    
    if ($usuario_id) {
        $sql_count .= " AND usuario_id = ?";
        $params_count[] = $usuario_id;
        $types_count .= 'i';
    }
    
    if ($estado && in_array($estado, ['pendiente', 'aprobado', 'no-aprobado'])) {
        $sql_count .= " AND estado = ?";
        $params_count[] = $estado;
        $types_count .= 's';
    }
    
    $stmt_count = $conexion->prepare($sql_count);
    if (!empty($params_count)) {
        $stmt_count->bind_param($types_count, ...$params_count);
    }
    $stmt_count->execute();
    $resultado_count = $stmt_count->get_result();
    $total = $resultado_count->fetch_assoc()['total'];
    
    echo json_encode([
        'success' => true,
        'solicitudes' => $solicitudes,
        'total' => (int)$total,
        'limite' => $limite,
        'offset' => $offset
    ]);
    
    $stmt->close();
    $stmt_count->close();
    $conexion->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>