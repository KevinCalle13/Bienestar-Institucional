<?php
// Script para agregar los nuevos campos a las tablas de matrices

require_once 'config/db.php';

try {
    echo "<h2>Agregando nuevos campos a las tablas de matrices...</h2>";
    
    // Campos a agregar
    $campos = [
        'sueldo' => 'VARCHAR(20) DEFAULT NULL',
        'periodo_academico' => 'VARCHAR(100) DEFAULT NULL',
        'ubicacion_trabajo' => 'VARCHAR(200) DEFAULT NULL'
    ];
    
    // Tablas a modificar
    $tablas = ['administracion_campos', 'docentes_campos', 'facturacion_campos'];
    
    foreach ($tablas as $tabla) {
        echo "<h3>Procesando tabla: $tabla</h3>";
        
        foreach ($campos as $campo => $definicion) {
            // Verificar si la columna ya existe
            $checkColumn = "SHOW COLUMNS FROM `$tabla` LIKE '$campo'";
            $result = $conexion->query($checkColumn);
            
            if ($result->num_rows == 0) {
                // La columna no existe, agregarla
                $sql = "ALTER TABLE `$tabla` ADD COLUMN `$campo` $definicion";
                
                if ($conexion->query($sql) === TRUE) {
                    echo "✓ Campo '$campo' agregado exitosamente a la tabla '$tabla'<br>";
                } else {
                    echo "✗ Error al agregar campo '$campo' a la tabla '$tabla': " . $conexion->error . "<br>";
                }
            } else {
                echo "- Campo '$campo' ya existe en la tabla '$tabla'<br>";
            }
        }
        echo "<br>";
    }
    
    echo "<h3>Verificando estructura de las tablas...</h3>";
    
    foreach ($tablas as $tabla) {
        echo "<h4>Estructura de $tabla:</h4>";
        $result = $conexion->query("DESCRIBE `$tabla`");
        
        if ($result) {
            echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Por defecto</th></tr>";
            
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
    
    echo "<h2 style='color: green;'>¡Proceso completado exitosamente!</h2>";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error: " . $e->getMessage() . "</h2>";
}

$conexion->close();
?>