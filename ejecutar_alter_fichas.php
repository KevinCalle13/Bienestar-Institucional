<?php
require_once 'conexion.php';

// Script para agregar los campos campus_extension y carrera a la tabla fichas_estudiantes

try {
    // Agregar campo campus_extension
    $sql1 = "ALTER TABLE fichas_estudiantes 
             ADD COLUMN campus_extension ENUM(
                 'campus_cuenca', 
                 'campus_gualaceo', 
                 'extension_giron', 
                 'extension_santa_isabel'
             ) AFTER programa_academico";
    
    if ($conex->query($sql1) === TRUE) {
        echo "Campo campus_extension agregado exitosamente.\n";
    } else {
        echo "Error al agregar campo campus_extension: " . $conex->error . "\n";
    }
    
    // Agregar campo carrera
    $sql2 = "ALTER TABLE fichas_estudiantes 
             ADD COLUMN carrera ENUM(
                 'administracion',
                 'contabilidad_asesoria_tributaria',
                 'marketing_digital_comercio_electronico', 
                 'desarrollo_software',
                 'produccion_conduccion_radio',
                 'enfermeria'
             ) AFTER campus_extension";
    
    if ($conex->query($sql2) === TRUE) {
        echo "Campo carrera agregado exitosamente.\n";
    } else {
        echo "Error al agregar campo carrera: " . $conex->error . "\n";
    }
    
    // Crear índices
    $sql3 = "CREATE INDEX idx_campus_extension ON fichas_estudiantes(campus_extension)";
    if ($conex->query($sql3) === TRUE) {
        echo "Índice idx_campus_extension creado exitosamente.\n";
    } else {
        echo "Error al crear índice idx_campus_extension: " . $conex->error . "\n";
    }
    
    $sql4 = "CREATE INDEX idx_carrera ON fichas_estudiantes(carrera)";
    if ($conex->query($sql4) === TRUE) {
        echo "Índice idx_carrera creado exitosamente.\n";
    } else {
        echo "Error al crear índice idx_carrera: " . $conex->error . "\n";
    }
    
    echo "\n¡Actualización de la base de datos completada!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

$conex->close();
?>