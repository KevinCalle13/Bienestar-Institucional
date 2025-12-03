<?php
header('Content-Type: text/html; charset=utf-8');

require_once 'config/db.php';

try {
    // Conectar a la base de datos
    $conn = conectarDB();
    
    // Simular una solicitud de datos de usuario
    $id_usuario = 1; // Usar un ID existente
    
    echo "<h2>Depuración de obtener_datos_usuario.php</h2>";
    
    // Consultar datos completos del usuario (similar a obtener_datos_usuario.php)
    $sql = "SELECT 
                id_usuario,
                CONCAT(primer_nombre, ' ', 
                       IFNULL(CONCAT(segundo_nombre, ' '), ''), 
                       primer_apellido, ' ', 
                       IFNULL(segundo_apellido, '')) AS nombre_completo,
                primer_nombre,
                segundo_nombre,
                primer_apellido,
                segundo_apellido,
                cedula_identidad,
                telefono_contacto,
                coordinacion_asignatura,
                periodo_academico,
                email_institucional,
                fecha_contrato,
                cargo,
                sucursal
            FROM usuario 
            WHERE id_usuario = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conn->error);
    }
    
    $stmt->bind_param('i', $id_usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        echo "<p style='color:red'>Usuario con ID $id_usuario no encontrado</p>";
    } else {
        $usuario = $resultado->fetch_assoc();
        
        echo "<h3>Datos del usuario:</h3>";
        echo "<pre>" . print_r($usuario, true) . "</pre>";
        
        // Verificar específicamente el campo periodo_academico
        echo "<h3>Verificación del campo periodo_academico:</h3>";
        if (array_key_exists('periodo_academico', $usuario)) {
            echo "<p>El campo 'periodo_academico' existe en el resultado.</p>";
            echo "<p>Valor: '" . (is_null($usuario['periodo_academico']) ? "NULL" : $usuario['periodo_academico']) . "'</p>";
        } else {
            echo "<p style='color:red'>El campo 'periodo_academico' NO existe en el resultado.</p>";
        }
        
        // Simular la creación del objeto usuarioSeleccionadoData
        echo "<h3>Simulación de usuarioSeleccionadoData:</h3>";
        $usuarioSeleccionadoData = [
            'id' => $usuario['id_usuario'],
            'id_usuario' => $usuario['id_usuario'],
            'nombre' => $usuario['nombre_completo'],
            'nombre_completo' => $usuario['nombre_completo'],
            'coordinacion_asignatura' => $usuario['coordinacion_asignatura'] ?? $usuario['cargo'],
            'cedula_identidad' => $usuario['cedula_identidad'] ?? '',
            'telefono_contacto' => $usuario['telefono_contacto'] ?? '',
            'periodo_academico' => $usuario['periodo_academico'] ?? 'No especificado'
        ];
        
        echo "<pre>" . print_r($usuarioSeleccionadoData, true) . "</pre>";
        
        // Verificar la estructura de la tabla solicitudes_vacaciones
        echo "<h3>Estructura de la tabla solicitudes_vacaciones:</h3>";
        $result = $conn->query("DESCRIBE solicitudes_vacaciones");
        
        if (!$result) {
            echo "<p style='color:red'>Error al consultar la estructura: " . $conn->error . "</p>";
        } else {
            echo "<table border='1'>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Llave</th><th>Default</th><th>Extra</th></tr>";
            
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>{$row['Field']}</td>";
                echo "<td>{$row['Type']}</td>";
                echo "<td>{$row['Null']}</td>";
                echo "<td>{$row['Key']}</td>";
                echo "<td>{$row['Default']}</td>";
                echo "<td>{$row['Extra']}</td>";
                echo "</tr>";
            }
            
            echo "</table>";
        }
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>{$e->getMessage()}</p>";
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>