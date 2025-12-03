<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

// Obtener todas las actividades
$query = "SELECT a.*, u.nombre_usuario as creador, 
         (SELECT COUNT(*) FROM imagenes_actividades WHERE actividad_id = a.id) as total_imagenes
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
    <title>Gestión de Actividades - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../sidebar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Actividades Institucionales</h2>
            <a href="crear_actividad.php" class="btn btn-primary">Nueva Actividad</a>
        </div>

        <div class="table-responsive">
            <table class="table table-striped" id="actividadesTable">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Fecha</th>
                        <th>Creado por</th>
                        <th>Imágenes</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($actividad = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($actividad['nombre']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($actividad['fecha'])); ?></td>
                        <td><?php echo htmlspecialchars($actividad['creador']); ?></td>
                        <td><?php echo $actividad['total_imagenes']; ?></td>
                        <td>
                            <a href="ver_actividad.php?id=<?php echo $actividad['id']; ?>" class="btn btn-info btn-sm">Ver</a>
                            <a href="editar_actividad.php?id=<?php echo $actividad['id']; ?>" class="btn btn-warning btn-sm">Editar</a>
                            <button onclick="eliminarActividad(<?php echo $actividad['id']; ?>)" class="btn btn-danger btn-sm">Eliminar</button>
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
            $('#actividadesTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
                }
            });
        });

        function eliminarActividad(actividadId) {
            if (confirm('¿Está seguro de que desea eliminar esta actividad?')) {
                fetch('eliminar_actividad.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'actividad_id=' + actividadId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error al eliminar la actividad');
                    }
                });
            }
        }
    </script>
</body>
</html>