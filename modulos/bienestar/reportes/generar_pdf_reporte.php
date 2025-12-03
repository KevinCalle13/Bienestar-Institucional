<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once 'config.php';
require_once '../../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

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

// Configurar DomPDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isPhpEnabled', true);

$dompdf = new Dompdf($options);

// Preparar el HTML para el PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 30px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header img {
            max-width: 200px;
            margin-bottom: 20px;
        }
        .reporte-info {
            margin-bottom: 30px;
        }
        .reporte-info p {
            margin: 5px 0;
        }
        .firma {
            margin-top: 50px;
            page-break-inside: avoid;
        }
        .firma-container {
            display: flex;
            justify-content: space-between;
            margin-top: 100px;
        }
        .firma-box {
            text-align: center;
            width: 45%;
        }
        .firma-linea {
            border-top: 1px solid #000;
            margin-top: 50px;
            margin-bottom: 10px;
        }
        .estado {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: bold;
        }
        .estado-pendiente { color: #856404; background-color: #fff3cd; }
        .estado-proceso { color: #0c5460; background-color: #d1ecf1; }
        .estado-resuelto { color: #155724; background-color: #d4edda; }
        .estado-cerrado { color: #383d41; background-color: #e2e3e5; }
    </style>
</head>
<body>
    <div class="header">
        <img src="../../../assets/logo_reporte.svg" alt="Logo">
        <h1>Reporte de Bienestar Institucional</h1>
    </div>

    <div class="reporte-info">
        <h2>Detalles del Reporte #' . $reporte_id . '</h2>
        <p><strong>Fecha de Creación:</strong> ' . date('d/m/Y H:i', strtotime($reporte['fecha_creacion'])) . '</p>
        <p><strong>Tipo:</strong> ' . htmlspecialchars($reporte['tipo']) . '</p>
        <p><strong>Estado:</strong> <span class="estado estado-' . strtolower(str_replace(' ', '-', $reporte['estado'])) . '">' . htmlspecialchars($reporte['estado']) . '</span></p>
        <p><strong>Asunto:</strong> ' . htmlspecialchars($reporte['asunto']) . '</p>
        <p><strong>Descripción:</strong></p>
        <p>' . nl2br(htmlspecialchars($reporte['descripcion'])) . '</p>
        <p><strong>Estudiante:</strong> ' . htmlspecialchars($reporte['nombre_estudiante']) . '</p>
        ' . ($reporte['observaciones'] ? '<p><strong>Observaciones:</strong></p><p>' . nl2br(htmlspecialchars($reporte['observaciones'])) . '</p>' : '') . '
    </div>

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
</body>
</html>
';

// Cargar HTML en DomPDF
$dompdf->loadHtml($html);

// Configurar tamaño de papel y orientación
$dompdf->setPaper('A4', 'portrait');

// Renderizar PDF
$dompdf->render();

// Generar nombre del archivo
$filename = 'reporte_' . $reporte_id . '_' . date('Y-m-d') . '.pdf';

// Enviar PDF al navegador
$dompdf->stream($filename, array('Attachment' => true));