<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Iniciar transacción
        $conex->begin_transaction();

        // Preparar y ejecutar la inserción de la actividad
        $stmt = $conex->prepare("INSERT INTO actividades (nombre, descripcion, fecha, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $_POST['nombre'], $_POST['descripcion'], $_POST['fecha'], $_SESSION['id']);
        $stmt->execute();
        
        $actividad_id = $conex->insert_id;

        // Procesar las imágenes si se han subido
        if (!empty($_FILES['imagenes']['name'][0])) {
            // Crear directorio si no existe
            $upload_dir = "../../../uploads/actividades/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $stmt_img = $conex->prepare("INSERT INTO imagenes_actividades (actividad_id, nombre_archivo) VALUES (?, ?)");

            foreach ($_FILES['imagenes']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['imagenes']['error'][$key] === 0) {
                    $filename = uniqid() . '_' . basename($_FILES['imagenes']['name'][$key]);
                    $target_file = $upload_dir . $filename;

                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $stmt_img->bind_param("is", $actividad_id, $filename);
                        $stmt_img->execute();
                    }
                }
            }
            $stmt_img->close();
        }

        // Confirmar transacción
        $conex->commit();
        
        header('Location: index.php');
        exit;

    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conex->rollback();
        echo "Error: " . $e->getMessage();
    }
}
?>