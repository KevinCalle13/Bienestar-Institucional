<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Iniciar transacción
        $conex->begin_transaction();

        // Actualizar la información de la actividad
        $stmt = $conex->prepare("UPDATE actividades SET nombre = ?, descripcion = ?, fecha = ? WHERE id = ?");
        $stmt->bind_param("sssi", $_POST['nombre'], $_POST['descripcion'], $_POST['fecha'], $_POST['id']);
        $stmt->execute();

        // Procesar nuevas imágenes si se han subido
        if (!empty($_FILES['nuevas_imagenes']['name'][0])) {
            // Asegurar que existe el directorio
            $upload_dir = "../../../uploads/actividades/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $stmt_img = $conex->prepare("INSERT INTO imagenes_actividades (actividad_id, nombre_archivo) VALUES (?, ?)");

            foreach ($_FILES['nuevas_imagenes']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['nuevas_imagenes']['error'][$key] === 0) {
                    $filename = uniqid() . '_' . basename($_FILES['nuevas_imagenes']['name'][$key]);
                    $target_file = $upload_dir . $filename;

                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $stmt_img->bind_param("is", $_POST['id'], $filename);
                        $stmt_img->execute();
                    }
                }
            }
            $stmt_img->close();
        }

        // Confirmar transacción
        $conex->commit();
        
        header('Location: ver_actividad.php?id=' . $_POST['id']);
        exit;

    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conex->rollback();
        echo "Error: " . $e->getMessage();
    }
}
?>