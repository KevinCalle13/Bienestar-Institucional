<?php
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

echo "<h2>Ejecutando modificaciones en la base de datos...</h2>";

// Array de consultas SQL para modificar las tablas
$consultas = [
    // Modificaciones para administracion_campos
    "ALTER TABLE administracion_campos DROP COLUMN apellidos_nombres",
    "ALTER TABLE administracion_campos ADD COLUMN primer_nombre VARCHAR(50) NOT NULL AFTER numero",
    "ALTER TABLE administracion_campos ADD COLUMN primer_apellido VARCHAR(50) NOT NULL AFTER primer_nombre",
    "ALTER TABLE administracion_campos ADD COLUMN segundo_nombre VARCHAR(50) AFTER primer_apellido",
    "ALTER TABLE administracion_campos ADD COLUMN segundo_apellido VARCHAR(50) AFTER segundo_nombre",
    "ALTER TABLE administracion_campos DROP COLUMN fecha_inicio_contrato",
    "ALTER TABLE administracion_campos DROP COLUMN fecha_fin_contrato",
    "ALTER TABLE administracion_campos ADD COLUMN fecha_contrato VARCHAR(100) AFTER numero_contrato_trabajo",
    
    // Modificaciones para docentes_campos
    "ALTER TABLE docentes_campos DROP COLUMN apellidos_nombres",
    "ALTER TABLE docentes_campos ADD COLUMN primer_nombre VARCHAR(50) NOT NULL AFTER numero",
    "ALTER TABLE docentes_campos ADD COLUMN primer_apellido VARCHAR(50) NOT NULL AFTER primer_nombre",
    "ALTER TABLE docentes_campos ADD COLUMN segundo_nombre VARCHAR(50) AFTER primer_apellido",
    "ALTER TABLE docentes_campos ADD COLUMN segundo_apellido VARCHAR(50) AFTER segundo_nombre",
    "ALTER TABLE docentes_campos DROP COLUMN fecha_inicio_contrato",
    "ALTER TABLE docentes_campos DROP COLUMN fecha_fin_contrato",
    "ALTER TABLE docentes_campos ADD COLUMN fecha_contrato VARCHAR(100) AFTER numero_contrato_trabajo",
    
    // Modificaciones para facturacion_campos
    "ALTER TABLE facturacion_campos DROP COLUMN apellidos_nombres",
    "ALTER TABLE facturacion_campos ADD COLUMN primer_nombre VARCHAR(50) NOT NULL AFTER numero",
    "ALTER TABLE facturacion_campos ADD COLUMN primer_apellido VARCHAR(50) NOT NULL AFTER primer_nombre",
    "ALTER TABLE facturacion_campos ADD COLUMN segundo_nombre VARCHAR(50) AFTER primer_apellido",
    "ALTER TABLE facturacion_campos ADD COLUMN segundo_apellido VARCHAR(50) AFTER segundo_nombre",
    "ALTER TABLE facturacion_campos DROP COLUMN fecha_inicio_contrato",
    "ALTER TABLE facturacion_campos DROP COLUMN fecha_fin_contrato",
    "ALTER TABLE facturacion_campos ADD COLUMN fecha_contrato VARCHAR(100) AFTER numero_contrato_trabajo"
];

// Ejecutar cada consulta
foreach ($consultas as $index => $consulta) {
    echo "<p>Ejecutando consulta " . ($index + 1) . ": " . htmlspecialchars($consulta) . "</p>";
    
    if ($conexion->query($consulta) === TRUE) {
        echo "<p style='color: green;'>✓ Consulta ejecutada exitosamente</p>";
    } else {
        echo "<p style='color: red;'>✗ Error: " . $conexion->error . "</p>";
    }
    echo "<hr>";
}

echo "<h2>Modificaciones completadas</h2>";

// Cerrar conexión
$conexion->close();
?>