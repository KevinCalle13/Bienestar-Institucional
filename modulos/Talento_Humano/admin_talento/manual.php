<?php
// Incluir configuración de base de datos
require_once 'config/db.php';

// Inicializar variables
$mensaje = '';
$tipo_mensaje = '';
$usuario_seleccionado = isset($_GET['usuario']) ? (int)$_GET['usuario'] : 0;
$busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';
$sucursal_seleccionada = isset($_GET['matriz']) ? $_GET['matriz'] : '';
$area_seleccionada = isset($_GET['campo']) ? $_GET['campo'] : '';

// Conectar a la base de datos
$conexion = conectarDB();

// Obtener sucursales para el filtro
function obtenerSucursales($conexion) {
    $sql = "SELECT id_sucursal, nombre FROM sucursal ORDER BY nombre";
    $result = $conexion->query($sql);
    
    $sucursales = [];
    while ($row = $result->fetch_assoc()) {
        $sucursales[$row['id_sucursal']] = $row['nombre'];
    }
    
    return $sucursales;
}

// Obtener áreas para el filtro
function obtenerAreas($conexion, $sucursal_id = null) {
    $areas = [];
    
    if ($sucursal_id) {
        // Si se proporciona un ID de sucursal, filtrar áreas por esa sucursal
        $sql = "SELECT id_area, nombre FROM area WHERE id_sucursal = ? ORDER BY nombre";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $sucursal_id);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        // Si no se proporciona sucursal, obtener áreas únicas por nombre
        $sql = "SELECT id_area, nombre FROM area GROUP BY nombre ORDER BY nombre";
        $result = $conexion->query($sql);
    }
    
    while ($row = $result->fetch_assoc()) {
        $areas[$row['id_area']] = $row['nombre'];
    }
    
    return $areas;
}

// Función para obtener usuarios según los filtros
function obtenerUsuarios($conexion, $sucursal = '', $area = '', $busqueda = '') {
    $where_clauses = [];
    $params = [];
    $types = '';
    
    if (!empty($sucursal)) {
        $where_clauses[] = "s.id_sucursal = ?";
        $params[] = $sucursal;
        $types .= 'i';
    }
    
    if (!empty($area)) {
        $where_clauses[] = "au.id_area = ?";
        $params[] = $area;
        $types .= 'i';
    }
    
    if (!empty($busqueda)) {
        $where_clauses[] = "(u.ci_pass LIKE ? OR u.primer_nombre LIKE ? OR u.primer_apellido LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
        $types .= 'sss';
    }
    
    $where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";
    
    $sql = "SELECT DISTINCT u.id_usuario, 
                  CONCAT(u.primer_apellido, ' ', COALESCE(u.segundo_apellido, ''), ', ', u.primer_nombre, ' ', COALESCE(u.segundo_nombre, '')) AS apellidos_nombres,
                  u.ci_pass,
                  s.nombre AS matriz,
                  a.nombre AS tipo_campo
           FROM usuario u
           LEFT JOIN area_usuario au ON u.id_usuario = au.id_usuario
           LEFT JOIN area a ON au.id_area = a.id_area
           LEFT JOIN sucursal s ON a.id_sucursal = s.id_sucursal
           $where_sql
           ORDER BY u.primer_apellido, u.primer_nombre";
    
    // Depuración de la consulta SQL en un archivo de registro
    $debug_info = "\nConsulta SQL: " . $sql . "\n";
    $debug_info .= "Parámetros: " . print_r($params, true) . "\n";
    $debug_info .= "Tipos: " . $types . "\n";
    file_put_contents('debug_manual.log', $debug_info, FILE_APPEND);
    
    $stmt = $conexion->prepare($sql);
    
    if ($stmt === false) {
        // Error en la preparación de la consulta
        echo "Error en la preparación de la consulta: " . $conexion->error;
        return [];
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        // Error en la ejecución de la consulta
        echo "Error en la ejecución de la consulta: " . $stmt->error;
        $stmt->close();
        return [];
    }
    
    $result = $stmt->get_result();
    
    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    
    $stmt->close();
    return $usuarios;
}

