<?php
/**
 * Script para ejecutar las modificaciones de base de datos para matrices completas
 */

require_once 'config/db.php';

// Conectar a la base de datos
try {
    $conexion = conectarDB();
    echo "<h2>Ejecutando modificaciones para matrices completas...</h2>";
} catch (Exception $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Función para ejecutar SQL y mostrar resultado
function ejecutarSQL($conexion, $sql, $descripcion) {
    echo "<h3>$descripcion</h3>";
    echo "<pre>$sql</pre>";
    
    try {
        if ($conexion->query($sql)) {
            echo "<p style='color: green;'>✓ Ejecutado exitosamente</p>";
            return true;
        } else {
            echo "<p style='color: red;'>✗ Error: " . $conexion->error . "</p>";
            return false;
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Excepción: " . $e->getMessage() . "</p>";
        return false;
    }
}

// 1. Modificar tabla matrices existente
$sql1 = "
ALTER TABLE matrices 
ADD COLUMN IF NOT EXISTS descripcion TEXT AFTER nombre,
ADD COLUMN IF NOT EXISTS ubicacion VARCHAR(200) AFTER descripcion,
ADD COLUMN IF NOT EXISTS activa BOOLEAN DEFAULT TRUE AFTER ubicacion;
";

ejecutarSQL($conexion, $sql1, "1. Modificando tabla matrices");

// 2. Modificar tabla campos_matriz existente
$sql2 = "
ALTER TABLE campos_matriz 
ADD COLUMN IF NOT EXISTS tipo_campo ENUM('texto', 'numero', 'fecha', 'email', 'telefono', 'select') DEFAULT 'texto' AFTER nombre,
ADD COLUMN IF NOT EXISTS requerido BOOLEAN DEFAULT FALSE AFTER tipo_campo,
ADD COLUMN IF NOT EXISTS orden INT DEFAULT 0 AFTER requerido,
ADD COLUMN IF NOT EXISTS activo BOOLEAN DEFAULT TRUE AFTER orden;
";

ejecutarSQL($conexion, $sql2, "2. Modificando tabla campos_matriz");

// 3. Crear tabla informacion_matrices
$sql3 = "
CREATE TABLE IF NOT EXISTS informacion_matrices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matriz_id INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    contenido TEXT,
    tipo ENUM('informacion', 'instruccion', 'advertencia', 'nota') DEFAULT 'informacion',
    posicion ENUM('superior', 'inferior', 'lateral') DEFAULT 'superior',
    orden INT DEFAULT 0,
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (matriz_id) REFERENCES matrices(id) ON DELETE CASCADE,
    INDEX idx_matriz_posicion_orden (matriz_id, posicion, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

ejecutarSQL($conexion, $sql3, "3. Creando tabla informacion_matrices");

// 4. Agregar índices si no existen
$sql4 = "
ALTER TABLE campos_matriz 
ADD INDEX IF NOT EXISTS idx_matriz_orden (matriz_id, orden);
";

ejecutarSQL($conexion, $sql4, "4. Agregando índices a campos_matriz");

// 5. Actualizar datos existentes si es necesario
$sql5 = "
UPDATE matrices SET activa = TRUE WHERE activa IS NULL;
";

ejecutarSQL($conexion, $sql5, "5. Actualizando datos existentes en matrices");

$sql6 = "
UPDATE campos_matriz SET activo = TRUE WHERE activo IS NULL;
";

ejecutarSQL($conexion, $sql6, "6. Actualizando datos existentes en campos_matriz");

// 7. Insertar información de ejemplo para matrices existentes
$sql7 = "
INSERT IGNORE INTO informacion_matrices (matriz_id, titulo, contenido, tipo, posicion, orden) 
SELECT 
    m.id,
    CONCAT('Información General - ', m.nombre),
    CONCAT('Esta es la matriz de ', m.nombre, '. Aquí se gestionan todos los registros del personal administrativo, docente y de facturación.'),
    'informacion',
    'superior',
    1
FROM matrices m
WHERE NOT EXISTS (
    SELECT 1 FROM informacion_matrices i 
    WHERE i.matriz_id = m.id AND i.tipo = 'informacion'
);
";

ejecutarSQL($conexion, $sql7, "7. Insertando información de ejemplo");

// 8. Verificar estructura final
echo "<h2>Verificación de estructura final</h2>";

// Verificar tabla matrices
echo "<h3>Estructura de tabla 'matrices':</h3>";
$result = $conexion->query("DESCRIBE matrices");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Default</th><th>Extra</th></tr>";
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

// Verificar tabla campos_matriz
echo "<h3>Estructura de tabla 'campos_matriz':</h3>";
$result = $conexion->query("DESCRIBE campos_matriz");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Default</th><th>Extra</th></tr>";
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

// Verificar tabla informacion_matrices
echo "<h3>Estructura de tabla 'informacion_matrices':</h3>";
$result = $conexion->query("DESCRIBE informacion_matrices");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Default</th><th>Extra</th></tr>";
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

// Mostrar conteo de registros
echo "<h2>Conteo de registros</h2>";

$tablas = ['matrices', 'campos_matriz', 'informacion_matrices'];
foreach ($tablas as $tabla) {
    $result = $conexion->query("SELECT COUNT(*) as total FROM $tabla");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "<p><strong>$tabla:</strong> {$row['total']} registros</p>";
    }
}

echo "<h2 style='color: green;'>✓ Modificaciones completadas exitosamente</h2>";
echo "<p>Ahora puede acceder a la administración completa de sucursales en: <a href='admin_sucursales.php' target='_blank'>admin_sucursales.php</a></p>";

// Cerrar conexión
$conexion->close();
?>