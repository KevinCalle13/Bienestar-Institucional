<?php
/**
 * Obtener datos de una matriz específica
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
    'matriz' => null,
    'message' => ''
];

// Verificar si se ha proporcionado un ID de matriz
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $matriz_id = (int)$_GET['id'];
    
    try {
        // Conectar a la base de datos
        $conexion = conectarDB();
        
        // Consultar datos de la matriz
        $sql_matriz = "SELECT id, nombre FROM matrices WHERE id = ?";
        $stmt_matriz = $conexion->prepare($sql_matriz);
        $stmt_matriz->bind_param("i", $matriz_id);
        $stmt_matriz->execute();
        $resultado_matriz = $stmt_matriz->get_result();
        
        if ($fila_matriz = $resultado_matriz->fetch_assoc()) {
            $matriz = [
                'id' => $fila_matriz['id'],
                'nombre' => $fila_matriz['nombre'],
                'campos' => []
            ];
            
            // Consultar campos de la matriz
            $sql_campos = "SELECT id, nombre FROM campos_matriz WHERE matriz_id = ? ORDER BY id";
            $stmt_campos = $conexion->prepare($sql_campos);
            $stmt_campos->bind_param("i", $matriz_id);
            $stmt_campos->execute();
            $resultado_campos = $stmt_campos->get_result();
            
            while ($fila_campo = $resultado_campos->fetch_assoc()) {
                $matriz['campos'][] = [
                    'id' => $fila_campo['id'],
                    'nombre' => $fila_campo['nombre']
                ];
            }
            
            $stmt_campos->close();
            
            $respuesta['success'] = true;
            $respuesta['matriz'] = $matriz;
        } else {
            throw new Exception("Matriz no encontrada");
        }
        
        $stmt_matriz->close();
        
        // Cerrar conexión
        $conexion->close();
    } catch (Exception $e) {
        $respuesta['message'] = $e->getMessage();
    }
} else {
    $respuesta['message'] = 'ID de matriz no válido';
}

// Enviar respuesta como JSON
header('Content-Type: application/json');
echo json_encode($respuesta);
?>