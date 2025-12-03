<?php
/**
 * Obtener listado de matrices disponibles
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Preparar respuesta
$respuesta = [
    'success' => false,
    'matrices' => [],
    'message' => ''
];

try {
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Consultar matrices
    $sql = "SELECT id, nombre FROM matrices ORDER BY nombre";
    $resultado = $conexion->query($sql);
    
    if ($resultado) {
        $matrices = [];
        
        while ($fila = $resultado->fetch_assoc()) {
            $matrices[] = [
                'id' => $fila['id'],
                'nombre' => $fila['nombre']
            ];
        }
        
        $respuesta['success'] = true;
        $respuesta['matrices'] = $matrices;
    } else {
        throw new Exception("Error al consultar matrices: " . $conexion->error);
    }
    
    // Cerrar conexión
    $conexion->close();
} catch (Exception $e) {
    $respuesta['message'] = $e->getMessage();
}

// Enviar respuesta como JSON
header('Content-Type: application/json');
echo json_encode($respuesta);
?>