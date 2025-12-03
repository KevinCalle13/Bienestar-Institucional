<?php
require_once 'conexion.php';

echo "<h2>Prueba de Actualización de Estado - Justificaciones</h2>";

// Obtener la última justificación
$sql_last = "SELECT id, estado FROM justificaciones ORDER BY id DESC LIMIT 1";
$result = $conex->query($sql_last);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $id = $row['id'];
    $estado_actual = $row['estado'];
    
    echo "<p><strong>Justificación ID:</strong> $id</p>";
    echo "<p><strong>Estado actual:</strong> $estado_actual</p>";
    
    // Determinar nuevo estado para la prueba
    $nuevo_estado = ($estado_actual === 'Aprobado') ? 'Rechazado' : 'Aprobado';
    echo "<p><strong>Nuevo estado a probar:</strong> $nuevo_estado</p>";
    
    // Actualizar el estado
    $sql_update = "UPDATE justificaciones SET estado = ?, observacion_admin = ?, fecha_revision = NOW() WHERE id = ?";
    $stmt = $conex->prepare($sql_update);
    $observacion = "Prueba de actualización - " . date('Y-m-d H:i:s');
    $stmt->bind_param("ssi", $nuevo_estado, $observacion, $id);
    
    if ($stmt->execute()) {
        echo "<p style='color: green;'>✓ Actualización ejecutada. Filas afectadas: " . $stmt->affected_rows . "</p>";
        
        // Verificar el cambio
        $sql_verify = "SELECT estado, observacion_admin, fecha_revision FROM justificaciones WHERE id = ?";
        $stmt_verify = $conex->prepare($sql_verify);
        $stmt_verify->bind_param("i", $id);
        $stmt_verify->execute();
        $result_verify = $stmt_verify->get_result();
        $row_verify = $result_verify->fetch_assoc();
        
        if ($row_verify) {
            echo "<p><strong>Estado después de actualización:</strong> " . $row_verify['estado'] . "</p>";
            echo "<p><strong>Observación:</strong> " . $row_verify['observacion_admin'] . "</p>";
            echo "<p><strong>Fecha revisión:</strong> " . $row_verify['fecha_revision'] . "</p>";
            
            if ($row_verify['estado'] === $nuevo_estado) {
                echo "<p style='color: green; font-weight: bold;'>✓ ÉXITO: El estado se guardó correctamente</p>";
            } else {
                echo "<p style='color: red; font-weight: bold;'>✗ ERROR: El estado no se guardó. Esperado: $nuevo_estado, Encontrado: " . $row_verify['estado'] . "</p>";
            }
        } else {
            echo "<p style='color: red;'>✗ Error al verificar el estado actualizado</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Error al ejecutar la actualización: " . $stmt->error . "</p>";
    }
} else {
    echo "<p style='color: orange;'>No se encontraron justificaciones en la base de datos</p>";
}

// Mostrar estructura de la tabla
echo "<h3>Estructura de la tabla justificaciones:</h3>";
$sql_desc = "DESCRIBE justificaciones";
$result_desc = $conex->query($sql_desc);

if ($result_desc) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Predeterminado</th><th>Extra</th></tr>";
    while ($row_desc = $result_desc->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row_desc['Field'] . "</td>";
        echo "<td>" . $row_desc['Type'] . "</td>";
        echo "<td>" . $row_desc['Null'] . "</td>";
        echo "<td>" . $row_desc['Key'] . "</td>";
        echo "<td>" . $row_desc['Default'] . "</td>";
        echo "<td>" . $row_desc['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$conex->close();
?>