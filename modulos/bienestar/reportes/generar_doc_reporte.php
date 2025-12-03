<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once 'config.php';

if (!isset($_GET['id'])) {
    header('Location: admin.php');
    exit;
}

$reporte_id = $_GET['id'];

// Obtener detalles del reporte
$sql = "SELECT r.*, 
        CASE 
            WHEN r.estudiante LIKE 'ANON_%' THEN 'Anónimo'
            ELSE u.nombre_usuario 
        END as nombre_estudiante,
        resp.nombre as nombre_responsable
        FROM reportes r
        LEFT JOIN usuarios u ON r.estudiante = CAST(u.id AS CHAR) COLLATE utf8mb4_unicode_ci
        LEFT JOIN responsables_reportes resp ON r.responsable_id = resp.id AND resp.estado = 'activo'
        WHERE r.id = ?";

$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $reporte_id);
$stmt->execute();
$reporte = $stmt->get_result()->fetch_assoc();

if (!$reporte) {
    header('Location: admin.php');
    exit;
}

// Ruta absoluta al logo
$logo_path = $_SERVER['DOCUMENT_ROOT'] . '/Bienestar_Institucional/assets/logo_reporte.svg';

// Crear contenido HTML que se convertirá en DOC
$html = '
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Arial, sans-serif; line-height: 1.6; }
    .header { text-align: center; margin-bottom: 30px; }
    .header img { max-width: 200px; height: auto; }
    .content { margin: 20px; }
    .firma { margin-top: 50px; text-align: center; }
    .firma-container { 
        display: flex;
        justify-content: space-between;
        margin-top: 100px;
        width: 100%;
    }
    .firma-box {
        width: 45%;
        text-align: center;
    }
    .firma-linea {
        border-top: 1px solid #000;
        margin-top: 50px;
        margin-bottom: 10px;
    }
</style>
</head>
<body>
<div class="header">
    <img src="' . $logo_path . '" alt="Logo Institucional">
    <h1>REPORTE DE BIENESTAR INSTITUCIONAL</h1>
</div>

<div class="content">
    <h2>Detalles del Reporte #' . $reporte_id . '</h2>
    <p><strong>Fecha de Creación:</strong> ' . date('d/m/Y H:i', strtotime($reporte['fecha_creacion'])) . '</p>
    <p><strong>Tipo:</strong> ' . htmlspecialchars($reporte['tipo']) . '</p>
    <p><strong>Estado:</strong> ' . htmlspecialchars($reporte['estado']) . '</p>
    <p><strong>Asunto:</strong> ' . htmlspecialchars($reporte['asunto']) . '</p>
    <p><strong>Descripción:</strong><br>' . nl2br(htmlspecialchars($reporte['descripcion'])) . '</p>
    <p><strong>Estudiante:</strong> ' . htmlspecialchars($reporte['nombre_estudiante']) . '</p>';

if ($reporte['observaciones']) {
    $html .= '<p><strong>Observaciones:</strong><br>' . nl2br(htmlspecialchars($reporte['observaciones'])) . '</p>';
}

$html .= '
    <div class="firma-container">
        <div class="firma-box">
            <div class="firma-linea"></div>
            <p><strong>' . htmlspecialchars($reporte['nombre_responsable'] ?: 'Pendiente de asignación') . '</strong></p>
            <p>Responsable Asignado</p>
        </div>
        <div class="firma-box">
            <div class="firma-linea"></div>
            <p><strong>Departamento de Bienestar</strong></p>
            <p>Sello y Firma</p>
        </div>
    </div>
</div>
</body>
</html>';

// Configurar headers para descarga
header('Content-Type: application/vnd.ms-word');
header('Content-Disposition: attachment; filename="reporte_' . $reporte_id . '_' . date('Y-m-d') . '.doc"');
header('Cache-Control: max-age=0');

// Imprimir el contenido HTML que Word interpretará
echo $html;