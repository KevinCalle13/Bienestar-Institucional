<?php
require_once 'includes/db.php';

echo "<h2>Verificación de Corrección de Fechas</h2>";

// Mostrar los últimos 10 registros de la tabla usuario
$sql = "SELECT id, apellidos_nombres, tipo_contrato, fecha_contrato, fecha_creacion 
        FROM usuario 
        ORDER BY id DESC 
        LIMIT 10";

$resultado = $conexion->query($sql);

if ($resultado->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th>ID</th><th>Nombre</th><th>Tipo Contrato</th><th>Fecha Contrato</th><th>Fecha Creación</th>";
    echo "</tr>";
    
    while($fila = $resultado->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $fila['id'] . "</td>";
        echo "<td>" . $fila['apellidos_nombres'] . "</td>";
        echo "<td>" . $fila['tipo_contrato'] . "</td>";
        echo "<td>" . ($fila['fecha_contrato'] ?: 'NULL') . "</td>";
        echo "<td>" . $fila['fecha_creacion'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No se encontraron registros.</p>";
}

echo "<br><h3>Instrucciones:</h3>";
echo "<p>1. Crear un nuevo usuario con contrato 'Indefinido' y verificar que la fecha se guarde en formato DD-MM-YYYY</p>";
echo "<p>2. Crear un nuevo usuario con contrato 'Ocasional' y verificar que la fecha no sea NULL</p>";
echo "<p>3. Revisar los logs de PHP para ver los valores de depuración</p>";

$conexion->close();
?>