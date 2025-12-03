<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h2>Conteo de columnas por tabla</h2>";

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
        echo "<p>Columnas: " . implode(', ', $columns) . "</p>";
        
        // Mostrar las consultas INSERT esperadas
        if ($table == 'administracion_campos' || $table == 'docentes_campos') {
            echo "<p><strong>Consulta INSERT esperada (30 columnas):</strong></p>";
            echo "<pre>INSERT INTO $table (\n";
            echo "    id_registro, numero, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido, ci_pass, numero_contrato_trabajo, fecha_contrato,\n";
            echo "    relacion_iess, actividad, actividad_sectorial, tiempo_dedicacion,\n";
            echo "    fecha_nacimiento, estado_civil, nacionalidad, ciudad, provincia,\n";
            echo "    direccion, telefono_fijo, celular, email, tercer_nivel,\n";
            echo "    tecnologiado, maestria, doctorado, discapacidad,\n";
            echo "    porcentaje_discapacidad, tipo_discapacidad, numero_conadis, foto_perfil\n";
            echo ") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)</pre>";
        } else {
            echo "<p><strong>Consulta INSERT esperada (27 columnas):</strong></p>";
            echo "<pre>INSERT INTO $table (\n";
            echo "    id_registro, numero, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido, ci_pass, numero_contrato_trabajo, fecha_contrato,\n";
            echo "    tiempo_dedicacion, fecha_nacimiento, estado_civil, nacionalidad,\n";
            echo "    ciudad, provincia, direccion, telefono_fijo, celular, email,\n";
            echo "    tercer_nivel, tecnologiado, maestria, doctorado, discapacidad,\n";
            echo "    porcentaje_discapacidad, tipo_discapacidad, numero_conadis, foto_perfil\n";
            echo ") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)</pre>";
        }
    } else {
        echo "La tabla $table no existe<br>";
    }
    echo "<hr>";
}

$conexion->close();
?>