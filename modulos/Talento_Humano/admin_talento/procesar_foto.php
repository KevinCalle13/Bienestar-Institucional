<?php
// Evitar que se muestren errores de PHP en la respuesta JSON
error_reporting(0);
ini_set('display_errors', 0);

// Limpiar cualquier salida previa
ob_clean();

require_once 'conexion.php';

// Configurar respuesta JSON
header('Content-Type: application/json');

// Verificar que se recibieron los datos necesarios
if (!isset($_POST['id_usuario']) || !isset($_POST['accion'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

$id_usuario = intval($_POST['id_usuario']);
$accion = $_POST['accion'];

try {
    if ($accion === 'subir_foto') {
        // Verificar que se subió un archivo
        if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'No se pudo subir el archivo']);
            exit;
        }
        
        $archivo = $_FILES['foto'];
        
        // Validar tipo de archivo
        $tipos_permitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($archivo['type'], $tipos_permitidos)) {
            echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido']);
            exit;
        }
        
        // Validar tamaño (máximo 5MB)
        if ($archivo['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'El archivo es demasiado grande']);
            exit;
        }
        
        // Crear directorio de fotos si no existe
        $directorio_fotos = 'fotos_perfil';
        if (!file_exists($directorio_fotos)) {
            mkdir($directorio_fotos, 0755, true);
        }
        
        // Generar nombre único para el archivo
        $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
        $nombre_archivo = 'usuario_' . $id_usuario . '_' . time() . '.' . $extension;
        $ruta_archivo = $directorio_fotos . '/' . $nombre_archivo;
        
        // Obtener la foto actual del usuario para eliminarla
        $stmt = $pdo->prepare("SELECT foto_perfil FROM usuario WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario_actual = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Mover el archivo subido
        if (move_uploaded_file($archivo['tmp_name'], $ruta_archivo)) {
            // Actualizar la base de datos
            $stmt = $pdo->prepare("UPDATE usuario SET foto_perfil = ? WHERE id_usuario = ?");
            if ($stmt->execute([$ruta_archivo, $id_usuario])) {
                // Eliminar la foto anterior si existe
                if ($usuario_actual && $usuario_actual['foto_perfil'] && file_exists($usuario_actual['foto_perfil'])) {
                    unlink($usuario_actual['foto_perfil']);
                }
                
                echo json_encode(['success' => true, 'message' => 'Foto subida correctamente', 'foto_url' => $ruta_archivo]);
            } else {
                // Si falla la actualización de la BD, eliminar el archivo subido
                unlink($ruta_archivo);
                echo json_encode(['success' => false, 'message' => 'Error al actualizar la base de datos']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al guardar el archivo']);
        }
        
    } elseif ($accion === 'eliminar_foto') {
        // Obtener la foto actual del usuario
        $stmt = $pdo->prepare("SELECT foto_perfil FROM usuario WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($usuario && $usuario['foto_perfil']) {
            // Eliminar el archivo físico
            if (file_exists($usuario['foto_perfil'])) {
                unlink($usuario['foto_perfil']);
            }
            
            // Actualizar la base de datos
            $stmt = $pdo->prepare("UPDATE usuario SET foto_perfil = NULL WHERE id_usuario = ?");
            if ($stmt->execute([$id_usuario])) {
                echo json_encode(['success' => true, 'message' => 'Foto eliminada correctamente', 'foto_url' => 'images/default-profile.png']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al actualizar la base de datos']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No hay foto para eliminar']);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}
?>