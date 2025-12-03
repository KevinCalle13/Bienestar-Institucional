<?php
/**
 * Procesador de Sucursales y Áreas
 * Sistema de Gestión y Administración - Talento Humano
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar que la solicitud sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['mensaje'] = 'Método de solicitud no válido.';
    $_SESSION['tipo_mensaje'] = 'error';
    header('Location: sucursales.php');
    exit;
}

// Obtener la acción a realizar
$accion = $_POST['accion'] ?? '';

// Conectar a la base de datos
$conexion = conectarDB();

try {
    switch ($accion) {
        case 'agregar':
            procesarAgregarSucursal($conexion);
            break;
        case 'editar':
            procesarEditarSucursal($conexion);
            break;
        case 'gestionar-areas':
            procesarGestionarAreas($conexion);
            break;
        case 'agregar-cargo':
            procesarAgregarCargo($conexion);
            break;
        case 'editar-cargo':
            procesarEditarCargo($conexion);
            break;
        case 'eliminar-cargo':
            procesarEliminarCargo($conexion);
            break;
        default:
            throw new Exception('Acción no válida.');
    }
} catch (Exception $e) {
    $_SESSION['mensaje'] = 'Error: ' . $e->getMessage();
    $_SESSION['tipo_mensaje'] = 'error';
} finally {
    $conexion->close();
    header('Location: sucursales.php');
    exit;
}

/**
 * Procesar agregar nueva sucursal
 */
function procesarAgregarSucursal($conexion) {
    $nombre_sucursal = trim($_POST['nombre_sucursal'] ?? '');
    $tipo_sucursal = trim($_POST['tipo_sucursal'] ?? '');
    $telefono_sucursal = trim($_POST['telefono_sucursal'] ?? '');
    $mail_sucursal = trim($_POST['mail_sucursal'] ?? '');
    $direccion_sucursal = trim($_POST['direccion_sucursal'] ?? '');
    $areas_nombres = $_POST['area_nombre'] ?? [];
    
    // Validaciones
    if (empty($nombre_sucursal)) {
        throw new Exception('El nombre de la sucursal es requerido.');
    }
    
    if (empty($areas_nombres) || !is_array($areas_nombres)) {
        throw new Exception('Debe agregar al menos un área.');
    }
    
    // Filtrar áreas vacías
    $areas_nombres = array_filter(array_map('trim', $areas_nombres));
    
    if (empty($areas_nombres)) {
        throw new Exception('Debe agregar al menos un área válida.');
    }
    
    // Verificar que la sucursal no exista
    $stmt = $conexion->prepare("SELECT id_sucursal FROM sucursal WHERE nombre = ?");
    $stmt->bind_param("s", $nombre_sucursal);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        throw new Exception('Ya existe una sucursal con ese nombre.');
    }
    
    // Iniciar transacción
    $conexion->begin_transaction();
    
    try {
        // Insertar sucursal con todos los campos
        $stmt = $conexion->prepare("INSERT INTO sucursal (nombre, tipo, telefono, mail, direccion) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $nombre_sucursal, $tipo_sucursal, $telefono_sucursal, $mail_sucursal, $direccion_sucursal);
        $stmt->execute();
        
        $id_sucursal = $conexion->insert_id;
        
        // Insertar áreas
        $stmt_area = $conexion->prepare("INSERT INTO area (nombre, id_sucursal) VALUES (?, ?)");
        
        foreach ($areas_nombres as $nombre_area) {
            if (!empty($nombre_area)) {
                $stmt_area->bind_param("si", $nombre_area, $id_sucursal);
                $stmt_area->execute();
            }
        }
        
        // Confirmar transacción
        $conexion->commit();
        
        $_SESSION['mensaje'] = 'Sucursal y áreas agregadas exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
        
    } catch (Exception $e) {
        $conexion->rollback();
        throw new Exception('Error al agregar la sucursal: ' . $e->getMessage());
    }
}

/**
 * Procesar editar sucursal existente
 */
