<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actividad_id'])) {
    try {
        $conex->begin_transaction();

        // Obtener las imágenes asociadas para eliminarlas del sistema de archivos
        $stmt = $conex->prepare("SELECT nombre_archivo FROM imagenes_actividades WHERE actividad_id = ?");
        $stmt->bind_param("i", $_POST['actividad_id']);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($imagen = $result->fetch_assoc()) {
            $archivo = "../../../uploads/actividades/" . $imagen['nombre_archivo'];
            if (file_exists($archivo)) {
                unlink($archivo);
            }
        }

        // Las imágenes se eliminarán automáticamente por la restricción ON DELETE CASCADE
        $stmt = $conex->prepare("DELETE FROM actividades WHERE id = ?");
        $stmt->bind_param("i", $_POST['actividad_id']);
        $stmt->execute();

        $conex->commit();
        echo json_encode(['success' => true]);

    } catch (Exception $e) {
        $conex->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Solicitud inválida']);
}
?>