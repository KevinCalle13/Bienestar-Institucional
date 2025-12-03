<?php
// Configurar headers para JSON
header('Content-Type: application/json');

// Capturar cualquier salida no deseada
ob_start();

require_once 'conexion.php';

// Verificar si es una solicitud GET para verificar la hoja de vida
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['accion']) && $_GET['accion'] === 'verificar_cv') {
    if (!isset($_GET['id_usuario'])) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'ID de usuario no proporcionado']);
        exit;
    }
    
    $id_usuario = intval($_GET['id_usuario']);
    
    try {
        $stmt = $pdo->prepare("SELECT hoja_vida FROM usuario WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($usuario && $usuario['hoja_vida'] && file_exists($usuario['hoja_vida'])) {
            ob_clean();
            echo json_encode([
                'success' => true, 
                'tiene_cv' => true, 
                'ruta_cv' => $usuario['hoja_vida']
            ]);
        } else {
            ob_clean();
            echo json_encode(['success' => true, 'tiene_cv' => false]);
        }
        exit;
    } catch (Exception $e) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// Verificar que se recibieron los datos necesarios para solicitudes POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['id_usuario']) || !isset($_POST['accion']))) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

$id_usuario = intval($_POST['id_usuario']);
$accion = $_POST['accion'];

try {
    if ($accion === 'subir_cv') {
        // Verificar que se subió un archivo
        if (!isset($_FILES['cv']) || $_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'No se pudo subir el archivo']);
            exit;
        }
        
        $archivo = $_FILES['cv'];
        
        // Validar tipo de archivo
        $tipos_permitidos = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (!in_array($archivo['type'], $tipos_permitidos)) {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido. Solo se aceptan PDF y Word']);
            exit;
        }
        
        // Validar tamaño (máximo 10MB)
        if ($archivo['size'] > 10 * 1024 * 1024) {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'El archivo es demasiado grande (máximo 10MB)']);
            exit;
        }
        
        // Crear directorio de hojas de vida si no existe
        $directorio_cv = 'hojas_de_vida';
        if (!file_exists($directorio_cv)) {
            mkdir($directorio_cv, 0755, true);
        }
        
        // Generar nombre único para el archivo
        $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
        $nombre_archivo = 'cv_usuario_' . $id_usuario . '_' . time() . '.' . $extension;
        $ruta_archivo = $directorio_cv . '/' . $nombre_archivo;
        
        // Obtener la hoja de vida actual del usuario para eliminarla
        $stmt = $pdo->prepare("SELECT hoja_vida FROM usuario WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario_actual = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Mover el archivo subido
        if (move_uploaded_file($archivo['tmp_name'], $ruta_archivo)) {
            // Actualizar la base de datos
            $stmt = $pdo->prepare("UPDATE usuario SET hoja_vida = ? WHERE id_usuario = ?");
            if ($stmt->execute([$ruta_archivo, $id_usuario])) {
                // Eliminar la hoja de vida anterior si existe
                if ($usuario_actual && $usuario_actual['hoja_vida'] && file_exists($usuario_actual['hoja_vida'])) {
                    unlink($usuario_actual['hoja_vida']);
                }
                
                ob_clean();
                echo json_encode(['success' => true, 'message' => 'Hoja de vida subida correctamente']);
            } else {
                // Si falla la actualización de la BD, eliminar el archivo subido
                unlink($ruta_archivo);
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Error al actualizar la base de datos']);
            }
        } else {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'Error al guardar el archivo']);
        }
        
    } elseif ($accion === 'eliminar_cv') {
        // Obtener la hoja de vida actual del usuario
        $stmt = $pdo->prepare("SELECT hoja_vida FROM usuario WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($usuario && $usuario['hoja_vida']) {
            // Eliminar el archivo físico
            if (file_exists($usuario['hoja_vida'])) {
                unlink($usuario['hoja_vida']);
            }
            
            // Actualizar la base de datos
            $stmt = $pdo->prepare("UPDATE usuario SET hoja_vida = NULL WHERE id_usuario = ?");
            if ($stmt->execute([$id_usuario])) {
                ob_clean();
                echo json_encode(['success' => true, 'message' => 'Hoja de vida eliminada correctamente']);
            } else {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Error al actualizar la base de datos']);
            }
        } else {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'No hay hoja de vida para eliminar']);
        }
    } else {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
    }
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>