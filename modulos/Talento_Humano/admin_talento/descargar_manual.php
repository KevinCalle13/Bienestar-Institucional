<?php
// Incluir configuración de base de datos
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Verificar si se proporcionó un ID de manual
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('ID de manual no proporcionado');
}

$id_manual = (int)$_GET['id'];

// Obtener información del manual
$sql = "SELECT * FROM manuales_usuario WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_manual);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Manual no encontrado');
}

$manual = $result->fetch_assoc();
$ruta_archivo = $manual['ruta_archivo'];
$nombre_archivo = $manual['nombre_archivo'];

// Verificar que el archivo existe
if (!file_exists($ruta_archivo)) {
    die('El archivo del manual no se encuentra en el servidor');
}

// Configurar cabeceras para la descarga
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($ruta_archivo));

// Leer y enviar el archivo
readfile($ruta_archivo);
exit;
?>