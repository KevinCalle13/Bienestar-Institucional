<?php
// Título de la página
$titulo = "Contratos - Sistema de Gestión y Administración";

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
$usuario_seleccionado = isset($_GET['usuario']) ? $_GET['usuario'] : '';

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
            
            $usuarios[] = $fila;
        }
    }
    
    return $usuarios;
}

// Obtener usuarios según filtros
$usuarios = obtenerUsuarios($conexion, $sucursal_seleccionada, $area_seleccionada, $busqueda);

// Obtener datos del usuario seleccionado
$usuario_datos = null;
if (!empty($usuario_seleccionado)) {
    $sql_usuario = "SELECT u.*, 
                           s.nombre as nombre_sucursal,
                           a.nombre as nombre_area,
                           CONCAT(COALESCE(u.primer_apellido, ''), ' ', COALESCE(u.segundo_apellido, ''), ', ', COALESCE(u.primer_nombre, ''), ' ', COALESCE(u.segundo_nombre, '')) as apellidos_nombres 
                    FROM usuario u
                    LEFT JOIN area_usuario au ON u.id_usuario = au.id_usuario
                    LEFT JOIN area a ON au.id_area = a.id_area
                    LEFT JOIN sucursal s ON a.id_sucursal = s.id_sucursal
                    WHERE u.id_usuario = ?";
    $stmt = $conexion->prepare($sql_usuario);
    $stmt->bind_param("i", $usuario_seleccionado);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $usuario_datos = $result->fetch_assoc();
        $usuario_datos['apellidos_nombres'] = trim(preg_replace('/\s+/', ' ', $usuario_datos['apellidos_nombres']));
        
        // Obtener los cargos del usuario
        $sql_cargos = "SELECT c.cargo_coordinacion as nombre 
                       FROM usuario_cargos uc 
                       INNER JOIN cargos c ON uc.id_cargo = c.id_cargos 
                       WHERE uc.id_usuario = ?";
        $stmt_cargos = $conexion->prepare($sql_cargos);
        $stmt_cargos->bind_param("i", $usuario_seleccionado);
        $stmt_cargos->execute();
        $resultado_cargos = $stmt_cargos->get_result();
        
        $cargos_nombres = [];
        while ($cargo = $resultado_cargos->fetch_assoc()) {
            $cargos_nombres[] = $cargo['nombre'];
        }
        $usuario_datos['cargos_nombres'] = implode(', ', $cargos_nombres);
        $stmt_cargos->close();
    }
    $stmt->close();
}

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
        .contratos-container {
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
        
        .btn-success {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        
        .btn-success:hover {
            background-color: #218838;
        }
        
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-right: 5px;
        }
        
        .btn-danger {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .contrato-guardado-item {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .contrato-info {
            flex: 1;
        }
        
        .contrato-acciones {
            display: flex;
            gap: 5px;
        }
        
        .usuarios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .usuario-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            text-align: center;
            border: 2px solid transparent;
        }
        
        .usuario-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            background-color: #f8f9fa;
        }
        
        .usuario-card.seleccionado {
            border-color: #007bff;
            background-color: #e3f2fd;
        }
        
        .usuario-info h3 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 1.2em;
        }
        
        .usuario-info .cedula {
            color: #666;
            font-size: 0.9em;
            margin-bottom: 10px;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
            margin: 2px;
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
        
        .contratos-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 30px;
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
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
        }
        
        .formulario-contrato {
            display: none;
            margin-top: 20px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 10px;
            background-color: #f9f9f9;
        }
        
        .formulario-contrato.visible {
            display: block;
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
                <li><a href="perfiles.php">PERFILES</a></li>
                <li><a href="sucursales.php">SUCURSALES</a></li>
                <li><a href="contratos_nuevo.php" class="active">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="evaluacion_docente.php">EVALUACIÓN DOCENTE</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="contratos-container">
            <h2><i class="fas fa-file-contract"></i> Gestión de Contratos</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>
            
            <!-- Filtros -->
            <div class="filtros-container">
                <h3><i class="fas fa-filter"></i> Filtrar Usuarios</h3>
                <form method="GET" action="contratos_nuevo.php">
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
                    <?php if (!empty($usuario_seleccionado)): ?>
                        <input type="hidden" name="usuario" value="<?php echo htmlspecialchars($usuario_seleccionado); ?>">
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
                                <a href="contratos_nuevo.php" style="margin-left: 10px; color: #666; text-decoration: none;">✕ Limpiar filtros</a>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Lista de usuarios -->
            <?php if (!empty($usuarios)): ?>
                <div class="usuarios-grid">
                    <?php foreach ($usuarios as $usuario): ?>
                        <div class="usuario-card <?php echo ($usuario_seleccionado == $usuario['id_usuario']) ? 'seleccionado' : ''; ?>" 
                             onclick="seleccionarUsuario(<?php echo $usuario['id_usuario']; ?>)">
                            <div class="usuario-info">
                                <h3><?php echo htmlspecialchars($usuario['apellidos_nombres']); ?></h3>
                                <div class="cedula">CI: <?php echo htmlspecialchars($usuario['ci_pass']); ?></div>
                                <div>
                                    <span class="badge badge-sucursal"><?php echo htmlspecialchars($usuario['matriz']); ?></span>
                                    <span class="badge badge-area"><?php echo htmlspecialchars($usuario['tipo_campo']); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 50px; color: #666;">
                    <i class="fas fa-users" style="font-size: 48px; margin-bottom: 20px;"></i>
                    <h3>No se encontraron usuarios</h3>
                    <p>No hay usuarios registrados con los filtros aplicados.</p>
                </div>
            <?php endif; ?>
            
            <!-- Sección de contratos -->
            <?php if (!empty($usuario_datos)): ?>
                <div class="contratos-section">
                    <h3><i class="fas fa-user"></i> Usuario Seleccionado</h3>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <strong><?php echo htmlspecialchars($usuario_datos['apellidos_nombres']); ?></strong><br>
                        <span style="color: #666;">CI: <?php echo htmlspecialchars($usuario_datos['ci_pass']); ?></span><br>
                        <span style="color: #666;">Sucursal: <?php echo htmlspecialchars($usuario_datos['nombre_sucursal']); ?></span><br>
                        <span style="color: #666;">Área: <?php echo htmlspecialchars($usuario_datos['nombre_area']); ?></span>
                    </div>
                    
                    <h3><i class="fas fa-file-contract"></i> TIPOS DE CONTRATOS</h3>
                    <div class="form-group">
                        <label for="tipo_contrato">Seleccione el tipo de contrato:</label>
                        <select name="tipo_contrato" id="tipo_contrato" onchange="mostrarFormulario()">
                            <option value="">-- Seleccione un tipo de contrato --</option>
                            <option value="civil">Contrato Civil</option>
                        </select>
                    </div>
                    
                    <!-- Formulario para Contrato Civil -->
                    <div id="formulario_civil" class="formulario-contrato">
                        <h4><i class="fas fa-edit"></i> Formulario de Contrato Civil</h4>
                        <form method="POST" action="procesar_contrato.php">
                            <input type="hidden" name="id_usuario" value="<?php echo $usuario_datos['id_usuario']; ?>">
                            <input type="hidden" name="tipo_contrato" value="civil">
                            
                            <!-- Campos automáticos (solo lectura) -->
                            <h5 style="color: #007bff; margin-top: 20px;"><i class="fas fa-robot"></i> Campos Automáticos</h5>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div class="form-group">
                                    <label for="sucursal">Sucursal:</label>
                                    <input type="text" name="sucursal" id="sucursal" value="<?php echo htmlspecialchars($usuario_datos['nombre_sucursal']); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="apellidos">Apellidos:</label>
                                    <input type="text" name="apellidos" id="apellidos" value="<?php echo htmlspecialchars(trim($usuario_datos['primer_apellido'] . ' ' . $usuario_datos['segundo_apellido'])); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="nombres">Nombres:</label>
                                    <input type="text" name="nombres" id="nombres" value="<?php echo htmlspecialchars(trim($usuario_datos['primer_nombre'] . ' ' . $usuario_datos['segundo_nombre'])); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="nacionalidad">Nacionalidad:</label>
                                    <input type="text" name="nacionalidad" id="nacionalidad" value="<?php echo htmlspecialchars($usuario_datos['nacionalidad']); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="ci_pass">CI/PASS:</label>
                                    <input type="text" name="ci_pass" id="ci_pass" value="<?php echo htmlspecialchars($usuario_datos['ci_pass']); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="estado_civil">Estado Civil:</label>
                                    <input type="text" name="estado_civil" id="estado_civil" value="<?php echo htmlspecialchars($usuario_datos['estado_civil']); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="direccion">Dirección:</label>
                                    <input type="text" name="direccion" id="direccion" value="<?php echo htmlspecialchars($usuario_datos['direccion']); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email:</label>
                                    <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($usuario_datos['email']); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="cargo_auto">Cargo:</label>
                                    <input type="text" name="cargo_auto" id="cargo_auto" value="<?php echo htmlspecialchars($usuario_datos['cargos_nombres'] ?? 'No especificado'); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="periodo_academico">Periodo Académico:</label>
                                    <input type="text" name="periodo_academico" id="periodo_academico" value="<?php echo htmlspecialchars($usuario_datos['periodo_academico'] ?? 'No especificado'); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label for="sueldo_auto">Sueldo:</label>
                                    <input type="text" name="sueldo_auto" id="sueldo_auto" value="<?php echo htmlspecialchars($usuario_datos['sueldo'] ?? 'No especificado'); ?>" readonly style="background-color: #f8f9fa;">
                                </div>
                            </div>
                            
                            <!-- Campos manuales -->
                            <h5 style="color: #28a745; margin-top: 30px;"><i class="fas fa-edit"></i> Campos Manuales</h5>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div class="form-group">
                                    <label for="fecha_contrato">Fecha Contrato:</label>
                                    <input type="date" name="fecha_contrato" id="fecha_contrato" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="gerente">Gerente:</label>
                                    <input type="text" name="gerente" id="gerente" placeholder="Nombre del gerente" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="cedula_gerente">Cédula Gerente:</label>
                                    <input type="text" name="cedula_gerente" id="cedula_gerente" placeholder="Cédula del gerente" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="direccion_gerente">Dirección Gerente:</label>
                                    <input type="text" name="direccion_gerente" id="direccion_gerente" placeholder="Dirección del gerente" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="ciudad_gerente">Ciudad Gerente:</label>
                                    <input type="text" name="ciudad_gerente" id="ciudad_gerente" placeholder="Ciudad del gerente" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="correo_gerente">Correo Gerente:</label>
                                    <input type="email" name="correo_gerente" id="correo_gerente" placeholder="correo@ejemplo.com" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="canton">Cantón:</label>
                                    <input type="text" name="canton" id="canton" placeholder="Cantón" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="profesional_contratado">Profesional Contratado:</label>
                                    <input type="text" name="profesional_contratado" id="profesional_contratado" placeholder="Título profesional" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="plazo_contrato">Plazo Contrato:</label>
                                    <input type="text" name="plazo_contrato" id="plazo_contrato" placeholder="Ej: 12 meses" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="mes_plazo_inicio">Mes Plazo Inicio:</label>
                                    <input type="month" name="mes_plazo_inicio" id="mes_plazo_inicio" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="mes_plazo_final">Mes Plazo Final:</label>
                                    <input type="month" name="mes_plazo_final" id="mes_plazo_final" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="gerente_firma">Gerente Firma:</label>
                                    <input type="text" name="gerente_firma" id="gerente_firma" placeholder="Nombre para firma del gerente" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="contratado_firma">Contratado Firma:</label>
                                    <input type="text" name="contratado_firma" id="contratado_firma" placeholder="Nombre para firma del contratado" required>
                                </div>
                            </div>
                            
                            <div style="margin-top: 30px; text-align: center;">
                                <button type="submit" name="generar_contrato" class="btn-primary" style="margin-right: 10px;">
                                    <i class="fas fa-file-word"></i> Generar Contrato Word
                                </button>
                                <button type="submit" name="generar_contrato_pdf" class="btn-primary" style="margin-right: 10px;">
                                    <i class="fas fa-file-pdf"></i> Generar Contrato PDF
                                </button>
                                <button type="button" onclick="guardarContrato()" class="btn-success">
                                    <i class="fas fa-save"></i> Guardar Contrato
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Sección de Gestión de Contratos Guardados -->
                    <div class="contratos-guardados-section" style="margin-top: 30px;">
                        <h4><i class="fas fa-folder-open"></i> Contratos Guardados</h4>
                        <div id="contratos-guardados-container">
                            <p style="text-align: center; color: #666; padding: 20px;">
                                <i class="fas fa-spinner fa-spin"></i> Cargando contratos...
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <footer>
        <p>&copy; 2025 Sistema de Gestión y Administración - Talento Humano</p>
    </footer>
    
    <script src="js/script.js"></script>
    <script>
        function seleccionarUsuario(idUsuario) {
            // Construir URL con parámetros actuales
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('usuario', idUsuario);
            
            // Redirigir con el usuario seleccionado
            window.location.href = 'contratos_nuevo.php?' + urlParams.toString();
        }
        
        function mostrarFormulario() {
            const tipoContrato = document.getElementById('tipo_contrato').value;
            const formularios = document.querySelectorAll('.formulario-contrato');
            
            // Ocultar todos los formularios
            formularios.forEach(form => {
                form.classList.remove('visible');
            });
            
            // Mostrar el formulario correspondiente
            if (tipoContrato === 'civil') {
                document.getElementById('formulario_civil').classList.add('visible');
                // Cargar contratos guardados cuando se muestra el formulario
                cargarContratosGuardados();
            }
        }
        
        // Función para cargar contratos guardados
        function cargarContratosGuardados() {
            const idUsuario = <?php echo $usuario_datos['id_usuario'] ?? 0; ?>;
            if (!idUsuario) {
                console.log('No hay usuario seleccionado');
                return;
            }
            
            console.log('Cargando contratos para usuario:', idUsuario);
            
            fetch('gestionar_contratos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'accion=obtener_contratos&id_usuario=' + idUsuario
            })
            .then(response => response.json())
            .then(data => {
                console.log('Respuesta del servidor:', data);
                const container = document.getElementById('contratos-guardados-container');
                if (data.success && data.contratos && data.contratos.length > 0) {
                    let html = '';
                    data.contratos.forEach(contrato => {
                        const fechaGeneracion = new Date(contrato.fecha_generacion).toLocaleDateString('es-ES');
                        const fechaModificacion = contrato.fecha_modificacion ? new Date(contrato.fecha_modificacion).toLocaleDateString('es-ES') : fechaGeneracion;
                        html += `
                            <div class="contrato-guardado-item">
                                <div class="contrato-info">
                                    <strong>Contrato Civil</strong><br>
                                    <small>Guardado el: ${fechaGeneracion}</small><br>
                                    <small>Última modificación: ${fechaModificacion}</small>
                                </div>
                                <div class="contrato-acciones">
                                    <button onclick="cargarContrato(${contrato.id})" class="btn-warning">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <button onclick="eliminarContrato(${contrato.id})" class="btn-danger">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<p style="text-align: center; color: #666; padding: 20px;"><i class="fas fa-info-circle"></i> No hay contratos guardados</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('contratos-guardados-container').innerHTML = '<p style="text-align: center; color: #dc3545; padding: 20px;"><i class="fas fa-exclamation-triangle"></i> Error al cargar contratos</p>';
            });
        }
        
        // Función para guardar contrato
        function guardarContrato() {
            const idUsuario = <?php echo $usuario_datos['id_usuario'] ?? 0; ?>;
            if (!idUsuario) {
                alert('Error: Usuario no seleccionado');
                return;
            }
            
            // Recopilar datos del formulario
            const form = document.querySelector('#formulario_civil form');
            const formData = new FormData(form);
            const datosContrato = {};
            
            for (let [key, value] of formData.entries()) {
                if (key !== 'id_usuario' && key !== 'tipo_contrato') {
                    datosContrato[key] = value;
                }
            }
            
            fetch('gestionar_contratos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'accion=guardar_contrato&id_usuario=' + idUsuario + '&datos_contrato=' + encodeURIComponent(JSON.stringify(datosContrato))
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Contrato guardado exitosamente');
                    cargarContratosGuardados();
                } else {
                    alert('Error al guardar contrato: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar contrato');
            });
        }
        
        // Función para cargar datos de un contrato guardado
        function cargarContrato(idContrato) {
            const idUsuario = <?php echo $usuario_datos['id_usuario'] ?? 0; ?>;
            
            fetch('gestionar_contratos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'accion=cargar_contrato&id_contrato=' + idContrato + '&id_usuario=' + idUsuario
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Llenar el formulario con los datos del contrato
                    let datos = data.datos;
                    console.log('Datos del contrato cargado (tipo):', typeof datos);
                    console.log('Datos del contrato cargado:', datos);
                    
                    // Si los datos vienen como string JSON, intentar parsearlos
                    if (typeof datos === 'string') {
                        try {
                            datos = JSON.parse(datos);
                            console.log('Datos parseados:', datos);
                        } catch (e) {
                            console.error('Error al parsear datos:', e);
                            alert('Error al procesar los datos del contrato');
                            return;
                        }
                    }
                    
                    // Asegurarse que el formulario civil esté visible
                    document.getElementById('tipo_contrato').value = 'civil';
                    mostrarFormulario();
                    
                    // Llenar todos los campos del formulario
                    const camposManuales = [
                        'fecha_contrato',
                        'gerente',
                        'cedula_gerente',
                        'direccion_gerente',
                        'ciudad_gerente',
                        'correo_gerente',
                        'canton',
                        'profesional_contratado',
                        'plazo_contrato',
                        'mes_plazo_inicio',
                        'mes_plazo_final',
                        'gerente_firma',
                        'contratado_firma'
                    ];
                    
                    // Llenar todos los campos disponibles
                    for (let campo in datos) {
                        const elemento = document.getElementById(campo);
                        if (elemento) {
                            elemento.value = datos[campo];
                            console.log('Campo llenado:', campo, datos[campo]);
                        } else {
                            console.log('Campo no encontrado:', campo);
                        }
                    }
                    
                    alert('Contrato cargado para edición');
                } else {
                    alert('Error al cargar contrato: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar contrato');
            });
        }
        
        // Función para eliminar contrato
        function eliminarContrato(idContrato) {
            if (!confirm('¿Está seguro de que desea eliminar este contrato?')) {
                return;
            }
            
            const idUsuario = <?php echo $usuario_datos['id_usuario'] ?? 0; ?>;
            
            fetch('gestionar_contratos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'accion=eliminar_contrato&id_contrato=' + idContrato + '&id_usuario=' + idUsuario
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Contrato eliminado exitosamente');
                    cargarContratosGuardados();
                } else {
                    alert('Error al eliminar contrato: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al eliminar contrato');
            });
        }
        
        // Cargar contratos al cargar la página si hay un usuario seleccionado
        document.addEventListener('DOMContentLoaded', function() {
            const idUsuario = <?php echo $usuario_datos['id_usuario'] ?? 0; ?>;
            if (idUsuario) {
                cargarContratosGuardados();
            }
        });
    </script>
</body>
</html>