<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['imagen_id'])) {
    try {
        $conex->begin_transaction();

        // Obtener información de la imagen
        $stmt = $conex->prepare("SELECT nombre_archivo FROM imagenes_actividades WHERE id = ?");
        $stmt->bind_param("i", $_POST['imagen_id']);
        $stmt->execute();
        $imagen = $stmt->get_result()->fetch_assoc();

        if ($imagen) {
            // Eliminar el archivo físico
            $archivo = "../../../uploads/actividades/" . $imagen['nombre_archivo'];
            if (file_exists($archivo)) {
                unlink($archivo);
            }

            // Eliminar el registro de la base de datos
            $stmt = $conex->prepare("DELETE FROM imagenes_actividades WHERE id = ?");
            $stmt->bind_param("i", $_POST['imagen_id']);
            $stmt->execute();

            $conex->commit();
            echo json_encode(['success' => true]);
        } else {
            throw new Exception('Imagen no encontrada');
        }

    } catch (Exception $e) {
        $conex->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Solicitud inválida']);
}
?>