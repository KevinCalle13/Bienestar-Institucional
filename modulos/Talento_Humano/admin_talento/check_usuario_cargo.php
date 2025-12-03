<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h2>Verificando campo cargo en tabla usuario:</h2>";
$result = $conexion->query("DESCRIBE usuario");
if ($result) {
    $campos = [];
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while($row = $result->fetch_assoc()) {
        $campos[] = $row['Field'];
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
    
    if (in_array('cargo', $campos)) {
        echo "<p style='color: green;'><strong>✓ El campo 'cargo' existe en la tabla usuario</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>✗ El campo 'cargo' NO existe en la tabla usuario</strong></p>";
    }
} else {
    echo "<p>Error al verificar la tabla usuario</p>";
}

echo "<h2>Creando tabla usuario_cargos para relación muchos a muchos:</h2>";

// Crear tabla usuario_cargos si no existe
$sql_create_table = "
CREATE TABLE IF NOT EXISTS usuario_cargos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_cargo INT NOT NULL,
    fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_cargo) REFERENCES cargos(id_cargos) ON DELETE CASCADE,
    UNIQUE KEY unique_usuario_cargo (id_usuario, id_cargo)
)";

if ($conexion->query($sql_create_table)) {
    echo "<p style='color: green;'>✓ Tabla usuario_cargos creada/verificada correctamente</p>";
} else {
    echo "<p style='color: red;'>✗ Error al crear tabla usuario_cargos: " . $conexion->error . "</p>";
}

// Verificar estructura de la nueva tabla
echo "<h3>Estructura de la tabla usuario_cargos:</h3>";
$result = $conexion->query("DESCRIBE usuario_cargos");
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while($row = $result->fetch_assoc()) {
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
}

$conexion->close();
?>