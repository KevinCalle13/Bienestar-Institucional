<?php
require_once 'config/db.php';

// Verificar que se proporcione el ID de la solicitud
if (!isset($_GET['solicitud_id'])) {
    echo 'ID de solicitud no proporcionado. Use ?solicitud_id=X en la URL';
    exit;
}

$solicitud_id = intval($_GET['solicitud_id']);

if ($solicitud_id <= 0) {
    echo 'ID de solicitud inválido';
    exit;
}

// Obtener datos de la solicitud de vacaciones y datos completos del usuario
$sql = "SELECT sv.*, u.primer_nombre, u.primer_apellido, u.segundo_nombre, u.segundo_apellido, 
        u.cargo, u.periodo_academico 
        FROM solicitudes_vacaciones sv 
        LEFT JOIN usuario u ON sv.id_usuario = u.id_usuario 
        WHERE sv.id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo 'Error al preparar la consulta: ' . $conn->error;
    exit;
}

$stmt->bind_param('i', $solicitud_id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    echo 'Solicitud no encontrada';
    exit;
}

$solicitud = $resultado->fetch_assoc();
$stmt->close();

// Mostrar información de depuración
echo '<h1>Depuración Detallada de Periodo Académico</h1>';
echo '<h2>Datos de la solicitud ID: ' . $solicitud_id . '</h2>';

// Mostrar el valor exacto del periodo_academico
echo '<h3>Valor exacto del periodo_academico:</h3>';
echo '<pre>';
echo 'Tipo de dato: ' . gettype($solicitud['periodo_academico']) . "\n";
echo 'Longitud: ' . strlen($solicitud['periodo_academico']) . "\n";
echo 'Valor (representación hexadecimal): ' . bin2hex($solicitud['periodo_academico']) . "\n";
echo 'Valor (con var_dump): ';
var_dump($solicitud['periodo_academico']);
echo '</pre>';

// Mostrar el resultado de las diferentes comprobaciones
echo '<h3>Resultado de diferentes comprobaciones:</h3>';
echo '<pre>';
echo 'isset($solicitud[\'periodo_academico\']): ' . (isset($solicitud['periodo_academico']) ? 'true' : 'false') . "\n";
echo 'empty($solicitud[\'periodo_academico\']): ' . (empty($solicitud['periodo_academico']) ? 'true' : 'false') . "\n";
echo 'trim($solicitud[\'periodo_academico\']) === \'\': ' . (trim($solicitud['periodo_academico']) === '' ? 'true' : 'false') . "\n";
echo 'is_null($solicitud[\'periodo_academico\']): ' . (is_null($solicitud['periodo_academico']) ? 'true' : 'false') . "\n";
echo '$solicitud[\'periodo_academico\'] === \'\': ' . ($solicitud['periodo_academico'] === '' ? 'true' : 'false') . "\n";
echo '</pre>';

// Mostrar el valor que se asignaría a la plantilla con la lógica actual
$periodo = !empty($solicitud['periodo_academico']) ? $solicitud['periodo_academico'] : 'No especificado';
echo '<h3>Valor que se asignaría a la plantilla con !empty():</h3>';
echo '<pre>' . htmlspecialchars($periodo) . '</pre>';

// Mostrar el valor que se asignaría a la plantilla con la lógica modificada
$periodo_modificado = !empty(trim($solicitud['periodo_academico'])) ? $solicitud['periodo_academico'] : 'No especificado';
echo '<h3>Valor que se asignaría a la plantilla con !empty(trim()):</h3>';
echo '<pre>' . htmlspecialchars($periodo_modificado) . '</pre>';

// Cerrar conexión
$conn->close();
?>