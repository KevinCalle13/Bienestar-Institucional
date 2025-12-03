<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$reporte_id = $_GET['id'];
$id_estudiante = $_SESSION['id'];

// Obtener detalles del reporte asegurando que pertenezca al estudiante
$sql = "SELECT r.*, 
        CASE 
            WHEN r.responsable_id IS NOT NULL THEN resp.nombre
            ELSE NULL
        END as nombre_responsable
        FROM reportes r
        LEFT JOIN responsables_reportes resp ON r.responsable_id = resp.id
        WHERE r.id = ? AND (r.estudiante = ? OR r.estudiante = CONCAT('ANON_', ?))";

$stmt = $conex->prepare($sql);
$stmt->bind_param("iss", $reporte_id, $id_estudiante, $id_estudiante);
$stmt->execute();
$reporte = $stmt->get_result()->fetch_assoc();

if (!$reporte) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del Reporte - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <?php include '../sidebar.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Detalles del Reporte #<?php echo $reporte_id; ?></h3>
                    </div>
                    <div class="card-body">
                        <dl class="row">
                            <dt class="col-sm-3">Fecha de Creación</dt>
                            <dd class="col-sm-9"><?php echo date('d/m/Y H:i', strtotime($reporte['fecha_creacion'])); ?></dd>
                            
                            <dt class="col-sm-3">Tipo</dt>
                            <dd class="col-sm-9"><?php echo htmlspecialchars($reporte['tipo']); ?></dd>
                            
                            <dt class="col-sm-3">Asunto</dt>
                            <dd class="col-sm-9"><?php echo htmlspecialchars($reporte['asunto']); ?></dd>
                            
                            <dt class="col-sm-3">Descripción</dt>
                            <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($reporte['descripcion'])); ?></dd>
                            
                            <dt class="col-sm-3">Estado</dt>
                            <dd class="col-sm-9">
                                <span class="badge bg-<?php 
                                    echo match($reporte['estado']) {
                                        'Pendiente' => 'warning',
                                        'En Proceso' => 'info',
                                        'Resuelto' => 'success',
                                        'Cerrado' => 'secondary',
                                        default => 'primary'
                                    };
                                ?>">
                                    <?php echo htmlspecialchars($reporte['estado']); ?>
                                </span>
                            </dd>

                            <?php if ($reporte['responsable_id']): ?>
                            <dt class="col-sm-3">Responsable</dt>
                            <dd class="col-sm-9"><?php echo htmlspecialchars($reporte['nombre_responsable']); ?></dd>
                            <?php endif; ?>

                            <?php if ($reporte['observaciones']): ?>
                            <dt class="col-sm-3">Observaciones</dt>
                            <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($reporte['observaciones'])); ?></dd>
                            <?php endif; ?>

                            <?php if ($reporte['fecha_respuesta']): ?>
                            <dt class="col-sm-3">Última Actualización</dt>
                            <dd class="col-sm-9"><?php echo date('d/m/Y H:i', strtotime($reporte['fecha_respuesta'])); ?></dd>
                            <?php endif; ?>
                        </dl>

                        <div class="mt-4">
                            <a href="index.php" class="btn btn-primary">Volver a Mis Reportes</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>