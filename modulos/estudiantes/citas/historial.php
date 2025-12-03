<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

$estudiante_id = $_SESSION['id'];
$sql = "SELECT c.fecha_hora, c.motivo, c.estado 
        FROM citas c 
        WHERE c.estudiante_id = ? 
        ORDER BY c.fecha_hora DESC";

$stmt = $conex->prepare($sql);
$stmt->bind_param('i', $estudiante_id);
$stmt->execute();
$resultado = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Citas - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Portal Estudiante
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="agendar.php">Agendar Cita</a>
                <a class="nav-link" href="../dashboard.php">Volver al Menú</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Historial de Citas</h2>
        
        <?php if ($resultado->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Motivo</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($cita = $resultado->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($cita['fecha_hora'])); ?></td>
                                <td><?php echo htmlspecialchars($cita['motivo']); ?></td>
                                <td>
                                    <?php
                                    $estado_clase = '';
                                    $estado_texto = '';
                                    
                                    switch($cita['estado']) {
                                        case 'pendiente':
                                            $estado_clase = 'warning';
                                            $estado_texto = 'Pendiente';
                                            break;
                                        case 'confirmada':
                                            $estado_clase = 'success';
                                            $estado_texto = 'Confirmada';
                                            break;
                                        case 'cancelada':
                                            $estado_clase = 'danger';
                                            $estado_texto = 'Cancelada';
                                            break;
                                        case 'completada':
                                            $estado_clase = 'info';
                                            $estado_texto = 'Completada';
                                            break;
                                        default:
                                            $estado_clase = 'secondary';
                                            $estado_texto = ucfirst($cita['estado']);
                                            break;
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $estado_clase; ?>">
                                        <?php echo $estado_texto; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info" role="alert">
                No tienes citas registradas aún.
            </div>
        <?php endif; ?>
        
        <div class="mt-3">
            <a href="agendar.php" class="btn btn-primary">Agendar Nueva Cita</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>