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

// Función para obtener la ruta del archivo de antecedentes
function obtenerRutaArchivo($usuario_id, $tipo) {
    $directorio = "antecedentes/usuario_" . $usuario_id;
    crearDirectorio($directorio);
    return $directorio . "/" . $tipo . ".txt";
}

// Función para guardar datos en archivo
function guardarEnArchivo($archivo, $datos) {
    $contenido = json_encode($datos, JSON_UNESCAPED_UNICODE) . "\n";
    file_put_contents($archivo, $contenido, FILE_APPEND | LOCK_EX);
}

// Función para leer datos del archivo
function leerDeArchivo($archivo) {
    if (!file_exists($archivo)) {
        return [];
    }
    
    $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $datos = [];
    
    foreach ($lineas as $linea) {
        $item = json_decode($linea, true);
        if ($item) {
            $datos[] = $item;
        }
    }
    
    return $datos;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $usuario_id = $_POST['usuario_id'] ?? '';
    
    if (empty($usuario_id)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'ID de usuario requerido']);
        exit;
    }
    
    switch ($accion) {
        case 'guardar_trayectoria_profesional':
            $datos = [
                'id' => uniqid(),
                'empresa' => $_POST['empresa'] ?? '',
                'municipio' => $_POST['municipio'] ?? '',
                'ubicacion' => $_POST['ubicacion'] ?? '',
                'cargo' => $_POST['cargo'] ?? '',
                'sueldo' => $_POST['sueldo'] ?? '',
                'periodo_academico' => $_POST['periodo_academico'] ?? '',
                'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
                'fecha_fin' => $_POST['fecha_fin'] ?? '',
                'descripcion' => $_POST['descripcion'] ?? '',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            $archivo = obtenerRutaArchivo($usuario_id, 'trayectoria_profesional');
            guardarEnArchivo($archivo, $datos);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Trayectoria profesional guardada']);
            break;
            
        case 'guardar_trayectoria_educativa':
            $datos = [
                'id' => uniqid(),
                'institucion' => $_POST['institucion'] ?? '',
                'titulo' => $_POST['titulo'] ?? '',
                'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
                'fecha_fin' => $_POST['fecha_fin'] ?? '',
                'nivel' => $_POST['nivel'] ?? '',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            $archivo = obtenerRutaArchivo($usuario_id, 'trayectoria_educativa');
            guardarEnArchivo($archivo, $datos);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Trayectoria educativa guardada']);
            break;
            
        case 'guardar_idiomas_antecedentes':
            $datos = [
                'id' => uniqid(),
                'idioma' => $_POST['idioma'] ?? '',
                'habla' => $_POST['habla'] ?? '',
                'lee' => $_POST['lee'] ?? '',
                'escribe' => $_POST['escribe'] ?? '',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            $archivo = obtenerRutaArchivo($usuario_id, 'idiomas_antecedentes');
            guardarEnArchivo($archivo, $datos);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Idioma guardado']);
            break;
            
        case 'guardar_instruccion':
            $datos = [
                'id' => uniqid(),
                'institucion' => $_POST['institucion'] ?? '',
                'nombre' => $_POST['nombre_curso'] ?? $_POST['nombre'] ?? '',
                'tipo_estudio' => $_POST['tipo_estudio'] ?? '',
                'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
                'fecha_fin' => $_POST['fecha_fin'] ?? '',
                'horas' => $_POST['horas'] ?? '',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            $archivo = obtenerRutaArchivo($usuario_id, 'instruccion');
            guardarEnArchivo($archivo, $datos);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Instrucción guardada']);
            break;
            
        case 'eliminar_registro':
            $tipo = $_POST['tipo'] ?? '';
            $registro_id = $_POST['registro_id'] ?? '';
            
            if (empty($tipo) || empty($registro_id)) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Tipo y ID de registro requeridos']);
                exit;
            }
            
            $archivo = obtenerRutaArchivo($usuario_id, $tipo);
            
            if (!file_exists($archivo)) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Archivo no encontrado']);
                exit;
            }
            
            $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $nuevas_lineas = [];
            $encontrado = false;
            
            foreach ($lineas as $linea) {
                $item = json_decode($linea, true);
                if ($item && $item['id'] !== $registro_id) {
                    $nuevas_lineas[] = $linea;
                } else if ($item && $item['id'] === $registro_id) {
                    $encontrado = true;
                }
            }
            
            if (!$encontrado) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
                exit;
            }
            
            file_put_contents($archivo, implode("\n", $nuevas_lineas) . (count($nuevas_lineas) > 0 ? "\n" : ""));
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Registro eliminado correctamente']);
            break;
            
        case 'obtener_registro':
            $tipo = $_POST['tipo'] ?? '';
            $registro_id = $_POST['registro_id'] ?? '';
            
            if (empty($tipo) || empty($registro_id)) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Tipo y ID de registro requeridos']);
                exit;
            }
            
            $archivo = obtenerRutaArchivo($usuario_id, $tipo);
            
            if (!file_exists($archivo)) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Archivo no encontrado']);
                exit;
            }
            
            $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $registro = null;
            
            foreach ($lineas as $linea) {
                $item = json_decode($linea, true);
                if ($item && $item['id'] === $registro_id) {
                    $registro = $item;
                    break;
                }
            }
            
            if (!$registro) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
                exit;
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'data' => $registro]);
            break;
            
        case 'editar_trayectoria_profesional':
            $registro_id = $_POST['registro_id'] ?? '';
            
            if (empty($registro_id)) {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'ID de registro requerido']);
                exit;
            }
            
            $datos = [
                'id' => $registro_id,
                'empresa' => $_POST['empresa'] ?? '',
                'municipio' => $_POST['municipio'] ?? '',
                'ubicacion' => $_POST['ubicacion'] ?? '',
                'cargo' => $_POST['cargo'] ?? '',
                'sueldo' => $_POST['sueldo'] ?? '',
                'periodo_academico' => $_POST['periodo_academico'] ?? '',
                'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
                'fecha_fin' => $_POST['fecha_fin'] ?? '',
                'descripcion' => $_POST['descripcion'] ?? '',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            $archivo = obtenerRutaArchivo($usuario_id, 'trayectoria_profesional');
            
            if (!file_exists($archivo)) {
                echo json_encode(['success' => false, 'message' => 'Archivo no encontrado']);
                exit;
            }
            
            $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $nuevas_lineas = [];
            $encontrado = false;
            
            foreach ($lineas as $linea) {
                $item = json_decode($linea, true);
                if ($item && $item['id'] === $registro_id) {
                    $nuevas_lineas[] = json_encode($datos);
                    $encontrado = true;
                } else {
                    $nuevas_lineas[] = $linea;
                }
            }
            
            if (!$encontrado) {
                echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
                exit;
            }
            
            file_put_contents($archivo, implode("\n", $nuevas_lineas) . "\n");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Trayectoria profesional actualizada']);
            break;
            
        case 'editar_trayectoria_educativa':
            $registro_id = $_POST['registro_id'] ?? '';
            
            if (empty($registro_id)) {
                echo json_encode(['success' => false, 'message' => 'ID de registro requerido']);
                exit;
            }
            
            $datos = [
                'id' => $registro_id,
                'institucion' => $_POST['institucion'] ?? '',
                'titulo' => $_POST['titulo'] ?? '',
                'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
                'fecha_fin' => $_POST['fecha_fin'] ?? '',
                'nivel' => $_POST['nivel'] ?? '',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            $archivo = obtenerRutaArchivo($usuario_id, 'trayectoria_educativa');
            
            if (!file_exists($archivo)) {
                echo json_encode(['success' => false, 'message' => 'Archivo no encontrado']);
                exit;
            }
            
            $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $nuevas_lineas = [];
            $encontrado = false;
            
            foreach ($lineas as $linea) {
                $item = json_decode($linea, true);
                if ($item && $item['id'] === $registro_id) {
                    $nuevas_lineas[] = json_encode($datos);
                    $encontrado = true;
                } else {
                    $nuevas_lineas[] = $linea;
                }
            }
            
            if (!$encontrado) {
                echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
                exit;
            }
            
            file_put_contents($archivo, implode("\n", $nuevas_lineas) . "\n");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Trayectoria educativa actualizada']);
            break;
            
        case 'editar_idiomas_antecedentes':
            $registro_id = $_POST['registro_id'] ?? '';
            
            if (empty($registro_id)) {
                echo json_encode(['success' => false, 'message' => 'ID de registro requerido']);
                exit;
            }
            
            $datos = [
                'id' => $registro_id,
                'idioma' => $_POST['idioma'] ?? '',
                'habla' => $_POST['habla'] ?? '',
                'lee' => $_POST['lee'] ?? '',
                'escribe' => $_POST['escribe'] ?? '',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            $archivo = obtenerRutaArchivo($usuario_id, 'idiomas_antecedentes');
            
            if (!file_exists($archivo)) {
                echo json_encode(['success' => false, 'message' => 'Archivo no encontrado']);
                exit;
            }
            
            $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $nuevas_lineas = [];
            $encontrado = false;
            
            foreach ($lineas as $linea) {
                $item = json_decode($linea, true);
                if ($item && $item['id'] === $registro_id) {
                    $nuevas_lineas[] = json_encode($datos);
                    $encontrado = true;
                } else {
                    $nuevas_lineas[] = $linea;
                }
            }
            
            if (!$encontrado) {
                echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
                exit;
            }
            
            file_put_contents($archivo, implode("\n", $nuevas_lineas) . "\n");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Idioma actualizado']);
            break;
            
        case 'editar_instruccion':
            $registro_id = $_POST['registro_id'] ?? '';
            
            if (empty($registro_id)) {
                echo json_encode(['success' => false, 'message' => 'ID de registro requerido']);
                exit;
            }
            
            $datos = [
                'id' => $registro_id,
                'institucion' => $_POST['institucion'] ?? '',
                'nombre' => $_POST['nombre_curso'] ?? $_POST['nombre'] ?? '',
                'tipo_estudio' => $_POST['tipo_estudio'] ?? '',
                'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
                'fecha_fin' => $_POST['fecha_fin'] ?? '',
                'horas' => $_POST['horas'] ?? '',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            $archivo = obtenerRutaArchivo($usuario_id, 'instruccion');
            
            if (!file_exists($archivo)) {
                echo json_encode(['success' => false, 'message' => 'Archivo no encontrado']);
                exit;
            }
            
            $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $nuevas_lineas = [];
            $encontrado = false;
            
            foreach ($lineas as $linea) {
                $item = json_decode($linea, true);
                if ($item && $item['id'] === $registro_id) {
                    $nuevas_lineas[] = json_encode($datos);
                    $encontrado = true;
                } else {
                    $nuevas_lineas[] = $linea;
                }
            }
            
            if (!$encontrado) {
                echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
                exit;
            }
            
            file_put_contents($archivo, implode("\n", $nuevas_lineas) . "\n");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Instrucción actualizada']);
            break;
            
        default:
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $accion = $_GET['accion'] ?? '';
    $usuario_id = $_GET['usuario_id'] ?? '';
    
    if (empty($usuario_id)) {
        ob_clean();
        echo json_encode([]);
        exit;
    }
    
    switch ($accion) {
        case 'cargar_trayectoria_profesional':
            $archivo = obtenerRutaArchivo($usuario_id, 'trayectoria_profesional');
            $datos = leerDeArchivo($archivo);
            ob_clean();
            echo json_encode($datos);
            break;
            
        case 'cargar_trayectoria_educativa':
            $archivo = obtenerRutaArchivo($usuario_id, 'trayectoria_educativa');
            $datos = leerDeArchivo($archivo);
            ob_clean();
            echo json_encode($datos);
            break;
            
        case 'cargar_idiomas_antecedentes':
            $archivo = obtenerRutaArchivo($usuario_id, 'idiomas_antecedentes');
            $datos = leerDeArchivo($archivo);
            ob_clean();
            echo json_encode($datos);
            break;
            
        case 'cargar_instruccion':
            $archivo = obtenerRutaArchivo($usuario_id, 'instruccion');
            $datos = leerDeArchivo($archivo);
            ob_clean();
            echo json_encode($datos);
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

// Limpiar buffer de salida
ob_end_clean();
?>