<?php
// Título de la página
$titulo = "Perfiles de Usuarios - Sistema de Gestión y Administración";

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Función para convertir "No especificado" a NULL
function convertirNoEspecificado($valor) {
    return (empty(trim($valor)) || trim($valor) === '') ? 'No especificado' : $valor;
}

// Inicializar variables
$mensaje = '';
$tipo_mensaje = '';
$usuarios = [];
$area_seleccionada = isset($_GET['campo']) ? $_GET['campo'] : '';
$sucursal_seleccionada = isset($_GET['matriz']) ? $_GET['matriz'] : '';
$busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';

// Conectar a la base de datos
$conexion = conectarDB();

// Obtener sucursales dinámicamente de la base de datos
$matrices = [];
$matrices_result = $conexion->query("SELECT id_sucursal, nombre FROM sucursal ORDER BY nombre");
if ($matrices_result) {
    while ($row = $matrices_result->fetch_assoc()) {
        $matrices[$row['id_sucursal']] = $row['nombre'];
    }
} else {
    // Debug: mostrar error si la consulta falla
    error_log("Error en consulta de sucursales: " . $conexion->error);
    // Agregar sucursales por defecto como fallback
    $matrices = [1 => 'Cuenca', 2 => 'Girón', 3 => 'Gualaceo'];
}

// Debug temporal: verificar si hay sucursales
if (empty($matrices)) {
    error_log("No se encontraron sucursales en la base de datos");
    $matrices = [1 => 'Cuenca', 2 => 'Girón', 3 => 'Gualaceo'];
}

// Obtener áreas dinámicamente de la base de datos y agruparlas por nombre
$areas = [];
$areas_nombres = [];
$areas_result = $conexion->query("SELECT id_area, nombre FROM area ORDER BY nombre");
if ($areas_result) {
    while ($row = $areas_result->fetch_assoc()) {
        // Solo agregamos el área si su nombre no está ya en el array de nombres
        if (!in_array($row['nombre'], $areas_nombres)) {
            $areas_nombres[] = $row['nombre'];
            $areas[$row['id_area']] = $row['nombre'];
        }
    }
} else {
    // Debug: mostrar error si la consulta falla
    error_log("Error en consulta de áreas: " . $conexion->error);
    // Usar áreas por defecto como fallback
    $areas = [1 => 'Administración', 2 => 'Docentes', 3 => 'Facturación'];
}

// La función limpiarDato() se encuentra en config/db.php

// Obtener todos los usuarios de la tabla usuario con sus áreas y sucursales
function obtenerUsuarios($conexion, $sucursal_filtro = '', $area_filtro = '', $busqueda = '') {
    $usuarios = [];
    
    // Consulta para obtener usuarios con su sucursal y área
    $sql = "SELECT u.*, 
                   s.nombre as nombre_sucursal,
                   a.nombre as nombre_area,
                   a.id_area,
                   s.id_sucursal,
                   u.estado,
                   CONCAT(COALESCE(u.primer_apellido, ''), ' ', COALESCE(u.segundo_apellido, ''), ', ', COALESCE(u.primer_nombre, ''), ' ', COALESCE(u.segundo_nombre, '')) as apellidos_nombres 
            FROM usuario u
            LEFT JOIN area_usuario au ON u.id_usuario = au.id_usuario
            LEFT JOIN area a ON au.id_area = a.id_area
            LEFT JOIN sucursal s ON a.id_sucursal = s.id_sucursal";
    
    // Aplicar filtros básicos
    $where_conditions = [];
    
    if (!empty($busqueda)) {
        $where_conditions[] = "(u.ci_pass LIKE '%$busqueda%' OR u.primer_nombre LIKE '%$busqueda%' OR u.primer_apellido LIKE '%$busqueda%')";
    }
    
    // Filtrar por sucursal si se especifica
    if (!empty($sucursal_filtro)) {
        $where_conditions[] = "s.id_sucursal = '$sucursal_filtro'";
    }
    
    // Filtrar por área si se especifica
    if (!empty($area_filtro)) {
        // Obtener el nombre del área seleccionada
        $nombre_area_query = "SELECT nombre FROM area WHERE id_area = '$area_filtro' LIMIT 1";
        $nombre_area_result = $conexion->query($nombre_area_query);
        if ($nombre_area_result && $nombre_area_result->num_rows > 0) {
            $nombre_area = $nombre_area_result->fetch_assoc()['nombre'];
            // Filtrar por nombre de área en lugar de ID
            $where_conditions[] = "a.nombre = '$nombre_area'";
        } else {
            // Si no se encuentra el nombre, usar el ID como fallback
            $where_conditions[] = "a.id_area = '$area_filtro'";
        }
    }
    
    if (!empty($where_conditions)) {
        $sql .= " WHERE " . implode(' AND ', $where_conditions);
    }
    
    $sql .= " ORDER BY u.primer_apellido ASC, u.primer_nombre ASC";
    
    $resultado = $conexion->query($sql);
    if ($resultado && $resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            // Limpiar espacios extra en apellidos_nombres
            $fila['apellidos_nombres'] = trim(preg_replace('/\s+/', ' ', $fila['apellidos_nombres']));
            
            // Agregar campos para compatibilidad con el código existente
            $fila['matriz'] = $fila['nombre_sucursal'];
            $fila['tipo_campo'] = $fila['nombre_area'];
            
            // Obtener cargos del usuario
            $cargos_sql = "SELECT uc.id_cargo, c.cargo_coordinacion as nombre_cargo 
                          FROM usuario_cargos uc 
                          JOIN cargos c ON uc.id_cargo = c.id_cargos 
                          WHERE uc.id_usuario = " . $fila['id_usuario'];
            $cargos_result = $conexion->query($cargos_sql);
            
            $cargos_ids = [];
            $cargos_nombres = [];
            
            if ($cargos_result && $cargos_result->num_rows > 0) {
                while ($cargo = $cargos_result->fetch_assoc()) {
                    $cargos_ids[] = $cargo['id_cargo'];
                    $cargos_nombres[] = $cargo['nombre_cargo'];
                }
            }
            
            $fila['cargos_ids'] = implode(',', $cargos_ids);
            $fila['cargos_nombres'] = $cargos_nombres;
            
            $usuarios[] = $fila;
        }
    }
    
    return $usuarios;
}

