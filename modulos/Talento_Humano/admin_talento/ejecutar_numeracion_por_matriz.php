<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h2>Ejecutando modificaciones para numeración por matriz...</h2>";

// Array de consultas SQL para modificar las tablas
$consultas = [
    // Verificar si las columnas ya existen antes de agregarlas
    "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'administracion_campos' AND COLUMN_NAME = 'matriz'",
    
    // Modificaciones para administracion_campos
    "ALTER TABLE administracion_campos ADD COLUMN matriz VARCHAR(50) NOT NULL DEFAULT 'Sin Matriz' AFTER numero",
    "ALTER TABLE administracion_campos ADD COLUMN id_local INT NOT NULL DEFAULT 0 AFTER matriz",
    "ALTER TABLE administracion_campos ADD UNIQUE KEY unique_id_local_matriz_admin (id_local, matriz)",
    
    // Modificaciones para docentes_campos
    "ALTER TABLE docentes_campos ADD COLUMN matriz VARCHAR(50) NOT NULL DEFAULT 'Sin Matriz' AFTER numero",
    "ALTER TABLE docentes_campos ADD COLUMN id_local INT NOT NULL DEFAULT 0 AFTER matriz",
    "ALTER TABLE docentes_campos ADD UNIQUE KEY unique_id_local_matriz_docentes (id_local, matriz)",
    
    // Modificaciones para facturacion_campos
    "ALTER TABLE facturacion_campos ADD COLUMN matriz VARCHAR(50) NOT NULL DEFAULT 'Sin Matriz' AFTER numero",
    "ALTER TABLE facturacion_campos ADD COLUMN id_local INT NOT NULL DEFAULT 0 AFTER matriz",
    "ALTER TABLE facturacion_campos ADD UNIQUE KEY unique_id_local_matriz_facturacion (id_local, matriz)",
];

// Consultas para actualizar registros existentes
$consultas_actualizacion = [
    // Asignar id_local = 1 a todos los registros como valor inicial
    "UPDATE administracion_campos SET id_local = 1",
    "UPDATE docentes_campos SET id_local = 1",
    "UPDATE facturacion_campos SET id_local = 1",
    
    // Actualizar id_local por matriz usando ROW_NUMBER()
    "UPDATE administracion_campos a1 
     JOIN (
         SELECT id, 
                ROW_NUMBER() OVER (PARTITION BY matriz ORDER BY numero) as nuevo_id_local
         FROM administracion_campos
     ) a2 ON a1.id = a2.id
     SET a1.id_local = a2.nuevo_id_local",
    
    "UPDATE docentes_campos d1 
     JOIN (
         SELECT id, 
                ROW_NUMBER() OVER (PARTITION BY matriz ORDER BY numero) as nuevo_id_local
         FROM docentes_campos
     ) d2 ON d1.id = d2.id
     SET d1.id_local = d2.nuevo_id_local",
    
    "UPDATE facturacion_campos f1 
     JOIN (
         SELECT id, 
                ROW_NUMBER() OVER (PARTITION BY matriz ORDER BY numero) as nuevo_id_local
         FROM facturacion_campos
     ) f2 ON f1.id = f2.id
     SET f1.id_local = f2.nuevo_id_local"
];

// Verificar si las columnas ya existen
$result = $conexion->query("SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'administracion_campos' AND COLUMN_NAME = 'matriz'");
$row = $result->fetch_assoc();
$columnas_existen = $row['count'] > 0;

if ($columnas_existen) {
    echo "<p style='color: orange;'>Las columnas 'matriz' e 'id_local' ya existen en las tablas.</p>";
    echo "<p>Procediendo solo con la actualización de id_local...</p>";
    
    // Solo ejecutar consultas de actualización
    foreach ($consultas_actualizacion as $sql) {
        echo "<p>Ejecutando: " . substr($sql, 0, 50) . "...</p>";
        
        if ($conexion->query($sql)) {
            echo "<p style='color: green;'>✓ Consulta ejecutada correctamente</p>";
        } else {
            echo "<p style='color: red;'>✗ Error: " . $conexion->error . "</p>";
        }
    }
} else {
    echo "<p>Agregando columnas 'matriz' e 'id_local' a las tablas...</p>";
    
    // Ejecutar todas las consultas
    $todas_consultas = array_merge(array_slice($consultas, 1), $consultas_actualizacion);
    
    foreach ($todas_consultas as $sql) {
        echo "<p>Ejecutando: " . substr($sql, 0, 50) . "...</p>";
        
        if ($conexion->query($sql)) {
            echo "<p style='color: green;'>✓ Consulta ejecutada correctamente</p>";
        } else {
            echo "<p style='color: red;'>✗ Error: " . $conexion->error . "</p>";
        }
    }
}

echo "<h3>Verificando estructura final de las tablas:</h3>";

// Verificar estructura de las tablas
$tables = ['administracion_campos', 'docentes_campos', 'facturacion_campos'];
foreach ($tables as $table) {
    echo "<h4>Tabla: $table</h4>";
    $result = $conexion->query("DESCRIBE $table");
    if ($result) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Default</th></tr>";
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . $row['Default'] . "</td>";
            echo "</tr>";
        }
        echo "</table><br>";
    }
}

echo "<h3>Proceso completado.</h3>";
echo "<p><strong>Nota:</strong> Ahora el sistema asignará números (id_local) de forma ascendente por matriz dentro de cada tabla.</p>";
echo "<p><strong>Importante:</strong> Asegúrese de que los formularios incluyan el campo 'matriz' para que funcione correctamente.</p>";

$conexion->close();
?>