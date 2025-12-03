<?php
require_once 'config/db.php';

$conexion = conectarDB();

// Verificar estructura de la tabla usuario
echo "<h2>Estructura de la tabla usuario:</h2>";
$result = $conexion->query("DESCRIBE usuario");
echo "<table border='1'>";
echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Mostrar los últimos 5 registros de la tabla usuario
echo "<h2>Últimos 5 registros de la tabla usuario:</h2>";
$result = $conexion->query("SELECT id_usuario, primer_nombre, primer_apellido, fecha_contrato, tipo_contrato, ci_pass FROM usuario ORDER BY id_usuario DESC LIMIT 5");
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Nombre</th><th>Apellido</th><th>Fecha Contrato</th><th>Tipo Contrato</th><th>CI/PASS</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id_usuario'] . "</td>";
    echo "<td>" . $row['primer_nombre'] . "</td>";
    echo "<td>" . $row['primer_apellido'] . "</td>";
    echo "<td>" . ($row['fecha_contrato'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['tipo_contrato'] ?? 'NULL') . "</td>";
    echo "<td>" . $row['ci_pass'] . "</td>";
    echo "</tr>";
}
echo "</table>";

$conexion->close();
?>