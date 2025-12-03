<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

// Obtener eventos activos
$query = "SELECT * FROM eventos WHERE estado = 'activo' ORDER BY fecha ASC, hora ASC";
$result = $conex->query($query);

// Obtener las asistencias del estudiante
$query = "SELECT a.*, e.nombre as evento_nombre, e.fecha, e.hora 
         FROM asistencias a 
         JOIN eventos e ON a.evento_id = e.id 
         WHERE a.estudiante_id = ? 
         ORDER BY a.fecha_registro DESC";
$stmt = $conex->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$asistencias = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencia a Eventos - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Asistencia a Eventos
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../dashboard.php">Volver</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <!-- Eventos Activos -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Eventos Activos</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($result->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while ($evento = $result->fetch_assoc()): ?>
                                    <a href="registrar.php?evento_id=<?php echo $evento['id']; ?>" 
                                       class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h5 class="mb-1"><?php echo htmlspecialchars($evento['nombre']); ?></h5>
                                            <small><?php echo date('d/m/Y', strtotime($evento['fecha'])); ?></small>
                                        </div>
                                        <p class="mb-1"><?php echo htmlspecialchars($evento['descripcion']); ?></p>
                                        <small>Hora: <?php echo date('H:i', strtotime($evento['hora'])); ?> - 
                                               Lugar: <?php echo htmlspecialchars($evento['lugar']); ?></small>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No hay eventos activos en este momento.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Historial de Asistencias -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Mis Asistencias</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($asistencias->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while ($asistencia = $asistencias->fetch_assoc()): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h5 class="mb-1"><?php echo htmlspecialchars($asistencia['evento_nombre']); ?></h5>
                                            <small class="text-muted">
                                                <?php echo date('d/m/Y', strtotime($asistencia['fecha'])); ?>
                                            </small>
                                        </div>
                                        <p class="mb-1">
                                            Código: <?php echo htmlspecialchars($asistencia['codigo_registro']); ?>
                                            <span class="badge bg-<?php echo $asistencia['estado'] === 'confirmado' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($asistencia['estado']); ?>
                                            </span>
                                        </p>
                                        <small class="text-muted">
                                            Registrado: <?php echo date('d/m/Y H:i:s', strtotime($asistencia['fecha_registro'])); ?>
                                        </small>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No tienes asistencias registradas.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>