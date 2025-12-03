<?php
// Título de la página
$titulo = "Permisos y Vacaciones - Sistema de Gestión y Administración";

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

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
// Función para obtener usuarios filtrados
function obtenerUsuarios($conexion, $sucursal_filtro = '', $area_filtro = '', $busqueda = '') {
    $usuarios = [];
    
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
    
    $where_conditions = [];
    
    if (!empty($busqueda)) {
        $where_conditions[] = "(u.ci_pass LIKE '%$busqueda%' OR u.primer_nombre LIKE '%$busqueda%' OR u.primer_apellido LIKE '%$busqueda%')";
    }
    
    if (!empty($sucursal_filtro)) {
        $where_conditions[] = "s.id_sucursal = '$sucursal_filtro'";
    }
    
    if (!empty($area_filtro)) {
        $nombre_area_query = "SELECT nombre FROM area WHERE id_area = '$area_filtro' LIMIT 1";
        $nombre_area_result = $conexion->query($nombre_area_query);
        if ($nombre_area_result && $nombre_area_result->num_rows > 0) {
            $nombre_area = $nombre_area_result->fetch_assoc()['nombre'];
            $where_conditions[] = "a.nombre = '$nombre_area'";
        } else {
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
            $fila['apellidos_nombres'] = trim(preg_replace('/\s+/', ' ', $fila['apellidos_nombres']));
            
            // Obtener cargos del usuario
            $cargos_sql = "SELECT c.cargo_coordinacion as nombre_cargo 
                          FROM usuario_cargos uc 
                          JOIN cargos c ON uc.id_cargo = c.id_cargos 
                          WHERE uc.id_usuario = " . $fila['id_usuario'];
            $cargos_result = $conexion->query($cargos_sql);
            
            $cargos_nombres = [];
            
            if ($cargos_result && $cargos_result->num_rows > 0) {
                while ($cargo = $cargos_result->fetch_assoc()) {
                    $cargos_nombres[] = $cargo['nombre_cargo'];
                }
            }
            
            $fila['cargo'] = !empty($cargos_nombres) ? implode(', ', $cargos_nombres) : 'Sin cargo';
            
            $usuarios[] = $fila;
        }
    }
    
    return $usuarios;
}

// Función para calcular años, meses y días desde fecha de contrato
function calcularTiempoServicio($fecha_contrato) {
    if (empty($fecha_contrato) || $fecha_contrato === '0000-00-00') {
        return ['años' => 0, 'meses' => 0, 'dias' => 0];
    }
    
    $fecha_inicio = new DateTime($fecha_contrato);
    $fecha_actual = new DateTime();
    $diferencia = $fecha_inicio->diff($fecha_actual);
    
    return [
        'años' => $diferencia->y,
        'meses' => $diferencia->m,
        'dias' => $diferencia->d
    ];
}

