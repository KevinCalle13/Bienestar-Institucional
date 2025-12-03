<?php
// Incluir archivo de conexión a la base de datos
require_once 'db.php';

// Crear conexión
$conexion = conectarDB();

// Verificar conexión
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Consulta para obtener la estructura de la columna fecha_contrato
$sql_estructura = "SHOW COLUMNS FROM usuario WHERE Field = 'fecha_contrato'";
$resultado_estructura = $conexion->query($sql_estructura);

echo "<h2>Estructura de la columna fecha_contrato:</h2>";
if ($resultado_estructura && $resultado_estructura->num_rows > 0) {
    $fila = $resultado_estructura->fetch_assoc();
    echo "<pre>";
    print_r($fila);
    echo "</pre>";
} else {
    echo "<p>No se encontró la columna fecha_contrato en la tabla usuario</p>";
}

// Consulta para obtener datos de usuarios con tipo de contrato Facturación
echo "<h2>Usuarios con tipo de contrato Facturación:</h2>";
$sql_facturacion = "SELECT id, ci_pass, primer_nombre, primer_apellido, tipo_contrato, fecha_contrato 
                  FROM usuario 
                  WHERE tipo_contrato = 'Facturación' 
                  LIMIT 5";
$resultado_facturacion = $conexion->query($sql_facturacion);

echo "<table border='1'>";
echo "<tr><th>ID</th><th>CI/PASS</th><th>Nombre</th><th>Apellido</th><th>Tipo Contrato</th><th>Fecha Contrato</th></tr>";

if ($resultado_facturacion && $resultado_facturacion->num_rows > 0) {
    while ($fila = $resultado_facturacion->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $fila['id'] . "</td>";
        echo "<td>" . $fila['ci_pass'] . "</td>";
        echo "<td>" . $fila['primer_nombre'] . "</td>";
        echo "<td>" . $fila['primer_apellido'] . "</td>";
        echo "<td>" . $fila['tipo_contrato'] . "</td>";
        echo "<td>" . $fila['fecha_contrato'] . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='6'>No se encontraron usuarios con tipo de contrato Facturación</td></tr>";
}

echo "</table>";

// Consulta para obtener datos de usuarios con otros tipos de contrato
echo "<h2>Usuarios con otros tipos de contrato:</h2>";
$sql_otros = "SELECT id, ci_pass, primer_nombre, primer_apellido, tipo_contrato, fecha_contrato 
            FROM usuario 
            WHERE tipo_contrato != 'Facturación' 
            LIMIT 5";
$resultado_otros = $conexion->query($sql_otros);

echo "<table border='1'>";
echo "<tr><th>ID</th><th>CI/PASS</th><th>Nombre</th><th>Apellido</th><th>Tipo Contrato</th><th>Fecha Contrato</th></tr>";

if ($resultado_otros && $resultado_otros->num_rows > 0) {
    while ($fila = $resultado_otros->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $fila['id'] . "</td>";
        echo "<td>" . $fila['ci_pass'] . "</td>";
        echo "<td>" . $fila['primer_nombre'] . "</td>";
        echo "<td>" . $fila['primer_apellido'] . "</td>";
        echo "<td>" . $fila['tipo_contrato'] . "</td>";
        echo "<td>" . $fila['fecha_contrato'] . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='6'>No se encontraron usuarios con otros tipos de contrato</td></tr>";
}

echo "</table>";

// Cerrar conexión
$conexion->close();
?>