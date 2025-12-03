<?php
/**
 * Procesamiento de operaciones para matrices
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar si se ha enviado el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Obtener la acción a realizar
    $accion = isset($_POST['accion']) ? limpiarDato($_POST['accion'], $conexion) : '';
    
    // Procesar según la acción
    switch ($accion) {
        case 'agregar':
            procesarAgregarMatriz($conexion);
            break;
            
        case 'editar':
            procesarEditarMatriz($conexion);
            break;
            
        default:
            // Acción no válida
            $_SESSION['mensaje'] = 'Acción no válida';
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: sucursales.php');
            exit;
    }
    
    // Cerrar conexión
    $conexion->close();
} else {
    // Acceso directo no permitido
    header('Location: sucursales.php');
    exit;
}

/**
 * Función para procesar la adición de una nueva matriz
 * @param mysqli $conexion Conexión a la base de datos
 */
function procesarAgregarMatriz($conexion) {
    // Obtener datos del formulario
    $nombre_matriz = isset($_POST['nombre_matriz']) ? limpiarDato($_POST['nombre_matriz'], $conexion) : '';
    $campos_nombre = isset($_POST['campo_nombre']) ? $_POST['campo_nombre'] : [];
    
    // Validar datos
    if (empty($nombre_matriz)) {
        $_SESSION['mensaje'] = 'El nombre de la matriz es obligatorio';
        $_SESSION['tipo_mensaje'] = 'error';
        header('Location: sucursales.php');
        exit;
    }
    
    if (empty($campos_nombre)) {
        $_SESSION['mensaje'] = 'Debe agregar al menos un campo a la matriz';
        $_SESSION['tipo_mensaje'] = 'error';
        header('Location: sucursales.php');
        exit;
    }
    
    // Iniciar transacción
    $conexion->begin_transaction();
    
    try {
        // Insertar matriz
        $sql_matriz = "INSERT INTO matrices (nombre) VALUES (?)";
        $stmt_matriz = $conexion->prepare($sql_matriz);
        $stmt_matriz->bind_param("s", $nombre_matriz);
        
        if (!$stmt_matriz->execute()) {
            throw new Exception("Error al crear la matriz: " . $stmt_matriz->error);
        }
        
        $matriz_id = $conexion->insert_id;
        $stmt_matriz->close();
        
        // Insertar campos
        $sql_campo = "INSERT INTO campos_matriz (matriz_id, nombre) VALUES (?, ?)";
        $stmt_campo = $conexion->prepare($sql_campo);
        
        foreach ($campos_nombre as $nombre_campo) {
            $nombre_campo = limpiarDato($nombre_campo, $conexion);
            
            if (!empty($nombre_campo)) {
                $stmt_campo->bind_param("is", $matriz_id, $nombre_campo);
                
                if (!$stmt_campo->execute()) {
                    throw new Exception("Error al crear campo: " . $stmt_campo->error);
                }
            }
        }
        
        $stmt_campo->close();
        
        // Confirmar transacción
        $conexion->commit();
        
        $_SESSION['mensaje'] = 'Matriz creada correctamente';
        $_SESSION['tipo_mensaje'] = 'success';
    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conexion->rollback();
        
        $_SESSION['mensaje'] = $e->getMessage();
        $_SESSION['tipo_mensaje'] = 'error';
    }
    
    header('Location: sucursales.php');
    exit;
}

/**
 * Función para procesar la edición de una matriz existente
 * @param mysqli $conexion Conexión a la base de datos
 */
