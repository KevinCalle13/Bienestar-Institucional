<?php
// Gestión de contratos guardados
require_once 'config/db.php';

// Función para obtener contratos de un usuario
function obtenerContratosUsuario($conexion, $id_usuario) {
    $sql = "SELECT c.*, u.primer_nombre, u.primer_apellido, u.ci_pass 
            FROM contratos c 
            INNER JOIN usuario u ON c.id_usuario = u.id_usuario 
            WHERE c.id_usuario = ? AND c.estado IN ('activo', 'guardado')
            ORDER BY c.fecha_generacion DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $contratos = [];
    while ($row = $result->fetch_assoc()) {
        $contratos[] = $row;
    }
    
    $stmt->close();
    return $contratos;
}

// Función para guardar un contrato
function guardarContrato($conexion, $id_usuario, $datos_contrato) {
    // Primero, marcar todos los contratos guardados existentes del usuario como inactivos
    $sql_desactivar = "UPDATE contratos SET estado = 'inactivo' WHERE id_usuario = ? AND estado = 'guardado'";
    $stmt_desactivar = $conexion->prepare($sql_desactivar);
    $stmt_desactivar->bind_param("i", $id_usuario);
    $stmt_desactivar->execute();
    $stmt_desactivar->close();
    
    // Crear nuevo contrato guardado
    $sql_insertar = "INSERT INTO contratos (id_usuario, tipo_contrato, datos_contrato, estado, fecha_generacion, fecha_modificacion) VALUES (?, 'civil', ?, 'guardado', NOW(), NOW())";
    $stmt_insertar = $conexion->prepare($sql_insertar);
    $datos_json = json_encode($datos_contrato);
    $stmt_insertar->bind_param("is", $id_usuario, $datos_json);
    $resultado = $stmt_insertar->execute();
    $stmt_insertar->close();
    
    return $resultado;
}

// Función para eliminar un contrato
function eliminarContrato($conexion, $id_contrato, $id_usuario) {
    $sql = "UPDATE contratos SET estado = 'inactivo' WHERE id = ? AND id_usuario = ? AND estado = 'guardado'";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $id_contrato, $id_usuario);
    $resultado = $stmt->execute();
    $stmt->close();
    return $resultado;
}

// Procesar acciones AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conexion = conectarDB();
    $accion = $_POST['accion'] ?? '';
    
    header('Content-Type: application/json');
    
    switch ($accion) {
        case 'obtener_contratos':
            $id_usuario = $_POST['id_usuario'] ?? 0;
            $contratos = obtenerContratosUsuario($conexion, $id_usuario);
            echo json_encode(['success' => true, 'contratos' => $contratos]);
            break;
            
        case 'guardar_contrato':
            $id_usuario = $_POST['id_usuario'] ?? 0;
            $datos_contrato = $_POST['datos_contrato'] ?? [];
            
            if ($id_usuario && !empty($datos_contrato)) {
                $resultado = guardarContrato($conexion, $id_usuario, $datos_contrato);
                if ($resultado) {
                    echo json_encode(['success' => true, 'message' => 'Contrato guardado exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Error al guardar el contrato']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
            }
            break;
            
        case 'eliminar_contrato':
            $id_contrato = $_POST['id_contrato'] ?? 0;
            $id_usuario = $_POST['id_usuario'] ?? 0;
            
            if ($id_contrato && $id_usuario) {
                $resultado = eliminarContrato($conexion, $id_contrato, $id_usuario);
                if ($resultado) {
                    echo json_encode(['success' => true, 'message' => 'Contrato eliminado exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Error al eliminar el contrato']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
            }
            break;
            
        case 'cargar_contrato':
            $id_contrato = $_POST['id_contrato'] ?? 0;
            $id_usuario = $_POST['id_usuario'] ?? 0;
            
            if ($id_contrato && $id_usuario) {
                $sql = "SELECT datos_contrato FROM contratos WHERE id = ? AND id_usuario = ? AND estado IN ('activo', 'guardado', 'inactivo')";
                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("ii", $id_contrato, $id_usuario);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $contrato = $result->fetch_assoc();
                    $datos_json = $contrato['datos_contrato'];
                    
                    // Verificar si ya es un array (por si ya fue decodificado)
                    if (is_string($datos_json)) {
                        $datos = json_decode($datos_json, true);
                        if ($datos === null) {
                            // Error en la decodificación
                            error_log("Error decodificando JSON: " . json_last_error_msg());
                            error_log("JSON original: " . $datos_json);
                            echo json_encode(['success' => false, 'message' => 'Error al procesar datos del contrato']);
                            $stmt->close();
                            break;
                        }
                    } else {
                        $datos = $datos_json;
                    }
                    
                    echo json_encode(['success' => true, 'datos' => $datos]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Contrato no encontrado']);
                }
                $stmt->close();
            } else {
                echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
    
    $conexion->close();
    exit();
}
?>