// Procesar acciones de usuario
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion'])) {
    if ($_POST['accion'] == 'eliminar_usuario') {
        $id = (int)$_POST['id'];
        
        // Primero eliminar las relaciones en area_usuario
        $sql_area = "DELETE FROM area_usuario WHERE id_usuario = ?";
        $stmt_area = $conexion->prepare($sql_area);
        $stmt_area->bind_param("i", $id);
        $stmt_area->execute();
        $stmt_area->close();
        
        // Luego eliminar el usuario
        $sql = "DELETE FROM usuario WHERE id_usuario = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $mensaje = "Usuario eliminado correctamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al eliminar el usuario: " . $stmt->error;
            $tipo_mensaje = "error";
        }
        
        $stmt->close();
    } elseif ($_POST['accion'] == 'actualizar_usuario') {
         $id = (int)$_POST['id'];
         $numero = (int)$_POST['numero'];
         $primer_nombre = convertirNoEspecificado(limpiarDato($_POST['primer_nombre'], $conexion));
         $segundo_nombre = convertirNoEspecificado(limpiarDato($_POST['segundo_nombre'], $conexion));
         $primer_apellido = convertirNoEspecificado(limpiarDato($_POST['primer_apellido'], $conexion));
         $segundo_apellido = convertirNoEspecificado(limpiarDato($_POST['segundo_apellido'], $conexion));
         $ci_pass = convertirNoEspecificado(limpiarDato($_POST['ci_pass'], $conexion));
         $email = convertirNoEspecificado(limpiarDato($_POST['email'], $conexion));
         $celular = convertirNoEspecificado(limpiarDato($_POST['celular'], $conexion));
         $telefono_fijo = isset($_POST['telefono_fijo']) ? convertirNoEspecificado(limpiarDato($_POST['telefono_fijo'], $conexion)) : '';
         $direccion = isset($_POST['direccion']) ? convertirNoEspecificado(limpiarDato($_POST['direccion'], $conexion)) : '';
         $ciudad = isset($_POST['ciudad']) ? convertirNoEspecificado(limpiarDato($_POST['ciudad'], $conexion)) : '';
         $provincia = isset($_POST['provincia']) ? convertirNoEspecificado(limpiarDato($_POST['provincia'], $conexion)) : '';
         
         // Obtener área seleccionada si se proporciona
         $id_area = isset($_POST['id_area']) ? (int)$_POST['id_area'] : 0;
        
        // Manejar subida de foto
        $foto_perfil = '';
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] == 0) {
            $directorio_fotos = 'uploads/fotos_perfil/';
            if (!file_exists($directorio_fotos)) {
                mkdir($directorio_fotos, 0777, true);
            }
            
            $extension = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
            $nombre_archivo = 'perfil_' . $id . '_' . time() . '.' . $extension;
            $ruta_archivo = $directorio_fotos . $nombre_archivo;
            
            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $ruta_archivo)) {
                $foto_perfil = $ruta_archivo;
            }
        }
        
        // Obtener campos adicionales con validación isset()
        $fecha_nacimiento = isset($_POST['fecha_nacimiento']) ? convertirNoEspecificado(limpiarDato($_POST['fecha_nacimiento'], $conexion)) : '';
        $estado_civil = isset($_POST['estado_civil']) ? convertirNoEspecificado(limpiarDato($_POST['estado_civil'], $conexion)) : '';
        $nacionalidad = isset($_POST['nacionalidad']) ? convertirNoEspecificado(limpiarDato($_POST['nacionalidad'], $conexion)) : '';
        $tercer_nivel = isset($_POST['tercer_nivel']) ? convertirNoEspecificado(limpiarDato($_POST['tercer_nivel'], $conexion)) : '';
        $maestria = isset($_POST['maestria']) ? convertirNoEspecificado(limpiarDato($_POST['maestria'], $conexion)) : '';
        $doctorado = isset($_POST['doctorado']) ? convertirNoEspecificado(limpiarDato($_POST['doctorado'], $conexion)) : '';
        $porcentaje_discapacidad = isset($_POST['porcentaje_discapacidad']) ? convertirNoEspecificado(limpiarDato($_POST['porcentaje_discapacidad'], $conexion)) : '';
        
        // Obtener campo tecnologiado
        $tecnologiado = isset($_POST['tecnologiado']) ? convertirNoEspecificado(limpiarDato($_POST['tecnologiado'], $conexion)) : '';
        
        // Obtener fecha_contrato
        $fecha_contrato = isset($_POST['fecha_contrato']) ? convertirNoEspecificado(limpiarDato($_POST['fecha_contrato'], $conexion)) : '';
        
        // Obtener nuevos campos
        $sueldo = isset($_POST['sueldo']) ? limpiarDato($_POST['sueldo'], $conexion) : '';
        if (!empty($sueldo)) {
            $sueldo = $sueldo . '$'; // Agregar signo de dólar
        }
        $periodo_academico = isset($_POST['periodo_academico']) ? limpiarDato($_POST['periodo_academico'], $conexion) : '';
        $ubicacion_trabajo = isset($_POST['ubicacion_trabajo']) ? limpiarDato($_POST['ubicacion_trabajo'], $conexion) : '';
        
        // Obtener contraseña
        $contrasena = isset($_POST['contrasena']) ? limpiarDato($_POST['contrasena'], $conexion) : '';
        
        // Construir consulta de actualización para la tabla usuario
        $sql = "UPDATE usuario SET 
                numero = ?,
                primer_nombre = ?,
                segundo_nombre = ?,
                primer_apellido = ?,
                segundo_apellido = ?, 
                ci_pass = ?, 
                email = ?,
                celular = ?, 
                telefono_fijo = ?, 
                direccion = ?, 
                ciudad = ?, 
                provincia = ?,
                fecha_nacimiento = ?,
                estado_civil = ?,
                nacionalidad = ?,
                tercer_nivel = ?,
                tecnologado = ?,
                maestria = ?,
                doctorado = ?,
                porcentaje_discapacidad = ?,
                fecha_contrato = ?";
        
        $tipos = "isssssssssssssssssss";
        $valores = [
            $numero, 
            $primer_nombre, 
            $segundo_nombre, 
            $primer_apellido, 
            $segundo_apellido, 
            $ci_pass, 
            $email, 
            $celular, 
            $telefono_fijo, 
            $direccion, 
            $ciudad, 
            $provincia,
            $fecha_nacimiento ? formatearFechaParaMySQL($fecha_nacimiento) : null,
            $estado_civil,
            $nacionalidad,
            $tercer_nivel,
            $tecnologiado,
            $maestria,
            $doctorado,
            $porcentaje_discapacidad,
            $fecha_contrato
        ];
        
        // Agregar sueldo si existe
        if (!empty($sueldo)) {
            $sql .= ", sueldo = ?";
            $tipos .= "s";
            $valores[] = $sueldo;
        }
        
        // Agregar periodo_academico si existe
        if (isset($periodo_academico) && !empty($periodo_academico)) {
            $sql .= ", periodo_academico = ?";
            $tipos .= "s";
            $valores[] = $periodo_academico;
        }
        
        // Agregar ubicacion_trabajo si existe
        if (isset($ubicacion_trabajo) && !empty($ubicacion_trabajo)) {
            $sql .= ", ubicacion_trabajo = ?";
            $tipos .= "s";
            $valores[] = $ubicacion_trabajo;
        }
        
        // Agregar contraseña si se proporciona
        if (!empty($contrasena)) {
            $sql .= ", contrasena = ?";
            $tipos .= "s";
            $valores[] = $contrasena;
        }
        
        if (!empty($foto_perfil)) {
            $sql .= ", foto_perfil = ?";
            $tipos .= "s";
            $valores[] = $foto_perfil;
        }
        
        $sql .= " WHERE id_usuario = ?";
        $tipos .= "i";
        $valores[] = $id;
        
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            echo "Error en prepare: " . $conexion->error . "<br>";
            echo "SQL: " . $sql . "<br>";
            exit;
        }
        $stmt->bind_param($tipos, ...$valores);
        
        $exito = $stmt->execute();
        $stmt->close();
        
        // Si se actualizó el usuario correctamente y se proporcionó un área, actualizar la relación en area_usuario
        if ($exito && $id_area > 0) {
            // Primero verificar si ya existe una relación
            $check_sql = "SELECT id_areausuario FROM area_usuario WHERE id_usuario = ?";
            $check_stmt = $conexion->prepare($check_sql);
            $check_stmt->bind_param("i", $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                // Actualizar relación existente
                $update_area_sql = "UPDATE area_usuario SET id_area = ? WHERE id_usuario = ?";
                $update_area_stmt = $conexion->prepare($update_area_sql);
                $update_area_stmt->bind_param("ii", $id_area, $id);
                $update_area_stmt->execute();
                $update_area_stmt->close();
            } else {
                // Crear nueva relación
                $insert_area_sql = "INSERT INTO area_usuario (id_area, id_usuario, numero) VALUES (?, ?, ?)";
                $insert_area_stmt = $conexion->prepare($insert_area_sql);
                $insert_area_stmt->bind_param("iii", $id_area, $id, $numero);
                $insert_area_stmt->execute();
                $insert_area_stmt->close();
            }
            
            $check_stmt->close();
        }
        
        // Procesar cargos si se actualizó el usuario correctamente
        if ($exito && isset($_POST['cargos']) && is_array($_POST['cargos'])) {
            // Primero eliminar los cargos existentes del usuario
            $delete_cargos_sql = "DELETE FROM usuario_cargos WHERE id_usuario = ?";
            $delete_stmt = $conexion->prepare($delete_cargos_sql);
            $delete_stmt->bind_param("i", $id);
            $delete_stmt->execute();
            $delete_stmt->close();
            
            // Insertar los nuevos cargos seleccionados
            if (!empty($_POST['cargos'])) {
                $insert_cargo_sql = "INSERT INTO usuario_cargos (id_usuario, id_cargo) VALUES (?, ?)";
                $insert_cargo_stmt = $conexion->prepare($insert_cargo_sql);
                
                foreach ($_POST['cargos'] as $id_cargo) {
                    $id_cargo = (int)$id_cargo;
                    if ($id_cargo > 0) {
                        $insert_cargo_stmt->bind_param("ii", $id, $id_cargo);
                        $insert_cargo_stmt->execute();
                    }
                }
                
                $insert_cargo_stmt->close();
            }
        }
        
        if ($exito) {
            $mensaje = "Usuario actualizado correctamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al actualizar el usuario: " . $conexion->error;
            $tipo_mensaje = "error";
        }
    }
}

// Obtener usuarios según filtros
$usuarios = obtenerUsuarios($conexion, $sucursal_seleccionada, $area_seleccionada, $busqueda);

