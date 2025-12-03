<?php
// Incluir configuración de base de datos
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Verificar si la tabla manuales_usuario existe, si no, crearla
function verificarTabla($conexion) {
    $sql = "SHOW TABLES LIKE 'manuales_usuario'";
    $result = $conexion->query($sql);
    
    if ($result->num_rows == 0) {
        // La tabla no existe, crearla
        $sql = "CREATE TABLE manuales_usuario (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT(11) NOT NULL,
                fecha_generacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                nombre_archivo VARCHAR(255) NOT NULL,
                ruta_archivo VARCHAR(255) NOT NULL,
                FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        
        if ($conexion->query($sql) === TRUE) {
            return true;
        } else {
            return false;
        }
    }
    
    return true;
}

// Función para guardar un manual
function guardarManual($conexion, $id_usuario, $nombre_archivo, $ruta_archivo) {
    // Verificar que la tabla existe
    if (!verificarTabla($conexion)) {
        return ['success' => false, 'message' => 'Error al crear la tabla de manuales'];
    }
    
    $sql = "INSERT INTO manuales_usuario (id_usuario, nombre_archivo, ruta_archivo) VALUES (?, ?, ?)";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("iss", $id_usuario, $nombre_archivo, $ruta_archivo);
    
    if ($stmt->execute()) {
        return ['success' => true, 'id' => $conexion->insert_id];
    } else {
        return ['success' => false, 'message' => 'Error al guardar el manual: ' . $stmt->error];
    }
}

// Función para eliminar un manual
function eliminarManual($conexion, $id_manual) {
    // Primero obtenemos la ruta del archivo para eliminarlo del sistema de archivos
    $sql = "SELECT ruta_archivo FROM manuales_usuario WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_manual);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $manual = $result->fetch_assoc();
        $ruta_archivo = $manual['ruta_archivo'];
        
        // Eliminar el registro de la base de datos
        $sql = "DELETE FROM manuales_usuario WHERE id = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_manual);
        
        if ($stmt->execute()) {
            // Intentar eliminar el archivo físico si existe
            if (file_exists($ruta_archivo)) {
                unlink($ruta_archivo);
            }
            return ['success' => true];
        } else {
            return ['success' => false, 'message' => 'Error al eliminar el manual de la base de datos: ' . $stmt->error];
        }
    } else {
        return ['success' => false, 'message' => 'No se encontró el manual especificado'];
    }
}

// Procesar solicitudes AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'Acción no válida'];
    
    if (isset($_POST['accion'])) {
        switch ($_POST['accion']) {
            case 'guardar_manual':
                if (isset($_POST['id_usuario']) && isset($_POST['nombre_archivo']) && isset($_POST['ruta_archivo'])) {
                    $response = guardarManual(
                        $conexion, 
                        $_POST['id_usuario'], 
                        $_POST['nombre_archivo'], 
                        $_POST['ruta_archivo']
                    );
                } else {
                    $response = ['success' => false, 'message' => 'Faltan parámetros requeridos'];
                }
                break;
                
            case 'eliminar_manual':
                if (isset($_POST['id_manual'])) {
                    $response = eliminarManual($conexion, $_POST['id_manual']);
                } else {
                    $response = ['success' => false, 'message' => 'Falta el ID del manual'];
                }
                break;
                
            default:
                $response = ['success' => false, 'message' => 'Acción no reconocida'];
                break;
        }
    }
    
    echo json_encode($response);
    exit;
}
?>