function procesarEditarSucursal($conexion) {
    $sucursal_id = intval($_POST['sucursal_id'] ?? 0);
    $nombre_sucursal = trim($_POST['nombre_sucursal'] ?? '');
    $tipo_sucursal = trim($_POST['tipo_sucursal'] ?? '');
    $telefono_sucursal = trim($_POST['telefono_sucursal'] ?? '');
    $mail_sucursal = trim($_POST['mail_sucursal'] ?? '');
    $direccion_sucursal = trim($_POST['direccion_sucursal'] ?? '');
    
    // Validaciones
    if ($sucursal_id <= 0) {
        throw new Exception('ID de sucursal no válido.');
    }
    
    if (empty($nombre_sucursal)) {
        throw new Exception('El nombre de la sucursal es requerido.');
    }
    
    // Verificar que la sucursal existe
    $stmt = $conexion->prepare("SELECT id_sucursal FROM sucursal WHERE id_sucursal = ?");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('La sucursal no existe.');
    }
    
    // Verificar que no exista otra sucursal con el mismo nombre
    $stmt = $conexion->prepare("SELECT id_sucursal FROM sucursal WHERE nombre = ? AND id_sucursal != ?");
    $stmt->bind_param("si", $nombre_sucursal, $sucursal_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        throw new Exception('Ya existe otra sucursal con ese nombre.');
    }
    
    // Actualizar sucursal con todos los campos
    $stmt = $conexion->prepare("UPDATE sucursal SET nombre = ?, tipo = ?, telefono = ?, mail = ?, direccion = ? WHERE id_sucursal = ?");
    $stmt->bind_param("sssssi", $nombre_sucursal, $tipo_sucursal, $telefono_sucursal, $mail_sucursal, $direccion_sucursal, $sucursal_id);
    $stmt->execute();
    
    $_SESSION['mensaje'] = 'Sucursal actualizada exitosamente.';
    $_SESSION['tipo_mensaje'] = 'success';
}

/**
 * Procesar gestionar áreas de sucursal
 */
function procesarGestionarAreas($conexion) {
    $sucursal_id = intval($_POST['sucursal_id'] ?? 0);
    $areas_existentes = $_POST['area_existente'] ?? [];
    $nombres_existentes = $_POST['nombre_existente'] ?? [];
    $areas_nuevas = $_POST['area_nueva'] ?? [];
    $areas_eliminar = $_POST['areas_eliminar'] ?? [];
    
    // Validaciones
    if ($sucursal_id <= 0) {
        throw new Exception('ID de sucursal no válido.');
    }
    
    // Verificar que la sucursal existe
    $stmt = $conexion->prepare("SELECT id_sucursal FROM sucursal WHERE id_sucursal = ?");
    $stmt->bind_param("i", $sucursal_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('La sucursal no existe.');
    }
    
    // Iniciar transacción
    $conexion->begin_transaction();
    
    try {
        // Actualizar áreas existentes
        if (!empty($areas_existentes) && !empty($nombres_existentes)) {
            $stmt_update = $conexion->prepare("UPDATE area SET nombre = ? WHERE id_area = ? AND id_sucursal = ?");
            
            foreach ($areas_existentes as $index => $id_area) {
                $nombre_area = trim($nombres_existentes[$index] ?? '');
                if (!empty($nombre_area)) {
                    $stmt_update->bind_param("sii", $nombre_area, $id_area, $sucursal_id);
                    $stmt_update->execute();
                }
            }
        }
        
        // Agregar nuevas áreas
        if (!empty($areas_nuevas)) {
            $stmt_insert = $conexion->prepare("INSERT INTO area (nombre, id_sucursal) VALUES (?, ?)");
            
            foreach ($areas_nuevas as $nombre_area) {
                $nombre_area = trim($nombre_area);
                if (!empty($nombre_area)) {
                    $stmt_insert->bind_param("si", $nombre_area, $sucursal_id);
                    $stmt_insert->execute();
                }
            }
        }
        
        // La funcionalidad de eliminación de áreas ha sido deshabilitada
        // Se mantiene este comentario para referencia futura
        
        // Confirmar transacción
        $conexion->commit();
        
        $_SESSION['mensaje'] = 'Áreas actualizadas exitosamente.';
        $_SESSION['tipo_mensaje'] = 'success';
        
    } catch (Exception $e) {
        $conexion->rollback();
        throw new Exception('Error al gestionar las áreas: ' . $e->getMessage());
    }
}

/**
 * Procesar agregar nuevo cargo
 */
function procesarAgregarCargo($conexion) {
    $cargo_coordinacion = trim($_POST['cargo_coordinacion'] ?? '');
    
    // Validaciones
    if (empty($cargo_coordinacion)) {
        throw new Exception('El nombre del cargo es requerido.');
    }
    
    // Verificar que el cargo no exista
    $stmt = $conexion->prepare("SELECT id_cargos FROM cargos WHERE cargo_coordinacion = ?");
    $stmt->bind_param("s", $cargo_coordinacion);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        throw new Exception('Ya existe un cargo con ese nombre.');
    }
    
    // Insertar nuevo cargo
    $stmt = $conexion->prepare("INSERT INTO cargos (cargo_coordinacion) VALUES (?)");
    $stmt->bind_param("s", $cargo_coordinacion);
    $stmt->execute();
    
    $_SESSION['mensaje'] = 'Cargo agregado exitosamente.';
    $_SESSION['tipo_mensaje'] = 'success';
}

