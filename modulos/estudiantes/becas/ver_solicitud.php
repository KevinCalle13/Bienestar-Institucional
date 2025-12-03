<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

// Obtener la solicitud
$stmt = $conex->prepare("SELECT * FROM becas_estudiantes WHERE id = ? AND estudiante_id = ?");
$stmt->bind_param("ii", $_GET['id'], $_SESSION['id']);
$stmt->execute();
$solicitud = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$solicitud) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Solicitud - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Detalles de Solicitud
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Detalles de la Solicitud</h1>
            <a href="index.php" class="btn btn-secondary">Volver</a>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Información de la Solicitud</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6>Estado de la Solicitud</h6>
                            <span class="badge <?php 
                                echo match($solicitud['estado']) {
                                    'Pendiente' => 'bg-warning',
                                    'Aprobada' => 'bg-success',
                                    'Rechazada' => 'bg-danger',
                                    'Finalizada' => 'bg-secondary',
                                    'Baja' => 'bg-dark',
                                    default => 'bg-secondary'
                                };
                            ?>">
                                <?php echo htmlspecialchars($solicitud['estado']); ?>
                            </span>
                        </div>

                        <div class="mb-3">
                            <h6>Motivo de la Solicitud</h6>
                            <p class="text-muted"><?php echo nl2br(htmlspecialchars($solicitud['motivo_solicitud'])); ?></p>
                        </div>



                        <?php if ($solicitud['problemas_familiares']): ?>
                            <div class="mb-3">
                                <h6>Problemas Familiares</h6>
                                <p class="text-muted"><?php echo nl2br(htmlspecialchars($solicitud['problemas_familiares'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <h6>Información Académica</h6>
                            <p><strong>Promedio Académico:</strong> <?php echo number_format($solicitud['promedio_academico'], 2); ?></p>
                            <p><strong>Materias Reprobadas:</strong> <?php echo $solicitud['materias_reprobadas']; ?></p>
                        </div>

                        <div class="mb-3">
                            <h6>Duración de la Beca</h6>
                            <p><strong>Fecha de Inicio:</strong> <?php echo date('d/m/Y', strtotime($solicitud['fecha_inicio'])); ?></p>
                            <p><strong>Fecha de Finalización:</strong> <?php echo date('d/m/Y', strtotime($solicitud['fecha_fin'])); ?></p>
                        </div>

                        <?php if ($solicitud['observaciones']): ?>
                            <div class="mb-3">
                                <h6>Observaciones</h6>
                                <p class="text-muted"><?php echo nl2br(htmlspecialchars($solicitud['observaciones'])); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Documentación</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($solicitud['archivo_respaldo']): ?>
                            <p>Archivo de respaldo:</p>
                            <a href="../../../uploads/becas/<?php echo htmlspecialchars($solicitud['archivo_respaldo']); ?>" 
                               class="btn btn-primary btn-sm" target="_blank">
                                Ver Documento
                            </a>
                        <?php else: ?>
                            <p class="text-muted">No hay documentos adjuntos.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Fechas</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Fecha de Solicitud:</strong><br>
                           <?php echo date('d/m/Y H:i', strtotime($solicitud['created_at'])); ?></p>
                        
                        <p><strong>Última Actualización:</strong><br>
                           <?php echo date('d/m/Y H:i', strtotime($solicitud['updated_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>