<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = $_GET['id'];

// Obtener detalles de la actividad
$stmt = $conex->prepare("SELECT a.*, u.nombre_usuario as creador 
                        FROM actividades a 
                        LEFT JOIN usuarios u ON a.created_by = u.id 
                        WHERE a.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$actividad = $stmt->get_result()->fetch_assoc();

if (!$actividad) {
    header('Location: index.php');
    exit;
}

// Obtener imágenes de la actividad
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
    <title><?php echo htmlspecialchars($actividad['nombre']); ?> - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <style>
        .imagen-actividad {
            max-width: 100%;
            height: auto;
            margin-bottom: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: transform 0.2s;
        }
        .imagen-actividad:hover {
            transform: scale(1.02);
        }
        .modal-imagen {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>
<body>
    <?php include '../sidebar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><?php echo htmlspecialchars($actividad['nombre']); ?></h3>
                        <a href="index.php" class="btn btn-secondary btn-sm">Volver</a>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($actividad['fecha'])); ?></p>
                            <p class="text-justify"><?php echo nl2br(htmlspecialchars($actividad['descripcion'])); ?></p>
                        </div>

                        <?php if (!empty($imagenes)): ?>
                        <div class="mt-4">
                            <h5>Galería de Imágenes</h5>
                            <div class="row">
                                <?php foreach ($imagenes as $imagen): ?>
                                <div class="col-md-6 mb-3">
                                    <img src="../../../uploads/actividades/<?php echo htmlspecialchars($imagen['nombre_archivo']); ?>?v=<?php echo time(); ?>" 
                                         class="imagen-actividad" 
                                         alt="Imagen de la actividad"
                                         onclick="mostrarImagen(this.src)">
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para mostrar imágenes -->
    <div class="modal fade" id="imagenModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <button type="button" class="btn-close position-absolute top-0 end-0 m-2" 
                            data-bs-dismiss="modal" aria-label="Close"></button>
                    <img src="" class="modal-imagen" alt="Imagen ampliada">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function mostrarImagen(src) {
            const modal = new bootstrap.Modal(document.getElementById('imagenModal'));
            document.querySelector('.modal-imagen').src = src;
            modal.show();
        }
    </script>
</body>
</html>