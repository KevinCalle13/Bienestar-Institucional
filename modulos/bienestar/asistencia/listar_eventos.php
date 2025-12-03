<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

// Obtener todos los eventos
$query = "SELECT e.*, COUNT(a.id) as total_asistencias 
         FROM eventos e 
         LEFT JOIN asistencias a ON e.id = a.evento_id 
         GROUP BY e.id 
         ORDER BY e.fecha DESC, e.hora DESC";
$result = $conex->query($query);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Eventos - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Gestión de Eventos
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="crear_evento.php">Crear Evento</a>
                <a class="nav-link" href="index.php">Volver</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="mb-4">Eventos Registrados</h2>

        <div class="table-responsive">
            <table class="table table-striped" id="eventosTable">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Lugar</th>
                        <th>Estado</th>
                        <th>Asistencias</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($evento = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($evento['nombre']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($evento['fecha'])); ?></td>
                        <td><?php echo date('H:i', strtotime($evento['hora'])); ?></td>
                        <td><?php echo htmlspecialchars($evento['lugar']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $evento['estado'] === 'activo' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($evento['estado']); ?>
                            </span>
                        </td>
                        <td><?php echo $evento['total_asistencias']; ?></td>
                        <td>
                            <a href="ver_asistencias.php?evento_id=<?php echo $evento['id']; ?>" class="btn btn-info btn-sm">Ver Asistencias</a>
                            <a href="registrar_asistencia.php?evento_id=<?php echo $evento['id']; ?>" class="btn btn-primary btn-sm">Registrar Asistencia</a>
                            <?php if ($evento['estado'] === 'activo'): ?>
                            <button onclick="finalizarEvento(<?php echo $evento['id']; ?>)" class="btn btn-warning btn-sm">Finalizar</button>
                            <?php endif; ?>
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
    <script>
        $(document).ready(function() {
            $('#eventosTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
                }
            });
        });

        function finalizarEvento(eventoId) {
            if (confirm('¿Está seguro de que desea finalizar este evento?')) {
                fetch('finalizar_evento.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'evento_id=' + eventoId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error al finalizar el evento');
                    }
                });
            }
        }
    </script>
</body>
</html>