<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

// Obtener las solicitudes del estudiante
$stmt = $conex->prepare("SELECT * FROM becas_estudiantes WHERE estudiante_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
$solicitudes = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Becas - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Becas Estudiantiles
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Mis Solicitudes de Beca</h1>
            <a href="solicitud.php" class="btn btn-primary">Nueva Solicitud</a>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">La solicitud ha sido enviada exitosamente.</div>
        <?php endif; ?>

        <?php if ($solicitudes->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha de Solicitud</th>
                            <th>Motivo</th>
                            <th>Duración</th>
                            <th>Estado</th>
                            <th>Observaciones</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($solicitud = $solicitudes->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($solicitud['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars(substr($solicitud['motivo_solicitud'], 0, 50)) . '...'; ?></td>
                                <td>
                                    <?php 
                                    echo date('d/m/Y', strtotime($solicitud['fecha_inicio'])) . ' - ' . 
                                         date('d/m/Y', strtotime($solicitud['fecha_fin']));
                                    ?>
                                </td>
                                <td>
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
                                </td>
                                <td><?php echo $solicitud['observaciones'] ? htmlspecialchars(substr($solicitud['observaciones'], 0, 50)) . '...' : '-'; ?></td>
                                <td>
                                    <a href="ver_solicitud.php?id=<?php echo $solicitud['id']; ?>" 
                                       class="btn btn-sm btn-info text-white">
                                        Ver Detalles
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No tienes solicitudes de beca registradas.</div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>