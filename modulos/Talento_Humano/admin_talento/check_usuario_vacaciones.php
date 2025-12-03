<?php
require_once 'config/db.php';

// ID de usuario para verificar (puedes cambiarlo según necesites)
$usuario_id = isset($_GET['id']) ? intval($_GET['id']) : 17; // Por defecto usuario 17

// Consultar datos del usuario
$sql_usuario = "SELECT * FROM usuario WHERE id_usuario = ?";
$stmt_usuario = $conn->prepare($sql_usuario);
$stmt_usuario->bind_param('i', $usuario_id);
$stmt_usuario->execute();
$resultado_usuario = $stmt_usuario->get_result();

echo "<h2>Datos del Usuario ID: $usuario_id</h2>";

if ($resultado_usuario->num_rows > 0) {
    $usuario = $resultado_usuario->fetch_assoc();
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Valor</th></tr>";
    
    // Mostrar todos los campos del usuario
    foreach ($usuario as $campo => $valor) {
        echo "<tr>";
        echo "<td>$campo</td>";
        echo "<td>" . (is_null($valor) ? "<em>NULL</em>" : htmlspecialchars($valor)) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Destacar campos importantes
    echo "<h3>Campos Importantes:</h3>";
    echo "<ul>";
    echo "<li><strong>Puesto:</strong> " . (isset($usuario['puesto']) ? htmlspecialchars($usuario['puesto']) : "<em>No existe el campo</em>") . "</li>";
    echo "<li><strong>Cargo:</strong> " . (isset($usuario['cargo']) ? htmlspecialchars($usuario['cargo']) : "<em>No existe el campo</em>") . "</li>";
    echo "<li><strong>Periodo Académico:</strong> " . (isset($usuario['periodo_academico']) ? htmlspecialchars($usuario['periodo_academico']) : "<em>No existe el campo</em>") . "</li>";
    echo "</ul>";
} else {
    echo "<p>No se encontró el usuario con ID: $usuario_id</p>";
}

$stmt_usuario->close();

// Consultar solicitudes de vacaciones del usuario
$sql_vacaciones = "SELECT * FROM solicitudes_vacaciones WHERE id_usuario = ?";
$stmt_vacaciones = $conn->prepare($sql_vacaciones);
$stmt_vacaciones->bind_param('i', $usuario_id);
$stmt_vacaciones->execute();
$resultado_vacaciones = $stmt_vacaciones->get_result();

echo "<h2>Solicitudes de Vacaciones del Usuario</h2>";

if ($resultado_vacaciones->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr>";
    echo "<th>ID</th>";
    echo "<th>Fecha Solicitud</th>";
    echo "<th>Estado</th>";
    echo "<th>Puesto</th>";
    echo "<th>Periodo Académico</th>";
    echo "</tr>";
    
    while ($solicitud = $resultado_vacaciones->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$solicitud['id']}</td>";
        echo "<td>{$solicitud['fecha_solicitud']}</td>";
        echo "<td>{$solicitud['estado']}</td>";
        echo "<td>" . (isset($solicitud['puesto']) ? htmlspecialchars($solicitud['puesto']) : "<em>No existe</em>") . "</td>";
        echo "<td>" . (isset($solicitud['periodo_academico']) ? htmlspecialchars($solicitud['periodo_academico']) : "<em>No existe</em>") . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Reiniciar el puntero del resultado
    $resultado_vacaciones->data_seek(0);
    $primera_solicitud = $resultado_vacaciones->fetch_assoc();
    
    echo "<h3>Detalle de la Primera Solicitud:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Valor</th></tr>";
    
    foreach ($primera_solicitud as $campo => $valor) {
        echo "<tr>";
        echo "<td>$campo</td>";
        echo "<td>" . (is_null($valor) ? "<em>NULL</em>" : htmlspecialchars($valor)) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No hay solicitudes de vacaciones para este usuario</p>";
}

$stmt_vacaciones->close();

// Cerrar conexión
$conn->close();
?>