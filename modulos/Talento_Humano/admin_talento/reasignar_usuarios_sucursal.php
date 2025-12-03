<?php
/**
 * Reasignar usuarios a otra sucursal
 * Sistema de Gestión y Administración - Talento Humano
 */

require_once 'config/db.php';

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit();
}

// Verificar que se hayan enviado los datos necesarios
if (!isset($_POST['usuarios']) || !isset($_POST['nueva_sucursal_id']) || empty($_POST['nueva_sucursal_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos incompletos para la reasignación']);
    exit();
}

$usuarios = json_decode($_POST['usuarios'], true);
$nueva_sucursal_id = intval($_POST['nueva_sucursal_id']);

if (!$usuarios || !is_array($usuarios)) {
    http_response_code(400);
    echo json_encode(['error' => 'Lista de usuarios inválida']);
    exit();
}

// Conectar a la base de datos
$conexion = conectarDB();

try {
    // Iniciar transacción
    $conexion->begin_transaction();
    
    // Verificar que la nueva sucursal existe
    $stmt = $conexion->prepare("SELECT nombre FROM sucursal WHERE id_sucursal = ?");
    $stmt->bind_param("i", $nueva_sucursal_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('La sucursal de destino no existe.');
    }
    
    $nueva_sucursal = $result->fetch_assoc();
    $nombre_nueva_sucursal = $nueva_sucursal['nombre'];
    $stmt->close();
    
    $usuarios_reasignados = 0;
    
    foreach ($usuarios as $usuario_data) {
        $id_usuario = intval($usuario_data['id_usuario']);
        $area_nombre = $usuario_data['area_nombre'];
        
        // Buscar un área con el mismo nombre en la nueva sucursal
        $stmt = $conexion->prepare("SELECT id_area FROM area WHERE id_sucursal = ? AND nombre = ? LIMIT 1");
        $stmt->bind_param("is", $nueva_sucursal_id, $area_nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Área con el mismo nombre existe en la nueva sucursal
            $nueva_area = $result->fetch_assoc();
            $nueva_area_id = $nueva_area['id_area'];
        } else {
            // Buscar cualquier área disponible en la nueva sucursal
            $stmt->close();
            $stmt = $conexion->prepare("SELECT id_area FROM area WHERE id_sucursal = ? LIMIT 1");
            $stmt->bind_param("i", $nueva_sucursal_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                throw new Exception("No hay áreas disponibles en la sucursal '{$nombre_nueva_sucursal}' para reasignar usuarios.");
            }
            
            $nueva_area = $result->fetch_assoc();
            $nueva_area_id = $nueva_area['id_area'];
        }
        $stmt->close();
        
        // Actualizar el área del usuario
        $stmt = $conexion->prepare("UPDATE area_usuario SET id_area = ? WHERE id_usuario = ?");
        $stmt->bind_param("ii", $nueva_area_id, $id_usuario);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al reasignar usuario ID {$id_usuario}: " . $stmt->error);
        }
        
        $usuarios_reasignados++;
        $stmt->close();
    }
    
    // Confirmar transacción
    $conexion->commit();
    
    $response = [
        'success' => true,
        'message' => "Se reasignaron {$usuarios_reasignados} usuarios a la sucursal '{$nombre_nueva_sucursal}' exitosamente.",
        'usuarios_reasignados' => $usuarios_reasignados
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    // Revertir transacción en caso de error
    $conexion->rollback();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    $conexion->close();
}
?>