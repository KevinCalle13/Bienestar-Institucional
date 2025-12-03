<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';

if (!isset($_GET['id'])) {
    header('Location: admin.php');
    exit;
}

// Obtener la solicitud con datos del estudiante
$stmt = $conex->prepare("SELECT b.*, u.nombre_usuario, u.cedula 
                        FROM becas_estudiantes b 
                        INNER JOIN usuarios u ON b.estudiante_id = u.id 
                        WHERE b.id = ?");
$stmt->bind_param("i", $_GET['id']);
$stmt->execute();
$solicitud = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$solicitud) {
    header('Location: admin.php');
    exit;
}

// Obtener la ficha socioeconómica del estudiante
$stmt = $conex->prepare("SELECT * FROM fichas_estudiantes WHERE estudiante_id = ? AND estado = 'activo' LIMIT 1");
$stmt->bind_param("i", $solicitud['estudiante_id']);
$stmt->execute();
$ficha = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Solicitud - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Detalles de Solicitud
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
            <div>
                <?php if ($solicitud['estado'] === 'Pendiente'): ?>
                    <button class="btn btn-success me-2" onclick="aprobarSolicitud(<?php echo $solicitud['id']; ?>)">
                        Aprobar Solicitud
                    </button>
                    <button class="btn btn-danger me-2" onclick="rechazarSolicitud(<?php echo $solicitud['id']; ?>)">
                        Rechazar Solicitud
                    </button>
                <?php elseif ($solicitud['estado'] === 'Aprobada'): ?>
                    <button class="btn btn-warning me-2" onclick="finalizarBeca(<?php echo $solicitud['id']; ?>)">
                        Finalizar Beca
                    </button>
                    <button class="btn btn-danger me-2" onclick="darBaja(<?php echo $solicitud['id']; ?>)">
                        Dar de Baja
                    </button>
                <?php endif; ?>
                <a href="admin.php" class="btn btn-secondary">Volver</a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Información del Estudiante</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($solicitud['nombre_usuario']); ?></p>
                        <p><strong>Cédula:</strong> <?php echo htmlspecialchars($solicitud['cedula']); ?></p>
                        <?php if ($ficha): ?>
                            <p><strong>Dirección:</strong> <?php echo htmlspecialchars($ficha['direccion_residencia']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($ficha['email_personal']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Información de la Solicitud</h5>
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
                    <div class="card-body">
                        <div class="mb-3">
                            <h6>Motivo de la Solicitud</h6>
                            <p class="text-muted"><?php echo nl2br(htmlspecialchars($solicitud['motivo_solicitud'])); ?></p>
                        </div>

                        <div class="mb-3">
                            <h6>Información Económica</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Ingresos Familiares:</strong> $<?php echo number_format($solicitud['ingresos_familiares'], 2); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Gastos Familiares:</strong> $<?php echo number_format($solicitud['gastos_familiares'], 2); ?></p>
                                </div>
                            </div>
                        </div>

                        <?php if ($solicitud['problemas_familiares']): ?>
                            <div class="mb-3">
                                <h6>Problemas Familiares</h6>
                                <p class="text-muted"><?php echo nl2br(htmlspecialchars($solicitud['problemas_familiares'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <h6>Información Académica</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Promedio Académico:</strong> <?php echo number_format($solicitud['promedio_academico'], 2); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Materias Reprobadas:</strong> <?php echo $solicitud['materias_reprobadas']; ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h6>Duración de la Beca</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Fecha de Inicio:</strong> <?php echo date('d/m/Y', strtotime($solicitud['fecha_inicio'])); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Fecha de Finalización:</strong> <?php echo date('d/m/Y', strtotime($solicitud['fecha_fin'])); ?></p>
                                </div>
                            </div>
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
                        <input type="hidden" id="solicitudId" name="solicitudId" value="<?php echo $solicitud['id']; ?>">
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

        function mostrarModal(accion) {
            document.getElementById('accion').value = accion;
            modal.show();
        }

        function aprobarSolicitud() {
            mostrarModal('aprobar');
        }

        function rechazarSolicitud() {
            mostrarModal('rechazar');
        }

        function finalizarBeca() {
            mostrarModal('finalizar');
        }

        function darBaja() {
            mostrarModal('baja');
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