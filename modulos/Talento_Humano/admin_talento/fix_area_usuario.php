<?php
// Script para corregir el problema de usuarios en áreas de Girón
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Función para mostrar mensajes de depuración
function debug_message($message) {
    echo "<pre>DEBUG: " . htmlspecialchars($message) . "</pre>\n";
}

// Conectar a la base de datos
try {
    debug_message("Intentando conectar a la base de datos...");
    $conexion = conectarDB();
    debug_message("Conexión exitosa a la base de datos.");
} catch (Exception $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Verificar la conexión
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Obtener información de la sucursal Girón
debug_message("Buscando información de la sucursal Girón...");
$sql_sucursal = "SELECT id_sucursal, nombre FROM sucursal WHERE nombre = 'Girón' LIMIT 1";
$resultado_sucursal = $conexion->query($sql_sucursal);

if ($resultado_sucursal && $resultado_sucursal->num_rows > 0) {
    $sucursal = $resultado_sucursal->fetch_assoc();
    debug_message("Sucursal encontrada: ID={$sucursal['id_sucursal']}, Nombre={$sucursal['nombre']}");
    
    // Obtener las áreas de Girón
    $sql_areas = "SELECT id_area, nombre FROM area WHERE id_sucursal = {$sucursal['id_sucursal']}";
    $resultado_areas = $conexion->query($sql_areas);
    
    if ($resultado_areas && $resultado_areas->num_rows > 0) {
        debug_message("Áreas encontradas para Girón: {$resultado_areas->num_rows}");
        
        echo "<h2>Áreas de la sucursal Girón</h2>";
        echo "<ul>";
        while ($area = $resultado_areas->fetch_assoc()) {
            echo "<li>ID: {$area['id_area']} - Nombre: {$area['nombre']}";
            
            // Contar usuarios en esta área
            $sql_count = "SELECT COUNT(*) as total FROM area_usuario WHERE id_area = {$area['id_area']}";
            $resultado_count = $conexion->query($sql_count);
            $count = $resultado_count->fetch_assoc()['total'];
            
            echo " - Usuarios asignados: {$count}</li>";
        }
        echo "</ul>";
        
        // Insertar usuarios en áreas de Girón
        echo "<h2>Asignando usuarios a áreas de Girón</h2>";
        
        // Obtener usuarios disponibles
        $sql_usuarios = "SELECT id_usuario FROM usuario LIMIT 10";
        $resultado_usuarios = $conexion->query($sql_usuarios);
        
        if ($resultado_usuarios && $resultado_usuarios->num_rows > 0) {
            debug_message("Usuarios disponibles: {$resultado_usuarios->num_rows}");
            
            // Obtener áreas de Girón nuevamente
            $resultado_areas = $conexion->query($sql_areas);
            
            // Insertar usuarios en áreas
            $contador = 0;
            while ($area = $resultado_areas->fetch_assoc()) {
                // Reiniciar el puntero de resultados de usuarios
                $resultado_usuarios->data_seek(0);
                
                for ($i = 0; $i < 3 && $usuario = $resultado_usuarios->fetch_assoc(); $i++) {
                    $id_usuario = $usuario['id_usuario'];
                    $id_area = $area['id_area'];
                    $numero = $i + 1;
                    
                    // Verificar si ya existe esta asignación
                    $sql_check = "SELECT id_areausuario FROM area_usuario WHERE id_area = {$id_area} AND id_usuario = {$id_usuario}";
                    $resultado_check = $conexion->query($sql_check);
                    
                    if ($resultado_check->num_rows == 0) {
                        // Insertar nueva asignación
                        $sql_insert = "INSERT INTO area_usuario (id_area, id_usuario, numero) VALUES ({$id_area}, {$id_usuario}, {$numero})";
                        
                        if ($conexion->query($sql_insert) === TRUE) {
                            echo "<p>Usuario ID: {$id_usuario} asignado al área '{$area['nombre']}' con número {$numero}</p>";
                            $contador++;
                        } else {
                            echo "<p>Error al asignar usuario: {$conexion->error}</p>";
                        }
                    } else {
                        echo "<p>El usuario ID: {$id_usuario} ya está asignado al área '{$area['nombre']}'</p>";
                    }
                }
            }
            
            echo "<p>Se han asignado {$contador} usuarios a las áreas de Girón.</p>";
        } else {
            echo "<p>No se encontraron usuarios disponibles.</p>";
        }
    } else {
        echo "<p>No se encontraron áreas para la sucursal Girón.</p>";
    }
} else {
    echo "<p>No se encontró la sucursal Girón.</p>";
}

$conexion->close();
echo "<p><a href='perfiles.php'>Volver a Perfiles</a></p>";
?>