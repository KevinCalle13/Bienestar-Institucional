<?php
require_once 'includes/db.php';

header('Content-Type: application/json');

// Aceptar tanto GET como POST para mayor flexibilidad
if (isset($_GET['id_area']) || isset($_POST['id_area'])) {
    // Obtener id_area de GET o POST
    $id_area = isset($_GET['id_area']) ? $_GET['id_area'] : $_POST['id_area'];
    $id_area = limpiarDato($id_area);
    
    // Conectar a la base de datos
    $db = conectarDB();
    
    // Verificar que el área existe
    $queryVerificarArea = "SELECT id_area FROM area WHERE id_area = ?";
    $stmtVerificarArea = $db->prepare($queryVerificarArea);
    $stmtVerificarArea->bind_param("i", $id_area);
    $stmtVerificarArea->execute();
    $resultadoArea = $stmtVerificarArea->get_result();
    
    if ($resultadoArea->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'error' => 'El área seleccionada no existe'
        ]);
        $stmtVerificarArea->close();
        $db->close();
        exit;
    }
    
    // Obtener el siguiente número disponible para el área
    $queryNumero = "SELECT MAX(numero) as ultimo_numero FROM area_usuario WHERE id_area = ?";
    $stmtNumero = $db->prepare($queryNumero);
    $stmtNumero->bind_param("i", $id_area);
    $stmtNumero->execute();
    $resultadoNumero = $stmtNumero->get_result();
    $fila = $resultadoNumero->fetch_assoc();
    
    // Si no hay registros, comenzar desde 1, de lo contrario incrementar en 1
    $siguienteNumero = ($fila['ultimo_numero'] === null) ? 1 : $fila['ultimo_numero'] + 1;
    
    // Devolver el resultado como JSON
    echo json_encode([
        'success' => true,
        'numero' => $siguienteNumero
    ]);
    
    // Cerrar conexiones
    $stmtNumero->close();
    $stmtVerificarArea->close();
    $db->close();
} else {
    echo json_encode([
        'success' => false,
        'error' => 'ID de área no proporcionado'
    ]);
}
?>