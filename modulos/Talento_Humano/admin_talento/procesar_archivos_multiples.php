<?php
// Configurar headers para JSON
header('Content-Type: application/json');

// Capturar cualquier salida no deseada
ob_start();

// Función para crear directorio si no existe
function crearDirectorio($ruta) {
    if (!file_exists($ruta)) {
        mkdir($ruta, 0777, true);
    }
}

// Función para obtener la ruta del directorio de archivos
function obtenerRutaDirectorio($usuario_id, $tipo) {
    $base_dir = __DIR__ . '/archivos_usuarios';
    return $base_dir . '/' . $usuario_id . '/' . $tipo;
}

// Función para generar nombre único de archivo
function generarNombreArchivo($nombre_original) {
    $extension = pathinfo($nombre_original, PATHINFO_EXTENSION);
    $nombre_sin_extension = pathinfo($nombre_original, PATHINFO_FILENAME);
    $timestamp = time();
    $random = rand(1000, 9999);
    return $nombre_sin_extension . '_' . $timestamp . '_' . $random . '.' . $extension;
}

// Función para listar archivos de un tipo
function listarArchivos($usuario_id, $tipo) {
    $directorio = obtenerRutaDirectorio($usuario_id, $tipo);
    $archivos = [];
    
    if (is_dir($directorio)) {
        $files = scandir($directorio);
        foreach ($files as $file) {
            if ($file != '.' && $file != '..' && is_file($directorio . '/' . $file)) {
                $archivos[] = [
                    'nombre' => $file,
                    'ruta' => 'archivos_usuarios/' . $usuario_id . '/' . $tipo . '/' . $file,
                    'fecha_subida' => date('Y-m-d H:i:s', filemtime($directorio . '/' . $file)),
                    'tamaño' => filesize($directorio . '/' . $file)
                ];
            }
        }
    }
    
    // Ordenar por fecha de subida (más reciente primero)
    usort($archivos, function($a, $b) {
        return strtotime($b['fecha_subida']) - strtotime($a['fecha_subida']);
    });
    
    return $archivos;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $usuario_id = $_POST['id_usuario'] ?? '';
    $tipo = $_POST['tipo'] ?? ''; // trayectoria_profesional, trayectoria_educativa, idiomas, instruccion
    
    if (empty($usuario_id) || empty($tipo)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Usuario ID y tipo requeridos']);
        exit;
    }
    
    switch ($accion) {
        case 'subir_archivo':
            if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Error al subir el archivo']);
                exit;
            }
            
            $archivo = $_FILES['archivo'];
            $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            
            // Validar extensión
            if (!in_array($extension, ['pdf', 'doc', 'docx'])) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Solo se permiten archivos PDF, DOC y DOCX']);
                exit;
            }
            
            // Validar tamaño (10MB máximo)
            if ($archivo['size'] > 10 * 1024 * 1024) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'El archivo no puede superar los 10MB']);
                exit;
            }
            
            $directorio = obtenerRutaDirectorio($usuario_id, $tipo);
            crearDirectorio($directorio);
            
            $nombre_archivo = generarNombreArchivo($archivo['name']);
            $ruta_destino = $directorio . '/' . $nombre_archivo;
            
            if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                ob_clean();
                echo json_encode([
                    'success' => true, 
                    'message' => 'Archivo subido correctamente',
                    'archivo' => [
                        'nombre' => $nombre_archivo,
                        'ruta' => 'archivos_usuarios/' . $usuario_id . '/' . $tipo . '/' . $nombre_archivo
                    ]
                ]);
            } else {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Error al guardar el archivo']);
            }
            break;
            
        case 'eliminar_archivo':
            $nombre_archivo = $_POST['nombre_archivo'] ?? '';
            
            if (empty($nombre_archivo)) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Nombre de archivo requerido']);
                exit;
            }
            
            $directorio = obtenerRutaDirectorio($usuario_id, $tipo);
            $ruta_archivo = $directorio . '/' . $nombre_archivo;
            
            if (file_exists($ruta_archivo)) {
                if (unlink($ruta_archivo)) {
                    ob_clean();
                    echo json_encode(['success' => true, 'message' => 'Archivo eliminado correctamente']);
                } else {
                    ob_clean();
                    echo json_encode(['success' => false, 'message' => 'Error al eliminar el archivo']);
                }
            } else {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Archivo no encontrado']);
            }
            break;
            
        default:
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $accion = $_GET['accion'] ?? '';
    $usuario_id = $_GET['usuario_id'] ?? '';
    $tipo = $_GET['tipo'] ?? '';
    
    if (empty($usuario_id) || empty($tipo)) {
        ob_clean();
        echo json_encode([]);
        exit;
    }
    
    switch ($accion) {
        case 'listar_archivos':
            $archivos = listarArchivos($usuario_id, $tipo);
            ob_clean();
            echo json_encode($archivos);
            break;
            
        default:
            ob_clean();
            echo json_encode([]);
            break;
    }
} else {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}

?>