// Función para calcular días de vacaciones totales
function calcularDiasVacacionesTotales($años) {
    $dias_base = 15; // Días por ley
    $dias_adicionales = 0;
    
    if ($años > 5) {
        $dias_adicionales = $años - 5;
    }
    
    return $dias_base + $dias_adicionales;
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .permisos-container {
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
        
        .filtros-row {
            display: flex;
            gap: 20px;
            align-items: end;
            flex-wrap: wrap;
        }
        
        .filtro-grupo {
            flex: 1;
            min-width: 200px;
        }
        
        .solicitudes-container {
            display: grid;
            gap: 20px;
            margin-top: 20px;
        }
        
        .solicitud-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 5px solid #ffc107;
            transition: all 0.3s ease;
        }
        
        .solicitud-card.pendiente {
            border-left-color: #ffc107;
            background: #fffbf0;
        }
        
        .solicitud-card.aprobado {
            border-left-color: #28a745;
            background: #f0fff4;
        }
        
        .solicitud-card.no-aprobado {
            border-left-color: #dc3545;
            background: #fff5f5;
        }
        
        .solicitud-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .solicitud-estado {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .estado-pendiente {
            background: #ffc107;
            color: #856404;
        }
        
        .estado-aprobado {
            background: #28a745;
            color: white;
        }
        
        .estado-no-aprobado {
            background: #dc3545;
            color: white;
        }
        
        .solicitud-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .solicitud-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn-aprobar {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-rechazar {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-descargar {
            background: #007bff;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-pendiente {
            background: #ffc107;
            color: #212529;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-eliminar {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .solicitudes-titulo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .solicitudes-titulo h3 {
            margin: 0;
            color: #007bff;
        }
        
        .no-solicitudes {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            color: #666;
        }
        
        .no-solicitudes i {
            font-size: 24px;
            margin-right: 10px;
            color: #007bff;
        }
        
        .solicitud-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            flex-wrap: wrap;
        }
        
        .btn-aprobar, .btn-rechazar, .btn-pendiente, .btn-descargar, .btn-eliminar {
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
            min-width: 100px;
            justify-content: center;
        }
        
        .btn-aprobar:hover {
            background: #218838;
        }
        
        .btn-rechazar:hover {
            background: #c82333;
        }
        
        .btn-pendiente:hover {
            background: #e0a800;
        }
        
        .btn-descargar:hover {
            background: #0056b3;
        }
        
        .btn-eliminar:hover {
            background: #545b62;
        }
        
        .filtro-grupo label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        .filtro-grupo select,
        .filtro-grupo input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn-filtrar {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            height: fit-content;
        }
        
        .btn-filtrar:hover {
            background: #0056b3;
        }
        
        .usuario-seleccionado {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #007bff;
        }
        
        .usuario-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .usuario-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #007bff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }
        
        .usuario-datos h3 {
            margin: 0;
            color: #333;
        }
        
        .usuario-datos p {
            margin: 5px 0;
            color: #666;
        }
        
        .gestion-titulo {
            text-align: center;
            margin: 30px 0 20px 0;
            font-size: 24px;
            color: #333;
        }
        
        .tabs-container {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .tab {
            background: #f8f9fa;
            border: 1px solid #ddd;
            padding: 12px 30px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .tab:first-child {
            border-radius: 10px 0 0 10px;
        }
        
        .tab:last-child {
            border-radius: 0 10px 10px 0;
        }
        
        .tab.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .tab:hover:not(.active) {
            background: #e9ecef;
        }
        
        .tab-content {
            display: none;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .tab-content.active {
            display: block;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .form-col {
            flex: 1;
            min-width: 200px;
        }
        
        .form-col-half {
            flex: 0 0 calc(50% - 10px);
            min-width: 200px;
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
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group input[readonly] {
            background-color: #f8f9fa;
            color: #6c757d;
        }
        
        .btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.3s ease;
        }
        
        .btn:hover {
            background: #0056b3;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover {
            background: #1e7e34;
        }
        
        .usuarios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .usuario-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .usuario-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .usuario-card.selected {
            border: 2px solid #007bff;
            background: #f8f9fa;
        }
        
        .hidden {
            display: none;
        }
        
        /* Ajustes específicos para el header */
        header {
            padding: 15px 20px;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .logo {
            height: 40px;
            margin-right: 15px;
        }
        
        header h1 {
            font-size: 1.5rem;
            margin: 0;
            line-height: 1.2;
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
                <li><a href="contratos_nuevo.php">CONTRATOS</a></li>
                <li><a href="permisos.php" class="active">PERMISOS</a></li>
                <li><a href="evaluacion_docente.php">EVALUACIÓN DOCENTE</a></li>
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
            </ul>
        </nav>
    </header>

    <!-- Contenido principal -->
    <main>
        <section class="content-section">
            <div class="permisos-container">
                <h2>Gestión de Permisos y Vacaciones</h2>
                
                <!-- Filtros de usuarios -->
                <div class="filtros-container">
                    <h3>Filtrar Usuarios</h3>
                    <form method="get" action="permisos.php">
                        <div class="filtros-row">
                            <div class="filtro-grupo">
                                <label for="matriz">Sucursal:</label>
                                <select name="matriz" id="matriz">
                                    <option value="">Todas las sucursales</option>
                                    <?php foreach ($matrices as $id => $nombre): ?>
                                    <option value="<?php echo $id; ?>" <?php echo ($sucursal_seleccionada == $id) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($nombre); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filtro-grupo">
                                <label for="campo">Área:</label>
                                <select name="campo" id="campo">
                                    <option value="">Todas las áreas</option>
                                    <?php foreach ($areas as $id => $nombre): ?>
                                    <option value="<?php echo $id; ?>" <?php echo ($area_seleccionada == $id) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($nombre); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filtro-grupo">
                                <label for="busqueda">Buscar:</label>
                                <input type="text" name="busqueda" id="busqueda" 
                                       placeholder="Nombre, apellido o cédula" 
                                       value="<?php echo htmlspecialchars($busqueda); ?>">
                            </div>
                            
                            <button type="submit" class="btn-filtrar">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Grid de usuarios -->
                <div class="usuarios-grid">
                    <?php foreach ($usuarios as $usuario): ?>
                    <div class="usuario-card" onclick="seleccionarUsuario(<?php echo $usuario['id_usuario']; ?>, '<?php echo htmlspecialchars($usuario['apellidos_nombres']); ?>', '<?php echo htmlspecialchars($usuario['nombre_area'] ?? 'Sin área'); ?>', '<?php echo htmlspecialchars($usuario['nombre_sucursal'] ?? 'Sin sucursal'); ?>', '<?php echo htmlspecialchars($usuario['cargo'] ?? 'Sin cargo'); ?>', '<?php echo $usuario['fecha_contrato']; ?>', '<?php echo htmlspecialchars($usuario['ci_pass'] ?? ''); ?>', '<?php echo htmlspecialchars($usuario['celular'] ?? ''); ?>')">
                        <div class="usuario-info">
                            <div class="usuario-avatar">
                                <?php echo strtoupper(substr($usuario['primer_nombre'], 0, 1) . substr($usuario['primer_apellido'], 0, 1)); ?>
                            </div>
                            <div class="usuario-datos">
                                <h3><?php echo htmlspecialchars($usuario['apellidos_nombres']); ?></h3>
                                <p><strong>CI:</strong> <?php echo htmlspecialchars($usuario['ci_pass']); ?></p>
                                <p><strong>Área:</strong> <?php echo htmlspecialchars($usuario['nombre_area'] ?? 'Sin área'); ?></p>
                                <p><strong>Sucursal:</strong> <?php echo htmlspecialchars($usuario['nombre_sucursal'] ?? 'Sin sucursal'); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Usuario seleccionado -->
                <div id="usuario-seleccionado" class="usuario-seleccionado hidden">
                    <div class="usuario-info">
                        <div class="usuario-avatar" id="avatar-seleccionado"></div>
                        <div class="usuario-datos">
                            <h3 id="nombre-seleccionado"></h3>
                            <p><strong>Área:</strong> <span id="area-seleccionada"></span></p>
                            <p><strong>Sucursal:</strong> <span id="sucursal-seleccionada"></span></p>
                            <p><strong>Cargo:</strong> <span id="cargo-seleccionado"></span></p>
                        </div>
                    </div>
                </div>
                
                <!-- Gestión de Permisos y Vacaciones -->
                <div id="gestion-section" class="hidden">
                    <h2 class="gestion-titulo">Gestión de Permisos y Vacaciones</h2>
                    
                    <div class="tabs-container">
                        <button class="tab" onclick="openTab(event, 'permisos-tab')">PERMISOS</button>
                        <button class="tab active" onclick="openTab(event, 'vacaciones-tab')">VACACIONES</button>
                    </div>
                    
                    <!-- Tab de Vacaciones -->
                    <div id="vacaciones-tab" class="tab-content active">
                        <h3>Gestión de Vacaciones</h3>
                        <form id="form-vacaciones">
                            <!-- Datos del solicitante -->
                            <h4 style="color: #007bff; margin-bottom: 20px; border-bottom: 2px solid #007bff; padding-bottom: 10px;">Datos del solicitante</h4>
                            
                            <div class="form-row">
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Nombre completo:</label>
                                        <input type="text" id="nombre-completo-vacaciones" readonly>
                                    </div>
                                </div>
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Coordinación - Asignatura:</label>
                                        <input type="text" id="coordinacion-vacaciones" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Cédula de identidad:</label>
                                        <input type="text" id="cedula-vacaciones" readonly>
                                    </div>
                                </div>
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Teléfono de contacto:</label>
                                        <input type="text" id="telefono-vacaciones" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col">
                                    <div class="form-group">
                                        <label>Periodo Académico:</label>
                                        <input type="text" id="periodo-academico-vacaciones" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Detalle de la solicitud de vacaciones -->
                            <h4 style="color: #007bff; margin: 30px 0 20px 0; border-bottom: 2px solid #007bff; padding-bottom: 10px;">Detalle de la solicitud de vacaciones</h4>
                            
                            <div class="form-row">
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Dirección Solicitud:</label>
                                        <input type="text" id="direccion-solicitud-vacaciones" required placeholder="Ingrese la dirección de la solicitud">
                                    </div>
                                </div>
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Correo electrónico:</label>
                                        <input type="email" id="correo-electronico-vacaciones" required placeholder="correo@ejemplo.com">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Fecha Solicitud:</label>
                                        <input type="date" id="fecha-solicitud-vacaciones" required>
                                    </div>
                                </div>
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Puesto:</label>
                                        <input type="text" id="puesto-vacaciones" required placeholder="Ingrese el puesto">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Tipo de Sucursal:</label>
                                        <select id="tipo-sucursal-vacaciones" required>
                                            <option value="">Seleccione tipo de sucursal</option>
                                            <option value="Principal">Principal</option>
                                            <option value="Secundaria">Secundaria</option>
                                            <option value="Regional">Regional</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Fecha Inicio Vacaciones:</label>
                                        <input type="date" id="fecha-inicio-vacaciones" required onchange="calcularDiasVacacionesTotales()">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Fecha Final Vacaciones:</label>
                                        <input type="date" id="fecha-final-vacaciones" required onchange="calcularDiasVacacionesTotales()">
                                    </div>
                                </div>
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Total de Días de Vacaciones:</label>
                                        <input type="number" id="total-dias-vacaciones" readonly style="background-color: #f8f9fa;">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col">
                                    <div class="form-group">
                                        <label>Fecha regreso Vacaciones:</label>
                                        <input type="date" id="fecha-regreso-vacaciones" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col">
                                    <button type="button" class="btn btn-success" onclick="registrarVacaciones()">
                                        <i class="fas fa-save"></i> Registrar Solicitud de Vacaciones
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Tab de Permisos -->
                    <div id="permisos-tab" class="tab-content">
                        <h3>Gestión de Permisos</h3>
                        <form id="form-permisos">
                            <!-- Datos del solicitante -->
                            <h4 style="color: #007bff; margin-bottom: 20px; border-bottom: 2px solid #007bff; padding-bottom: 10px;">Datos del solicitante</h4>
                            
                            <div class="form-row">
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Nombre completo:</label>
                                        <input type="text" id="nombre-completo-permisos" readonly>
                                    </div>
                                </div>
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Coordinación - Asignatura:</label>
                                        <input type="text" id="coordinacion-permisos" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Cédula de identidad:</label>
                                        <input type="text" id="cedula-permisos" readonly>
                                    </div>
                                </div>
                                <div class="form-col-half">
                                    <div class="form-group">
                                        <label>Teléfono de contacto:</label>
                                        <input type="text" id="telefono-permisos" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Motivo del permiso -->
                            <h4 style="color: #007bff; margin: 30px 0 20px 0; border-bottom: 2px solid #007bff; padding-bottom: 10px;">Motivo del permiso</h4>
                            
                            <div class="form-row">
                                <div class="form-col">
                                    <div class="form-group">
                                        <div style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #007bff;">
                                             <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px 25px; align-items: start;">
                                                 <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px 12px; border-radius: 6px; transition: background-color 0.2s;">
                                                     <input type="radio" name="motivo_permiso" value="reposicion_horas" style="accent-color: #007bff; transform: scale(1.1);">
                                                     <span style="font-size: 14px; color: #333; font-weight: 500;">Reposición de horas trabajadas</span>
                                                 </label>
                                                 <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px 12px; border-radius: 6px; transition: background-color 0.2s;">
                                                     <input type="radio" name="motivo_permiso" value="cambio_dia" style="accent-color: #007bff; transform: scale(1.1);">
                                                     <span style="font-size: 14px; color: #333; font-weight: 500;">Cambio de día laboral</span>
                                                 </label>
                                                 <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px 12px; border-radius: 6px; transition: background-color 0.2s;">
                                                     <input type="radio" name="motivo_permiso" value="permiso_personal" style="accent-color: #007bff; transform: scale(1.1);">
                                                     <span style="font-size: 14px; color: #333; font-weight: 500;">Permiso personal</span>
                                                 </label>
                                                 <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px 12px; border-radius: 6px; transition: background-color 0.2s;">
                                                     <input type="radio" name="motivo_permiso" value="permiso_salud" style="accent-color: #007bff; transform: scale(1.1);">
                                                     <span style="font-size: 14px; color: #333; font-weight: 500;">Permiso por salud</span>
                                                 </label>
                                                 <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px 12px; border-radius: 6px; transition: background-color 0.2s;">
                                                     <input type="radio" name="motivo_permiso" value="permiso_familiar" style="accent-color: #007bff; transform: scale(1.1);">
                                                     <span style="font-size: 14px; color: #333; font-weight: 500;">Permiso por motivos familiares</span>
                                                 </label>
                                                 <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px 12px; border-radius: 6px; transition: background-color 0.2s;">
                                                     <input type="radio" name="motivo_permiso" value="reemplazo_docente" style="accent-color: #007bff; transform: scale(1.1);">
                                                     <span style="font-size: 14px; color: #333; font-weight: 500;">Reemplazo Docente</span>
                                                 </label>
                                                 <div style="grid-column: 1 / -1;">
                                                     <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px 12px; border-radius: 6px; transition: background-color 0.2s; margin-bottom: 10px;">
                                                         <input type="radio" name="motivo_permiso" value="otro" id="radio-otro" style="accent-color: #007bff; transform: scale(1.1);">
                                                         <span style="font-size: 14px; color: #333; font-weight: 500;">Otro:</span>
                                                     </label>
                                                     <input type="text" id="otro-motivo" placeholder="Especifique el motivo..." style="margin-left: 35px; padding: 10px 15px; border: 1px solid #007bff; border-radius: 6px; width: calc(100% - 50px); font-size: 14px; background: white; transition: border-color 0.2s;" disabled>
                                                 </div>
                                             </div>
                                         </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Fechas relacionadas al permiso -->
                            <h4 style="color: #007bff; margin: 30px 0 20px 0; border-bottom: 2px solid #007bff; padding-bottom: 10px;">Fechas relacionadas al permiso</h4>
                            
                            <!-- Formulario para Reposición de horas y Cambio de día laboral -->
                            <div id="formulario-reposicion" class="formulario-dinamico" style="display: none;">
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Fecha(s) original(es) programada(s):</label>
                                            <input type="date" id="fechas-originales">
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Fecha(s) propuesta(s) para reposición o cambio:</label>
                                            <input type="date" id="fechas-propuestas">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Horas:</label>
                                            <input type="number" id="horas-permiso" min="1" max="24" placeholder="Número de horas">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label>Justificación del permiso:</label>
                                            <textarea id="justificacion-permiso" rows="4" placeholder="Describa la justificación del permiso..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Formulario para Permisos personales, salud, familiares, otro -->
                            <div id="formulario-personal" class="formulario-dinamico" style="display: none;">
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Fecha de inicio del permiso:</label>
                                            <input type="date" id="fecha-permiso-inicio">
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Fecha de fin del permiso (opcional):</label>
                                            <input type="date" id="fecha-permiso-fin">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Hora(s) de salida y regreso (si es permiso parcial):</label>
                                            <input type="text" id="hora-salida-regreso" placeholder="Ej: 14:00 - 16:00">
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Justificación del permiso:</label>
                                            <textarea id="justificacion-personal" rows="4" placeholder="Describa la justificación del permiso..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Formulario para Reemplazo Docente -->
                            <div id="formulario-reemplazo" class="formulario-dinamico" style="display: none;">
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>TIPO DE SOLICITUD:</label>
                                            <select id="tipo-solicitud">
                                                <option value="">Seleccione una opción</option>
                                                <option value="Reemplazo ocasional por motivos personales">Reemplazo ocasional por motivos personales</option>
                                                <option value="Reemplazo ocasional por motivos académicos">Reemplazo ocasional por motivos académicos</option>
                                                <option value="Reemplazo por permiso justificado (médico, licencia, etc.)">Reemplazo por permiso justificado (médico, licencia, etc.)</option>
                                                <option value="otro-especificar">Otro (especificar):</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Especificar otro tipo:</label>
                                            <input type="text" id="otro-tipo-solicitud" disabled placeholder="Especifique el tipo de solicitud">
                                        </div>
                                    </div>
                                </div>
                                
                                <h5 style="color: #007bff; margin: 20px 0 15px 0;">DETALLE DEL REEMPLAZO SOLICITADO</h5>
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Fecha de inicio del reemplazo:</label>
                                            <input type="date" id="fecha-reemplazo-inicio">
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Fecha de fin del reemplazo:</label>
                                            <input type="date" id="fecha-reemplazo-fin">
                                        </div>
                                    </div>
                                </div>
                                
                                <h6 style="color: #6c757d; margin: 15px 0 10px 0;">Horario habitual de clases</h6>
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Desde:</label>
                                            <input type="time" id="hora-inicio">
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Hasta:</label>
                                            <input type="time" id="hora-final">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Día(s) de clase afectado(s):</label>
                                            <input type="text" id="dias-afectados" placeholder="Ej: Lunes, Miércoles, Viernes">
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Aula o plataforma asignada:</label>
                                            <input type="text" id="aula-asignada" placeholder="Ej: Aula 101, Zoom, Teams">
                                        </div>
                                    </div>
                                </div>
                                
                                <h5 style="color: #007bff; margin: 20px 0 15px 0;">DATOS DEL DOCENTE QUE REALIZARÁ EL REEMPLAZO</h5>
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Nombre completo:</label>
                                            <input type="text" id="nombre-reemplazo" placeholder="Nombre completo del docente">
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Asignatura(s) o áreas que domina:</label>
                                            <input type="text" id="asignatura-domina" placeholder="Asignaturas o áreas de dominio">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Correo institucional:</label>
                                            <input type="email" id="email-institucional" placeholder="correo@institucion.edu">
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>Teléfono de contacto:</label>
                                            <input type="tel" id="telefono-reemplazo" placeholder="Número de teléfono">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>MOTIVO DE LA SOLICITUD DE REEMPLAZO:</label>
                                            <textarea id="motivo-reemplazo" rows="3" placeholder="Describa el motivo de la solicitud de reemplazo"></textarea>
                                        </div>
                                    </div>
                                    <div class="form-col-half">
                                        <div class="form-group">
                                            <label>PLAN DE COMPENSACIÓN ACADÉMICA:</label>
                                            <textarea id="plan-compensacion" rows="3" placeholder="Indicar si el reemplazo cubrirá los contenidos previstos, si se ajustará el cronograma, etc."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col">
                                    <button type="button" class="btn btn-success" onclick="registrarPermiso()">
                                        <i class="fas fa-save"></i> Registrar Permiso
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Sección de Solicitudes -->
        <section id="solicitudes-section" class="hidden">
            <div class="container">
                <h2><i class="fas fa-list-alt"></i> Solicitudes de Permisos</h2>
                <div id="lista-solicitudes" class="solicitudes-container">
                    <!-- Las solicitudes se cargarán aquí dinámicamente -->
                </div>
            </div>
        </section>
    </main>

    <!-- Pie de página -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Sistema de Gestión y Administración - Talento Humano</p>
    </footer>

    <!-- Scripts -->
    <script src="js/script.js"></script>
    <script>
        let usuarioSeleccionadoData = null;
        
        async function seleccionarUsuario(id, nombre, area, sucursal, cargo, fechaContrato, ciPass, celular) {
            // Remover selección anterior
            document.querySelectorAll('.usuario-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Seleccionar nuevo usuario
            event.currentTarget.classList.add('selected');
            
            try {
                // Cargar datos completos del usuario desde la base de datos
                const response = await fetch(`obtener_datos_usuario.php?id_usuario=${id}`);
                const data = await response.json();
                
                if (data.success) {
                    // Guardar datos completos del usuario
                    usuarioSeleccionadoData = {
                        id: id,
                        id_usuario: data.usuario.id_usuario,
                        nombre: nombre,
                        nombre_completo: data.usuario.nombre_completo,
                        area: area,
                        sucursal: sucursal,
                        cargo: cargo,
                        coordinacion_asignatura: data.usuario.coordinacion_asignatura || cargo,
                        fechaContrato: fechaContrato,
                        ciPass: ciPass || '',
                        cedula_identidad: data.usuario.cedula_identidad || ciPass,
                        celular: celular || '',
                        telefono_contacto: data.usuario.telefono_contacto || celular,
                        periodo_academico: data.usuario.periodo_academico || 'No especificado'
                    };
                } else {
                    // Fallback a datos básicos si falla la consulta
                    usuarioSeleccionadoData = {
                        id: id,
                        id_usuario: id,
                        nombre: nombre,
                        nombre_completo: nombre,
                        area: area,
                        sucursal: sucursal,
                        cargo: cargo,
                        coordinacion_asignatura: cargo,
                        fechaContrato: fechaContrato,
                        ciPass: ciPass || '',
                        cedula_identidad: ciPass || '',
                        celular: celular || '',
                        telefono_contacto: celular || '',
                        periodo_academico: 'No especificado'
                    };
                }
            } catch (error) {
                console.error('Error al cargar datos del usuario:', error);
                // Fallback a datos básicos
                usuarioSeleccionadoData = {
                    id: id,
                    id_usuario: id,
                    nombre: nombre,
                    nombre_completo: nombre,
                    area: area,
                    sucursal: sucursal,
                    cargo: cargo,
                    coordinacion_asignatura: cargo,
                    fechaContrato: fechaContrato,
                    ciPass: ciPass || '',
                    cedula_identidad: ciPass || '',
                    celular: celular || '',
                    telefono_contacto: celular || '',
                    periodo_academico: 'No especificado'
                };
            }
            
            // Mostrar información del usuario seleccionado
            document.getElementById('usuario-seleccionado').classList.remove('hidden');
            document.getElementById('avatar-seleccionado').textContent = nombre.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
            document.getElementById('nombre-seleccionado').textContent = nombre;
            document.getElementById('area-seleccionada').textContent = area;
            document.getElementById('sucursal-seleccionada').textContent = sucursal;
            document.getElementById('cargo-seleccionado').textContent = cargo;
            
            // Mostrar sección de gestión
            document.getElementById('gestion-section').classList.remove('hidden');
            
            // Mostrar sección de solicitudes si hay solicitudes
            if (solicitudes.length > 0) {
                document.getElementById('solicitudes-section').classList.remove('hidden');
                actualizarListaSolicitudes();
            }
            
            // Calcular tiempo de servicio
            calcularTiempoServicio(fechaContrato);
        }
        
        function calcularTiempoServicio(fechaContrato) {
            if (!fechaContrato || fechaContrato === '0000-00-00') {
                return;
            }
            
            const fechaInicio = new Date(fechaContrato);
            const fechaActual = new Date();
            
            let años = fechaActual.getFullYear() - fechaInicio.getFullYear();
            let meses = fechaActual.getMonth() - fechaInicio.getMonth();
            let dias = fechaActual.getDate() - fechaInicio.getDate();
            
            if (dias < 0) {
                meses--;
                dias += new Date(fechaActual.getFullYear(), fechaActual.getMonth(), 0).getDate();
            }
            
            if (meses < 0) {
                años--;
                meses += 12;
            }
            
            // Actualizar campos de vacaciones
            document.getElementById('nombre-completo-vacaciones').value = usuarioSeleccionadoData.nombre_completo || usuarioSeleccionadoData.nombre;
            document.getElementById('coordinacion-vacaciones').value = usuarioSeleccionadoData.coordinacion_asignatura || usuarioSeleccionadoData.cargo;
            document.getElementById('cedula-vacaciones').value = usuarioSeleccionadoData.cedula_identidad || usuarioSeleccionadoData.ciPass;
            document.getElementById('telefono-vacaciones').value = usuarioSeleccionadoData.telefono_contacto || usuarioSeleccionadoData.celular;
            document.getElementById('periodo-academico-vacaciones').value = usuarioSeleccionadoData.periodo_academico || 'No especificado';
            
            // Actualizar campos de permisos
            document.getElementById('nombre-completo-permisos').value = usuarioSeleccionadoData.nombre;
            document.getElementById('coordinacion-permisos').value = usuarioSeleccionadoData.cargo;
            document.getElementById('cedula-permisos').value = usuarioSeleccionadoData.ciPass;
            document.getElementById('telefono-permisos').value = usuarioSeleccionadoData.celular;
        }
        
        function openTab(evt, tabName) {
            // Ocultar todos los contenidos de tabs
            const tabContents = document.getElementsByClassName('tab-content');
            for (let i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }
            
            // Remover clase active de todos los tabs
            const tabs = document.getElementsByClassName('tab');
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove('active');
            }
            
            // Mostrar el tab seleccionado y marcar como activo
            document.getElementById(tabName).classList.add('active');
            evt.currentTarget.classList.add('active');
        }
        
        function registrarEnSistema() {
            if (!usuarioSeleccionadoData) {
                alert('Debe seleccionar un usuario primero');
                return;
            }
            
            alert('Funcionalidad en desarrollo: Registrar usuario en Sistema de Vacaciones');
        }
        
        function registrarVacaciones() {
            if (!usuarioSeleccionadoData) {
                alert('Debe seleccionar un usuario primero');
                return;
            }
            
            // Obtener datos del formulario
            const direccionSolicitud = document.getElementById('direccion-solicitud-vacaciones').value;
            const correoElectronico = document.getElementById('correo-electronico-vacaciones').value;
            const fechaSolicitud = document.getElementById('fecha-solicitud-vacaciones').value;
            const puesto = document.getElementById('puesto-vacaciones').value;
            const tipoSucursal = document.getElementById('tipo-sucursal-vacaciones').value;
            const fechaInicio = document.getElementById('fecha-inicio-vacaciones').value;
            const fechaFinal = document.getElementById('fecha-final-vacaciones').value;
            const totalDias = document.getElementById('total-dias-vacaciones').value;
            const fechaRegreso = document.getElementById('fecha-regreso-vacaciones').value;
            
            // Validaciones
            if (!direccionSolicitud.trim() || !correoElectronico.trim() || !fechaSolicitud || 
                !puesto.trim() || !tipoSucursal || !fechaInicio || !fechaFinal || !fechaRegreso) {
                alert('Por favor, complete todos los campos requeridos');
                return;
            }
            
            // Validar que la fecha de inicio sea anterior a la fecha final
            if (new Date(fechaInicio) >= new Date(fechaFinal)) {
                alert('La fecha de inicio debe ser anterior a la fecha final');
                return;
            }
            
            // Validar email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(correoElectronico)) {
                alert('Por favor, ingrese un correo electrónico válido');
                return;
            }
            
            // Asegurarse de que los campos de usuario existan
            const id_usuario = usuarioSeleccionadoData.id_usuario || usuarioSeleccionadoData.id || 0;
            const nombre_completo = usuarioSeleccionadoData.nombre_completo || usuarioSeleccionadoData.nombre || 'Sin nombre';
            const coordinacion_asignatura = usuarioSeleccionadoData.coordinacion_asignatura || usuarioSeleccionadoData.cargo || 'Sin coordinación';
            const cedula_identidad = usuarioSeleccionadoData.cedula_identidad || usuarioSeleccionadoData.ciPass || 'Sin cédula';
            const telefono_contacto = usuarioSeleccionadoData.telefono_contacto || usuarioSeleccionadoData.celular || 'Sin teléfono';
            const periodo_academico = usuarioSeleccionadoData.periodo_academico || 'No especificado';
            
            // Preparar datos para enviar
            const solicitudData = {
                id_usuario: id_usuario,
                nombre_completo: nombre_completo,
                coordinacion_asignatura: coordinacion_asignatura,
                cedula_identidad: cedula_identidad,
                telefono_contacto: telefono_contacto,
                periodo_academico: periodo_academico,
                direccion_solicitud: direccionSolicitud,
                correo_electronico: correoElectronico,
                fecha_solicitud: fechaSolicitud,
                puesto: puesto,
                tipo_sucursal: tipoSucursal,
                fecha_inicio_vacaciones: fechaInicio,
                fecha_final_vacaciones: fechaFinal,
                total_dias_vacaciones: parseInt(totalDias),
                fecha_regreso_vacaciones: fechaRegreso
            };
            
            // Enviar datos al servidor
            guardarSolicitudVacacionesEnDB(solicitudData)
                .then(nuevaSolicitud => {
                    console.log('Nueva solicitud guardada:', nuevaSolicitud);
                    
                    // Limpiar formulario
                    limpiarFormularioVacaciones();
                    
                    // Mostrar mensaje de éxito
                    alert('Solicitud de vacaciones registrada exitosamente');
                    
                    // Agregar la nueva solicitud al array local
                    if (Array.isArray(solicitudesVacaciones)) {
                        solicitudesVacaciones.unshift({
                            id: nuevaSolicitud.id,
                            id_usuario: id_usuario,
                            nombre_completo: nombre_completo,
                            coordinacion_asignatura: coordinacion_asignatura,
                            cedula_identidad: cedula_identidad,
                            telefono_contacto: telefono_contacto,
                            periodo_academico: periodo_academico,
                            direccion_solicitud: direccionSolicitud,
                            correo_electronico: correoElectronico,
                            fecha_solicitud: fechaSolicitud,
                            puesto: puesto,
                            tipo_sucursal: tipoSucursal,
                            fecha_inicio_vacaciones: fechaInicio,
                            fecha_final_vacaciones: fechaFinal,
                            total_dias_vacaciones: parseInt(totalDias),
                            fecha_regreso_vacaciones: fechaRegreso,
                            estado: 'pendiente',
                            fecha_creacion: new Date().toISOString().split('T')[0],
                            documento_pdf: null,
                            usuario: {
                                nombre: nombre_completo
                            }
                        });
                    }
                    
                    // Mostrar sección de solicitudes
                    const seccionSolicitudes = document.getElementById('solicitudes-vacaciones-section');
                    if (seccionSolicitudes) {
                        seccionSolicitudes.classList.remove('hidden');
                    } else {
                        crearSeccionSolicitudesVacaciones();
                    }
                    
                    // Actualizar la lista de solicitudes
                    actualizarListaSolicitudesVacaciones();
                    
                    // También recargar desde la base de datos para asegurar sincronización
                    cargarSolicitudesVacaciones();
                })
                .catch(error => {
                    alert('Error al registrar la solicitud: ' + error.message);
                });
        }
        
        let solicitudes = [];
        let solicitudesVacaciones = [];
        let contadorSolicitudes = 1;
        
        // Función para cargar solicitudes desde la base de datos
        async function cargarSolicitudesDesdeDB() {
            try {
                const response = await fetch('obtener_solicitudes_permisos.php');
                const data = await response.json();
                
                if (data.success) {
                    solicitudes = data.solicitudes.map(solicitud => ({
                        id: solicitud.id,
                        usuario: {
                            nombre: solicitud.nombre_completo,
                            coordinacion: solicitud.coordinacion_asignatura,
                            cedula: solicitud.cedula_identidad,
                            telefono: solicitud.telefono_contacto
                        },
                        motivo: solicitud.motivo_permiso,
                        fechasOriginales: solicitud.fechas_originales,
                        fechasPropuestas: solicitud.fechas_propuestas,
                        horas: solicitud.horas,
                        justificacion: solicitud.justificacion_permiso,
                        // Campos específicos para PERMISOS2_TEMPLATE (permisos personales)
                        fechaPermiso: solicitud.fecha_permiso,
                        fechaFinPermiso: solicitud.fecha_fin_permiso,
                        horaHora: solicitud.hora_hora,
                        justificacionPersonal: solicitud.justificacion_personal,
                        // Campos específicos para PERMISOS3_TEMPLATE (reemplazo docente)
                        tipoSolicitud: solicitud.tipo_solicitud,
                        fechaReemplazo: solicitud.fecha_reemplazo,
                        horaInicio: solicitud.hora_inicio,
                        horaFinal: solicitud.hora_final,
                        diasAfectados: solicitud.dias_afectados,
                        aulaAsignada: solicitud.aula_asignada,
                        nombreReemplazo: solicitud.nombre_reemplazo,
                        asignaturaDomina: solicitud.asignatura_domina,
                        emailInstitucional: solicitud.email_institucional,
                        telefonoReemplazo: solicitud.telefono_reemplazo,
                        motivoReemplazo: solicitud.motivo_reemplazo,
                        planCompensacion: solicitud.plan_compensacion,
                        // Campos generales
                        templateType: solicitud.template_type,
                        estado: solicitud.estado,
                        fechaCreacion: solicitud.fecha_creacion,
                        documentoPdf: solicitud.documento_pdf
                    }));
                    
                    // Actualizar contador para nuevas solicitudes
                    if (solicitudes.length > 0) {
                        contadorSolicitudes = Math.max(...solicitudes.map(s => s.id)) + 1;
                    }
                    
                    // Mostrar sección de solicitudes si hay datos
                    if (solicitudes.length > 0) {
                        document.getElementById('solicitudes-section').classList.remove('hidden');
                        actualizarListaSolicitudes();
                    }
                } else {
                    console.error('Error al cargar solicitudes:', data.error);
                }
            } catch (error) {
                console.error('Error al cargar solicitudes:', error);
            }
        }
        
        // Función para eliminar solicitud de la base de datos
        async function eliminarSolicitudEnDB(solicitudId) {
            try {
                const response = await fetch('eliminar_solicitud_permiso.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: solicitudId
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    return data;
                } else {
                    throw new Error(data.error || 'Error al eliminar la solicitud');
                }
            } catch (error) {
                console.error('Error al eliminar solicitud:', error);
                throw error;
            }
        }
        
        // Función para guardar solicitud en la base de datos
        async function guardarSolicitudEnDB(solicitudData) {
            try {
                const response = await fetch('guardar_solicitud_permiso.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(solicitudData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    return {
                        id: data.solicitud.id,
                        usuario: {
                            nombre: data.solicitud.nombre_completo,
                            coordinacion: data.solicitud.coordinacion_asignatura,
                            cedula: data.solicitud.cedula_identidad,
                            telefono: data.solicitud.telefono_contacto
                        },
                        motivo: data.solicitud.motivo_permiso,
                        fechasOriginales: data.solicitud.fechas_originales,
                        fechasPropuestas: data.solicitud.fechas_propuestas,
                        horas: data.solicitud.horas,
                        justificacion: data.solicitud.justificacion_permiso,
                        // Campos específicos para PERMISOS2_TEMPLATE (permisos personales)
                        fechaPermiso: data.solicitud.fecha_permiso,
                        fechaFinPermiso: data.solicitud.fecha_fin_permiso,
                        horaHora: data.solicitud.hora_hora,
                        justificacionPersonal: data.solicitud.justificacion_personal,
                        // Campos específicos para PERMISOS3_TEMPLATE (reemplazo docente)
                        tipoSolicitud: data.solicitud.tipo_solicitud,
                        fechaReemplazo: data.solicitud.fecha_reemplazo,
                        horaInicio: data.solicitud.hora_inicio,
                        horaFinal: data.solicitud.hora_final,
                        diasAfectados: data.solicitud.dias_afectados,
                        aulaAsignada: data.solicitud.aula_asignada,
                        nombreReemplazo: data.solicitud.nombre_reemplazo,
                        asignaturaDomina: data.solicitud.asignatura_domina,
                        emailInstitucional: data.solicitud.email_institucional,
                        telefonoReemplazo: data.solicitud.telefono_reemplazo,
                        motivoReemplazo: data.solicitud.motivo_reemplazo,
                        planCompensacion: data.solicitud.plan_compensacion,
                        // Campos generales
                        templateType: data.solicitud.template_type,
                        estado: data.solicitud.estado,
                        fechaCreacion: data.solicitud.fecha_creacion,
                        documentoPdf: data.solicitud.documento_pdf
                    };
                } else {
                    throw new Error(data.error || 'Error al guardar la solicitud');
                }
            } catch (error) {
                console.error('Error al guardar solicitud:', error);
                throw error;
            }
        }
        
        // Función para actualizar estado en la base de datos
        async function actualizarEstadoEnDB(solicitudId, nuevoEstado) {
            try {
                const response = await fetch('actualizar_estado_solicitud.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: solicitudId,
                        estado: nuevoEstado
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    return data.solicitud;
                } else {
                    throw new Error(data.error || 'Error al actualizar el estado');
                }
            } catch (error) {
                console.error('Error al actualizar estado:', error);
                throw error;
            }
        }
        
        async function registrarPermiso() {
            if (!usuarioSeleccionadoData) {
                alert('Debe seleccionar un usuario primero');
                return;
            }
            
            // Obtener motivo seleccionado (radio button)
            const radioSeleccionado = document.querySelector('input[name="motivo_permiso"]:checked');
            
            // Validar que se haya seleccionado un motivo
            if (!radioSeleccionado) {
                alert('Debe seleccionar un motivo de permiso');
                return;
            }
            
            let motivoPermiso;
            if (radioSeleccionado.value === 'otro') {
                const otroTexto = document.getElementById('otro-motivo').value;
                if (!otroTexto.trim()) {
                    alert('Debe especificar el motivo en el campo "Otro"');
                    return;
                }
                motivoPermiso = `Otro: ${otroTexto}`;
            } else {
                const label = radioSeleccionado.parentElement.querySelector('span').textContent;
                motivoPermiso = label;
            }
            
            // Determinar qué tipo de formulario usar y recopilar datos
            let solicitudData = {
                usuario_id: usuarioSeleccionadoData.id,
                nombre_completo: usuarioSeleccionadoData.nombre,
                coordinacion_asignatura: usuarioSeleccionadoData.cargo,
                cedula_identidad: usuarioSeleccionadoData.ciPass,
                telefono_contacto: usuarioSeleccionadoData.celular,
                motivo_permiso: motivoPermiso
            };
            
            // Determinar qué template usar y qué datos recopilar
            const motivoValue = radioSeleccionado.value;
            
            if (motivoValue === 'reposicion_horas' || motivoValue === 'cambio_dia') {
                // Formulario de reposición - usar PERMISOS_TEMPLATE.docx
                const fechasOriginales = document.getElementById('fechas-originales').value;
                const fechasPropuestas = document.getElementById('fechas-propuestas').value;
                const horas = document.getElementById('horas-permiso').value;
                const justificacion = document.getElementById('justificacion-permiso').value;
                
                // Validaciones
                if (!fechasOriginales || !horas || !justificacion.trim()) {
                    alert('Debe completar todos los campos requeridos');
                    return;
                }
                
                solicitudData = {
                    ...solicitudData,
                    fechas_originales: fechasOriginales,
                    fechas_propuestas: fechasPropuestas,
                    horas: horas,
                    justificacion_permiso: justificacion,
                    template_type: 'PERMISOS_TEMPLATE'
                };
                
            } else if (motivoValue === 'reemplazo_docente') {
                // Formulario de reemplazo - usar PERMISOS3_TEMPLATE.docx
                const tipoSolicitud = document.getElementById('tipo-solicitud').value;
                const otroTipoSolicitud = document.getElementById('otro-tipo-solicitud').value;
                const fechaReemplazoInicio = document.getElementById('fecha-reemplazo-inicio').value;
                const fechaReemplazoFin = document.getElementById('fecha-reemplazo-fin').value;
                const horaInicio = document.getElementById('hora-inicio').value;
                const horaFinal = document.getElementById('hora-final').value;
                const diasAfectados = document.getElementById('dias-afectados').value;
                const aulaAsignada = document.getElementById('aula-asignada').value;
                const nombreReemplazo = document.getElementById('nombre-reemplazo').value;
                const asignaturasDomina = document.getElementById('asignatura-domina').value;
                const emailInstitucional = document.getElementById('email-institucional').value;
                const telefonoReemplazo = document.getElementById('telefono-reemplazo').value;
                const motivoReemplazo = document.getElementById('motivo-reemplazo').value;
                const planCompensacion = document.getElementById('plan-compensacion').value;
                
                // Validaciones
                if (!tipoSolicitud || !fechaReemplazoInicio || !fechaReemplazoFin || !horaInicio || 
                    !horaFinal || !diasAfectados || !aulaAsignada || !nombreReemplazo || 
                    !asignaturasDomina || !emailInstitucional || !telefonoReemplazo || 
                    !motivoReemplazo || !planCompensacion) {
                    alert('Debe completar todos los campos requeridos');
                    return;
                }
                
                if (tipoSolicitud === 'otro-especificar' && !otroTipoSolicitud.trim()) {
                    alert('Debe especificar el tipo de solicitud');
                    return;
                }
                
                const tipoSolicitudFinal = tipoSolicitud === 'otro-especificar' ? otroTipoSolicitud : tipoSolicitud;
                
                solicitudData = {
                    ...solicitudData,
                    tipo_solicitud: tipoSolicitudFinal,
                    fecha_reemplazo: `${fechaReemplazoInicio} - ${fechaReemplazoFin}`,
                    hora_inicio: horaInicio,
                    hora_final: horaFinal,
                    dias_afectados: diasAfectados,
                    aula_asignada: aulaAsignada,
                    nombre_reemplazo: nombreReemplazo,
                    asignatura_domina: asignaturasDomina,
                    email_institucional: emailInstitucional,
                    telefono_reemplazo: telefonoReemplazo,
                    motivo_reemplazo: motivoReemplazo,
                    plan_compensacion: planCompensacion,
                    template_type: 'PERMISOS3_TEMPLATE'
                };
                
            } else {
                // Formulario personal - usar PERMISOS2_TEMPLATE.docx
                const fechaPermisoInicio = document.getElementById('fecha-permiso-inicio').value;
                const fechaPermisoFin = document.getElementById('fecha-permiso-fin').value;
                const horaSalidaRegreso = document.getElementById('hora-salida-regreso').value;
                const justificacionPersonal = document.getElementById('justificacion-personal').value;
                
                // Validaciones
                if (!fechaPermisoInicio || !justificacionPersonal.trim()) {
                    alert('Debe completar todos los campos requeridos');
                    return;
                }
                
                solicitudData = {
                    ...solicitudData,
                    fecha_permiso: fechaPermisoInicio,
                    fecha_fin_permiso: fechaPermisoFin || '',
                    hora_hora: horaSalidaRegreso || 'N/A',
                    justificacion_permiso: justificacionPersonal,
                    template_type: 'PERMISOS2_TEMPLATE'
                };
            }
            
            try {
                // Guardar en la base de datos
                const nuevaSolicitud = await guardarSolicitudEnDB(solicitudData);
                
                // Agregar a la lista local
                solicitudes.push(nuevaSolicitud);
                
                // Mostrar sección de solicitudes
                document.getElementById('solicitudes-section').classList.remove('hidden');
                
                // Actualizar lista de solicitudes
                actualizarListaSolicitudes();
                
                // Limpiar formulario
                limpiarFormularioPermisos();
                
                alert('Solicitud de permiso creada exitosamente');
            } catch (error) {
                alert('Error al registrar la solicitud: ' + error.message);
            }
        }
        
        // Función auxiliar para obtener campos específicos según el tipo de template
        function obtenerCamposEspecificosSolicitud(solicitud) {
            const templateType = solicitud.templateType || 'PERMISOS_TEMPLATE';
            
            if (templateType === 'PERMISOS_TEMPLATE') {
                // Reposición de horas y cambio de día
                return `
                    <strong>Fecha Original:</strong> ${solicitud.fechasOriginales || 'N/A'}<br>
                    <strong>Fecha Propuesta:</strong> ${solicitud.fechasPropuestas || 'N/A'}<br>
                    <strong>Horas:</strong> ${solicitud.horas || 'N/A'}
                `;
            } else if (templateType === 'PERMISOS2_TEMPLATE') {
                // Permisos personales, salud, familiares
                return `
                    <strong>Fecha de Permiso:</strong> ${solicitud.fechaPermiso || 'N/A'}<br>
                    <strong>Fecha Fin Permiso:</strong> ${solicitud.fechaFinPermiso || 'N/A'}<br>
                    <strong>Hora:</strong> ${solicitud.horaHora || 'N/A'}
                `;
            } else if (templateType === 'PERMISOS3_TEMPLATE') {
                // Reemplazo docente
                return `
                    <strong>Tipo de Solicitud:</strong> ${solicitud.tipoSolicitud || 'N/A'}<br>
                    <strong>Fecha de Reemplazo:</strong> ${solicitud.fechaReemplazo || 'N/A'}<br>
                    <strong>Horario:</strong> ${solicitud.horaInicio || 'N/A'} - ${solicitud.horaFinal || 'N/A'}<br>
                    <strong>Días Afectados:</strong> ${solicitud.diasAfectados || 'N/A'}<br>
                    <strong>Aula:</strong> ${solicitud.aulaAsignada || 'N/A'}<br>
                    <strong>Docente Reemplazo:</strong> ${solicitud.nombreReemplazo || 'N/A'}
                `;
            }
            
            return 'Información no disponible';
        }
        
        // Función auxiliar para obtener la justificación correcta según el tipo de template
        function obtenerJustificacionSolicitud(solicitud) {
            const templateType = solicitud.templateType || 'PERMISOS_TEMPLATE';
            
            if (templateType === 'PERMISOS_TEMPLATE') {
                return solicitud.justificacion || 'N/A';
            } else if (templateType === 'PERMISOS2_TEMPLATE') {
                return solicitud.justificacion || 'N/A';
            } else if (templateType === 'PERMISOS3_TEMPLATE') {
                return solicitud.motivoReemplazo || 'N/A';
            }
            
            return 'N/A';
        }
        
        function actualizarListaSolicitudes() {
            const container = document.getElementById('lista-solicitudes');
            container.innerHTML = '';
            
            // Filtrar solicitudes por usuario seleccionado si hay uno
            let solicitudesFiltradas = solicitudes;
            if (usuarioSeleccionadoData) {
                solicitudesFiltradas = solicitudes.filter(solicitud => 
                    solicitud.usuario.nombre === usuarioSeleccionadoData.nombre
                );
            }
            
            // Agregar título indicando el filtro
            const titulo = document.createElement('div');
            titulo.className = 'solicitudes-titulo';
            titulo.innerHTML = `
                <h3>
                    ${usuarioSeleccionadoData ? 
                        `Solicitudes de ${usuarioSeleccionadoData.nombre} (${solicitudesFiltradas.length})` : 
                        `Todas las Solicitudes (${solicitudesFiltradas.length})`
                    }
                </h3>
                ${usuarioSeleccionadoData ? 
                    `<button class="btn btn-secondary" onclick="mostrarTodasLasSolicitudes()">
                        <i class="fas fa-list"></i> Ver Todas las Solicitudes
                    </button>` : ''
                }
            `;
            container.appendChild(titulo);
            
            if (solicitudesFiltradas.length === 0) {
                const mensaje = document.createElement('div');
                mensaje.className = 'no-solicitudes';
                mensaje.innerHTML = `
                    <p><i class="fas fa-info-circle"></i> 
                    ${usuarioSeleccionadoData ? 
                        'Este usuario no tiene solicitudes de permisos.' : 
                        'No hay solicitudes de permisos registradas.'
                    }</p>
                `;
                container.appendChild(mensaje);
                return;
            }
            
            solicitudesFiltradas.forEach(solicitud => {
                const card = document.createElement('div');
                card.className = `solicitud-card ${solicitud.estado}`;
                
                const estadoTexto = {
                    'pendiente': 'Pendiente',
                    'aprobado': 'Aprobado',
                    'no-aprobado': 'No Aprobado'
                };
                
                const estadoClase = {
                    'pendiente': 'estado-pendiente',
                    'aprobado': 'estado-aprobado',
                    'no-aprobado': 'estado-no-aprobado'
                };
                
                card.innerHTML = `
                    <div class="solicitud-header">
                        <h4>Solicitud #${solicitud.id} - ${solicitud.usuario.nombre}</h4>
                        <span class="solicitud-estado ${estadoClase[solicitud.estado]}">${estadoTexto[solicitud.estado]}</span>
                    </div>
                    <div class="solicitud-info">
                        <div>
                            <strong>Coordinación:</strong> ${solicitud.usuario.coordinacion}<br>
                            <strong>Cédula:</strong> ${solicitud.usuario.cedula}<br>
                            <strong>Teléfono:</strong> ${solicitud.usuario.telefono}
                        </div>
                        <div>
                            <strong>Motivo:</strong> ${solicitud.motivo}<br>
                            ${obtenerCamposEspecificosSolicitud(solicitud)}
                        </div>
                    </div>
                    <div>
                        <strong>Justificación:</strong> ${obtenerJustificacionSolicitud(solicitud)}
                    </div>
                    <div class="solicitud-actions">
                        <button class="btn-aprobar" onclick="cambiarEstadoSolicitud(${solicitud.id}, 'aprobado')">
                            <i class="fas fa-check"></i> ${solicitud.estado === 'aprobado' ? 'Aprobado' : 'Aprobar'}
                        </button>
                        <button class="btn-rechazar" onclick="cambiarEstadoSolicitud(${solicitud.id}, 'no-aprobado')">
                            <i class="fas fa-times"></i> ${solicitud.estado === 'no-aprobado' ? 'No Aprobado' : 'No Aprobar'}
                        </button>
                        <button class="btn-pendiente" onclick="cambiarEstadoSolicitud(${solicitud.id}, 'pendiente')">
                            <i class="fas fa-clock"></i> ${solicitud.estado === 'pendiente' ? 'Pendiente' : 'Marcar Pendiente'}
                        </button>
                        <button class="btn-descargar" onclick="descargarSolicitud(${solicitud.id})">
                            <i class="fas fa-download"></i> Descargar
                        </button>
                        <button class="btn-subir-documento" onclick="mostrarModalSubirDocumento(${solicitud.id})">
                            <i class="fas fa-upload"></i> ${solicitud.documentoPdf ? 'Ver Documento' : 'Subir Documento'}
                        </button>
                        ${solicitud.documentoPdf ? `<button class="btn-descargar-documento" onclick="descargarDocumentoPdf(${solicitud.id})">
                            <i class="fas fa-file-pdf"></i> Descargar PDF
                        </button>` : ''}
                        <button class="btn-eliminar" onclick="eliminarSolicitud(${solicitud.id})">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                    </div>
                `;
                
                container.appendChild(card);
            });
        }
        
        async function cambiarEstadoSolicitud(id, nuevoEstado) {
            try {
                // Actualizar en la base de datos
                await actualizarEstadoEnDB(id, nuevoEstado);
                
                // Actualizar en la lista local
                const solicitud = solicitudes.find(s => s.id === id);
                if (solicitud) {
                    solicitud.estado = nuevoEstado;
                    actualizarListaSolicitudes();
                }
            } catch (error) {
                alert('Error al actualizar el estado: ' + error.message);
            }
        }
        
        function limpiarFormularioPermisos() {
            // Limpiar checkboxes
            document.querySelectorAll('input[name="motivo_permiso"]').forEach(checkbox => {
                checkbox.checked = false;
            });
            
            // Limpiar campo "Otro"
            document.getElementById('otro-motivo').value = '';
            document.getElementById('otro-motivo').disabled = true;
            
            // Limpiar todos los formularios dinámicos
            limpiarFormulariosDinamicos();
            
            // Ocultar todos los formularios dinámicos
            document.querySelectorAll('.formulario-dinamico').forEach(form => {
                form.style.display = 'none';
            });
        }
        
        function descargarSolicitud(id) {
            const solicitud = solicitudes.find(s => s.id === id);
            if (!solicitud) {
                alert('Solicitud no encontrada');
                return;
            }
            
            // Crear formulario para enviar datos al servidor
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'procesar_descarga_permiso.php';
            form.style.display = 'none';
            
            // Agregar datos de la solicitud
            const datos = {
                'solicitud_id': solicitud.id,
                'nombre_completo': solicitud.usuario.nombre,
                'coordinacion_asignatura': solicitud.usuario.coordinacion,
                'cedula_identidad': solicitud.usuario.cedula,
                'telefono_contacto': solicitud.usuario.telefono,
                'motivo_permiso': solicitud.motivo,
                'fechas_originales': solicitud.fechasOriginales,
                'fechas_propuestas': solicitud.fechasPropuestas || '',
                'horas': solicitud.horas,
                'justificacion_permiso': solicitud.justificacion
            };
            
            Object.keys(datos).forEach(key => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = datos[key];
                form.appendChild(input);
            });
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
        
        // Función para mostrar todas las solicitudes
        function mostrarTodasLasSolicitudes() {
            // Limpiar selección de usuario
            document.querySelectorAll('.usuario-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            usuarioSeleccionadoData = null;
            
            // Ocultar información del usuario seleccionado
            document.getElementById('usuario-seleccionado').classList.add('hidden');
            document.getElementById('gestion-section').classList.add('hidden');
            
            // Mostrar todas las solicitudes
            if (solicitudes.length > 0) {
                document.getElementById('solicitudes-section').classList.remove('hidden');
                actualizarListaSolicitudes();
            }
        }
        
        // Función para eliminar solicitud
        async function eliminarSolicitud(id) {
            if (!confirm('¿Está seguro de que desea eliminar esta solicitud? Esta acción no se puede deshacer.')) {
                return;
            }
            
            try {
                // Eliminar de la base de datos
                await eliminarSolicitudEnDB(id);
                
                // Eliminar de la lista local
                const index = solicitudes.findIndex(s => s.id === id);
                if (index !== -1) {
                    solicitudes.splice(index, 1);
                }
                
                // Actualizar la lista de solicitudes
                actualizarListaSolicitudes();
                
                // Ocultar sección si no hay más solicitudes
                if (solicitudes.length === 0) {
                    document.getElementById('solicitudes-section').classList.add('hidden');
                }
                
                alert('Solicitud eliminada exitosamente');
            } catch (error) {
                alert('Error al eliminar la solicitud: ' + error.message);
            }
        }
        
        // Función para mostrar/ocultar formularios según el motivo seleccionado
        function cambiarFormularioSegunMotivo() {
            // Ocultar todos los formularios
            document.querySelectorAll('.formulario-dinamico').forEach(form => {
                form.style.display = 'none';
            });
            
            // Obtener motivo seleccionado (solo uno con radio buttons)
            const radioSeleccionado = document.querySelector('input[name="motivo_permiso"]:checked');
            
            if (!radioSeleccionado) {
                return; // No hay motivo seleccionado
            }
            
            const motivoSeleccionado = radioSeleccionado.value;
            
            // Determinar qué formulario mostrar
            if (motivoSeleccionado === 'reposicion_horas' || motivoSeleccionado === 'cambio_dia') {
                document.getElementById('formulario-reposicion').style.display = 'block';
            } else if (motivoSeleccionado === 'reemplazo_docente') {
                document.getElementById('formulario-reemplazo').style.display = 'block';
            } else if (motivoSeleccionado === 'permiso_personal' || 
                      motivoSeleccionado === 'permiso_salud' || 
                      motivoSeleccionado === 'permiso_familiar' || 
                      motivoSeleccionado === 'otro') {
                document.getElementById('formulario-personal').style.display = 'block';
            }
        }
        
        // Función para limpiar todos los formularios dinámicos
        function limpiarFormulariosDinamicos() {
            // Limpiar formulario de reposición
            document.getElementById('fechas-originales').value = '';
            document.getElementById('fechas-propuestas').value = '';
            document.getElementById('horas-permiso').value = '';
            document.getElementById('justificacion-permiso').value = '';
            
            // Limpiar formulario personal
            document.getElementById('fecha-permiso-inicio').value = '';
            document.getElementById('fecha-permiso-fin').value = '';
            document.getElementById('hora-salida-regreso').value = '';
            document.getElementById('justificacion-personal').value = '';
            
            // Limpiar formulario de reemplazo
            document.getElementById('tipo-solicitud').value = '';
            document.getElementById('otro-tipo-solicitud').value = '';
            document.getElementById('otro-tipo-solicitud').disabled = true;
            document.getElementById('fecha-reemplazo-inicio').value = '';
            document.getElementById('fecha-reemplazo-fin').value = '';
            document.getElementById('hora-inicio').value = '';
            document.getElementById('hora-final').value = '';
            document.getElementById('dias-afectados').value = '';
            document.getElementById('aula-asignada').value = '';
            document.getElementById('nombre-reemplazo').value = '';
            document.getElementById('asignatura-domina').value = '';
            document.getElementById('email-institucional').value = '';
            document.getElementById('telefono-reemplazo').value = '';
            document.getElementById('motivo-reemplazo').value = '';
            document.getElementById('plan-compensacion').value = '';
        }
        
        // Habilitar/deshabilitar campo "Otro" en permisos
        document.addEventListener('DOMContentLoaded', function() {
            const radioOtro = document.getElementById('radio-otro');
            const otroMotivo = document.getElementById('otro-motivo');
            
            // Agregar event listeners a todos los radio buttons de motivo
            document.querySelectorAll('input[name="motivo_permiso"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    // Manejar campo "Otro"
                    if (this.value === 'otro') {
                        otroMotivo.disabled = false;
                        otroMotivo.focus();
                    } else {
                        otroMotivo.disabled = true;
                        otroMotivo.value = '';
                    }
                    
                    // Cambiar formulario según motivo
                    cambiarFormularioSegunMotivo();
                });
            });
            
            // Event listener para el select de tipo de solicitud en reemplazo
            document.getElementById('tipo-solicitud').addEventListener('change', function() {
                const otroTipoInput = document.getElementById('otro-tipo-solicitud');
                if (this.value === 'otro-especificar') {
                    otroTipoInput.disabled = false;
                    otroTipoInput.focus();
                } else {
                    otroTipoInput.disabled = true;
                    otroTipoInput.value = '';
                }
            });
            
            // Cargar solicitudes existentes desde la base de datos
            cargarSolicitudesDesdeDB();
            
            // Cargar solicitudes de vacaciones existentes
            cargarSolicitudesVacaciones();
        });
        
        // Funciones para manejo de documentos PDF
        function mostrarModalSubirDocumento(solicitudId) {
            const modal = document.getElementById('modal-subir-documento');
            const form = document.getElementById('form-subir-documento');
            
            // Configurar el formulario con el ID de la solicitud
            document.getElementById('solicitud-id-hidden').value = solicitudId;
            
            // Limpiar el input de archivo
            document.getElementById('archivo-pdf').value = '';
            
            // Mostrar el modal
            modal.style.display = 'block';
        }
        
        function cerrarModalSubirDocumento() {
            const modal = document.getElementById('modal-subir-documento');
            modal.style.display = 'none';
        }
        
        async function subirDocumentoPdf() {
            const form = document.getElementById('form-subir-documento');
            const formData = new FormData(form);
            
            try {
                const response = await fetch('subir_documento_permiso.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Documento subido exitosamente');
                    
                    // Actualizar la solicitud en la lista local
                    const solicitudId = parseInt(document.getElementById('solicitud-id-hidden').value);
                    const solicitud = solicitudes.find(s => s.id === solicitudId);
                    if (solicitud) {
                        solicitud.documentoPdf = data.ruta;
                        actualizarListaSolicitudes();
                    }
                    
                    // Cerrar el modal
                    cerrarModalSubirDocumento();
                } else {
                    alert('Error al subir el documento: ' + data.message);
                }
            } catch (error) {
                alert('Error al subir el documento: ' + error.message);
            }
        }
        
        function descargarDocumentoPdf(solicitudId) {
            window.open('descargar_documento_permiso.php?solicitud_id=' + solicitudId, '_blank');
        }
        
        // Funciones para manejo de vacaciones
        async function guardarSolicitudVacacionesEnDB(solicitudData) {
            try {
                // Validar que todos los campos requeridos existan antes de enviar
                const camposRequeridos = [
                    'id_usuario', 'nombre_completo', 'coordinacion_asignatura', 'cedula_identidad',
                    'telefono_contacto', 'periodo_academico', 'direccion_solicitud', 'correo_electronico',
                    'fecha_solicitud', 'puesto', 'tipo_sucursal', 'fecha_inicio_vacaciones',
                    'fecha_final_vacaciones', 'total_dias_vacaciones', 'fecha_regreso_vacaciones'
                ];
                
                for (const campo of camposRequeridos) {
                    if (!solicitudData[campo] && solicitudData[campo] !== 0) {
                        throw new Error(`Campo requerido faltante: ${campo}`);
                    }
                }
                
                console.log('Enviando datos:', JSON.stringify(solicitudData));
                
                const response = await fetch('guardar_solicitud_vacaciones.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(solicitudData)
                });
                
                if (!response.ok) {
                    throw new Error(`Error HTTP: ${response.status}`);
                }
                
                // Verificar si la respuesta es JSON válido
                const responseText = await response.text();
                console.log('Respuesta del servidor:', responseText);
                
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (jsonError) {
                    console.error('Error al parsear JSON:', jsonError);
                    throw new Error(`Error en la respuesta del servidor. La respuesta no es un JSON válido: ${responseText}`);
                }
                
                if (!data.success) {
                    throw new Error(data.message || 'Error al guardar la solicitud');
                }
                
                // Asegurarse de que el ID de la solicitud esté presente
                if (!data.solicitud_id) {
                    console.warn('La respuesta del servidor no incluye solicitud_id, usando valor predeterminado');
                }
                
                // Crear objeto de retorno con la estructura esperada por actualizarListaSolicitudesVacaciones
                const solicitudGuardada = {
                    id: data.solicitud_id || 0,
                    id_usuario: solicitudData.id_usuario,
                    nombre_completo: solicitudData.nombre_completo,
                    coordinacion_asignatura: solicitudData.coordinacion_asignatura,
                    cedula_identidad: solicitudData.cedula_identidad,
                    telefono_contacto: solicitudData.telefono_contacto,
                    periodo_academico: solicitudData.periodo_academico,
                    direccion_solicitud: solicitudData.direccion_solicitud,
                    correo_electronico: solicitudData.correo_electronico,
                    fecha_solicitud: solicitudData.fecha_solicitud,
                    puesto: solicitudData.puesto,
                    tipo_sucursal: solicitudData.tipo_sucursal,
                    fecha_inicio_vacaciones: solicitudData.fecha_inicio_vacaciones,
                    fecha_final_vacaciones: solicitudData.fecha_final_vacaciones,
                    total_dias_vacaciones: solicitudData.total_dias_vacaciones,
                    fecha_regreso_vacaciones: solicitudData.fecha_regreso_vacaciones,
                    estado: 'pendiente',
                    fecha_creacion: new Date().toISOString().split('T')[0],
                    documento_pdf: null,
                    usuario: {
                        nombre: solicitudData.nombre_completo
                    }
                };
                
                console.log('Solicitud guardada:', solicitudGuardada);
                return solicitudGuardada;
            } catch (error) {
                console.error('Error en guardarSolicitudVacacionesEnDB:', error);
                throw error;
            }
        }
        
        function calcularDiasVacacionesTotales() {
            const fechaInicio = document.getElementById('fecha-inicio-vacaciones').value;
            const fechaFinal = document.getElementById('fecha-final-vacaciones').value;
            
            if (fechaInicio && fechaFinal) {
                const inicio = new Date(fechaInicio);
                const final = new Date(fechaFinal);
                
                if (final >= inicio) {
                    // Calcular la diferencia en días
                    const diferenciaTiempo = final.getTime() - inicio.getTime();
                    const diferenciaDias = Math.ceil(diferenciaTiempo / (1000 * 3600 * 24)) + 1; // +1 para incluir ambos días
                    
                    document.getElementById('total-dias-vacaciones').value = diferenciaDias;
                } else {
                    document.getElementById('total-dias-vacaciones').value = '';
                    alert('La fecha final debe ser posterior o igual a la fecha de inicio');
                }
            } else {
                document.getElementById('total-dias-vacaciones').value = '';
            }
        }

        function limpiarFormularioVacaciones() {
            document.getElementById('direccion-solicitud-vacaciones').value = '';
            document.getElementById('correo-electronico-vacaciones').value = '';
            document.getElementById('fecha-solicitud-vacaciones').value = '';
            document.getElementById('puesto-vacaciones').value = '';
            document.getElementById('tipo-sucursal-vacaciones').value = '';
            document.getElementById('fecha-inicio-vacaciones').value = '';
            document.getElementById('fecha-final-vacaciones').value = '';
            document.getElementById('total-dias-vacaciones').value = '';
            document.getElementById('fecha-regreso-vacaciones').value = '';
        }
        
        async function cargarSolicitudesVacaciones() {
            try {
                console.log('Cargando solicitudes de vacaciones...');
                const response = await fetch('obtener_solicitudes_vacaciones.php');
                const responseText = await response.text();
                
                console.log('Respuesta del servidor:', responseText);
                
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (jsonError) {
                    console.error('Error al parsear JSON:', jsonError);
                    throw new Error(`Error en la respuesta del servidor: ${responseText}`);
                }
                
                // Verificar si la respuesta tiene el formato esperado
                if (data.success) {
                    console.log('Solicitudes cargadas exitosamente:', data.data);
                    solicitudesVacaciones = Array.isArray(data.data) ? data.data : [];
                    
                    // Verificar si existe la sección de solicitudes
                    const seccionSolicitudes = document.getElementById('solicitudes-vacaciones-section');
                    if (!seccionSolicitudes) {
                        console.log('Creando sección de solicitudes de vacaciones...');
                        crearSeccionSolicitudesVacaciones();
                    } else {
                        console.log('Mostrando sección de solicitudes existente...');
                        seccionSolicitudes.classList.remove('hidden');
                        actualizarListaSolicitudesVacaciones();
                    }
                } else if (Array.isArray(data)) {
                    // Formato alternativo: el servidor devuelve directamente un array
                    console.log('Solicitudes cargadas (formato array):', data);
                    solicitudesVacaciones = data;
                    
                    // Verificar si existe la sección de solicitudes
                    const seccionSolicitudes = document.getElementById('solicitudes-vacaciones-section');
                    if (!seccionSolicitudes) {
                        console.log('Creando sección de solicitudes de vacaciones...');
                        crearSeccionSolicitudesVacaciones();
                    } else {
                        console.log('Mostrando sección de solicitudes existente...');
                        seccionSolicitudes.classList.remove('hidden');
                        actualizarListaSolicitudesVacaciones();
                    }
                } else {
                    console.error('Error al cargar solicitudes de vacaciones:', data.message || 'Formato de respuesta inesperado');
                    // Inicializar como array vacío para evitar errores
                    solicitudesVacaciones = [];
                    actualizarListaSolicitudesVacaciones();
                }
            } catch (error) {
                console.error('Error al cargar solicitudes de vacaciones:', error);
                // Inicializar como array vacío para evitar errores
                solicitudesVacaciones = [];
                actualizarListaSolicitudesVacaciones();
            }
        }

        function actualizarListaSolicitudesVacaciones() {
            console.log('Actualizando lista de solicitudes de vacaciones...');
            
            // Verificar si el array de solicitudes existe y es un array
            if (!Array.isArray(solicitudesVacaciones)) {
                console.error('solicitudesVacaciones no es un array:', solicitudesVacaciones);
                solicitudesVacaciones = [];
            }
            
            const container = document.getElementById('lista-solicitudes-vacaciones');
            if (!container) {
                console.log('Contenedor no encontrado, creando sección...');
                // Crear la sección de solicitudes de vacaciones si no existe
                crearSeccionSolicitudesVacaciones();
                return;
            }
            
            console.log('Limpiando contenedor...');
            container.innerHTML = '';
            
            // Filtrar solicitudes por usuario seleccionado si hay uno
            let solicitudesFiltradas = solicitudesVacaciones;
            if (usuarioSeleccionadoData) {
                console.log('Usuario seleccionado:', usuarioSeleccionadoData);
                console.log('Solicitudes disponibles:', solicitudesVacaciones);
                
                solicitudesFiltradas = solicitudesVacaciones.filter(solicitud => {
                    // Obtener IDs para comparación
                    const solicitudId = parseInt(solicitud.id_usuario) || 0;
                    const usuarioId = parseInt(usuarioSeleccionadoData.id || usuarioSeleccionadoData.id_usuario) || 0;
                    
                    console.log('Comparando IDs:', solicitudId, usuarioId);
                    // Comparar por ID en lugar de por nombre
                    return solicitudId === usuarioId;
                });
                
                console.log('Solicitudes filtradas:', solicitudesFiltradas);
                
                console.log('Solicitudes filtradas:', solicitudesFiltradas);
            }
            
            // Agregar título
            const titulo = document.createElement('div');
            titulo.className = 'solicitudes-titulo';
            titulo.innerHTML = `
                <h3>
                    ${usuarioSeleccionadoData ? 
                        `Solicitudes de Vacaciones de ${usuarioSeleccionadoData.nombre} (${solicitudesFiltradas.length})` : 
                        `Todas las Solicitudes de Vacaciones (${solicitudesFiltradas.length})`
                    }
                </h3>
            `;
            container.appendChild(titulo);
            
            if (solicitudesFiltradas.length === 0) {
                const mensaje = document.createElement('div');
                mensaje.className = 'no-solicitudes';
                mensaje.innerHTML = `
                    <p><i class="fas fa-info-circle"></i> 
                    ${usuarioSeleccionadoData ? 
                        'Este usuario no tiene solicitudes de vacaciones.' : 
                        'No hay solicitudes de vacaciones registradas.'
                    }</p>
                `;
                container.appendChild(mensaje);
                return;
            }
            
            solicitudesFiltradas.forEach(solicitud => {
                const solicitudElement = document.createElement('div');
                solicitudElement.className = 'solicitud-card';
                solicitudElement.innerHTML = `
                    <div class="solicitud-header">
                        <div class="solicitud-info">
                            <h4>${solicitud.usuario.nombre}</h4>
                            <p><strong>Período:</strong> ${solicitud.periodo_academico || 'N/A'}</p>
                            <p><strong>Puesto:</strong> ${solicitud.puesto}</p>
                        </div>
                        <div class="solicitud-estado">
                            <span class="estado-badge estado-${solicitud.estado}">${solicitud.estado.toUpperCase()}</span>
                        </div>
                    </div>
                    <div class="solicitud-detalles">
                        <div class="detalle-row">
                            <strong>Fechas de Vacaciones:</strong> ${solicitud.fecha_inicio_vacaciones} - ${solicitud.fecha_final_vacaciones}
                        </div>
                        <div class="detalle-row">
                            <strong>Total de Días:</strong> ${solicitud.total_dias_vacaciones} días
                        </div>
                        <div class="detalle-row">
                            <strong>Fecha de Regreso:</strong> ${solicitud.fecha_regreso_vacaciones}
                        </div>
                        <div class="detalle-row">
                            <strong>Correo:</strong> ${solicitud.correo_electronico}
                        </div>
                        <div class="detalle-row">
                            <strong>Tipo de Sucursal:</strong> ${solicitud.tipo_sucursal}
                        </div>
                    </div>
                    <div class="solicitud-acciones">
                        <button onclick="cambiarEstadoVacaciones(${solicitud.id}, 'aprobado')" class="btn-aprobar" title="Aprobar">
                            <i class="fas fa-check"></i>
                        </button>
                        <button onclick="cambiarEstadoVacaciones(${solicitud.id}, 'rechazado')" class="btn-rechazar" title="Rechazar">
                            <i class="fas fa-times"></i>
                        </button>
                        <button onclick="cambiarEstadoVacaciones(${solicitud.id}, 'pendiente')" class="btn-pendiente" title="Pendiente">
                            <i class="fas fa-clock"></i>
                        </button>
                        <button onclick="descargarDocumentoVacaciones(${solicitud.id})" class="btn-descargar" title="Descargar">
                            <i class="fas fa-download"></i>
                        </button>
                        <button onclick="eliminarSolicitudVacaciones(${solicitud.id})" class="btn-eliminar" title="Eliminar">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                `;
                container.appendChild(solicitudElement);
            });
        }
        
        function crearSeccionSolicitudesVacaciones() {
            console.log('Creando sección de solicitudes de vacaciones...');
            
            // Verificar si ya existe la sección
            if (document.getElementById('solicitudes-vacaciones-section')) {
                console.log('La sección ya existe, actualizando contenido...');
                actualizarListaSolicitudesVacaciones();
                return;
            }
            
            const gestionSection = document.getElementById('gestion-section');
            if (!gestionSection) {
                console.error('No se encontró la sección de gestión');
                return;
            }
            
            const seccionSolicitudes = document.createElement('div');
            seccionSolicitudes.id = 'solicitudes-vacaciones-section';
            seccionSolicitudes.className = 'section'; // Quitar 'hidden' para que sea visible inmediatamente
            seccionSolicitudes.innerHTML = `
                <h2><i class="fas fa-list"></i> Solicitudes de Vacaciones</h2>
                <div id="lista-solicitudes-vacaciones" class="solicitudes-container"></div>
            `;
            
            console.log('Insertando sección en el DOM...');
            gestionSection.parentNode.insertBefore(seccionSolicitudes, gestionSection.nextSibling);
            
            // Actualizar la lista de solicitudes
            actualizarListaSolicitudesVacaciones();
            console.log('Sección creada y actualizada');
        }
        
        async function cambiarEstadoVacaciones(solicitudId, nuevoEstado) {
            try {
                console.log('Cambiando estado:', solicitudId, nuevoEstado);
                const response = await fetch('actualizar_estado_vacaciones.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        solicitud_id: solicitudId,
                        estado: nuevoEstado
                    })
                });
                
                if (!response.ok) {
                    throw new Error(`Error HTTP: ${response.status}`);
                }
                
                // Primero obtener el texto de la respuesta
                const responseText = await response.text();
                console.log('Respuesta del servidor:', responseText);
                
                // Intentar parsear como JSON
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('Error al parsear JSON:', parseError);
                    throw new Error('La respuesta del servidor no es un JSON válido: ' + responseText);
                }
                
                if (data.success) {
                    // Actualizar estado local
                    const solicitud = solicitudesVacaciones.find(s => s.id === solicitudId);
                    if (solicitud) {
                        solicitud.estado = nuevoEstado;
                        actualizarListaSolicitudesVacaciones();
                    }
                    
                    alert(`Estado actualizado a: ${nuevoEstado}`);
                } else {
                    alert('Error al actualizar el estado: ' + data.message);
                }
            } catch (error) {
                console.error('Error en cambiarEstadoVacaciones:', error);
                alert('Error al actualizar el estado: ' + error.message);
            }
        }
        
        function descargarDocumentoVacaciones(solicitudId) {
            console.log('Descargando documento para solicitud:', solicitudId);
            try {
                // Abrir en una nueva pestaña
                window.open('descargar_documento_vacaciones.php?solicitud_id=' + solicitudId, '_blank');
            } catch (error) {
                console.error('Error al abrir ventana de descarga:', error);
                alert('Error al intentar descargar el documento: ' + error.message);
            }
        }
        
        async function eliminarSolicitudVacaciones(solicitudId) {
            if (!confirm('¿Está seguro de que desea eliminar esta solicitud de vacaciones?')) {
                return;
            }
            
            try {
                console.log('Eliminando solicitud:', solicitudId);
                const response = await fetch('eliminar_solicitud_vacaciones.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ solicitud_id: solicitudId })
                });
                
                if (!response.ok) {
                    throw new Error(`Error HTTP: ${response.status}`);
                }
                
                // Primero obtener el texto de la respuesta
                const responseText = await response.text();
                console.log('Respuesta del servidor:', responseText);
                
                // Intentar parsear como JSON
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('Error al parsear JSON:', parseError);
                    throw new Error('La respuesta del servidor no es un JSON válido: ' + responseText);
                }
                
                if (data.success) {
                    // Remover de la lista local
                    const index = solicitudesVacaciones.findIndex(s => s.id === solicitudId);
                    if (index !== -1) {
                        solicitudesVacaciones.splice(index, 1);
                        actualizarListaSolicitudesVacaciones();
                    }
                    
                    alert('Solicitud eliminada exitosamente');
                } else {
                    alert('Error al eliminar la solicitud: ' + data.message);
                }
            } catch (error) {
                console.error('Error en eliminarSolicitudVacaciones:', error);
                alert('Error al eliminar la solicitud: ' + error.message);
            }
        }
    </script>
    
    <!-- Modal para subir documento PDF -->
    <div id="modal-subir-documento" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Subir Documento PDF</h3>
                <span class="close" onclick="cerrarModalSubirDocumento()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="form-subir-documento" enctype="multipart/form-data">
                    <input type="hidden" id="solicitud-id-hidden" name="solicitud_id">
                    
                    <div class="form-group">
                        <label for="archivo-pdf">Seleccionar archivo PDF:</label>
                        <input type="file" id="archivo-pdf" name="documento_pdf" accept=".pdf" required>
                        <small>Solo se permiten archivos PDF (máximo 10MB)</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" onclick="subirDocumentoPdf()" class="btn-primary">
                            <i class="fas fa-upload"></i> Subir Documento
                        </button>
                        <button type="button" onclick="cerrarModalSubirDocumento()" class="btn-secondary">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <style>
        /* Estilos para el modal */
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 0;
            border: none;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .modal-header {
            padding: 20px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            margin: 0;
            color: #333;
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input[type="file"] {
            width: 100%;
            padding: 8px;
            border: 2px dashed #ddd;
            border-radius: 4px;
            background-color: #f9f9f9;
        }
        
        .form-group small {
            color: #666;
            font-size: 12px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn-primary {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary:hover {
            background-color: #0056b3;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .btn-secondary:hover {
            background-color: #545b62;
        }
        
        /* Estilos para los nuevos botones */
        .btn-subir-documento {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-subir-documento:hover {
            background-color: #218838;
        }
        
        .btn-descargar-documento {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-descargar-documento:hover {
            background-color: #c82333;
        }
    </style>
</body>
</html>