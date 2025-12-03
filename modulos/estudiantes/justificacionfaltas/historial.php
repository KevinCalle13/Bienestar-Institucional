<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

$estudiante_id = $_SESSION['id'];

// Consulta para obtener las justificaciones del estudiante
$sql = "SELECT j.id, j.fecha_falta_inicio, j.fecha_falta_fin, j.motivo, j.fecha_solicitud, 
       j.observacion_admin, j.fecha_revision, 
       CASE 
           WHEN j.estado IS NULL OR j.estado = '' THEN 'Pendiente'
           ELSE j.estado
       END as estado
FROM justificaciones j 
WHERE j.estudiante_id = ? 
ORDER BY j.fecha_solicitud DESC";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $estudiante_id);
$stmt->execute();
$resultado = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Justificaciones - SIG</title>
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
                <a class="nav-link" href="../dashboard.php">Volver al Menú</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Mis Justificaciones de Faltas</h2>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Período de Inasistencia</th>
                        <th>Motivo</th>
                        <th>Fecha Solicitud</th>
                        <th>Estado</th>
                        <th>Observaciones Admin</th>
                        <th>Fecha Revisión</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php 
                            echo htmlspecialchars($fila['fecha_falta_inicio']); 
                            if ($fila['fecha_falta_fin'] && $fila['fecha_falta_fin'] != $fila['fecha_falta_inicio']) {
                                echo ' al ' . htmlspecialchars($fila['fecha_falta_fin']);
                            }
                        ?></td>
                        <td><?php echo htmlspecialchars($fila['motivo']); ?></td>
                        <td><?php echo htmlspecialchars($fila['fecha_solicitud']); ?></td>
                        <td>
                            <?php
                            $estado = $fila['estado'] ?: 'Pendiente';
                            switch($estado) {
                                case 'Aprobado':
                                    echo '<span class="badge bg-success">Aprobado</span>';
                                    break;
                                case 'Rechazado':
                                    echo '<span class="badge bg-danger">Rechazado</span>';
                                    break;
                                default:
                                    echo '<span class="badge bg-warning">Pendiente</span>';
                                    break;
                            }
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($fila['observacion_admin'] ?: 'Sin observaciones'); ?></td>
                        <td><?php echo htmlspecialchars($fila['fecha_revision'] ?: 'Pendiente de revisión'); ?></td>
                        <td>
                            <button class="btn btn-info btn-sm" onclick="verDetalle(<?php echo $fila['id']; ?>)">
                                Ver Detalle
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal para ver detalles -->
    <div class="modal fade" id="detalleModal" tabindex="-1" aria-labelledby="detalleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detalleModalLabel">Detalle de Justificación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detalleContenido">
                    <!-- El contenido se cargará dinámicamente -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Función para actualizar la tabla de justificaciones
    function actualizarTabla() {
        location.reload();
    }

    // Actualizar la tabla cada 30 segundos
    setInterval(actualizarTabla, 30000);

    function verDetalle(id) {
        fetch(`obtener_detalle.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                let contenido = `
                    <p><strong>Fecha de Falta:</strong> ${data.fecha_falta_inicio}${data.fecha_falta_fin && data.fecha_falta_fin !== data.fecha_falta_inicio ? ' al ' + data.fecha_falta_fin : ''}</p>
                    <p><strong>Motivo:</strong> ${data.motivo}</p>
                    <p><strong>Observaciones Estudiante:</strong> ${data.observaciones || 'Ninguna'}</p>
                    <p><strong>Documento:</strong> ${data.documento ? `<a href="../../../uploads/justificaciones/${data.documento}" target="_blank">Ver documento</a>` : 'No adjuntado'}</p>
                    <p><strong>Estado:</strong> ${data.estado || 'Pendiente'}</p>
                    <p><strong>Observaciones Admin:</strong> ${data.observacion_admin || 'Sin observaciones'}</p>
                    <p><strong>Fecha de Revisión:</strong> ${data.fecha_revision || 'Pendiente de revisión'}</p>
                `;
                document.getElementById('detalleContenido').innerHTML = contenido;
                new bootstrap.Modal(document.getElementById('detalleModal')).show();
            })
            .catch(error => console.error('Error:', error));
    }
    </script>
</body>
</html>