<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

// Obtener filtros
$fecha = isset($_GET['fecha']) ? $_GET['fecha'] : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$estudiante = isset($_GET['estudiante']) ? $_GET['estudiante'] : '';

// Construir la consulta SQL base
$sql = "SELECT c.*, 
            e.nombre_usuario as estudiante_nombre,
            DATE(c.fecha_hora) as fecha
            FROM citas c
            INNER JOIN usuarios e ON c.estudiante_id = e.id
            WHERE 1=1";
$params = [];
$types = "";

if ($fecha) {
    $sql .= " AND DATE(c.fecha_hora) = ?";
    $params[] = $fecha;
    $types .= "s";
}

if ($estado) {
    $sql .= " AND c.estado = ?";
    $params[] = $estado;
    $types .= "s";
}

if ($estudiante) {
    $sql .= " AND e.nombre_usuario LIKE ?";
    $params[] = "%$estudiante%";
    $types .= "s";
}

$sql .= " ORDER BY c.fecha_hora ASC";

if (!empty($params)) {
    $stmt = $conex->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conex->query($sql);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Citas - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG- Administración
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../dashboard.php">Volver al Inicio</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Administración de Citas</h2>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="fecha" class="form-label">Fecha</label>
                        <input type="date" class="form-control" id="fecha" name="fecha" 
                               value="<?php echo $fecha; ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="estado" class="form-label">Estado</label>
                        <select class="form-select" id="estado" name="estado">
                            <option value="">Todos</option>
                            <option value="pendiente" <?php echo $estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="confirmada" <?php echo $estado == 'confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                            <option value="cancelada" <?php echo $estado == 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="estudiante" class="form-label">Estudiante</label>
                        <input type="text" class="form-control" id="estudiante" name="estudiante" 
                               value="<?php echo htmlspecialchars($estudiante); ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <a href="admin.php" class="btn btn-secondary">Limpiar Filtros</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de Citas -->
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Hora</th>
                        <th>Estudiante</th>
                        <th>Motivo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cita = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('Y-m-d H:i', strtotime($cita['fecha_hora'])); ?></td>
                        <td><?php echo htmlspecialchars($cita['estudiante_nombre']); ?></td>
                        <td><?php echo htmlspecialchars($cita['motivo']); ?></td>
                        <td>
                            <span class="badge <?php 
                                switch($cita['estado']) {
                                    case 'pendiente':
                                        echo 'bg-warning';
                                        break;
                                    case 'confirmada':
                                        echo 'bg-success';
                                        break;
                                    case 'cancelada':
                                        echo 'bg-danger';
                                        break;
                                    case 'completada':
                                        echo 'bg-info';
                                        break;
                                    default:
                                        echo 'bg-secondary';
                                }
                                ?>">
                                <?php echo ucfirst($cita['estado']); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-info btn-sm" 
                                    onclick="verDetalle(<?php echo $cita['id']; ?>)">
                                Ver Detalle
                            </button>
                            <?php if (strtolower($cita['estado']) == 'pendiente'): ?>
                            <button class="btn btn-success btn-sm" 
                                    onclick="actualizarEstado(<?php echo $cita['id']; ?>, 'confirmada')">
                                Aprobar
                            </button>
                            <button class="btn btn-danger btn-sm" 
                                    onclick="actualizarEstado(<?php echo $cita['id']; ?>, 'cancelada')">
                                Cancelar
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal para ver detalles de la cita -->
    <div class="modal fade" id="detalleModal" tabindex="-1" aria-labelledby="detalleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detalleModalLabel">Detalles de la Cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detalleContent">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <div id="accionesDetalle"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function verDetalle(id) {
        // Mostrar el modal
        const modal = new bootstrap.Modal(document.getElementById('detalleModal'));
        modal.show();
        
        // Limpiar contenido anterior
        document.getElementById('detalleContent').innerHTML = `
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
            </div>
        `;
        document.getElementById('accionesDetalle').innerHTML = '';
        
        // Cargar detalles
        fetch('obtener_detalles.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const cita = data.cita;
                let estadoClase = '';
                switch(cita.estado) {
                    case 'pendiente':
                        estadoClase = 'bg-warning';
                        break;
                    case 'confirmada':
                        estadoClase = 'bg-success';
                        break;
                    case 'cancelada':
                        estadoClase = 'bg-danger';
                        break;
                    case 'completada':
                        estadoClase = 'bg-info';
                        break;
                    default:
                        estadoClase = 'bg-secondary';
                }

                document.getElementById('detalleContent').innerHTML = `
                     <div class="row">
                         <div class="col-md-12">
                             <h6>Información del Estudiante</h6>
                             <p><strong>Nombre:</strong> ${cita.estudiante_nombre}</p>
                             <p><strong>Cédula:</strong> ${cita.estudiante_cedula}</p>
                         </div>
                     </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Detalles de la Cita</h6>
                            <p><strong>Fecha:</strong> ${cita.fecha}</p>
                            <p><strong>Hora:</strong> ${cita.hora}</p>
                            <p><strong>Estado:</strong> <span class="badge ${estadoClase}">${cita.estado.charAt(0).toUpperCase() + cita.estado.slice(1)}</span></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Motivo de la Consulta</h6>
                            <p>${cita.motivo}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-12">
                            <h6>Información Adicional</h6>
                            <p><strong>Fecha de Solicitud:</strong> ${new Date(cita.created_at).toLocaleString('es-ES')}</p>
                            <p><strong>Última Actualización:</strong> ${new Date(cita.updated_at).toLocaleString('es-ES')}</p>
                        </div>
                    </div>
                `;
                
                // Agregar botones de acción si la cita está pendiente
                if (cita.estado === 'pendiente') {
                    document.getElementById('accionesDetalle').innerHTML = `
                        <button class="btn btn-success me-2" onclick="actualizarEstadoDesdeDetalle(${cita.id}, 'confirmada')">
                            Aprobar Cita
                        </button>
                        <button class="btn btn-danger" onclick="actualizarEstadoDesdeDetalle(${cita.id}, 'cancelada')">
                            Cancelar Cita
                        </button>
                    `;
                }
            } else {
                document.getElementById('detalleContent').innerHTML = `
                    <div class="alert alert-danger" role="alert">
                        Error al cargar los detalles: ${data.error}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('detalleContent').innerHTML = `
                <div class="alert alert-danger" role="alert">
                    Error al cargar los detalles de la cita.
                </div>
            `;
        });
    }
    
    function actualizarEstadoDesdeDetalle(id, estado) {
        actualizarEstado(id, estado);
        // Cerrar el modal después de actualizar
        const modal = bootstrap.Modal.getInstance(document.getElementById('detalleModal'));
        modal.hide();
    }
    
    function actualizarEstado(id, estado) {
        if (!confirm('¿Está seguro de ' + (estado === 'confirmada' ? 'aprobar' : 'cancelar') + ' esta cita?')) {
            return;
        }

        const formData = new FormData();
        formData.append('id', id);
        formData.append('estado', estado);

        fetch('actualizar_estado.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error al actualizar el estado: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    </script>
</body>
</html>