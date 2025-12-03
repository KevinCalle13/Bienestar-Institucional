<?php
require_once 'conexion.php';

echo "<h2>Debug: Estado de Justificaciones</h2>";

// 1. Verificar la estructura de la tabla
echo "<h3>1. Estructura del campo 'estado':</h3>";
$sql_estructura = "DESCRIBE justificaciones";
$result = $conex->query($sql_estructura);
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Predeterminado</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        if ($row['Field'] === 'estado') {
            echo "<tr style='background-color: yellow;'>";
        } else {
            echo "<tr>";
        }
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 2. Mostrar registros actuales
echo "<h3>2. Registros actuales (últimos 5):</h3>";
$sql_registros = "SELECT id, estudiante_id, estado, observacion_admin, fecha_revision FROM justificaciones ORDER BY id DESC LIMIT 5";
$result = $conex->query($sql_registros);
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Estudiante ID</th><th>Estado</th><th>Observación Admin</th><th>Fecha Revisión</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['estudiante_id'] . "</td>";
        echo "<td><strong>" . $row['estado'] . "</strong></td>";
        echo "<td>" . $row['observacion_admin'] . "</td>";
        echo "<td>" . $row['fecha_revision'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 3. Probar actualización directa
echo "<h3>3. Prueba de actualización directa:</h3>";

// Obtener el primer registro para probar
$sql_primer = "SELECT id, estado FROM justificaciones ORDER BY id DESC LIMIT 1";
$result = $conex->query($sql_primer);
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $test_id = $row['id'];
    $estado_actual = $row['estado'];
    
    echo "<p>Probando con ID: $test_id, Estado actual: $estado_actual</p>";
    
    // Determinar nuevo estado
    $nuevo_estado = ($estado_actual === 'Aprobado') ? 'Rechazado' : 'Aprobado';
    $observacion_test = 'Test de debug - ' . date('Y-m-d H:i:s');
    
    echo "<p>Intentando cambiar a: $nuevo_estado</p>";
    
    // Realizar actualización
    $sql_update = "UPDATE justificaciones SET estado = ?, observacion_admin = ?, fecha_revision = NOW() WHERE id = ?";
    $stmt = $conex->prepare($sql_update);
    
    if ($stmt) {
        $stmt->bind_param("ssi", $nuevo_estado, $observacion_test, $test_id);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✓ Ejecución exitosa - Filas afectadas: " . $stmt->affected_rows . "</p>";
            
            // Verificar inmediatamente
            $sql_verify = "SELECT estado, observacion_admin, fecha_revision FROM justificaciones WHERE id = ?";
            $verify_stmt = $conex->prepare($sql_verify);
            $verify_stmt->bind_param("i", $test_id);
            $verify_stmt->execute();
            $verify_result = $verify_stmt->get_result();
            $verify_row = $verify_result->fetch_assoc();
            
            if ($verify_row) {
                echo "<p><strong>Verificación:</strong></p>";
                echo "<p>Estado en BD: <strong>" . $verify_row['estado'] . "</strong></p>";
                echo "<p>Observación: " . $verify_row['observacion_admin'] . "</p>";
                echo "<p>Fecha: " . $verify_row['fecha_revision'] . "</p>";
                
                if ($verify_row['estado'] === $nuevo_estado) {
                    echo "<p style='color: green;'>✓ ÉXITO: El estado se actualizó correctamente</p>";
                } else {
                    echo "<p style='color: red;'>✗ ERROR: El estado no se actualizó (esperado: $nuevo_estado, actual: " . $verify_row['estado'] . ")</p>";
                }
            }
        } else {
            echo "<p style='color: red;'>✗ Error en execute(): " . $stmt->error . "</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Error en prepare(): " . $conex->error . "</p>";
    }
} else {
    echo "<p>No hay registros para probar</p>";
}

// 4. Verificar configuración de MySQL
echo "<h3>4. Configuración de MySQL:</h3>";
$sql_config = "SHOW VARIABLES LIKE '%autocommit%'";
$result = $conex->query($sql_config);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "<p>" . $row['Variable_name'] . ": " . $row['Value'] . "</p>";
    }
}

$conex->close();
?>