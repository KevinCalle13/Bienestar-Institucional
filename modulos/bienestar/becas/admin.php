<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';

// Obtener filtros
$estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$query = "SELECT b.*, u.nombre_usuario, u.cedula FROM becas_estudiantes b 
         INNER JOIN usuarios u ON b.estudiante_id = u.id";

if ($estado) {
    $query .= " WHERE b.estado = ?";
}
$query .= " ORDER BY b.created_at DESC";

$stmt = $conex->prepare($query);
if ($estado) {
    $stmt->bind_param("s", $estado);
}
$stmt->execute();
$solicitudes = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Becas - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Administración de Becas
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Gestión de Becas Estudiantiles</h1>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['message'] ?? 'Operación realizada con éxito.'); ?></div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="estado" class="form-label">Filtrar por Estado</label>
                        <select class="form-select" id="estado" name="estado">
                            <option value="">Todos</option>
                            <option value="Pendiente" <?php echo $estado === 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="Aprobada" <?php echo $estado === 'Aprobada' ? 'selected' : ''; ?>>Aprobada</option>
                            <option value="Rechazada" <?php echo $estado === 'Rechazada' ? 'selected' : ''; ?>>Rechazada</option>
                            <option value="Finalizada" <?php echo $estado === 'Finalizada' ? 'selected' : ''; ?>>Finalizada</option>
                            <option value="Baja" <?php echo $estado === 'Baja' ? 'selected' : ''; ?>>Baja</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($solicitudes->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha</th>
                            <th>Estudiante</th>
                            <th>Cédula</th>
                            <th>Motivo</th>
                            <th>Duración</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($solicitud = $solicitudes->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($solicitud['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($solicitud['nombre_usuario']); ?></td>
                                <td><?php echo htmlspecialchars($solicitud['cedula']); ?></td>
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
                                <td>
                                    <div class="btn-group">
                                        <a href="ver_solicitud.php?id=<?php echo $solicitud['id']; ?>" 
                                           class="btn btn-sm btn-info text-white">Ver</a>
                                        <?php if ($solicitud['estado'] === 'Pendiente'): ?>
                                            <button type="button" class="btn btn-sm btn-success"
                                                    onclick="aprobarSolicitud(<?php echo $solicitud['id']; ?>)">
                                                Aprobar
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger"
                                                    onclick="rechazarSolicitud(<?php echo $solicitud['id']; ?>)">
                                                Rechazar
                                            </button>
                                        <?php elseif ($solicitud['estado'] === 'Aprobada'): ?>
                                            <button type="button" class="btn btn-sm btn-warning"
                                                    onclick="finalizarBeca(<?php echo $solicitud['id']; ?>)">
                                                Finalizar
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger"
                                                    onclick="darBaja(<?php echo $solicitud['id']; ?>)">
                                                Dar de Baja
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No hay solicitudes de beca registradas.</div>
        <?php endif; ?>
    </div>

    <!-- Modal para Observaciones -->
    <div class="modal fade" id="observacionesModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar Observaciones</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="observacionesForm">
                        <input type="hidden" id="solicitudId" name="solicitudId">
                        <input type="hidden" id="accion" name="accion">
                        <div class="mb-3">
                            <label for="observaciones" class="form-label">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="3" required></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarObservaciones()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let modal;
        document.addEventListener('DOMContentLoaded', function() {
            modal = new bootstrap.Modal(document.getElementById('observacionesModal'));
        });

        function mostrarModal(id, accion) {
            document.getElementById('solicitudId').value = id;
            document.getElementById('accion').value = accion;
            modal.show();
        }

        function aprobarSolicitud(id) {
            mostrarModal(id, 'aprobar');
        }

        function rechazarSolicitud(id) {
            mostrarModal(id, 'rechazar');
        }

        function finalizarBeca(id) {
            mostrarModal(id, 'finalizar');
        }

        function darBaja(id) {
            mostrarModal(id, 'baja');
        }

        function guardarObservaciones() {
            const formData = new FormData(document.getElementById('observacionesForm'));
            
            fetch('procesar_solicitud.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'admin.php?success=1&message=' + encodeURIComponent(data.message);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
            });

            modal.hide();
        }
    </script>
</body>
</html>