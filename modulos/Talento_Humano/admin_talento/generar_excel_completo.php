<?php
/**
 * Generar documento Excel completo con información de todos los usuarios
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Inicializar variables
$usuarios = [];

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

// Función para obtener todos los usuarios (igual que en perfiles.php)
function obtenerUsuarios($conexion, $sucursal_filtro = '', $area_filtro = '', $busqueda = '') {
    $usuarios = [];
    
    // Consulta para obtener usuarios con su sucursal y área
    $sql = "SELECT u.*, 
                   s.nombre as nombre_sucursal,
                   a.nombre as nombre_area,
                   a.id_area,
                   s.id_sucursal,
                   au.numero,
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
        // Modificación: Usar JOIN con la tabla area para obtener todas las áreas de la sucursal
        // y luego mostrar todos los usuarios, incluso si no están asignados a un área específica
        $sql = "SELECT u.*, 
                   s.nombre as nombre_sucursal,
                   a.nombre as nombre_area,
                   a.id_area,
                   s.id_sucursal,
                   au.numero,
                   CONCAT(COALESCE(u.primer_apellido, ''), ' ', COALESCE(u.segundo_apellido, ''), ', ', COALESCE(u.primer_nombre, ''), ' ', COALESCE(u.segundo_nombre, '')) as apellidos_nombres 
            FROM usuario u
            CROSS JOIN sucursal s 
            LEFT JOIN area a ON s.id_sucursal = a.id_sucursal
            LEFT JOIN area_usuario au ON (u.id_usuario = au.id_usuario AND au.id_area = a.id_area)
            WHERE s.id_sucursal = '$sucursal_filtro'";
        
        // Agregar filtro de búsqueda si existe
        if (!empty($busqueda)) {
            $sql .= " AND (u.ci_pass LIKE '%$busqueda%' OR u.primer_nombre LIKE '%$busqueda%' OR u.primer_apellido LIKE '%$busqueda%')";
        }
        
        // Si también hay filtro de área, agregarlo
        if (!empty($area_filtro)) {
            $sql .= " AND a.id_area = '$area_filtro'";
        }
    }
    // Filtrar por área si se especifica (y no hay filtro de sucursal)
    else if (!empty($area_filtro)) {
        $where_conditions[] = "a.id_area = '$area_filtro'";
        if (!empty($where_conditions)) {
            $sql .= " WHERE " . implode(' AND ', $where_conditions);
        }
    }
    // Si no hay filtros específicos de sucursal o área, pero sí hay otros filtros
    else if (!empty($where_conditions)) {
        $sql .= " WHERE " . implode(' AND ', $where_conditions);
    }
    
    $sql .= " ORDER BY u.primer_apellido ASC, u.primer_nombre ASC";
    
    $resultado = $conexion->query($sql);
    if ($resultado && $resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            // Limpiar espacios extra en apellidos_nombres
            $fila['apellidos_nombres'] = trim(preg_replace('/\s+/', ' ', $fila['apellidos_nombres']));
            
            // Agregar campos para compatibilidad con el código existente
            $fila['matriz'] = $fila['nombre_sucursal'] ?? 'No asignada';
            $fila['tipo_campo'] = $fila['nombre_area'] ?? 'No asignada';
            
            // Obtener cargos del usuario
            $cargos_sql = "SELECT c.nombre_cargo 
                          FROM usuario_cargos uc 
                          JOIN cargos c ON uc.id_cargo = c.id_cargo 
                          WHERE uc.id_usuario = " . $fila['id_usuario'];
            $cargos_result = $conexion->query($cargos_sql);
            
            $cargos_nombres = [];
            
            if ($cargos_result && $cargos_result->num_rows > 0) {
                while ($cargo = $cargos_result->fetch_assoc()) {
                    $cargos_nombres[] = $cargo['nombre_cargo'];
                }
            }
            
            $fila['cargo'] = !empty($cargos_nombres) ? implode(', ', $cargos_nombres) : 'No especificado';
            
            $usuarios[] = $fila;
        }
    }
    
    return $usuarios;
}

// Obtener todos los usuarios
$usuarios = obtenerUsuarios($conexion);
$conexion->close();

// Verificar si hay usuarios
if (empty($usuarios)) {
    die('No se encontraron usuarios en el sistema');
}

// Configurar headers para descarga de Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Reporte_Completo_Personal_' . date('Y-m-d') . '.xls"');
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
echo '.campo-admin { background-color: #e3f2fd; }';
echo '.campo-docente { background-color: #f3e5f5; }';
echo '.campo-facturacion { background-color: #e8f5e8; }';
echo '</style>';
echo '</head>';
echo '<body>';

// Encabezado con logo y título
echo '<div class="logo-section">';
echo '<h1>INSTITUTO SUPERIOR TECNOLÓGICO INAN</h1>';
echo '<h2>INTEGRACIÓN ANDINA</h2>';
echo '</div>';

echo '<div class="title">REPORTE COMPLETO DE PERSONAL</div>';
echo '<div class="subtitle">Período: Septiembre 2024 - Febrero 2025</div>';
echo '<div class="subtitle">Fecha de generación: ' . date('d/m/Y H:i:s') . '</div>';
echo '<div class="subtitle">Total de registros: ' . count($usuarios) . '</div>';

echo '<br><br>';

// Tabla de datos
echo '<table>';

// Encabezados
echo '<tr>';
echo '<td class="header">CAMPO</td>';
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
echo '<td class="header">TECNOLOGIADO</td>';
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
    // Determinar clase CSS según el área
    $clase_campo = '';
    switch ($usuario['nombre_area']) {
        case 'Administración':
            $clase_campo = 'campo-admin';
            break;
        case 'Docentes':
            $clase_campo = 'campo-docente';
            break;
        case 'Facturación':
            $clase_campo = 'campo-facturacion';
            break;
        default:
            $clase_campo = 'campo-admin';
            break;
    }
    
    echo '<tr class="' . $clase_campo . '">';
    echo '<td class="data">' . htmlspecialchars($usuario['tipo_campo']) . '</td>';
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
    echo '<td class="data">' . htmlspecialchars($usuario['tecnologiado'] ?? '') . '</td>';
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

// Resumen por campo
echo '<br><br>';
echo '<h3>RESUMEN POR CAMPO</h3>';
echo '<table style="width: 50%;">';
echo '<tr>';
echo '<td class="header">CAMPO</td>';
echo '<td class="header">CANTIDAD</td>';
echo '</tr>';

$resumen = [];
foreach ($usuarios as $usuario) {
    $campo = $usuario['tipo_campo'];
    if (!isset($resumen[$campo])) {
        $resumen[$campo] = 0;
    }
    $resumen[$campo]++;
}

foreach ($resumen as $campo => $cantidad) {
    echo '<tr>';
    echo '<td class="data">' . htmlspecialchars($campo) . '</td>';
    echo '<td class="data">' . $cantidad . '</td>';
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