<?php
/**
 * Obtener lista de áreas desde la base de datos filtradas por sucursal
 */

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Verificar que se recibió el ID de sucursal
if (!isset($_GET['id_sucursal']) || empty($_GET['id_sucursal'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Se requiere el ID de sucursal']);
    exit;
}

// Obtener y limpiar el ID de sucursal
$conexion = conectarDB();
$id_sucursal = limpiarDato($_GET['id_sucursal'], $conexion);

// Consultar áreas filtradas por sucursal
$sql = "SELECT id_area, nombre FROM area WHERE id_sucursal = ? ORDER BY nombre";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_sucursal);
$stmt->execute();
$resultado = $stmt->get_result();

// Preparar array para la respuesta JSON
$areas = [];

// Si hay resultados, agregarlos al array
if ($resultado && $resultado->num_rows > 0) {
    while ($fila = $resultado->fetch_assoc()) {
        $areas[] = [
            'id' => $fila['id_area'],
            'nombre' => $fila['nombre']
        ];
    }
}

// Cerrar conexión
$stmt->close();
$conexion->close();

// Devolver resultado como JSON
header('Content-Type: application/json');
echo json_encode($areas);