<?php
/**
 * Obtener lista de sucursales desde la base de datos
 */

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Consultar todas las sucursales
$sql = "SELECT id_sucursal, nombre FROM sucursal ORDER BY nombre";
$resultado = $conexion->query($sql);

// Preparar array para la respuesta JSON
$sucursales = [];

// Si hay resultados, agregarlos al array
if ($resultado && $resultado->num_rows > 0) {
    while ($fila = $resultado->fetch_assoc()) {
        $sucursales[] = [
            'id' => $fila['id_sucursal'],
            'nombre' => $fila['nombre']
        ];
    }
}

// Cerrar conexión
$conexion->close();

// Devolver resultado como JSON
header('Content-Type: application/json');
echo json_encode($sucursales);