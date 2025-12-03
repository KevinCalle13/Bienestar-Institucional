<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = $_GET['id'];

// Obtener detalles de la actividad
$stmt = $conex->prepare("SELECT * FROM actividades WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$actividad = $stmt->get_result()->fetch_assoc();

if (!$actividad) {
    header('Location: index.php');
    exit;
}

// Obtener imágenes existentes
$stmt = $conex->prepare("SELECT * FROM imagenes_actividades WHERE actividad_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$imagenes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Actividad - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <style>
        .imagen-preview {
            max-width: 200px;
            margin: 10px;
        }
        .imagen-container {
            position: relative;
            display: inline-block;
        }
        .eliminar-imagen {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(255, 0, 0, 0.7);
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php include '../sidebar.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Editar Actividad</h3>
                    </div>
                    <div class="card-body">
                        <form action="actualizar_actividad.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?php echo $actividad['id']; ?>">
                            
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre de la Actividad</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($actividad['nombre']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="fecha" class="form-label">Fecha</label>
                                <input type="date" class="form-control" id="fecha" name="fecha" 
                                       value="<?php echo $actividad['fecha']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" 
                                          rows="4" required><?php echo htmlspecialchars($actividad['descripcion']); ?></textarea>
                            </div>

                            <?php if (!empty($imagenes)): ?>
                            <div class="mb-3">
                                <label class="form-label">Imágenes Actuales</label>
                                <div class="d-flex flex-wrap">
                                    <?php foreach ($imagenes as $imagen): ?>
                                    <div class="imagen-container">
                                        <img src="../../../uploads/actividades/<?php echo htmlspecialchars($imagen['nombre_archivo']); ?>?v=<?php echo time(); ?>" 
                                             class="imagen-preview" alt="Imagen de la actividad">
                                        <button type="button" class="eliminar-imagen" 
                                                onclick="eliminarImagen(<?php echo $imagen['id']; ?>)">×</button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="nuevas_imagenes" class="form-label">Agregar Nuevas Imágenes</label>
                                <input type="file" class="form-control" id="nuevas_imagenes" 
                                       name="nuevas_imagenes[]" multiple accept="image/*">
                                <small class="text-muted">Puede seleccionar múltiples imágenes</small>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function eliminarImagen(imagenId) {
            if (confirm('¿Está seguro de que desea eliminar esta imagen?')) {
                fetch('eliminar_imagen.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'imagen_id=' + imagenId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error al eliminar la imagen');
                    }
                });
            }
        }
    </script>
</body>
</html>