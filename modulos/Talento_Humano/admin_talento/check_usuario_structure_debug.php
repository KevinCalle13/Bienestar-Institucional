<?php
require_once 'config/db.php';

// Verificar estructura de la tabla usuario
$sql = "DESCRIBE usuario";
$result = $conexion->query($sql);

echo "<h2>Estructura de la tabla usuario:</h2>";
echo "<table border='1'>";
echo "<tr><th>Posición</th><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

$posicion = 1;
while($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $posicion . "</td>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
    $posicion++;
}
echo "</table>";

// Verificar los últimos registros insertados
echo "<h2>Últimos 5 registros insertados:</h2>";
$sql_ultimos = "SELECT id_usuario, ci_pass, primer_nombre, primer_apellido, fecha_contrato, tipo_contrato FROM usuario ORDER BY id_usuario DESC LIMIT 5";
$result_ultimos = $conexion->query($sql_ultimos);

echo "<table border='1'>";
echo "<tr><th>ID Usuario</th><th>CI/PASS</th><th>Nombre</th><th>Apellido</th><th>Fecha Contrato</th><th>Tipo Contrato</th></tr>";

while($row = $result_ultimos->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id_usuario'] . "</td>";
    echo "<td>" . $row['ci_pass'] . "</td>";
    echo "<td>" . $row['primer_nombre'] . "</td>";
    echo "<td>" . $row['primer_apellido'] . "</td>";
    echo "<td>" . ($row['fecha_contrato'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['tipo_contrato'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

$conexion->close();
?>