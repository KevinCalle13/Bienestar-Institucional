<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h2>Análisis y corrección de columnas</h2>";

// Verificar estructura de las tablas de campos
$tables = ['administracion_campos', 'docentes_campos', 'facturacion_campos'];

foreach ($tables as $table) {
    echo "<h3>Tabla: $table</h3>";
    $result = $conexion->query("DESCRIBE $table");
    if ($result) {
        $columns = [];
        $count = 0;
        while($row = $result->fetch_assoc()) {
            $count++;
            $columns[] = $row['Field'];
        }
        echo "<p><strong>Total de columnas: $count</strong></p>";
        echo "<p>Columnas existentes:</p>";
        echo "<ol>";
        foreach($columns as $col) {
            echo "<li>$col</li>";
        }
        echo "</ol>";
        
        // Generar consulta INSERT correcta
        $columnsStr = implode(', ', $columns);
        $placeholders = str_repeat('?, ', $count - 1) . '?';
        
        echo "<p><strong>Consulta INSERT correcta:</strong></p>";
        echo "<pre>INSERT INTO $table ($columnsStr) VALUES ($placeholders)</pre>";
        
        // Generar tipos para bind_param
        $types = str_repeat('s', $count); // Asumiendo que todos son strings por simplicidad
        $types[0] = 'i'; // El primer campo (id) es integer
        if (strpos($columnsStr, 'numero') !== false) {
            $pos = array_search('numero', $columns);
            if ($pos !== false) {
                $types[$pos] = 'i';
            }
        }
        
        echo "<p><strong>Tipos para bind_param:</strong> $types</p>";
        
    } else {
        echo "La tabla $table no existe<br>";
    }
    echo "<hr>";
}

$conexion->close();
?>