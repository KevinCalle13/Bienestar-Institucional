<?php
/**
 * API para la administración completa de matrices
 * Maneja operaciones CRUD para matrices, campos e información
 */

// Incluir configuración de base de datos
require_once '../config/db.php';

// Configurar headers para JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Conectar a la base de datos
try {
    $conexion = conectarDB();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
    exit;
}

// Obtener la acción solicitada
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Manejar las diferentes acciones
switch ($action) {
    case 'get_matrices':
        getMatrices($conexion);
        break;
    case 'get_matriz':
        getMatriz($conexion);
        break;
    case 'save_matriz':
        saveMatriz($conexion);
        break;
    case 'toggle_matriz':
        toggleMatriz($conexion);
        break;
    case 'delete_matriz':
        deleteMatriz($conexion);
        break;
    case 'get_campos':
        getCampos($conexion);
        break;
    case 'get_campo':
        getCampo($conexion);
        break;
    case 'save_campo':
        saveCampo($conexion);
        break;
    case 'toggle_campo':
        toggleCampo($conexion);
        break;
    case 'delete_campo':
        deleteCampo($conexion);
        break;
    case 'get_informacion':
        getInformacion($conexion);
        break;
    case 'get_info':
        getInfo($conexion);
        break;
    case 'save_informacion':
        saveInformacion($conexion);
        break;
    case 'toggle_informacion':
        toggleInformacion($conexion);
        break;
    case 'delete_informacion':
        deleteInformacion($conexion);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
        break;
}

