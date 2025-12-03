<?php
// Incluir configuración de base de datos y librería PhpWord
require_once 'config/db.php';
require_once 'vendor/autoload.php'; // Asumiendo que PhpWord está instalado vía Composer

// Importar clases necesarias de PhpOffice/PhpWord
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

// Asegurarse de que la extensión ZipArchive esté disponible
if (!class_exists('ZipArchive')) {
    die('La extensión ZipArchive no está disponible. Por favor, habilítela en su configuración de PHP.');
}

// Conectar a la base de datos
$conexion = conectarDB();

// Verificar parámetros requeridos
if (!isset($_GET['tipo']) || !isset($_GET['id_usuario'])) {
    die('Parámetros insuficientes');
}

$tipo = $_GET['tipo']; // 'completo' o 'personalizado'
$id_usuario = (int)$_GET['id_usuario'];

// Obtener datos del usuario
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
    if ($stmt === false) {
        die('Error en la preparación de la consulta: ' . $conexion->error);
    }
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Obtener los cargos de un usuario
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

// Función para guardar el manual generado
function guardarManualGenerado($conexion, $id_usuario, $nombre_archivo, $ruta_archivo) {
    // Verificar si existe la tabla manuales_usuario
    $sql = "SHOW TABLES LIKE 'manuales_usuario'";
    $result = $conexion->query($sql);
    
    if ($result->num_rows == 0) {
        // La tabla no existe, crearla
        $sql = "CREATE TABLE manuales_usuario (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT(11) NOT NULL,
                fecha_generacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                nombre_archivo VARCHAR(255) NOT NULL,
                ruta_archivo VARCHAR(255) NOT NULL,
                FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        
        if (!$conexion->query($sql)) {
            return false;
        }
    } else {
        // Verificar si la columna ruta_archivo existe
        $sql = "SHOW COLUMNS FROM manuales_usuario LIKE 'ruta_archivo'";
        $result = $conexion->query($sql);
        
        if ($result->num_rows == 0) {
            // La columna no existe, agregarla
            $sql = "ALTER TABLE manuales_usuario ADD COLUMN ruta_archivo VARCHAR(255) NOT NULL AFTER nombre_archivo";
            if (!$conexion->query($sql)) {
                die('Error al agregar la columna ruta_archivo: ' . $conexion->error);
            }
        }
    }
    
    // Insertar el registro del manual
    $sql = "INSERT INTO manuales_usuario (id_usuario, nombre_archivo, ruta_archivo) VALUES (?, ?, ?)";
    $stmt = $conexion->prepare($sql);
    
    if ($stmt === false) {
        // Error en la preparación de la consulta
        die('Error en la preparación de la consulta: ' . $conexion->error);
    }
    
    $stmt->bind_param("iss", $id_usuario, $nombre_archivo, $ruta_archivo);
    
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

// Obtener datos del usuario
$usuario = obtenerDatosUsuario($conexion, $id_usuario);

if (!$usuario) {
    die('Usuario no encontrado');
}

// Obtener cargos del usuario
$cargos = obtenerCargosUsuario($conexion, $id_usuario);

// Definir rutas de archivos
$manual_completo_path = __DIR__ . '/manual de funciones/MANUAL_DE_FUNCIONES.docx';
$manual_template_path = __DIR__ . '/manual de funciones/MANUAL_DE_FUNCIONES_TEMPLATE.docx';

// Verificar que los archivos existen
if (!file_exists($manual_completo_path) || !file_exists($manual_template_path)) {
    die('Los archivos de manual no se encuentran en la ubicación esperada');
}

// Crear directorio para manuales generados si no existe
$manuales_dir = __DIR__ . '/manuales_generados';
if (!file_exists($manuales_dir)) {
    mkdir($manuales_dir, 0777, true);
}

// Nombre para el archivo generado
$nombre_usuario = trim($usuario['primer_apellido'] . ' ' . $usuario['primer_nombre']);
$timestamp = date('Ymd_His');
$nombre_archivo = "Manual_" . ($tipo == 'completo' ? 'Completo' : 'Personalizado') . "_" . $nombre_usuario . "_" . $timestamp . ".docx";
$ruta_archivo = $manuales_dir . '/' . $nombre_archivo;

// Procesar según el tipo de manual solicitado
if ($tipo == 'completo') {
    // Para el manual completo, simplemente descargamos el archivo original sin guardarlo
    // Descargar el archivo directamente sin copiarlo
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="Manual_Completo_' . $nombre_usuario . '_' . $timestamp . '.docx"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($manual_completo_path));
    readfile($manual_completo_path);
    exit;
} else {
    // Para el manual personalizado, procesamos el template según los cargos del usuario
    try {
        // Cargar el template como un archivo temporal para manipularlo con ZipArchive
        $tempFile = tempnam(sys_get_temp_dir(), 'docx');
        copy($manual_template_path, $tempFile);
        
        // Abrir el archivo como un ZIP
         $zip = new ZipArchive();
         if ($zip->open($tempFile) === TRUE) {
             // Leer el contenido del documento XML
             $content = $zip->getFromName('word/document.xml');
             
             // Determinar qué secciones mantener basado en los cargos del usuario
             $mantenerSecciones = [];
             $mantenerSecciones[] = 'introduccion'; // Siempre incluir la introducción
             
             // Incluir secciones específicas de los cargos del usuario
             foreach ($cargos as $cargo) {
                 $mantenerSecciones[] = $cargo['cargo_coordinacion'];
             }
             
             $mantenerSecciones[] = 'firmas'; // Siempre incluir las firmas
             
             // Escribir en el log las secciones que se mantendrán
             $debug_file = fopen('debug_manual.log', 'w');
             fwrite($debug_file, "Secciones a mantener: " . implode(", ", $mantenerSecciones) . "\n");
             
             // Eliminar las secciones que no corresponden a los cargos del usuario
             // Buscar todas las secciones marcadas con ${seccion}
             preg_match_all('/\$\{([^}]+)\}/U', $content, $matches);
             
             // Escribir en el log las secciones encontradas
             if (isset($matches[1]) && !empty($matches[1])) {
                 fwrite($debug_file, "Secciones encontradas: " . implode(", ", $matches[1]) . "\n");
                 
                 // Tratamiento especial para la introducción
                 // Buscar la posición de la introducción y del Consejo de Regentes
                 $pos_intro = strpos($content, '${introduccion}');
                 $pos_consejo = strpos($content, '${Consejo de Regentes}');
                 
                 fwrite($debug_file, "Posición de \${introduccion}: " . ($pos_intro === false ? 'No encontrado' : $pos_intro) . "\n");
                 fwrite($debug_file, "Posición de \${Consejo de Regentes}: " . ($pos_consejo === false ? 'No encontrado' : $pos_consejo) . "\n");
                 
                 // Solución directa para asegurar que la introducción esté antes del Consejo de Regentes
                 // Buscar la posición exacta de los marcadores
                 $pos_intro_marker = strpos($content, '${introduccion}');
                 $pos_consejo_marker = strpos($content, '${Consejo de Regentes}');
                 
                 fwrite($debug_file, "ANÁLISIS DE MARCADORES:\n");
                 fwrite($debug_file, "Posición de \${introduccion}: " . ($pos_intro_marker === false ? 'No encontrado' : $pos_intro_marker) . "\n");
                 fwrite($debug_file, "Posición de \${Consejo de Regentes}: " . ($pos_consejo_marker === false ? 'No encontrado' : $pos_consejo_marker) . "\n");
                 
                 // Buscar los marcadores de manera más precisa
                 $content_dump = substr($content, 0, 1000); // Primeros 1000 caracteres para análisis
                 fwrite($debug_file, "Primeros 1000 caracteres del documento:\n" . $content_dump . "\n\n");
                 
                 // Extraer la información del usuario para la introducción
                 $introduccion = "INTRODUCCIÓN\n\n";
                 $introduccion .= "El presente Manual de Funciones ha sido elaborado específicamente para el cargo de ";
                 
                 // Depurar información del usuario
                 fwrite($debug_file, "Información del usuario para la introducción:\n");
                 fwrite($debug_file, "ID Usuario: " . $usuario['id_usuario'] . "\n");
                 fwrite($debug_file, "Cargo: " . (isset($usuario['cargos_nombres']) ? $usuario['cargos_nombres'] : 'No disponible') . "\n");
                 fwrite($debug_file, "Nombre: " . (isset($usuario['primer_nombre']) ? $usuario['primer_nombre'] : 'No disponible') . "\n");
                 fwrite($debug_file, "Apellido: " . (isset($usuario['primer_apellido']) ? $usuario['primer_apellido'] : 'No disponible') . "\n");
                 
                 // Usar valores predeterminados si los campos no están disponibles
                 $cargo = isset($usuario['cargos_nombres']) ? $usuario['cargos_nombres'] : 'No especificado';
                 $nombre = isset($usuario['primer_nombre']) ? $usuario['primer_nombre'] : 'No especificado';
                 $apellido = isset($usuario['primer_apellido']) ? $usuario['primer_apellido'] : 'No especificado';
                 
                 $introduccion .= $cargo . ", desempeñado actualmente por " . $nombre . " " . $apellido . ".\n\n";
                 $introduccion .= "Este documento detalla las responsabilidades, funciones y competencias requeridas para el correcto desempeño de este puesto dentro de nuestra institución.\n\n";
                 
                 fwrite($debug_file, "Introducción generada:\n" . $introduccion . "\n");
                 
                 // Eliminar los marcadores existentes
                 if ($pos_intro_marker !== false) {
                     $content = str_replace('${introduccion}', '', $content);
                     fwrite($debug_file, "Marcador de introducción eliminado\n");
                 }
                 
                 if ($pos_consejo_marker !== false) {
                     // Insertar la introducción justo antes del marcador de Consejo de Regentes
                     $content_before = substr($content, 0, $pos_consejo_marker);
                     $content_after = substr($content, $pos_consejo_marker);
                     
                     // Eliminar el marcador de Consejo de Regentes del contenido posterior
                     $content_after = str_replace('${Consejo de Regentes}', '', $content_after);
                     
                     // Reconstruir el contenido con la introducción insertada antes del Consejo de Regentes
                     $content = $content_before . $introduccion . $content_after;
                     
                     fwrite($debug_file, "Introducción insertada antes del Consejo de Regentes\n");
                 } else {
                     fwrite($debug_file, "Marcador de Consejo de Regentes no encontrado, no se pudo insertar la introducción\n");
                 }
                 
                 // Procesar el resto de las secciones
                 foreach ($matches[1] as $seccion) {
                     // Saltamos la introducción y el Consejo de Regentes porque ya los procesamos
                     if ($seccion == 'introduccion' || $seccion == 'Consejo de Regentes') {
                         continue;
                     } else if (!in_array($seccion, $mantenerSecciones)) {
                         // Eliminar la sección completa
                         $pattern = '/\$\{' . preg_quote($seccion, '/') . '\}.*?(?=\$\{|$)/s';
                         $content = preg_replace($pattern, '', $content);
                         fwrite($debug_file, "Eliminando sección completa: " . $seccion . "\n");
                     } else {
                         // Mantener la sección pero eliminar solo el marcador
                         $content = str_replace('${' . $seccion . '}', '', $content);
                         fwrite($debug_file, "Manteniendo sección y eliminando marcador: " . $seccion . "\n");
                     }
                 }
             }
             
             // Ya no añadimos la información del usuario al principio del documento
             // La introducción ya está incluida en el documento porque está en mantenerSecciones
             // y el marcador ${introduccion} ya fue eliminado en el bucle anterior
             
             // Cerrar el archivo de depuración
             fclose($debug_file);
             
             // Guardar el contenido modificado
             $zip->addFromString('word/document.xml', $content);
             $zip->close();
             
             // Copiar el archivo temporal al destino final
             copy($tempFile, $ruta_archivo);
             unlink($tempFile); // Eliminar el archivo temporal
         } else {
             throw new Exception('No se pudo abrir el archivo de plantilla como ZIP');
         }
        
        // Guardar registro en la base de datos
        guardarManualGenerado($conexion, $id_usuario, $nombre_archivo, $ruta_archivo);
        
        // Descargar el archivo
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($ruta_archivo) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($ruta_archivo));
        readfile($ruta_archivo);
        exit;
    } catch (Exception $e) {
        die('Error al generar el manual personalizado: ' . $e->getMessage());
    }
}
?>