<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

// Obtener las becas del estudiante actual
$estudiante_id = $_SESSION['id'];
$query = "SELECT b.*, DATE_FORMAT(b.created_at, '%d/%m/%Y') as fecha_formateada,
                 DATE_FORMAT(b.fecha_inicio, '%d/%m/%Y') as inicio_formateado,
                 DATE_FORMAT(b.fecha_fin, '%d/%m/%Y') as fin_formateado
          FROM becas_estudiantes b
          WHERE b.estudiante_id = ?
          ORDER BY b.created_at DESC";

$stmt = $conex->prepare($query);
$stmt->bind_param("i", $estudiante_id);
$stmt->execute();
$becas = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Becas - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <style>
        .beca-card {
            transition: transform 0.2s;
        }
        .beca-card:hover {
            transform: translateY(-5px);
        }
        .badge {
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Mis Becas
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Historial de Becas</h1>
            <a href="solicitud.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nueva Solicitud
            </a>
        </div>

        <?php if ($becas->num_rows > 0): ?>
            <div class="row">
                <?php while ($beca = $becas->fetch_assoc()): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card beca-card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Solicitud #<?php echo $beca['id']; ?></h5>
                                <span class="badge <?php 
                                    echo match($beca['estado']) {
                                        'Pendiente' => 'bg-warning',
                                        'Aprobada' => 'bg-success',
                                        'Rechazada' => 'bg-danger',
                                        'Finalizada' => 'bg-secondary',
                                        'Baja' => 'bg-dark',
                                        default => 'bg-secondary'
                                    };
                                ?>">
                                    <?php echo htmlspecialchars($beca['estado']); ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>Fecha de Solicitud:</strong>
                                    <span><?php echo $beca['fecha_formateada']; ?></span>
                                </div>
                                <div class="mb-3">
                                    <strong>Período:</strong>
                                    <span><?php echo $beca['inicio_formateado'] . ' - ' . $beca['fin_formateado']; ?></span>
                                </div>
                                <div class="mb-3">
                                    <strong>Motivo:</strong>
                                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($beca['motivo_solicitud'])); ?></p>
                                </div>
                                <?php if ($beca['observaciones']): ?>
                                    <div class="mb-3">
                                        <strong>Observaciones:</strong>
                                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($beca['observaciones'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($beca['archivo_respaldo']): ?>
                                    <div class="mb-3">
                                        <strong>Documento de Respaldo:</strong>
                                        <a href="../../../uploads/becas/<?php echo htmlspecialchars($beca['archivo_respaldo']); ?>" 
                                           target="_blank" class="btn btn-sm btn-outline-primary">
                                            Ver Documento
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer">
                                <a href="ver_solicitud.php?id=<?php echo $beca['id']; ?>" 
                                   class="btn btn-info text-white w-100">
                                    Ver Detalles
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <h4 class="alert-heading">No tienes becas registradas</h4>
                <p>Aún no has solicitado ninguna beca. Si necesitas apoyo económico, puedes realizar una solicitud.</p>
                <hr>
                <a href="solicitud.php" class="btn btn-primary">Solicitar Beca</a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>