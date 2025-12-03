<?php
/**
 * Generar documento Excel con información de usuarios filtrados
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Obtener parámetros de filtro
$campo_seleccionado = isset($_GET['campo']) ? $_GET['campo'] : '';
$matriz_seleccionada = isset($_GET['matriz']) ? $_GET['matriz'] : '';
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
}

// Obtener áreas dinámicamente de la base de datos
$areas = [];
$areas_result = $conexion->query("SELECT id_area, nombre FROM area ORDER BY nombre");
if ($areas_result) {
    while ($row = $areas_result->fetch_assoc()) {
        $areas[$row['id_area']] = $row['nombre'];
    }
}

// Función para obtener usuarios filtrados (igual que en perfiles.php)
function obtenerUsuarios($conexion, $sucursal_filtro = '', $area_filtro = '', $busqueda = '') {
    $usuarios = [];
    
    // Consulta para obtener usuarios con su sucursal y área (usando LEFT JOIN como en perfiles.php)
    $sql = "SELECT u.*, 
                   s.nombre as nombre_sucursal,
                   a.nombre as nombre_area,
                   a.id_area,
                   s.id_sucursal,
                   au.numero,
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
            
            // Obtener los cargos del usuario
            $sql_cargos = "SELECT c.cargo_coordinacion as nombre 
                           FROM usuario_cargos uc 
                           INNER JOIN cargos c ON uc.id_cargo = c.id_cargos 
                           WHERE uc.id_usuario = ?";
            $stmt_cargos = $conexion->prepare($sql_cargos);
            if ($stmt_cargos) {
                $stmt_cargos->bind_param("i", $fila['id_usuario']);
                $stmt_cargos->execute();
                $resultado_cargos = $stmt_cargos->get_result();
                
                $cargos_nombres = [];
                while ($cargo = $resultado_cargos->fetch_assoc()) {
                    $cargos_nombres[] = $cargo['nombre'];
                }
                $stmt_cargos->close();
            } else {
                $cargos_nombres = [];
            }
            
            $fila['cargo'] = !empty($cargos_nombres) ? implode(', ', $cargos_nombres) : 'No especificado';
            
            $usuarios[] = $fila;
        }
    }
    
    return $usuarios;
}

// Obtener usuarios filtrados
$usuarios = obtenerUsuarios($conexion, $matriz_seleccionada, $campo_seleccionado, $busqueda);
$conexion->close();

// Verificar si hay usuarios
if (empty($usuarios)) {
    die('No se encontraron usuarios con los filtros seleccionados');
}

// Generar nombre de archivo dinámico
$nombre_archivo = 'Reporte';
if (!empty($matriz_seleccionada)) {
    $nombre_archivo .= '_' . str_replace(' ', '_', $matriz_seleccionada);
}
if (!empty($campo_seleccionado)) {
    $nombre_archivo .= '_' . str_replace(' ', '_', $campo_seleccionado);
}
if (!empty($busqueda)) {
    $nombre_archivo .= '_Busqueda';
}
$nombre_archivo .= '_' . date('Y-m-d') . '.xls';

// Configurar headers para descarga de Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="' . $nombre_archivo . '"');
header('Cache-Control: max-age=0');

// Crear contenido HTML para Excel con estilos mejorados
echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head>';
echo '<meta charset="UTF-8">';
echo '<style>';
echo 'table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }';
echo '.header { background-color: #4472C4; color: white; font-weight: bold; text-align: center; padding: 8px; border: 1px solid #000; }';
echo '.data { border: 1px solid #000; padding: 5px; text-align: left; }';
echo '.title { font-size: 18px; font-weight: bold; text-align: center; margin: 20px 0; }';
echo '.subtitle { font-size: 14px; text-align: center; margin: 10px 0; color: #666; }';
echo '.logo-section { text-align: center; margin: 20px 0; }';
echo '</style>';
echo '</head>';
echo '<body>';

// Encabezado con logo y título
echo '<div class="logo-section">';
echo '<div style="position: relative; text-align: center; padding: 20px;">';
echo '<h1 style="margin: 0; font-size: 24px; color: #2c5aa0;">INSTITUTO SUPERIOR TECNOLÓGICO INAN</h1>';
echo '<h2 style="margin: 5px 0 0 0; font-size: 18px; color: #2c5aa0;">INTEGRACIÓN ANDINA</h2>';

// Intentar cargar el logo
$logo_path = __DIR__ . '/images/logoinan.png';
if (file_exists($logo_path)) {
    $logo_data = base64_encode(file_get_contents($logo_path));
    echo '<div style="position: absolute; top: 10px; right: 10px; width: 80px; height: 80px;">';
    echo '<img src="data:image/png;base64,' . $logo_data . '" style="width: 100%; height: 100%; object-fit: contain;" alt="Logo INAN" />';
    echo '</div>';
} else {
    echo '<div style="position: absolute; top: 10px; right: 10px; width: 80px; height: 80px; border: 2px solid #2c5aa0; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #2c5aa0;">LOGO INAN</div>';
}

echo '</div>';
echo '</div>';

// Generar título dinámico
$titulo_reporte = 'REPORTE DE PERSONAL';
if (!empty($matriz_seleccionada) && !empty($campo_seleccionado)) {
    $titulo_reporte .= ' - ' . strtoupper($matrices[$matriz_seleccionada] ?? $matriz_seleccionada) . ' - ' . strtoupper($areas[$campo_seleccionado] ?? $campo_seleccionado);
} elseif (!empty($matriz_seleccionada)) {
    $titulo_reporte .= ' - SUCURSAL ' . strtoupper($matrices[$matriz_seleccionada] ?? $matriz_seleccionada);
} elseif (!empty($campo_seleccionado)) {
    $titulo_reporte .= ' - ÁREA ' . strtoupper($areas[$campo_seleccionado] ?? $campo_seleccionado);
}
if (!empty($busqueda)) {
    $titulo_reporte .= ' - BÚSQUEDA: "' . strtoupper($busqueda) . '"';
}

echo '<div class="title">' . $titulo_reporte . '</div>';
echo '<div class="subtitle">Período: Septiembre 2024 - Febrero 2025</div>';
echo '<div class="subtitle">Fecha de generación: ' . date('d/m/Y H:i:s') . '</div>';
echo '<div class="subtitle">Total de registros: ' . count($usuarios) . '</div>';

echo '<br><br>';

// Tabla de datos
echo '<table>';

// Encabezados
echo '<tr>';
echo '<td class="header">SUCURSAL</td>';
echo '<td class="header">ÁREA</td>';
echo '<td class="header">N°</td>';
echo '<td class="header">APELLIDOS Y NOMBRES</td>';
echo '<td class="header">CI/PASS</td>';
echo '<td class="header">EMAIL</td>';
echo '<td class="header">CELULAR</td>';
echo '<td class="header">TELÉFONO FIJO</td>';
echo '<td class="header">DIRECCIÓN</td>';
echo '<td class="header">CIUDAD</td>';
echo '<td class="header">PROVINCIA</td>';
echo '<td class="header">FECHA NACIMIENTO</td>';
echo '<td class="header">ESTADO CIVIL</td>';
echo '<td class="header">NACIONALIDAD</td>';
echo '<td class="header">TERCER NIVEL</td>';
echo '<td class="header">MAESTRÍA</td>';
echo '<td class="header">DOCTORADO</td>';
echo '<td class="header">TECNOLOGADO</td>';
echo '<td class="header">% DISCAPACIDAD</td>';
echo '<td class="header">TIPO DISCAPACIDAD</td>';
echo '<td class="header">NÚMERO CONADIS</td>';
echo '<td class="header">NÚMERO CONTRATO</td>';
echo '<td class="header">TIPO CONTRATO</td>';
echo '<td class="header">FECHA CONTRATO</td>';
echo '<td class="header">RELACIÓN IESS</td>';
echo '<td class="header">ACTIVIDAD</td>';
echo '<td class="header">ACTIVIDAD SECTORIAL</td>';
echo '<td class="header">TIEMPO DEDICACIÓN</td>';
echo '<td class="header">SUELDO</td>';
echo '<td class="header">PERIODO ACADÉMICO</td>';
echo '<td class="header">UBICACIÓN TRABAJO</td>';
echo '<td class="header">CARGO</td>';
echo '<td class="header">ESTADO</td>';
echo '</tr>';

// Datos de usuarios
foreach ($usuarios as $usuario) {
    echo '<tr>';
    echo '<td class="data">' . htmlspecialchars($usuario['matriz'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['tipo_campo'] ?? '') . '</td>';
    echo '<td class="data">' . (isset($usuario['numero']) ? $usuario['numero'] : '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['apellidos_nombres'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['ci_pass'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['email'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['celular'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['telefono_fijo'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['direccion'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['ciudad'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['provincia'] ?? '') . '</td>';
    echo '<td class="data">' . (isset($usuario['fecha_nacimiento']) && !empty($usuario['fecha_nacimiento']) ? date('d/m/Y', strtotime($usuario['fecha_nacimiento'])) : '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['estado_civil'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['nacionalidad'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['tercer_nivel'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['maestria'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['doctorado'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['tecnologado'] ?? '') . '</td>';
    echo '<td class="data">' . (isset($usuario['porcentaje_discapacidad']) && !empty($usuario['porcentaje_discapacidad']) ? $usuario['porcentaje_discapacidad'] . '%' : '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['tipo_discapacidad'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['numero_conadis'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['numero_contrato_trabajo'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['tipo_contrato'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['fecha_contrato'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['relacion_iess'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['actividad'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['actividad_sectorial'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['tiempo_dedicacion'] ?? '') . '</td>';
    echo '<td class="data">' . (isset($usuario['sueldo']) && !empty($usuario['sueldo']) ? '$' . number_format($usuario['sueldo'], 2) : '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['periodo_academico'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['ubicacion_trabajo'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['cargo'] ?? '') . '</td>';
    echo '<td class="data">' . htmlspecialchars($usuario['estado'] ?? '') . '</td>';
    echo '</tr>';
}

echo '</table>';

// Pie de página
echo '<br><br>';
echo '<div class="subtitle">Documento generado automáticamente por el Sistema de Gestión y Administración - Talento Humano</div>';
echo '<div class="subtitle">Instituto Superior Tecnológico INAN - Integración Andina</div>';

echo '</body>';
echo '</html>';
?>