// Funciones para matrices
function getMatrices($conexion) {
    try {
        $sql = "
            SELECT m.*, 
                   COUNT(DISTINCT c.id) as total_campos,
                   COUNT(DISTINCT i.id) as total_info
            FROM matrices m
            LEFT JOIN campos_matriz c ON m.id = c.matriz_id AND c.activo = 1
            LEFT JOIN informacion_matrices i ON m.id = i.matriz_id AND i.activo = 1
            GROUP BY m.id
            ORDER BY m.nombre
        ";
        
        $result = $conexion->query($sql);
        $matrices = [];
        
        while ($row = $result->fetch_assoc()) {
            $matrices[] = $row;
        }
        
        echo json_encode(['success' => true, 'matrices' => $matrices]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener matrices: ' . $e->getMessage()]);
    }
}

function getMatriz($conexion) {
    try {
        $id = $_GET['id'] ?? 0;
        
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID de matriz requerido']);
            return;
        }
        
        $stmt = $conexion->prepare("SELECT * FROM matrices WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($matriz = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'matriz' => $matriz]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Matriz no encontrada']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener matriz: ' . $e->getMessage()]);
    }
}

function saveMatriz($conexion) {
    try {
        $id = $_POST['matriz_id'] ?? null;
        $nombre = $_POST['nombre'] ?? '';
        $descripcion = $_POST['descripcion'] ?? '';
        $ubicacion = $_POST['ubicacion'] ?? '';
        $activa = isset($_POST['activa']) ? 1 : 0;
        
        if (empty($nombre)) {
            echo json_encode(['success' => false, 'message' => 'El nombre de la matriz es requerido']);
            return;
        }
        
        if ($id) {
            // Actualizar matriz existente
            $stmt = $conexion->prepare("
                UPDATE matrices 
                SET nombre = ?, descripcion = ?, ubicacion = ?, activa = ?, fecha_modificacion = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->bind_param("sssii", $nombre, $descripcion, $ubicacion, $activa, $id);
        } else {
            // Crear nueva matriz
            $stmt = $conexion->prepare("
                INSERT INTO matrices (nombre, descripcion, ubicacion, activa) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("sssi", $nombre, $descripcion, $ubicacion, $activa);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Matriz guardada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al Guardar sucursal']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al Guardar sucursal: ' . $e->getMessage()]);
    }
}

function toggleMatriz($conexion) {
    try {
        $id = $_POST['id'] ?? 0;
        $estado = $_POST['estado'] ?? 0;
        $nuevoEstado = $estado == 1 ? 0 : 1;
        
        $stmt = $conexion->prepare("UPDATE matrices SET activa = ? WHERE id = ?");
        $stmt->bind_param("ii", $nuevoEstado, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Estado actualizado']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar estado']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteMatriz($conexion) {
    try {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID de matriz requerido']);
            return;
        }
        
        // Verificar si la matriz tiene registros asociados
        $tablas = ['administracion_campos', 'docentes_campos', 'facturacion_campos'];
        $tieneRegistros = false;
        
        foreach ($tablas as $tabla) {
            $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM $tabla WHERE matriz = (SELECT nombre FROM matrices WHERE id = ?)");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            if ($row['total'] > 0) {
                $tieneRegistros = true;
                break;
            }
        }
        
        if ($tieneRegistros) {
            echo json_encode(['success' => false, 'message' => 'No se puede eliminar la matriz porque tiene registros asociados']);
            return;
        }
        
        // Eliminar matriz (los campos e información se eliminan automáticamente por CASCADE)
        $stmt = $conexion->prepare("DELETE FROM matrices WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Matriz eliminada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar matriz']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar matriz: ' . $e->getMessage()]);
    }
}

// Funciones para campos
function getCampos($conexion) {
    try {
        $matrizId = $_GET['matriz_id'] ?? 0;
        
        if (!$matrizId) {
            echo json_encode(['success' => false, 'message' => 'ID de matriz requerido']);
            return;
        }
        
        $stmt = $conexion->prepare("
            SELECT * FROM campos_matriz 
            WHERE matriz_id = ? 
            ORDER BY orden, nombre
        ");
        $stmt->bind_param("i", $matrizId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $campos = [];
        while ($row = $result->fetch_assoc()) {
            $campos[] = $row;
        }
        
        echo json_encode(['success' => true, 'campos' => $campos]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener campos: ' . $e->getMessage()]);
    }
}

function getCampo($conexion) {
    try {
        $id = $_GET['id'] ?? 0;
        
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID de campo requerido']);
            return;
        }
        
        $stmt = $conexion->prepare("SELECT * FROM campos_matriz WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($campo = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'campo' => $campo]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Campo no encontrado']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener campo: ' . $e->getMessage()]);
    }
}

function saveCampo($conexion) {
    try {
        $id = $_POST['campo_id'] ?? null;
        $matrizId = $_POST['matriz_id'] ?? 0;
        $nombre = $_POST['nombre'] ?? '';
        $tipoCampo = $_POST['tipo_campo'] ?? 'texto';
        $orden = $_POST['orden'] ?? 0;
        $requerido = isset($_POST['requerido']) ? 1 : 0;
        $activo = isset($_POST['activo']) ? 1 : 0;
        
        if (empty($nombre) || !$matrizId) {
            echo json_encode(['success' => false, 'message' => 'Nombre del campo y matriz son requeridos']);
            return;
        }
        
        if ($id) {
            // Actualizar campo existente
            $stmt = $conexion->prepare("
                UPDATE campos_matriz 
                SET nombre = ?, tipo_campo = ?, orden = ?, requerido = ?, activo = ?, fecha_modificacion = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->bind_param("ssiiiii", $nombre, $tipoCampo, $orden, $requerido, $activo, $id);
        } else {
            // Crear nuevo campo
            $stmt = $conexion->prepare("
                INSERT INTO campos_matriz (matriz_id, nombre, tipo_campo, orden, requerido, activo) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issiii", $matrizId, $nombre, $tipoCampo, $orden, $requerido, $activo);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Campo guardado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al guardar campo']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al guardar campo: ' . $e->getMessage()]);
    }
}

function toggleCampo($conexion) {
    try {
        $id = $_POST['id'] ?? 0;
        $estado = $_POST['estado'] ?? 0;
        $nuevoEstado = $estado == 1 ? 0 : 1;
        
        $stmt = $conexion->prepare("UPDATE campos_matriz SET activo = ? WHERE id = ?");
        $stmt->bind_param("ii", $nuevoEstado, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Estado actualizado']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar estado']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteCampo($conexion) {
    try {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID de campo requerido']);
            return;
        }
        
        $stmt = $conexion->prepare("DELETE FROM campos_matriz WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Campo eliminado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar campo']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar campo: ' . $e->getMessage()]);
    }
}

// Funciones para información
function getInformacion($conexion) {
    try {
        $matrizId = $_GET['matriz_id'] ?? 0;
        
        if (!$matrizId) {
            echo json_encode(['success' => false, 'message' => 'ID de matriz requerido']);
            return;
        }
        
        $stmt = $conexion->prepare("
            SELECT * FROM informacion_matrices 
            WHERE matriz_id = ? 
            ORDER BY posicion, orden, titulo
        ");
        $stmt->bind_param("i", $matrizId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $informacion = [];
        while ($row = $result->fetch_assoc()) {
            $informacion[] = $row;
        }
        
        echo json_encode(['success' => true, 'informacion' => $informacion]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener información: ' . $e->getMessage()]);
    }
}

function getInfo($conexion) {
    try {
        $id = $_GET['id'] ?? 0;
        
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID de información requerido']);
            return;
        }
        
        $stmt = $conexion->prepare("SELECT * FROM informacion_matrices WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($info = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'informacion' => $info]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Información no encontrada']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener información: ' . $e->getMessage()]);
    }
}

function saveInformacion($conexion) {
    try {
        $id = $_POST['info_id'] ?? null;
        $matrizId = $_POST['matriz_id'] ?? 0;
        $titulo = $_POST['titulo'] ?? '';
        $contenido = $_POST['contenido'] ?? '';
        $tipo = $_POST['tipo'] ?? 'informacion';
        $posicion = $_POST['posicion'] ?? 'superior';
        $orden = $_POST['orden'] ?? 0;
        $activo = isset($_POST['activo']) ? 1 : 0;
        
        if (empty($titulo) || !$matrizId) {
            echo json_encode(['success' => false, 'message' => 'Título y matriz son requeridos']);
            return;
        }
        
        if ($id) {
            // Actualizar información existente
            $stmt = $conexion->prepare("
                UPDATE informacion_matrices 
                SET titulo = ?, contenido = ?, tipo = ?, posicion = ?, orden = ?, activo = ?, fecha_modificacion = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->bind_param("ssssiiii", $titulo, $contenido, $tipo, $posicion, $orden, $activo, $id);
        } else {
            // Crear nueva información
            $stmt = $conexion->prepare("
                INSERT INTO informacion_matrices (matriz_id, titulo, contenido, tipo, posicion, orden, activo) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issssii", $matrizId, $titulo, $contenido, $tipo, $posicion, $orden, $activo);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Información guardada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al guardar información']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al guardar información: ' . $e->getMessage()]);
    }
}

function toggleInformacion($conexion) {
    try {
        $id = $_POST['id'] ?? 0;
        $estado = $_POST['estado'] ?? 0;
        $nuevoEstado = $estado == 1 ? 0 : 1;
        
        $stmt = $conexion->prepare("UPDATE informacion_matrices SET activo = ? WHERE id = ?");
        $stmt->bind_param("ii", $nuevoEstado, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Estado actualizado']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar estado']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteInformacion($conexion) {
    try {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID de información requerido']);
            return;
        }
        
        $stmt = $conexion->prepare("DELETE FROM informacion_matrices WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Información eliminada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar información']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar información: ' . $e->getMessage()]);
    }
}

// Cerrar conexión
$conexion->close();
?>