$conexion->close();
?>

<?php
// Verificar sesión
require_once '../check_session.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/matrices.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .perfiles-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .filtros-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .perfiles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .perfil-card {
            background: white;
            border-radius: 15px !important;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            text-align: center;
            overflow: hidden;
            height: 300px;
            width: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
        }
        
        .perfil-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            background-color: #f8f9fa;
        }
        
        .perfil-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .foto-perfil {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
            border: 3px solid #e0e0e0;
        }
        
        .foto-perfil-default {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .perfil-info h3 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 1.2em;
            text-align: center;
        }
        
        .perfil-info .cedula {
            color: #666;
            font-size: 0.9em;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .perfil-badges {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        .badge-sucursal {
            background-color: #1976d2 !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            opacity: 1 !important;
            border: 1px solid #0d47a1;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .badge-area {
            background-color: #388e3c !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            opacity: 1 !important;
            border: 1px solid #1b5e20;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        /* Estilos para resaltado de perfiles según fecha de contrato */
        .perfil-indefinido {
            border-left: 4px solid #28a745;
            background: linear-gradient(135deg, #ffffff 0%, #f8fff9 100%);
        }
        
        .perfil-terminado {
            border-left: 4px solid #dc3545;
            background: linear-gradient(135deg, #ffffff 0%, #fff8f8 100%);
        }
        
        .perfil-con-fecha {
            border-left: 4px solid #ffc107;
            background: linear-gradient(135deg, #ffffff 0%, #fffef8 100%);
        }
        
        /* Estilos para resaltado de perfiles según estado del usuario */
        .perfil-activo {
            border: 4px solid #28a745 !important;
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%) !important;
        }
        
        .perfil-no-activo {
            border: 4px solid #dc3545 !important;
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%) !important;
        }
        
        .perfil-detalles {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .detalle-item {
            display: flex;
            margin-bottom: 8px;
            font-size: 0.9em;
        }
        
        .detalle-label {
            font-weight: 600;
            color: #555;
            min-width: 80px;
        }
        
        .detalle-valor {
            color: #333;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn-actualizar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }
        
        .btn-actualizar:hover {
            opacity: 0.9;
        }
        
        .btn-eliminar {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }
        
        .btn-eliminar:hover {
            opacity: 0.9;
        }
        
        .mensaje {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .mensaje.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .mensaje.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .btn-excel {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
        }
        
        .btn-excel:hover {
            background: linear-gradient(135deg, #218838 0%, #1e7e34 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
            color: white;
            text-decoration: none;
        }
        
        .btn-excel i {
            font-size: 16px;
        }
        
        .btn-excel-completo {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
        }
        
        .btn-excel-completo:hover {
            background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
            box-shadow: 0 4px 12px rgba(0, 123, 255, 0.4);
        }
    </style>
</head>
<body>
    <header>
        <div class="logo-container">
            <a href="index.php">
                <img src="images/logoinan.png" alt="Logo INAN" class="logo">
            </a>
            <h1>Sistema de Gestión y Administración - Talento Humano</h1>
        </div>
        <nav>
            <div class="menu-icon">
                <i class="fas fa-bars"></i>
            </div>
            <ul class="menu">
                <li><a href="usuarios.php">USUARIOS</a></li>
                <li><a href="perfiles.php" class="active">PERFILES</a></li>
                <li><a href="sucursales.php">SUCURSALES</a></li>
                <li><a href="contratos_nuevo.php">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="evaluacion_docente.php">EVALUACION DOCENTE</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="perfiles-container">
            <h2><i class="fas fa-users"></i> Perfiles de Usuarios</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>
            
            <div class="filtros-container">
                <h3><i class="fas fa-filter"></i> Filtrar Perfiles</h3>
                <form method="GET" action="perfiles.php">
                    <div style="display: grid; grid-template-columns: 1fr 1fr 2fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label for="matriz">Sucursal:</label>
                            <select name="matriz" id="matriz" onchange="this.form.submit()">
                                <option value="">Todas las sucursales</option>
                                <?php foreach ($matrices as $id_sucursal => $nombre_sucursal): ?>
                                    <option value="<?php echo $id_sucursal; ?>" <?php echo ($sucursal_seleccionada == $id_sucursal) ? 'selected' : ''; ?>>
                                        <?php echo $nombre_sucursal; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="campo">Area:</label>
                            <select name="campo" id="campo" onchange="this.form.submit()">
                                <option value="">Todas las areas</option>
                                <?php foreach ($areas as $id_area => $nombre_area): ?>
                                    <option value="<?php echo $id_area; ?>" <?php echo ($area_seleccionada == $id_area) ? 'selected' : ''; ?>>
                                        <?php echo $nombre_area; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="busqueda">Buscar por CI/PASS, Nombre o Apellido:</label>
                            <div style="display: flex; gap: 10px;">
                                <input type="text" name="busqueda" id="busqueda" placeholder="Ingrese CI/PASS, primer nombre o primer apellido" value="<?php echo htmlspecialchars($busqueda); ?>" style="flex: 1;">
                                <button type="submit" style="padding: 8px 15px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Mantener valores de otros filtros -->
                    <?php if (!empty($sucursal_seleccionada)): ?>
                        <input type="hidden" name="matriz" value="<?php echo htmlspecialchars($sucursal_seleccionada); ?>">
                    <?php endif; ?>
                    <?php if (!empty($area_seleccionada)): ?>
                        <input type="hidden" name="campo" value="<?php echo htmlspecialchars($area_seleccionada); ?>">
                    <?php endif; ?>
                </form>
                
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <p><strong>Total de usuarios:</strong> <?php echo count($usuarios); ?></p>
                        <?php if (!empty($sucursal_seleccionada) || !empty($area_seleccionada) || !empty($busqueda)): ?>
                            <p><strong>Filtros activos:</strong> 
                                <?php if (!empty($sucursal_seleccionada)): ?>
                                    <span class="badge badge-sucursal"><?php echo isset($matrices[$sucursal_seleccionada]) ? $matrices[$sucursal_seleccionada] : $sucursal_seleccionada; ?></span>
                                <?php endif; ?>
                                <?php if (!empty($area_seleccionada)): ?>
                                    <span class="badge badge-area"><?php echo isset($areas[$area_seleccionada]) ? $areas[$area_seleccionada] : $area_seleccionada; ?></span>
                                <?php endif; ?>
                                <?php if (!empty($busqueda)): ?>
                                    <span class="badge" style="background: #fff3cd; color: #856404;">Búsqueda: "<?php echo htmlspecialchars($busqueda); ?>"</span>
                                <?php endif; ?>
                                <a href="perfiles.php" style="margin-left: 10px; color: #666; text-decoration: none;">✕ Limpiar filtros</a>
                            </p>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($usuarios)): ?>
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <?php 
                            // Construir parámetros para los enlaces de Excel
                            $params = [];
                            if (!empty($sucursal_seleccionada)) {
                                $params[] = 'matriz=' . urlencode($sucursal_seleccionada);
                            }
                            if (!empty($area_seleccionada)) {
                                $params[] = 'campo=' . urlencode($area_seleccionada);
                            }
                            if (!empty($busqueda)) {
                                $params[] = 'busqueda=' . urlencode($busqueda);
                            }
                            $query_string = !empty($params) ? '?' . implode('&', $params) : '';
                            ?>
                            
                            <a href="generar_excel.php<?php echo $query_string; ?>" 
                               class="btn-excel" 
                               title="Generar Excel con filtros aplicados">
                                <i class="fas fa-file-excel"></i> Excel Filtrado
                            </a>
                            
                            <a href="generar_excel_completo.php<?php echo $query_string; ?>" 
                               class="btn-excel btn-excel-completo" 
                               title="Generar Excel completo con filtros aplicados">
                                <i class="fas fa-file-excel"></i> Excel Completo
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Leyenda de colores -->
                <div style="margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #007bff;">
                    <h4 style="margin: 0 0 10px 0; color: #333; font-size: 14px;"><i class="fas fa-info-circle"></i> Leyenda de Estados:</h4>
                    <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div style="width: 20px; height: 20px; background: linear-gradient(135deg, #d4edda, #c3e6cb); border: 2px solid #28a745; border-radius: 4px;"></div>
                            <span style="color: #333; font-weight: 500;">Verde = Activo</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div style="width: 20px; height: 20px; background: linear-gradient(135deg, #f8d7da, #f5c6cb); border: 2px solid #dc3545; border-radius: 4px;"></div>
                            <span style="color: #333; font-weight: 500;">Rojo = No Activo</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="perfiles-grid">
                <?php foreach ($usuarios as $usuario): ?>
                    <?php 
                    // Determinar clase de estado basada en el campo estado
                    $clase_estado = '';
                    if (isset($usuario['estado'])) {
                        if ($usuario['estado'] === 'Activo') {
                            $clase_estado = 'perfil-activo';
                        } elseif ($usuario['estado'] === 'No activo') {
                            $clase_estado = 'perfil-no-activo';
                        }
                    }
                    ?>
                    <div class="perfil-card <?php echo $clase_estado; ?>" onclick="window.location.href='usuario_detalle.php?id=<?php echo $usuario['id_usuario']; ?>'">
                        <div class="perfil-header">
                            <?php if (!empty($usuario['foto_perfil']) && file_exists($usuario['foto_perfil'])): ?>
                                <img src="<?php echo $usuario['foto_perfil']; ?>" alt="Foto de perfil" class="foto-perfil">
                            <?php else: ?>
                                <div class="foto-perfil-default">
                                    <?php echo strtoupper(substr($usuario['apellidos_nombres'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="perfil-info">
                                <h3><?php echo htmlspecialchars($usuario['apellidos_nombres']); ?></h3>
                                <div class="cedula">CI: <?php echo htmlspecialchars($usuario['ci_pass']); ?></div>
                                <div class="perfil-badges">
                                    <span class="badge badge-sucursal"><?php echo htmlspecialchars($usuario['matriz']); ?></span>
                                    <span class="badge badge-area"><?php echo htmlspecialchars($usuario['tipo_campo']); ?></span>
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($usuarios)): ?>
                <div style="text-align: center; padding: 50px; color: #666;">
                    <i class="fas fa-users" style="font-size: 48px; margin-bottom: 20px;"></i>
                    <h3>No se encontraron usuarios</h3>
                    <p>No hay usuarios registrados<?php echo !empty($campo_seleccionado) ? ' en el campo ' . $campo_seleccionado : ''; ?>.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Modal para editar usuario -->
    <div id="modalEditarUsuario" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal()">&times;</span>
            <h2><i class="fas fa-user-edit"></i> Editar Información del Usuario</h2>
            
            <form id="formEditarUsuario" method="POST" action="perfiles.php" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="actualizar_usuario">
                <input type="hidden" name="id" id="modal_id">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_numero">N°:</label>
                        <input type="number" name="numero" id="modal_numero" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_ci_pass">CI/Pasaporte:</label>
                        <input type="text" name="ci_pass" id="modal_ci_pass" required>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_primer_nombre">Primer Nombre:</label>
                        <input type="text" name="primer_nombre" id="modal_primer_nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_segundo_nombre">Segundo Nombre:</label>
                        <input type="text" name="segundo_nombre" id="modal_segundo_nombre">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_primer_apellido">Primer Apellido:</label>
                        <input type="text" name="primer_apellido" id="modal_primer_apellido" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_segundo_apellido">Segundo Apellido:</label>
                        <input type="text" name="segundo_apellido" id="modal_segundo_apellido">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_email">Correo Electrónico:</label>
                        <input type="email" name="email" id="modal_email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_celular">Celular:</label>
                        <input type="text" name="celular" id="modal_celular">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="modal_telefono_fijo">Teléfono Fijo:</label>
                    <input type="text" name="telefono_fijo" id="modal_telefono_fijo">
                </div>
                
                <div class="form-group">
                    <label for="modal_direccion">Dirección:</label>
                    <input type="text" name="direccion" id="modal_direccion">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_ciudad">Ciudad:</label>
                        <input type="text" name="ciudad" id="modal_ciudad">
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_provincia">Provincia:</label>
                        <input type="text" name="provincia" id="modal_provincia">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_fecha_nacimiento">Fecha de Nacimiento:</label>
                        <input type="date" name="fecha_nacimiento" id="modal_fecha_nacimiento">
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_estado_civil">Estado Civil:</label>
                        <select name="estado_civil" id="modal_estado_civil">
                            <option value="">Seleccionar...</option>
                            <option value="Soltero/a">Soltero/a</option>
                            <option value="Casado/a">Casado/a</option>
                            <option value="Divorciado/a">Divorciado/a</option>
                            <option value="Viudo/a">Viudo/a</option>
                            <option value="Unión libre">Unión libre</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="modal_nacionalidad">Nacionalidad:</label>
                    <input type="text" name="nacionalidad" id="modal_nacionalidad">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_tercer_nivel">Tercer Nivel:</label>
                        <input type="text" name="tercer_nivel" id="modal_tercer_nivel">
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_tecnologiado">Tecnologiado:</label>
                        <input type="text" name="tecnologiado" id="modal_tecnologiado">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_maestria">Maestría:</label>
                        <input type="text" name="maestria" id="modal_maestria">
                    </div>
                
                    <div class="form-group">
                        <label for="modal_doctorado">Doctorado:</label>
                        <input type="text" name="doctorado" id="modal_doctorado">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="modal_porcentaje_discapacidad">Porcentaje de Discapacidad:</label>
                    <input type="number" name="porcentaje_discapacidad" id="modal_porcentaje_discapacidad" min="0" max="100" placeholder="0-100">
                </div>
                
                <div class="form-group">
                    <label for="modal_fecha_contrato">Tipo Contrato:</label>
                    <select name="fecha_contrato_tipo" id="modal_fecha_contrato" onchange="toggleFechaInicioContrato()">
                        <option value="">Seleccionar...</option>
                        <option value="Indefinido">Indefinido</option>
                        <option value="Terminado (No labora)">Terminado (No labora)</option>
                        <option value="Facturación">Facturación</option>
                <option value="Ocasional">Ocasional</option>
                    </select>
                </div>
                
                <div class="form-group" id="fecha_inicio_contrato_group" style="display: none !important;">
                    <label for="modal_fecha_inicio_contrato">Fecha de Inicio de Contrato:</label>
                    <input type="date" name="fecha_inicio_contrato" id="modal_fecha_inicio_contrato">
                </div>
                
                <input type="hidden" name="fecha_contrato" id="modal_fecha_contrato_hidden">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_sueldo">Sueldo:</label>
                        <input type="number" name="sueldo" id="modal_sueldo" step="0.01" min="0" placeholder="Ingrese el sueldo">
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_periodo_academico">Periodo Académico:</label>
                        <input type="text" name="periodo_academico" id="modal_periodo_academico" placeholder="Ej: 2024-2025">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="modal_ubicacion_trabajo">Ubicación (Donde trabaja):</label>
                    <input type="text" name="ubicacion_trabajo" id="modal_ubicacion_trabajo" placeholder="Ej: Oficina Central, Sucursal Norte">
                </div>
                
                <div class="form-group">
                    <label for="modal_id_area">Área:</label>
                    <select name="id_area" id="modal_id_area">
                        <option value="">Seleccionar área...</option>
                        <?php foreach ($areas as $id_area => $nombre_area): ?>
                            <option value="<?php echo $id_area; ?>"><?php echo $nombre_area; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Campos adicionales -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_numero_contrato_trabajo">Número Contrato Trabajo:</label>
                        <input type="text" name="numero_contrato_trabajo" id="modal_numero_contrato_trabajo" placeholder="Número de contrato">
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_relacion_iess">Relación IESS:</label>
                        <select name="relacion_iess" id="modal_relacion_iess">
                            <option value="">Seleccionar...</option>
                            <option value="De dependencia">De dependencia</option>
                            <option value="Sin relacion de dependencia">Sin relación de dependencia</option>
                        </select>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_actividad">Actividad:</label>
                        <input type="text" name="actividad" id="modal_actividad" placeholder="Actividad principal">
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_actividad_sectorial">Actividad Sectorial:</label>
                        <input type="text" name="actividad_sectorial" id="modal_actividad_sectorial" placeholder="Actividad sectorial">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_tiempo_dedicacion">Tiempo Dedicación:</label>
                        <select name="tiempo_dedicacion" id="modal_tiempo_dedicacion">
                            <option value="">Seleccionar...</option>
                            <option value="Tiempo completo">Tiempo completo</option>
                            <option value="Tiempo parcial">Tiempo parcial</option>
                            <option value="Por horas">Por horas</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_cargos">Cargos:</label>
                        <select name="cargos[]" id="modal_cargos" multiple style="height: 100px;">
                            <!-- Las opciones se cargarán dinámicamente -->
                        </select>
                        <small style="color: #666; display: block; margin-top: 5px;">Mantenga presionado Ctrl (Cmd en Mac) para seleccionar múltiples cargos</small>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="modal_discapacidad">Discapacidad:</label>
                        <select name="discapacidad" id="modal_discapacidad" onchange="toggleTipoDiscapacidad()">
                            <option value="">Seleccionar...</option>
                            <option value="Si">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="tipo_discapacidad_group" style="display: none;">
                        <label for="modal_tipo_discapacidad">Tipo Discapacidad:</label>
                        <select name="tipo_discapacidad" id="modal_tipo_discapacidad">
                            <option value="">Seleccionar...</option>
                            <option value="No aplica">No aplica</option>
                            <option value="Sordera Profunda">Sordera Profunda</option>
                            <option value="Hipoacusia">Hipoacusia</option>
                            <option value="Ceguera">Ceguera</option>
                            <option value="Baja Visión">Baja Visión</option>
                            <option value="Sordoceguera">Sordoceguera</option>
                            <option value="Discapacidad Intelectual">Discapacidad Intelectual</option>
                            <option value="Discapacidad Psicosocial">Discapacidad Psicosocial</option>
                            <option value="Discapacidad Múltiple">Discapacidad Múltiple</option>
                            <option value="Discapacidad Física o Motora">Discapacidad Física o Motora</option>
                            <option value="Parálisis Cerebral">Parálisis Cerebral</option>
                            <option value="Lesión Neuromuscular">Lesión Neuromuscular</option>
                            <option value="Deficiencia Cognitiva">Deficiencia Cognitiva</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group" id="numero_conadis_group" style="display: none;">
                    <label for="modal_numero_conadis">Número CONADIS:</label>
                    <input type="text" name="numero_conadis" id="modal_numero_conadis" placeholder="Número de carnet CONADIS">
                </div>
                
                <div class="form-group">
                    <label for="modal_foto_perfil">Foto de Perfil:</label>
                    <div id="current_photo_container" style="margin-bottom: 10px;">
                        <img id="current_photo_preview" src="" alt="Foto actual" style="max-width: 100px; max-height: 100px; border-radius: 5px; display: none; border: 1px solid #ddd;">
                        <div id="current_photo_actions" style="margin-top: 5px; display: none;">
                            <button type="button" onclick="removeCurrentPhoto()" style="background-color: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; margin-right: 5px; font-size: 12px;">Eliminar Foto</button>
                            <button type="button" onclick="changePhoto()" style="background-color: #007bff; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">Cambiar Foto</button>
                        </div>
                    </div>
                    <input type="file" name="foto_perfil" id="modal_foto_perfil" accept="image/*" style="display: none;">
                    <input type="hidden" id="remove_photo" name="remove_photo" value="0">
                    <button type="button" id="add_photo_btn" onclick="changePhoto()" style="background-color: #28a745; color: white; border: none; padding: 8px 15px; border-radius: 3px; cursor: pointer; font-size: 14px;">Agregar Foto</button>
                    <small style="color: #666; display: block; margin-top: 5px;">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 2MB</small>
                </div>
                
                <!-- Sección de Antecedentes Formativos y Laborales -->
                <div style="margin-top: 30px; border-top: 2px solid #e0e0e0; padding-top: 20px;">
                    <h3 style="color: #333; margin-bottom: 20px; font-size: 18px;"><i class="fas fa-history"></i> ANTECEDENTES FORMATIVOS Y LABORALES</h3>
                    
                    <!-- Trayectoria Profesional -->
                    <div class="antecedente-section" style="margin-bottom: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 style="color: #555; margin: 0; font-size: 16px;"><i class="fas fa-briefcase"></i> Trayectoria profesional</h4>
                            <button type="button" onclick="mostrarModalTrayectoriaProfesional()" style="background-color: #4285f4; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">Registrar trayectoria profesional</button>
                        </div>
                        <div id="trayectoria_profesional_lista" style="background-color: #f8f9fa; padding: 10px; border-radius: 5px; min-height: 40px;">
                            <p style="color: #666; margin: 0; font-style: italic;">No hay registros, cree uno nuevo</p>
                        </div>
                    </div>
                    
                    <!-- Trayectoria Educativa -->
                    <div class="antecedente-section" style="margin-bottom: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 style="color: #555; margin: 0; font-size: 16px;"><i class="fas fa-graduation-cap"></i> Trayectoria Educativa</h4>
                            <button type="button" onclick="mostrarModalTrayectoriaEducativa()" style="background-color: #4285f4; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">Registrar trayectoria educativa</button>
                        </div>
                        <div id="trayectoria_educativa_lista" style="background-color: #f8f9fa; padding: 10px; border-radius: 5px; min-height: 40px;">
                            <p style="color: #666; margin: 0; font-style: italic;">No hay registros, cree uno nuevo</p>
                        </div>
                    </div>
                    
                    <!-- Idiomas -->
                    <div class="antecedente-section" style="margin-bottom: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 style="color: #555; margin: 0; font-size: 16px;"><i class="fas fa-language"></i> Idiomas</h4>
                            <button type="button" onclick="mostrarModalIdiomasAntecedentes()" style="background-color: #4285f4; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">Registrar idioma</button>
                        </div>
                        <div id="idiomas_antecedentes_lista" style="background-color: #f8f9fa; padding: 10px; border-radius: 5px; min-height: 40px;">
                            <p style="color: #666; margin: 0; font-style: italic;">No hay registros, cree uno nuevo</p>
                        </div>
                    </div>
                    
                    <!-- Instrucción -->
                    <div class="antecedente-section" style="margin-bottom: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 style="color: #555; margin: 0; font-size: 16px;"><i class="fas fa-book"></i> Instrucción</h4>
                            <button type="button" onclick="mostrarModalInstruccion()" style="background-color: #4285f4; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">Registrar instrucción</button>
                        </div>
                        <div id="instruccion_lista" style="background-color: #f8f9fa; padding: 10px; border-radius: 5px; min-height: 40px;">
                            <p style="color: #666; margin: 0; font-style: italic;">No hay registros, cree uno nuevo</p>
                        </div>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 20px;">
                    <label for="modal_contrasena">Contraseña:</label>
                    <input type="password" name="contrasena" id="modal_contrasena" placeholder="Ingrese la contraseña">
                    <small style="color: #666; display: block; margin-top: 5px;">Deje en blanco para mantener la contraseña actual</small>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px;">
                    <button type="submit" class="btn-actualizar">
                        <i class="fas fa-save"></i> Actualizar Usuario
                    </button>
                    
                    <button type="button" class="btn-eliminar" onclick="confirmarEliminacion()">
                        <i class="fas fa-trash"></i> Eliminar Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function toggleFechaInicioContrato() {
            var tipoContrato = document.getElementById('modal_fecha_contrato').value;
            var fechaInicioGroup = document.getElementById('fecha_inicio_contrato_group');
            
            if (tipoContrato === 'Indefinido') {
                fechaInicioGroup.style.setProperty('display', 'block', 'important');
            } else {
                fechaInicioGroup.style.setProperty('display', 'none', 'important');
                document.getElementById('modal_fecha_inicio_contrato').value = '';
            }
            
            // Actualizar el campo hidden con el valor apropiado
            updateFechaContratoHidden();
        }
        
        function updateFechaContratoHidden() {
            var tipoContrato = document.getElementById('modal_fecha_contrato').value;
            var fechaInicio = document.getElementById('modal_fecha_inicio_contrato').value;
            var hiddenField = document.getElementById('modal_fecha_contrato_hidden');
            
            if (tipoContrato === 'Indefinido' && fechaInicio) {
                // Convertir fecha de YYYY-MM-DD a DD-MM-YYYY
                var fechaParts = fechaInicio.split('-');
                var fechaFormateada = fechaParts[2] + '-' + fechaParts[1] + '-' + fechaParts[0];
                hiddenField.value = fechaFormateada + '/Indefinido';
            } else if (tipoContrato === 'Ocasional') {
                // Calcular automáticamente 6 meses desde hoy
                var hoy = new Date();
                var fechaFin = new Date(hoy);
                fechaFin.setMonth(fechaFin.getMonth() + 6);
                
                // Formatear fechas como DD-MM-YYYY
                var formatearFecha = function(fecha) {
                    var dia = fecha.getDate().toString().padStart(2, '0');
                    var mes = (fecha.getMonth() + 1).toString().padStart(2, '0');
                    var año = fecha.getFullYear();
                    return dia + '-' + mes + '-' + año;
                };
                
                var fechaInicioFormateada = formatearFecha(hoy);
                var fechaFinFormateada = formatearFecha(fechaFin);
                
                hiddenField.value = fechaInicioFormateada + '/' + fechaFinFormateada + '/Ocasional';
            } else {
                hiddenField.value = tipoContrato;
            }
        }
        
        function abrirModal(usuario) {
            // Usar id_usuario como clave primaria
            var idValue = usuario.id_usuario || 0;
            document.getElementById('modal_id').value = idValue;
            document.getElementById('modal_numero').value = usuario.numero || '';
            document.getElementById('modal_primer_nombre').value = usuario.primer_nombre || '';
            document.getElementById('modal_segundo_nombre').value = usuario.segundo_nombre || '';
            document.getElementById('modal_primer_apellido').value = usuario.primer_apellido || '';
            document.getElementById('modal_segundo_apellido').value = usuario.segundo_apellido || '';
            document.getElementById('modal_ci_pass').value = usuario.ci_pass || '';
            document.getElementById('modal_email').value = usuario.email === null || usuario.email === undefined ? '' : usuario.email;
            document.getElementById('modal_celular').value = usuario.celular === null || usuario.celular === undefined ? '' : usuario.celular;
            document.getElementById('modal_telefono_fijo').value = usuario.telefono_fijo === null || usuario.telefono_fijo === undefined ? '' : usuario.telefono_fijo;
            document.getElementById('modal_direccion').value = usuario.direccion === null || usuario.direccion === undefined ? '' : usuario.direccion;
            document.getElementById('modal_ciudad').value = usuario.ciudad === null || usuario.ciudad === undefined ? '' : usuario.ciudad;
            document.getElementById('modal_provincia').value = usuario.provincia === null || usuario.provincia === undefined ? '' : usuario.provincia;
            document.getElementById('modal_fecha_nacimiento').value = usuario.fecha_nacimiento === null || usuario.fecha_nacimiento === undefined ? '' : usuario.fecha_nacimiento;
            document.getElementById('modal_estado_civil').value = usuario.estado_civil === null || usuario.estado_civil === undefined ? '' : usuario.estado_civil;
            document.getElementById('modal_nacionalidad').value = usuario.nacionalidad === null || usuario.nacionalidad === undefined ? '' : usuario.nacionalidad;
            document.getElementById('modal_tercer_nivel').value = usuario.tercer_nivel || '';
            document.getElementById('modal_tecnologiado').value = usuario.tecnologiado || '';
            document.getElementById('modal_maestria').value = usuario.maestria || '';
            document.getElementById('modal_doctorado').value = usuario.doctorado || '';
            document.getElementById('modal_porcentaje_discapacidad').value = usuario.porcentaje_discapacidad || '';
            
            // Establecer el área seleccionada
            if (usuario.id_area) {
                document.getElementById('modal_id_area').value = usuario.id_area;
            } else {
                document.getElementById('modal_id_area').value = '';
            }
            
            // Cargar nuevos campos
            // Para el sueldo, remover el signo $ si existe
            var sueldo = usuario.sueldo === null || usuario.sueldo === undefined ? '' : usuario.sueldo;
            if (sueldo && sueldo.toString().includes('$')) {
                sueldo = sueldo.toString().replace('$', '');
            }
            document.getElementById('modal_sueldo').value = sueldo;
            document.getElementById('modal_periodo_academico').value = usuario.periodo_academico === null || usuario.periodo_academico === undefined ? '' : usuario.periodo_academico;
            document.getElementById('modal_ubicacion_trabajo').value = usuario.ubicacion_trabajo === null || usuario.ubicacion_trabajo === undefined ? '' : usuario.ubicacion_trabajo;
            
            // Cargar campos adicionales
            document.getElementById('modal_numero_contrato_trabajo').value = usuario.numero_contrato_trabajo || '';
            document.getElementById('modal_relacion_iess').value = usuario.relacion_iess || '';
            document.getElementById('modal_actividad').value = usuario.actividad || '';
            document.getElementById('modal_actividad_sectorial').value = usuario.actividad_sectorial || '';
            document.getElementById('modal_tiempo_dedicacion').value = usuario.tiempo_dedicacion || '';
            // Cargar cargos disponibles y seleccionar los del usuario
            cargarCargosModal(usuario.cargos_ids || '');
            document.getElementById('modal_discapacidad').value = usuario.discapacidad || '';
            document.getElementById('modal_tipo_discapacidad').value = usuario.tipo_discapacidad || '';
            document.getElementById('modal_numero_conadis').value = usuario.numero_conadis || '';
            
            // Mostrar/ocultar campos de discapacidad según el valor
            toggleTipoDiscapacidad();
            
            // Manejar foto de perfil
            var fotoPath = usuario.foto_perfil;
            var preview = document.getElementById('current_photo_preview');
            var actions = document.getElementById('current_photo_actions');
            var addBtn = document.getElementById('add_photo_btn');
            
            if (fotoPath && fotoPath.trim() !== '') {
                preview.src = 'uploads/' + fotoPath;
                preview.style.display = 'block';
                actions.style.display = 'block';
                addBtn.style.display = 'none';
            } else {
                preview.style.display = 'none';
                actions.style.display = 'none';
                addBtn.style.display = 'inline-block';
            }
            
            // Resetear campos de foto
            document.getElementById('modal_foto_perfil').value = '';
            document.getElementById('remove_photo').value = '0';
            
            // Manejar fecha_contrato
            var fechaContrato = usuario.fecha_contrato === null || usuario.fecha_contrato === undefined ? '' : usuario.fecha_contrato;
            if (fechaContrato.includes('/Indefinido')) {
                // Extraer la fecha de inicio del formato "DD-MM-YYYY/Indefinido"
                var fechaParts = fechaContrato.split('/')[0].split('-');
                var fechaInicio = fechaParts[2] + '-' + fechaParts[1] + '-' + fechaParts[0]; // Convertir a YYYY-MM-DD
                document.getElementById('modal_fecha_contrato').value = 'Indefinido';
                document.getElementById('modal_fecha_inicio_contrato').value = fechaInicio;
                document.getElementById('fecha_inicio_contrato_group').style.setProperty('display', 'block', 'important');
            } else if (fechaContrato.includes('/Ocasional')) {
                // Para contratos ocasionales, extraer solo el tipo
                document.getElementById('modal_fecha_contrato').value = 'Ocasional';
                document.getElementById('modal_fecha_inicio_contrato').value = '';
                document.getElementById('fecha_inicio_contrato_group').style.setProperty('display', 'none', 'important');
            } else if (fechaContrato.includes('/Facturación')) {
                // Para contratos de facturación, extraer solo el tipo
                document.getElementById('modal_fecha_contrato').value = 'Facturación';
                document.getElementById('modal_fecha_inicio_contrato').value = '';
                document.getElementById('fecha_inicio_contrato_group').style.setProperty('display', 'none', 'important');
            } else {
                document.getElementById('modal_fecha_contrato').value = fechaContrato;
                document.getElementById('modal_fecha_inicio_contrato').value = '';
                document.getElementById('fecha_inicio_contrato_group').style.setProperty('display', 'none', 'important');
            }
            
            document.getElementById('modal_fecha_contrato_hidden').value = fechaContrato;
            
            // Establecer el ID del usuario actual para antecedentes
            setCurrentUserId(idValue);
            
            // Cargar datos de antecedentes formativos y laborales
            cargarTrayectoriaProfesional(idValue);
            cargarTrayectoriaEducativa(idValue);
            cargarIdiomasAntecedentes(idValue);
            cargarInstruccion(idValue);
            
            document.getElementById('modalEditarUsuario').style.display = 'block';
        }
        
        function confirmarEliminacion() {
            const primerNombre = document.getElementById('modal_primer_nombre').value;
            const primerApellido = document.getElementById('modal_primer_apellido').value;
            const nombreCompleto = `${primerApellido} ${primerNombre}`.trim();
            if (confirm(`¿Está seguro de que desea eliminar al usuario "${nombreCompleto}"?\n\nEsta acción no se puede deshacer.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'perfiles.php';
                
                const accion = document.createElement('input');
                accion.type = 'hidden';
                accion.name = 'accion';
                accion.value = 'eliminar_usuario';
                form.appendChild(accion);
                
                const id = document.createElement('input');
                id.type = 'hidden';
                id.name = 'id';
                id.value = document.getElementById('modal_id').value;
                form.appendChild(id);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function cerrarModal() {
            document.getElementById('modalEditarUsuario').style.display = 'none';
        }
        
        // Cerrar modal al hacer clic fuera de él
        window.onclick = function(event) {
            var modal = document.getElementById('modalEditarUsuario');
            if (event.target == modal) {
                cerrarModal();
            }
        }
        
        // Validación de archivo de imagen
        document.getElementById('modal_foto_perfil').addEventListener('change', function(e) {
            var file = e.target.files[0];
            if (file) {
                if (file.size > 2 * 1024 * 1024) { // 2MB
                    alert('El archivo es demasiado grande. El tamaño máximo es 2MB.');
                    e.target.value = '';
                    return;
                }
                
                var allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Tipo de archivo no permitido. Use JPG, PNG o GIF.');
                    e.target.value = '';
                    return;
                }
            }
        });
        
        // Event listener para actualizar fecha_contrato cuando cambie la fecha de inicio
        document.getElementById('modal_fecha_inicio_contrato').addEventListener('change', function() {
            updateFechaContratoHidden();
        });
        
        function toggleTipoDiscapacidad() {
            var discapacidad = document.getElementById('modal_discapacidad').value;
            var tipoDiscapacidadGroup = document.getElementById('tipo_discapacidad_group');
            var numeroConadisGroup = document.getElementById('numero_conadis_group');
            
            if (discapacidad === 'Si') {
                tipoDiscapacidadGroup.style.display = 'block';
                numeroConadisGroup.style.display = 'block';
            } else {
                tipoDiscapacidadGroup.style.display = 'none';
                numeroConadisGroup.style.display = 'none';
                document.getElementById('modal_tipo_discapacidad').value = '';
                document.getElementById('modal_numero_conadis').value = '';
            }
        }
        
        function cargarCargosModal(cargosSeleccionados) {
            fetch('obtener_cargos.php')
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('modal_cargos');
                    select.innerHTML = '';
                    
                    if (data.success && Array.isArray(data.cargos)) {
                        data = data.cargos; // Usar el array de cargos del objeto respuesta
                    }
                    
                    data.forEach(cargo => {
                        const option = document.createElement('option');
                        option.value = cargo.id_cargo;
                        option.textContent = cargo.nombre;
                        
                        // Verificar si este cargo está seleccionado
                        if (cargosSeleccionados) {
                            const cargosArray = cargosSeleccionados.split(',');
                            if (cargosArray.includes(cargo.id_cargo.toString())) {
                                option.selected = true;
                            }
                        }
                        
                        select.appendChild(option);
                    });
                })
                .catch(error => {
                    console.error('Error al cargar cargos:', error);
                    select.innerHTML = '<option value="">Error al cargar opciones</option>';
                });
        }
        
        function changePhoto() {
            document.getElementById('modal_foto_perfil').click();
        }
        
        function removeCurrentPhoto() {
            document.getElementById('remove_photo').value = '1';
            document.getElementById('current_photo_preview').style.display = 'none';
            document.getElementById('current_photo_actions').style.display = 'none';
            document.getElementById('add_photo_btn').style.display = 'inline-block';
        }
        
        function setupPhotoPreview() {
            document.getElementById('modal_foto_perfil').addEventListener('change', function(e) {
                var file = e.target.files[0];
                if (file) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        var preview = document.getElementById('current_photo_preview');
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                        document.getElementById('current_photo_actions').style.display = 'block';
                        document.getElementById('add_photo_btn').style.display = 'none';
                        document.getElementById('remove_photo').value = '0';
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Inicializar la previsualización de foto cuando se carga la página
        document.addEventListener('DOMContentLoaded', function() {
            setupPhotoPreview();
        });
        
        // Funciones para Antecedentes Formativos y Laborales
        var currentUserId = null;
        
        function setCurrentUserId(userId) {
            currentUserId = userId;
        }
        
        // Funciones para Trayectoria Profesional
        function mostrarModalTrayectoriaProfesional() {
            document.getElementById('modalTrayectoriaProfesional').style.display = 'block';
        }
        
        function cerrarModalTrayectoriaProfesional() {
            document.getElementById('modalTrayectoriaProfesional').style.display = 'none';
            document.getElementById('formTrayectoriaProfesional').reset();
        }
        
        function guardarTrayectoriaProfesional(event) {
            event.preventDefault();
            if (!currentUserId) {
                alert('Error: No se ha seleccionado un usuario');
                return;
            }
            
            var formData = new FormData(event.target);
            formData.append('accion', 'guardar_trayectoria_profesional');
            formData.append('usuario_id', currentUserId);
            
            fetch('procesar_antecedentes.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cerrarModalTrayectoriaProfesional();
                    cargarTrayectoriaProfesional(currentUserId);
                    alert('Trayectoria profesional guardada exitosamente');
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar la trayectoria profesional');
            });
        }
        
        // Funciones para Trayectoria Educativa
        function mostrarModalTrayectoriaEducativa() {
            document.getElementById('modalTrayectoriaEducativa').style.display = 'block';
        }
        
        function cerrarModalTrayectoriaEducativa() {
            document.getElementById('modalTrayectoriaEducativa').style.display = 'none';
            document.getElementById('formTrayectoriaEducativa').reset();
        }
        
        function guardarTrayectoriaEducativa(event) {
            event.preventDefault();
            if (!currentUserId) {
                alert('Error: No se ha seleccionado un usuario');
                return;
            }
            
            var formData = new FormData(event.target);
            formData.append('accion', 'guardar_trayectoria_educativa');
            formData.append('usuario_id', currentUserId);
            
            fetch('procesar_antecedentes.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cerrarModalTrayectoriaEducativa();
                    cargarTrayectoriaEducativa(currentUserId);
                    alert('Trayectoria educativa guardada exitosamente');
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar la trayectoria educativa');
            });
        }
        
        // Funciones para Idiomas Antecedentes
        function mostrarModalIdiomasAntecedentes() {
            document.getElementById('modalIdiomasAntecedentes').style.display = 'block';
        }
        
        function cerrarModalIdiomasAntecedentes() {
            document.getElementById('modalIdiomasAntecedentes').style.display = 'none';
            document.getElementById('formIdiomasAntecedentes').reset();
        }
        
        function guardarIdiomasAntecedentes(event) {
            event.preventDefault();
            if (!currentUserId) {
                alert('Error: No se ha seleccionado un usuario');
                return;
            }
            
            var formData = new FormData(event.target);
            formData.append('accion', 'guardar_idiomas_antecedentes');
            formData.append('usuario_id', currentUserId);
            
            fetch('procesar_antecedentes.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cerrarModalIdiomasAntecedentes();
                    cargarIdiomasAntecedentes(currentUserId);
                    alert('Idioma guardado exitosamente');
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar el idioma');
            });
        }
        
        // Funciones para Instrucción
        function mostrarModalInstruccion() {
            document.getElementById('modalInstruccion').style.display = 'block';
        }
        
        function cerrarModalInstruccion() {
            document.getElementById('modalInstruccion').style.display = 'none';
            document.getElementById('formInstruccion').reset();
        }
        
        function guardarInstruccion(event) {
            event.preventDefault();
            if (!currentUserId) {
                alert('Error: No se ha seleccionado un usuario');
                return;
            }
            
            var formData = new FormData(event.target);
            formData.append('accion', 'guardar_instruccion');
            formData.append('usuario_id', currentUserId);
            
            fetch('procesar_antecedentes.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cerrarModalInstruccion();
                    cargarInstruccion(currentUserId);
                    alert('Instrucción guardada exitosamente');
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar la instrucción');
            });
        }
        
        // Funciones para cargar datos
        function cargarTrayectoriaProfesional(userId) {
            fetch('procesar_antecedentes.php?accion=cargar_trayectoria_profesional&usuario_id=' + userId)
            .then(response => response.json())
            .then(data => {
                var lista = document.getElementById('trayectoria_profesional_lista');
                if (data.length > 0) {
                    lista.innerHTML = data.map(item => 
                        `<div style="background: white; padding: 10px; margin-bottom: 5px; border-radius: 3px; border-left: 3px solid #007bff;">
                            <strong>${item.empresa}</strong> - ${item.cargo}<br>
                            <small>${item.fecha_inicio} - ${item.fecha_fin || 'Actual'}</small>
                        </div>`
                    ).join('');
                } else {
                    lista.innerHTML = '<p style="color: #666; margin: 0; font-style: italic;">No hay registros, cree uno nuevo</p>';
                }
            });
        }
        
        function cargarTrayectoriaEducativa(userId) {
            fetch('procesar_antecedentes.php?accion=cargar_trayectoria_educativa&usuario_id=' + userId)
            .then(response => response.json())
            .then(data => {
                var lista = document.getElementById('trayectoria_educativa_lista');
                if (data.length > 0) {
                    lista.innerHTML = data.map(item => 
                        `<div style="background: white; padding: 10px; margin-bottom: 5px; border-radius: 3px; border-left: 3px solid #28a745;">
                            <strong>${item.institucion}</strong> - ${item.titulo}<br>
                            <small>${item.fecha_inicio} - ${item.fecha_fin || 'En curso'}</small>
                        </div>`
                    ).join('');
                } else {
                    lista.innerHTML = '<p style="color: #666; margin: 0; font-style: italic;">No hay registros, cree uno nuevo</p>';
                }
            });
        }
        
        function cargarIdiomasAntecedentes(userId) {
            fetch('procesar_antecedentes.php?accion=cargar_idiomas_antecedentes&usuario_id=' + userId)
            .then(response => response.json())
            .then(data => {
                var lista = document.getElementById('idiomas_antecedentes_lista');
                if (data.length > 0) {
                    lista.innerHTML = data.map(item => 
                        `<div style="background: white; padding: 10px; margin-bottom: 5px; border-radius: 3px; border-left: 3px solid #ffc107;">
                            <strong>${item.idioma}</strong><br>
                            <small>Habla: ${item.habla} | Lee: ${item.lee} | Escribe: ${item.escribe}</small>
                        </div>`
                    ).join('');
                } else {
                    lista.innerHTML = '<p style="color: #666; margin: 0; font-style: italic;">No hay registros, cree uno nuevo</p>';
                }
            });
        }
        
        function cargarInstruccion(userId) {
            fetch('procesar_antecedentes.php?accion=cargar_instruccion&usuario_id=' + userId)
            .then(response => response.json())
            .then(data => {
                var lista = document.getElementById('instruccion_lista');
                if (data.length > 0) {
                    lista.innerHTML = data.map(item => 
                        `<div style="background: white; padding: 10px; margin-bottom: 5px; border-radius: 3px; border-left: 3px solid #dc3545;">
                            <strong>${item.institucion}</strong> - ${item.nombre}<br>
                            <small>Tipo: ${item.tipo_estudio} | ${item.tiempo_cursado} horas | ${item.fecha_realizacion}</small>
                        </div>`
                    ).join('');
                } else {
                    lista.innerHTML = '<p style="color: #666; margin: 0; font-style: italic;">No hay registros, cree uno nuevo</p>';
                }
            });
        }
    </script>

<!-- Modal para Trayectoria Profesional -->
<div id="modalTrayectoriaProfesional" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
    <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 600px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
            <h2 style="margin: 0; color: #333; font-size: 20px;">Registrar trayectoria profesional</h2>
            <span class="close" onclick="cerrarModalTrayectoriaProfesional()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        </div>
        <form id="formTrayectoriaProfesional" onsubmit="guardarTrayectoriaProfesional(event)">
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="empresa_prof" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Empresa *</label>
                <input type="text" id="empresa_prof" name="empresa" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="cargo_prof" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Cargo *</label>
                <input type="text" id="cargo_prof" name="cargo" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                <div class="form-group">
                    <label for="fecha_inicio_prof" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de inicio *</label>
                    <input type="date" id="fecha_inicio_prof" name="fecha_inicio" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div class="form-group">
                    <label for="fecha_fin_prof" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de finalización</label>
                    <input type="date" id="fecha_fin_prof" name="fecha_fin" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="descripcion_prof" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Descripción de funciones</label>
                <textarea id="descripcion_prof" name="descripcion" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalTrayectoriaProfesional()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Aceptar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para Trayectoria Educativa -->
<div id="modalTrayectoriaEducativa" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
    <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 600px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
            <h2 style="margin: 0; color: #333; font-size: 20px;">Registrar trayectoria educativa</h2>
            <span class="close" onclick="cerrarModalTrayectoriaEducativa()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        </div>
        <form id="formTrayectoriaEducativa" onsubmit="guardarTrayectoriaEducativa(event)">
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="institucion_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Institución *</label>
                <input type="text" id="institucion_edu" name="institucion" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="titulo_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Título *</label>
                <input type="text" id="titulo_edu" name="titulo" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                <div class="form-group">
                    <label for="fecha_inicio_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de inicio *</label>
                    <input type="date" id="fecha_inicio_edu" name="fecha_inicio" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div class="form-group">
                    <label for="fecha_fin_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de finalización</label>
                    <input type="date" id="fecha_fin_edu" name="fecha_fin" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="nivel_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Nivel educativo</label>
                <select id="nivel_edu" name="nivel" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    <option value="">Seleccione nivel</option>
                    <option value="Bachillerato">Bachillerato</option>
                    <option value="Técnico">Técnico</option>
                    <option value="Tecnológico">Tecnológico</option>
                    <option value="Universitario">Universitario</option>
                    <option value="Postgrado">Postgrado</option>
                    <option value="Maestría">Maestría</option>
                    <option value="Doctorado">Doctorado</option>
                </select>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalTrayectoriaEducativa()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Aceptar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para Idiomas Antecedentes -->
<div id="modalIdiomasAntecedentes" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
    <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
            <h2 style="margin: 0; color: #333; font-size: 20px;">Registrar idioma</h2>
            <span class="close" onclick="cerrarModalIdiomasAntecedentes()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        </div>
        <form id="formIdiomasAntecedentes" onsubmit="guardarIdiomasAntecedentes(event)">
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="idioma_ant" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Idioma *</label>
                <select id="idioma_ant" name="idioma" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    <option value="">Seleccione</option>
                    <option value="Español">Español</option>
                    <option value="Inglés">Inglés</option>
                    <option value="Francés">Francés</option>
                    <option value="Alemán">Alemán</option>
                    <option value="Portugués">Portugués</option>
                    <option value="Italiano">Italiano</option>
                    <option value="Chino">Chino</option>
                    <option value="Japonés">Japonés</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="habla_ant" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Habla *</label>
                <select id="habla_ant" name="habla" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    <option value="">Seleccione</option>
                    <option value="Excelente">Excelente</option>
                    <option value="Muy Bueno">Muy Bueno</option>
                    <option value="Bueno">Bueno</option>
                    <option value="Regular">Regular</option>
                    <option value="Básico">Básico</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="lee_ant" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Lee *</label>
                <select id="lee_ant" name="lee" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    <option value="">Seleccione</option>
                    <option value="Excelente">Excelente</option>
                    <option value="Muy Bueno">Muy Bueno</option>
                    <option value="Bueno">Bueno</option>
                    <option value="Regular">Regular</option>
                    <option value="Básico">Básico</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="escribe_ant" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Escribe *</label>
                <select id="escribe_ant" name="escribe" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    <option value="">Seleccione</option>
                    <option value="Excelente">Excelente</option>
                    <option value="Muy Bueno">Muy Bueno</option>
                    <option value="Bueno">Bueno</option>
                    <option value="Regular">Regular</option>
                    <option value="Básico">Básico</option>
                </select>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalIdiomasAntecedentes()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Aceptar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para Instrucción -->
<div id="modalInstruccion" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
    <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 600px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
            <h2 style="margin: 0; color: #333; font-size: 20px;">Registrar instrucción</h2>
            <span class="close" onclick="cerrarModalInstruccion()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        </div>
        <form id="formInstruccion" onsubmit="guardarInstruccion(event)">
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="institucion_inst" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Institución *</label>
                <input type="text" id="institucion_inst" name="institucion" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="nombre_inst" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Nombre *</label>
                <input type="text" id="nombre_inst" name="nombre" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                <div class="form-group">
                    <label for="tipo_estudio_inst" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Tipo estudio *</label>
                    <select id="tipo_estudio_inst" name="tipo_estudio" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        <option value="">Seleccione</option>
                        <option value="Curso">Curso</option>
                        <option value="Diplomado">Diplomado</option>
                        <option value="Seminario">Seminario</option>
                        <option value="Taller">Taller</option>
                        <option value="Certificación">Certificación</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="fecha_realizacion_inst" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha realización *</label>
                    <input type="date" id="fecha_realizacion_inst" name="fecha_realizacion" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="tiempo_cursado_inst" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Tiempo cursado *</label>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <input type="number" id="tiempo_cursado_inst" name="tiempo_cursado" required min="1" style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    <span style="color: #555; font-weight: bold;">Horas</span>
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalInstruccion()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Aceptar</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>