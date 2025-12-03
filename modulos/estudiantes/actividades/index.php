<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

// Obtener todas las actividades ordenadas por fecha
$query = "SELECT a.*, u.nombre_usuario as creador, 
         (SELECT nombre_archivo FROM imagenes_actividades WHERE actividad_id = a.id LIMIT 1) as imagen_principal
         FROM actividades a 
         LEFT JOIN usuarios u ON a.created_by = u.id 
         ORDER BY a.fecha DESC";
$result = $conex->query($query);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actividades Institucionales - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <style>
        .actividad-card {
            transition: transform 0.2s;
            height: 100%;
        }
        .actividad-card:hover {
            transform: translateY(-5px);
        }
        .actividad-imagen {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        .actividad-fecha {
            font-size: 0.9rem;
            color: #666;
        }
        .actividad-descripcion {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    </style>
</head>
<body>
    <?php include '../sidebar.php'; ?>

    <div class="container mt-4">
        <h2 class="mb-4">Actividades Institucionales</h2>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php while ($actividad = $result->fetch_assoc()): ?>
            <div class="col">
                <div class="card actividad-card h-100">
                    <?php if ($actividad['imagen_principal']): ?>
                    <img src="../../../uploads/actividades/<?php echo htmlspecialchars($actividad['imagen_principal']); ?>?v=<?php echo time(); ?>" 
                         class="card-img-top actividad-imagen" 
                         alt="Imagen de la actividad">
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($actividad['nombre']); ?></h5>
                        <p class="actividad-fecha mb-2">
                            <i class="bi bi-calendar"></i> 
                            <?php echo date('d/m/Y', strtotime($actividad['fecha'])); ?>
                        </p>
                        <p class="card-text actividad-descripcion">
                            <?php echo htmlspecialchars($actividad['descripcion']); ?>
                        </p>
                    </div>
                    <div class="card-footer bg-transparent">
                        <a href="ver_actividad.php?id=<?php echo $actividad['id']; ?>" 
                           class="btn btn-primary btn-sm w-100">Ver más detalles</a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>