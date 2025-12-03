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
echo '<h1>Depuración de Periodo Académico</h1>';
echo '<h2>Datos de la solicitud ID: ' . $solicitud_id . '</h2>';

echo '<h3>Valores de la tabla usuario:</h3>';
echo '<ul>';
echo '<li><strong>periodo_academico:</strong> ' . (isset($solicitud['periodo_academico']) ? htmlspecialchars($solicitud['periodo_academico']) : 'No definido') . '</li>';
echo '<li><strong>cargo:</strong> ' . (isset($solicitud['cargo']) ? htmlspecialchars($solicitud['cargo']) : 'No definido') . '</li>';
echo '</ul>';

echo '<h3>Valores de la tabla solicitudes_vacaciones:</h3>';
echo '<ul>';
foreach ($solicitud as $campo => $valor) {
    if ($campo != 'primer_nombre' && $campo != 'primer_apellido' && $campo != 'segundo_nombre' && $campo != 'segundo_apellido' && $campo != 'cargo' && $campo != 'periodo_academico') {
        echo '<li><strong>' . htmlspecialchars($campo) . ':</strong> ' . htmlspecialchars($valor) . '</li>';
    }
}
echo '</ul>';

// Mostrar el valor que se asignaría a la plantilla
$periodo = !empty($solicitud['periodo_academico']) ? $solicitud['periodo_academico'] : 'No especificado';
echo '<h3>Valor que se asignaría a la plantilla:</h3>';
echo '<ul>';
echo '<li><strong>periodo:</strong> ' . htmlspecialchars($periodo) . '</li>';
echo '</ul>';

// Cerrar conexión
$conn->close();
?>