// Función para obtener datos completos de un usuario
function obtenerDatosUsuario($conexion, $id_usuario) {
    $sql = "SELECT u.*, 
                  s.nombre AS nombre_sucursal,
                  a.nombre AS nombre_area,
                  GROUP_CONCAT(DISTINCT c.cargo_coordinacion SEPARATOR ', ') AS cargos_nombres
           FROM usuario u
           LEFT JOIN area_usuario au ON u.id_usuario = au.id_usuario
           LEFT JOIN area a ON au.id_area = a.id_area
           LEFT JOIN sucursal s ON a.id_sucursal = s.id_sucursal
           LEFT JOIN usuario_cargos uc ON u.id_usuario = uc.id_usuario
           LEFT JOIN cargos c ON uc.id_cargo = c.id_cargos
           WHERE u.id_usuario = ?
           GROUP BY u.id_usuario";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Función para obtener los cargos de un usuario
function obtenerCargosUsuario($conexion, $id_usuario) {
    $sql = "SELECT c.id_cargos, c.cargo_coordinacion 
           FROM usuario_cargos uc 
           JOIN cargos c ON uc.id_cargo = c.id_cargos 
           WHERE uc.id_usuario = ?";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $cargos = [];
    while ($row = $result->fetch_assoc()) {
        $cargos[] = $row;
    }
    
    $stmt->close();
    return $cargos;
}

// Función para obtener manuales guardados de un usuario
function obtenerManualesUsuario($conexion, $id_usuario) {
    $sql = "SELECT m.*, 
                  CONCAT(u.primer_apellido, ' ', COALESCE(u.segundo_apellido, ''), ', ', u.primer_nombre, ' ', COALESCE(u.segundo_nombre, '')) AS nombre_usuario
           FROM manuales_usuario m 
           JOIN usuario u ON m.id_usuario = u.id_usuario 
           WHERE m.id_usuario = ?
           ORDER BY m.fecha_generacion DESC";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $manuales = [];
    while ($row = $result->fetch_assoc()) {
        $manuales[] = $row;
    }
    
    $stmt->close();
    return $manuales;
}

// Mapeo de cargos a palabras clave PHPWord para el manual personalizado
$cargos_phpword_mapping = [
    'Consejo de Regentes' => '${Consejo_de_Regentes}',
    'Asesoría Jurídica' => '${Asesoría Jurídica}',
    'Rectorado' => '${Rectorado}',
    'Comisión de Aseguramiento Interno de la Calidad' => '${Comisión de Aseguramiento Interno de la Calidad}',
    'Vicerrectorado Académico' => '${Vicerrectorado Académico}',
    'Vicerrectorado Administrativo y Financiero' => '${Vicerrectorado Administrativo y Financiero}',
    'Coordinación de Planificación Estratégica y Control de Gestión' => '${Coordinación de Planificación Estratégica y Control de Gestión}',
    'Secretarías Auxiliares' => '${Secretarías Auxiliares}',
    'Secretaría Girón' => '${Secretaría Girón}',
    'Coordinación de Marketing' => '${Coordinación de Marketing}',
    'Coordinación de Contabilidad' => '${Coordinación de Contabilidad}',
    'Coordinación Talento Humano' => '${Coordinación Talento Humano}',
    'Coordinador/a de Carrera' => '${Coordinador/a de Carrera}',
    'Biblioteca' => '${Biblioteca}',
    'Coordinador/a de Vinculación con la Sociedad' => '${Coordinador/a_de_Vinculación_con_la_Sociedad}',
    'Coordinación Seguimiento a Graduados' => '${Coordinación_Seguimiento_a_Graduados}',
    'Unidad de Integración Curricular' => '${Unidad de Integración Curricular}',
    'Coordinador/a de Bienestar Institucional' => '${Coordinador/a de Bienestar Institucional}',
    'Coordinador/a de Unidad de Investigación e Innovación' => '${Coordinador/a_de_Unidad_de_Investigación_e_Innovación}',
    'Coordinador de Marketing' => '${Coordinador_de_Marketing}',
    'Coordinación de Mantenimiento de Laboratorios y Recursos Tecnológicos' => '${Coordinación_de_Mantenimiento_de_Laboratorios_y_Recursos_Tecnológicos}',
    'Servicios Generales' => '${Servicios Generales}',
    'Consejo Académico Superior' => '${Consejo Académico Superior}',
    'Coordinación de Recursos e Infraestructura' => '${Coordinación de Recursos e Infraestructura}',
    'Coordinador de Contabilidad' => '${Coordinador de Contabilidad}',
    'Personal Académico (Docentes)' => '${Personal Académico (Docentes)}',
    'Coordinador/a Plataforma Virtual' => '${Coordinador/a Plataforma Virtual}',
    'Coordinación de Informática' => '${Coordinación de Informática}',
    'Coordinador de Gestión de Riesgos' => '${Coordinador_de_Gestión_de_Riesgos}',
    'Plataformas de Tecnología' => '${Plataformas de Tecnología}',
    'Mantenimiento de Redes' => '${Mantenimiento de Redes}',
    'Mantenimiento de Hardware y Software' => '${Mantenimiento de Hardware y Software}',
    'Coordinador/a Académica Extensión Girón' => '${Coordinador/a Académica Extensión Girón}',
    'Coordinador/a Administrativo Extensión Girón' => '${Coordinador/a Administrativo Extensión Girón}'
];

// Obtener datos para los filtros
$matrices = obtenerSucursales($conexion);
$areas = obtenerAreas($conexion, $sucursal_seleccionada);

// Obtener usuarios según los filtros aplicados
$usuarios = obtenerUsuarios($conexion, $sucursal_seleccionada, $area_seleccionada, $busqueda);

// Obtener datos del usuario seleccionado
$usuario_datos = $usuario_seleccionado ? obtenerDatosUsuario($conexion, $usuario_seleccionado) : null;

// Obtener cargos del usuario seleccionado
$cargos_usuario = $usuario_seleccionado ? obtenerCargosUsuario($conexion, $usuario_seleccionado) : [];

// Obtener manuales guardados del usuario seleccionado
$manuales_usuario = $usuario_seleccionado ? obtenerManualesUsuario($conexion, $usuario_seleccionado) : [];

// Título de la página
$titulo = "Manual de Funciones - Sistema de Gestión y Administración";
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .manual-container {
            margin-top: 20px;
        }
        .filtros-container {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .usuarios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .usuario-card {
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .usuario-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .usuario-card.seleccionado {
            border: 2px solid #007bff;
            background-color: #f0f7ff;
        }
        .usuario-info h3 {
            margin-top: 0;
            font-size: 16px;
            color: #333;
        }
        .cedula {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: normal;
        }
        .badge-sucursal {
            background-color: #e3f2fd;
            color: #0d47a1;
        }
        .badge-area {
            background-color: #e8f5e9;
            color: #1b5e20;
        }
        .manual-section {
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .manual-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .btn-download {
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-primary:hover {
            background-color: #0069d9;
        }
        .btn-success {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-success:hover {
            background-color: #218838;
        }
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background-color: #e0a800;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .manual-guardado-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
        }
        .manual-acciones {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
    <!-- Cabecera y menú de navegación -->
    <header>
        <div class="logo-container">
            <a href="index.php">
                <img src="images/logoinan.png" alt="Logo INAN" class="logo">
            </a>
            <h1>Sistema de Gestión y Administración - Talento Humano</h1>
        </div>
        <nav>
            <div class="menu-toggle">
    
            </div>
            <ul class="menu">
                <li><a href="usuarios.php">USUARIOS</a></li>
                <li><a href="perfiles.php">PERFILES</a></li>
                <li><a href="sucursales.php">SUCURSALES</a></li>
                <li><a href="contratos_nuevo.php">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="evaluacion_docente.php">EVALUACIÓN DOCENTE</a></li>
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="manual.php" class="active">MANUAL DE FUNCIONES</a></li>
            </ul>
        </nav>
    </header>

    <!-- Contenido principal -->
    <main>
        <div class="manual-container">
            <h2><i class="fas fa-book"></i> Manual de Funciones</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>
            
            <!-- Filtros -->
            <div class="filtros-container">
                <h3><i class="fas fa-filter"></i> Filtrar Usuarios</h3>
                <form method="GET" action="manual.php">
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
                                <a href="manual.php" style="margin-left: 10px; color: #666; text-decoration: none;">✕ Limpiar filtros</a>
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
            
            <!-- Sección de manual de funciones -->
            <?php if (!empty($usuario_datos)): ?>
                <div class="manual-section">
                    <h3><i class="fas fa-user"></i> Usuario Seleccionado</h3>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div class="form-group">
                                <label>Nombres:</label>
                                <input type="text" value="<?php echo htmlspecialchars(trim($usuario_datos['primer_nombre'] . ' ' . $usuario_datos['segundo_nombre'])); ?>" readonly style="background-color: #f8f9fa;">
                            </div>
                            
                            <div class="form-group">
                                <label>Apellidos:</label>
                                <input type="text" value="<?php echo htmlspecialchars(trim($usuario_datos['primer_apellido'] . ' ' . $usuario_datos['segundo_apellido'])); ?>" readonly style="background-color: #f8f9fa;">
                            </div>
                            
                            <div class="form-group">
                                <label>CI/PASS:</label>
                                <input type="text" value="<?php echo htmlspecialchars($usuario_datos['ci_pass']); ?>" readonly style="background-color: #f8f9fa;">
                            </div>
                            
                            <div class="form-group">
                                <label>Actividad:</label>
                                <input type="text" value="<?php echo htmlspecialchars($usuario_datos['nombre_area'] ?? 'No especificado'); ?>" readonly style="background-color: #f8f9fa;">
                            </div>
                            
                            <div class="form-group">
                                <label>Actividad Sectorial:</label>
                                <input type="text" value="<?php echo htmlspecialchars($usuario_datos['ubicacion_trabajo'] ?? 'No especificado'); ?>" readonly style="background-color: #f8f9fa;">
                            </div>
                            
                            <div class="form-group">
                                <label>Cargo(s):</label>
                                <input type="text" value="<?php echo htmlspecialchars($usuario_datos['cargos_nombres'] ?? 'No especificado'); ?>" readonly style="background-color: #f8f9fa;">
                            </div>
                        </div>
                    </div>
                    
                    <h3><i class="fas fa-file-alt"></i> Opciones de Manual de Funciones</h3>
                    <div class="manual-buttons">
                        <a href="generar_manual.php?tipo=completo&id_usuario=<?php echo $usuario_datos['id_usuario']; ?>" class="btn-download btn-primary">
                            <i class="fas fa-download"></i> Descargar Manual Completo
                        </a>
                        
                        <a href="generar_manual.php?tipo=personalizado&id_usuario=<?php echo $usuario_datos['id_usuario']; ?>" class="btn-download btn-success">
                            <i class="fas fa-file-word"></i> Descargar Manual por Cargo(s)
                        </a>
                    </div>
                    

                    
                    <!-- Sección de Manuales Guardados -->
                    <div class="manuales-guardados-section" style="margin-top: 30px;">
                        <h4><i class="fas fa-folder-open"></i> Manuales Guardados</h4>
                        <div id="manuales-guardados-container">
                            <?php if (!empty($manuales_usuario)): ?>
                                <?php foreach ($manuales_usuario as $manual): ?>
                                    <div class="manual-guardado-item">
                                        <div class="manual-info">
                                            <strong><?php echo htmlspecialchars($manual['nombre_archivo']); ?></strong><br>
                                            <small>Generado el: <?php echo date('d/m/Y H:i', strtotime($manual['fecha_generacion'])); ?></small>
                                        </div>
                                        <div class="manual-acciones">
                                            <a href="descargar_manual.php?id=<?php echo $manual['id']; ?>" class="btn-primary">
                                                <i class="fas fa-download"></i> Descargar
                                            </a>
                                            <button onclick="eliminarManual(<?php echo $manual['id']; ?>)" class="btn-danger">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="text-align: center; color: #666; padding: 20px;">
                                    <i class="fas fa-info-circle"></i> No hay manuales guardados para este usuario
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Pie de página -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Sistema de Gestión y Administración - Talento Humano</p>
    </footer>

    <!-- Scripts -->
    <script>
        function seleccionarUsuario(idUsuario) {
            // Construir URL con parámetros actuales
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('usuario', idUsuario);
            
            // Redirigir con el usuario seleccionado
            window.location.href = 'manual.php?' + urlParams.toString();
        }
        
        function eliminarManual(idManual) {
            if (confirm('¿Está seguro de que desea eliminar este manual?')) {
                fetch('gestionar_manuales.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'accion=eliminar_manual&id_manual=' + idManual
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Manual eliminado exitosamente');
                        // Recargar la página para actualizar la lista
                        window.location.reload();
                    } else {
                        alert('Error al eliminar manual: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al eliminar manual');
                });
            }
        }
    </script>
</body>
</html>