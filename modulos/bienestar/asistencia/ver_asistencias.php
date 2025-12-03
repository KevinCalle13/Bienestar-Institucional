<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if (!isset($_GET['evento_id'])) {
    header('Location: listar_eventos.php');
    exit;
}

$evento_id = $_GET['evento_id'];

// Obtener información del evento
$query = "SELECT * FROM eventos WHERE id = ?";
$stmt = $conex->prepare($query);
$stmt->bind_param("i", $evento_id);
$stmt->execute();
$evento = $stmt->get_result()->fetch_assoc();

if (!$evento) {
    header('Location: listar_eventos.php');
    exit;
}

// Obtener todos los estudiantes y sus asistencias al evento
$query = "SELECT u.id as estudiante_id, u.nombre_usuario, u.cedula as documento,
                 a.codigo_registro, a.fecha_registro, a.estado as estado_asistencia,
                 a.fecha_confirmacion, uc.nombre_usuario as confirmador_nombre,
                 CASE 
                     WHEN a.id IS NULL THEN 'No Registrado'
                     WHEN a.estado = 'confirmado' THEN 'Confirmado'
                     WHEN a.estado = 'pendiente' THEN 'No Confirmado'
                     ELSE 'No Registrado'
                 END as estado_final
          FROM usuarios u 
          LEFT JOIN asistencias a ON u.id = a.estudiante_id AND a.evento_id = ?
          LEFT JOIN usuarios uc ON a.confirmado_por = uc.id 
          WHERE u.rol = 'estudiante'
          ORDER BY u.nombre_usuario ASC";
$stmt = $conex->prepare($query);
$stmt->bind_param("i", $evento_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Asistencias - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Ver Asistencias
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="listar_eventos.php">Volver</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card mb-4">
            <div class="card-body">
                <h3><?php echo htmlspecialchars($evento['nombre']); ?></h3>
                <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($evento['fecha'])); ?></p>
                <p><strong>Hora:</strong> <?php echo date('H:i', strtotime($evento['hora'])); ?></p>
                <p><strong>Lugar:</strong> <?php echo htmlspecialchars($evento['lugar']); ?></p>
                <p><strong>Estado:</strong> 
                    <span class="badge bg-<?php echo $evento['estado'] === 'activo' ? 'success' : 'secondary'; ?>">
                        <?php echo ucfirst($evento['estado']); ?>
                    </span>
                </p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped" id="asistenciasTable">
                <thead>
                    <tr>
                        <th>Estudiante</th>
                        <th>Documento</th>
                        <th>Código</th>
                        <th>Fecha Registro</th>
                        <th>Estado</th>
                        <th>Confirmado Por</th>
                        <th>Fecha Confirmación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($asistencia = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($asistencia['nombre_usuario']); ?></td>
                        <td><?php echo htmlspecialchars($asistencia['documento']); ?></td>
                        <td><?php echo $asistencia['codigo_registro'] ? htmlspecialchars($asistencia['codigo_registro']) : '-'; ?></td>
                        <td><?php echo $asistencia['fecha_registro'] ? date('d/m/Y H:i:s', strtotime($asistencia['fecha_registro'])) : '-'; ?></td>
                        <td>
                            <?php 
                            $badge_class = '';
                            switch($asistencia['estado_final']) {
                                case 'Confirmado':
                                    $badge_class = 'success';
                                    break;
                                case 'No Confirmado':
                                    $badge_class = 'warning';
                                    break;
                                case 'No Registrado':
                                    $badge_class = 'secondary';
                                    break;
                                default:
                                    $badge_class = 'secondary';
                            }
                            ?>
                            <span class="badge bg-<?php echo $badge_class; ?>">
                                <?php echo $asistencia['estado_final']; ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            echo $asistencia['estado_asistencia'] === 'confirmado' && $asistencia['confirmador_nombre']
                                ? htmlspecialchars($asistencia['confirmador_nombre'])
                                : '-';
                            ?>
                        </td>
                        <td>
                            <?php 
                            echo $asistencia['fecha_confirmacion'] 
                                ? date('d/m/Y H:i:s', strtotime($asistencia['fecha_confirmacion']))
                                : '-';
                            ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#asistenciasTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
                },
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ]
            });
        });
    </script>
</body>
</html>