function procesarEditarMatriz($conexion) {
    // Obtener datos del formulario
    $matriz_id = isset($_POST['matriz_id']) ? (int)$_POST['matriz_id'] : 0;
    $nombre_matriz = isset($_POST['nombre_matriz']) ? limpiarDato($_POST['nombre_matriz'], $conexion) : '';
    $campos_id = isset($_POST['editar_campo_id']) ? $_POST['editar_campo_id'] : [];
    $campos_nombre = isset($_POST['editar_campo_nombre']) ? $_POST['editar_campo_nombre'] : [];
    
    // Validar datos
    if ($matriz_id <= 0) {
        $_SESSION['mensaje'] = 'Matriz no válida';
        $_SESSION['tipo_mensaje'] = 'error';
        header('Location: sucursales.php');
        exit;
    }
    
    if (empty($nombre_matriz)) {
        $_SESSION['mensaje'] = 'El nombre de la matriz es obligatorio';
        $_SESSION['tipo_mensaje'] = 'error';
        header('Location: sucursales.php');
        exit;
    }
    
    if (empty($campos_nombre)) {
        $_SESSION['mensaje'] = 'Debe agregar al menos un campo a la matriz';
        $_SESSION['tipo_mensaje'] = 'error';
        header('Location: sucursales.php');
        exit;
    }
    
    // Iniciar transacción
    $conexion->begin_transaction();
    
    try {
        // Actualizar nombre de la matriz
        $sql_matriz = "UPDATE matrices SET nombre = ? WHERE id = ?";
        $stmt_matriz = $conexion->prepare($sql_matriz);
        $stmt_matriz->bind_param("si", $nombre_matriz, $matriz_id);
        
        if (!$stmt_matriz->execute()) {
            throw new Exception("Error al actualizar la matriz: " . $stmt_matriz->error);
        }
        
        $stmt_matriz->close();
        
        // Obtener campos actuales de la matriz
        $sql_campos_actuales = "SELECT id FROM campos_matriz WHERE matriz_id = ?";
        $stmt_campos_actuales = $conexion->prepare($sql_campos_actuales);
        $stmt_campos_actuales->bind_param("i", $matriz_id);
        $stmt_campos_actuales->execute();
        $result_campos_actuales = $stmt_campos_actuales->get_result();
        
        $campos_actuales = [];
        while ($row = $result_campos_actuales->fetch_assoc()) {
            $campos_actuales[] = $row['id'];
        }
        
        $stmt_campos_actuales->close();
        
        // Procesar campos existentes y nuevos
        $campos_procesados = [];
        
        // Preparar sentencias SQL
        $sql_actualizar_campo = "UPDATE campos_matriz SET nombre = ? WHERE id = ?";
        $stmt_actualizar_campo = $conexion->prepare($sql_actualizar_campo);
        
        $sql_insertar_campo = "INSERT INTO campos_matriz (matriz_id, nombre) VALUES (?, ?)";
        $stmt_insertar_campo = $conexion->prepare($sql_insertar_campo);
        
        // Actualizar o insertar campos
        for ($i = 0; $i < count($campos_nombre); $i++) {
            $nombre_campo = limpiarDato($campos_nombre[$i], $conexion);
            
            if (!empty($nombre_campo)) {
                if (isset($campos_id[$i]) && !empty($campos_id[$i])) {
                    // Campo existente, actualizar
                    $campo_id = (int)$campos_id[$i];
                    $stmt_actualizar_campo->bind_param("si", $nombre_campo, $campo_id);
                    
                    if (!$stmt_actualizar_campo->execute()) {
                        throw new Exception("Error al actualizar campo: " . $stmt_actualizar_campo->error);
                    }
                    
                    $campos_procesados[] = $campo_id;
                } else {
                    // Campo nuevo, insertar
                    $stmt_insertar_campo->bind_param("is", $matriz_id, $nombre_campo);
                    
                    if (!$stmt_insertar_campo->execute()) {
                        throw new Exception("Error al crear campo: " . $stmt_insertar_campo->error);
                    }
                    
                    $campos_procesados[] = $conexion->insert_id;
                }
            }
        }
        
        // Cerrar sentencias
        $stmt_actualizar_campo->close();
        $stmt_insertar_campo->close();
        
        // Eliminar campos que ya no existen
        $campos_a_eliminar = array_diff($campos_actuales, $campos_procesados);
        
        if (!empty($campos_a_eliminar)) {
            $sql_eliminar_campo = "DELETE FROM campos_matriz WHERE id = ?";
            $stmt_eliminar_campo = $conexion->prepare($sql_eliminar_campo);
            
            foreach ($campos_a_eliminar as $campo_id) {
                $stmt_eliminar_campo->bind_param("i", $campo_id);
                
                if (!$stmt_eliminar_campo->execute()) {
                    throw new Exception("Error al eliminar campo: " . $stmt_eliminar_campo->error);
                }
            }
            
            $stmt_eliminar_campo->close();
        }
        
        // Confirmar transacción
        $conexion->commit();
        
        $_SESSION['mensaje'] = 'Matriz actualizada correctamente';
        $_SESSION['tipo_mensaje'] = 'success';
    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conexion->rollback();
        
        $_SESSION['mensaje'] = $e->getMessage();
        $_SESSION['tipo_mensaje'] = 'error';
    }
    
    header('Location: sucursales.php');
    exit;
}
?>