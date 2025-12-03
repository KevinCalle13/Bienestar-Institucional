<?php
// Configurar headers para JSON
header('Content-Type: application/json');

// Capturar cualquier salida no deseada
ob_start();

require_once 'conexion.php';

// Verificar si es una solicitud GET para verificar el archivo
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['accion']) && $_GET['accion'] === 'verificar_archivo') {
    $id_usuario = $_GET['id_usuario'] ?? null;
    
    if (!$id_usuario) {
        echo json_encode(['success' => false, 'message' => 'ID de usuario no proporcionado']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT instruccion FROM usuario WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($usuario && $usuario['instruccion'] && file_exists($usuario['instruccion'])) {
            ob_clean();
            echo json_encode([
                'success' => true,
                'tiene_archivo' => true,
                'ruta_archivo' => $usuario['instruccion']
            ]);
        } else {
            ob_clean();
            echo json_encode(['success' => true, 'tiene_archivo' => false]);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
    }
    exit;
}

// Verificar si es una solicitud POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$accion = $_POST['accion'] ?? '';
$id_usuario = $_POST['id_usuario'] ?? null;

if (!$id_usuario) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario no proporcionado']);
    exit;
}

try {
    if ($accion === 'subir_archivo') {
        // Verificar si se subió un archivo
        if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'No se pudo subir el archivo']);
            exit;
        }
        
        $archivo = $_FILES['archivo'];
        
        // Validar tipo de archivo (solo PDF)
        $tiposPermitidos = ['application/pdf'];
        if (!in_array($archivo['type'], $tiposPermitidos)) {
            echo json_encode(['success' => false, 'message' => 'Solo se permiten archivos PDF']);
            exit;
        }
        
        // Validar tamaño (máximo 10MB)
        if ($archivo['size'] > 10 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'El archivo es demasiado grande. Máximo 10MB']);
            exit;
        }
        
        // Crear directorio si no existe
        $directorio = 'instruccion';
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        // Crear subdirectorio para el usuario
        $subdirectorio = $directorio . '/usuario_' . $id_usuario;
        if (!file_exists($subdirectorio)) {
            mkdir($subdirectorio, 0777, true);
        }
        
        // Generar nombre único para el archivo
        $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
        $nombreArchivo = 'instruccion_' . $id_usuario . '_' . time() . '.' . $extension;
        $rutaCompleta = $subdirectorio . '/' . $nombreArchivo;
        
        // Obtener el archivo actual del usuario para eliminarlo
        $stmt = $pdo->prepare("SELECT instruccion FROM usuario WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario_actual = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Mover el archivo subido
        if (move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
            // Actualizar la base de datos
            $stmt = $pdo->prepare("UPDATE usuario SET instruccion = ? WHERE id_usuario = ?");
            $stmt->execute([$rutaCompleta, $id_usuario]);
            
            // Eliminar el archivo anterior si existe
            if ($usuario_actual && $usuario_actual['instruccion'] && file_exists($usuario_actual['instruccion'])) {
                unlink($usuario_actual['instruccion']);
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Instrucción subida correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al guardar el archivo']);
        }
        
    } elseif ($accion === 'eliminar_archivo') {
        // Obtener el archivo actual del usuario
        $stmt = $pdo->prepare("SELECT instruccion FROM usuario WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($usuario && $usuario['instruccion']) {
            // Eliminar el archivo físico
            if (file_exists($usuario['instruccion'])) {
                unlink($usuario['instruccion']);
            }
            
            // Actualizar la base de datos
            $stmt = $pdo->prepare("UPDATE usuario SET instruccion = NULL WHERE id_usuario = ?");
            $stmt->execute([$id_usuario]);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Instrucción eliminada correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No hay archivo para eliminar']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// Limpiar buffer de salida
ob_end_clean();
?>