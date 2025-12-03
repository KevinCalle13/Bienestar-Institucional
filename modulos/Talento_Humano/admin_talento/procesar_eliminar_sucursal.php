<?php
/**
 * Procesar eliminación de sucursal
 * Sistema de Gestión y Administración - Talento Humano
 */

require_once 'config/db.php';

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sucursales.php');
    exit();
}

// Verificar que se haya enviado el ID de la sucursal y la confirmación
if (!isset($_POST['sucursal_id']) || !isset($_POST['confirmar_eliminacion']) || empty($_POST['sucursal_id']) || empty($_POST['confirmar_eliminacion'])) {
    $_SESSION['mensaje'] = 'Datos incompletos para eliminar la sucursal.';
    $_SESSION['tipo_mensaje'] = 'error';
    header('Location: sucursales.php');
    exit();
}

$sucursal_id = intval($_POST['sucursal_id']);
$confirmacion = trim($_POST['confirmar_eliminacion']);

// Verificar que la confirmación sea correcta
if (strtoupper($confirmacion) !== 'ELIMINAR') {
    $_SESSION['mensaje'] = 'Debe escribir "ELIMINAR" para confirmar la eliminación.';
    $_SESSION['tipo_mensaje'] = 'error';
    header('Location: sucursales.php');
    exit();
}

// Conectar a la base de datos
$conexion = conectarDB();

try {
    // Iniciar transacción
    $conexion->begin_transaction();
    
    // Verificar que la sucursal existe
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
    
    // Verificar si hay usuarios asociados a áreas de esta sucursal
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM area_usuario au INNER JOIN area a ON au.id_area = a.id_area WHERE a.id_sucursal = ?");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $usuarios_count = $result->fetch_assoc()['total'];
    $stmt->close();
    
    if ($usuarios_count > 0) {
        throw new Exception('No se puede eliminar la sucursal porque tiene usuarios asociados. Primero debe reasignar o eliminar los usuarios.');
    }
    
    // Eliminar primero las áreas de la sucursal
    $stmt = $conexion->prepare("DELETE FROM area WHERE id_sucursal = ?");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $stmt->close();
    
    // Eliminar la sucursal
    $stmt = $conexion->prepare("DELETE FROM sucursal WHERE id_sucursal = ?");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $stmt->close();
    
    // Confirmar transacción
    $conexion->commit();
    
    $_SESSION['mensaje'] = "La sucursal '{$nombre_sucursal}' ha sido eliminada exitosamente.";
    $_SESSION['tipo_mensaje'] = 'success';
    
} catch (Exception $e) {
    // Revertir transacción en caso de error
    $conexion->rollback();
    $_SESSION['mensaje'] = 'Error al eliminar la sucursal: ' . $e->getMessage();
    $_SESSION['tipo_mensaje'] = 'error';
} finally {
    $conexion->close();
}

// Redirigir de vuelta a la página de sucursales
header('Location: sucursales.php');
exit();
?>