/**
 * Procesar editar cargo existente
 */
function procesarEditarCargo($conexion) {
    $id_cargo = intval($_POST['id_cargo'] ?? 0);
    $cargo_coordinacion = trim($_POST['cargo_coordinacion'] ?? '');
    
    // Validaciones
    if ($id_cargo <= 0) {
        throw new Exception('ID de cargo no válido.');
    }
    
    if (empty($cargo_coordinacion)) {
        throw new Exception('El nombre del cargo es requerido.');
    }
    
    // Verificar que el cargo existe
    $stmt = $conexion->prepare("SELECT id_cargos FROM cargos WHERE id_cargos = ?");
    $stmt->bind_param("i", $id_cargo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('El cargo no existe.');
    }
    
    // Verificar que no exista otro cargo con el mismo nombre
    $stmt = $conexion->prepare("SELECT id_cargos FROM cargos WHERE cargo_coordinacion = ? AND id_cargos != ?");
    $stmt->bind_param("si", $cargo_coordinacion, $id_cargo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        throw new Exception('Ya existe otro cargo con ese nombre.');
    }
    
    // Actualizar cargo
    $stmt = $conexion->prepare("UPDATE cargos SET cargo_coordinacion = ? WHERE id_cargos = ?");
    $stmt->bind_param("si", $cargo_coordinacion, $id_cargo);
    $stmt->execute();
    
    $_SESSION['mensaje'] = 'Cargo actualizado exitosamente.';
    $_SESSION['tipo_mensaje'] = 'success';
}

/**
 * Procesar eliminar cargo
 */
function procesarEliminarCargo($conexion) {
    $id_cargo = intval($_POST['id_cargo'] ?? 0);
    
    // Validaciones
    if ($id_cargo <= 0) {
        error_log("Error: ID de cargo no válido: " . $id_cargo);
        throw new Exception('ID de cargo no válido: ' . $id_cargo . '. Por favor, seleccione un cargo válido.');
    }
    
    // Registrar el ID del cargo para depuración
    error_log("Intentando eliminar cargo con ID: " . $id_cargo);
    
    // Verificar que el cargo existe
    $stmt = $conexion->prepare("SELECT id_cargos FROM cargos WHERE id_cargos = ?");
    if (!$stmt) {
        error_log("Error al preparar la consulta de verificación: " . $conexion->error);
        throw new Exception('Error al preparar la consulta de verificación: ' . $conexion->error);
    }
    
    $stmt->bind_param("i", $id_cargo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        error_log("Error: El cargo con ID " . $id_cargo . " no existe en la base de datos.");
        throw new Exception('El cargo con ID ' . $id_cargo . ' no existe en la base de datos. Por favor, actualice la página e intente nuevamente.');
    }
    
    // Eliminamos la verificación de usuarios asignados al cargo según requerimiento
    // Solo debemos revisar la tabla cargos y hacer un delete de esa fila
    error_log("Procediendo a eliminar el cargo ID " . $id_cargo . " sin verificar usuarios asignados.");
    
    // Eliminar cargo
    $stmt = $conexion->prepare("DELETE FROM cargos WHERE id_cargos = ?");
    if (!$stmt) {
        error_log("Error al preparar la consulta de eliminación: " . $conexion->error);
        throw new Exception('Error al preparar la consulta de eliminación: ' . $conexion->error);
    }
    
    $stmt->bind_param("i", $id_cargo);
    $resultado = $stmt->execute();
    
    if (!$resultado) {
        error_log("Error al ejecutar la eliminación: " . $stmt->error);
        throw new Exception('Error al eliminar el cargo: ' . $stmt->error);
    }
    
    if ($stmt->affected_rows === 0) {
        error_log("Error: No se afectaron filas al eliminar el cargo ID " . $id_cargo);
        throw new Exception('No se pudo eliminar el cargo con ID ' . $id_cargo . '. Verifique que exista en la base de datos.');
    }
    
    error_log("Cargo con ID: " . $id_cargo . " eliminado exitosamente. Filas afectadas: " . $stmt->affected_rows);
    $_SESSION['mensaje'] = 'Cargo eliminado exitosamente.';
    $_SESSION['tipo_mensaje'] = 'success';
}
?>