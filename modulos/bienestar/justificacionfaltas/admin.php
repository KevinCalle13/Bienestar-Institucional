<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';

$mensaje = '';
$error = '';

// Procesar aprobación/rechazo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $justificacion_id = $_POST['justificacion_id'];
    $estado = $_POST['estado'];
    $observacion_admin = $_POST['observacion_admin'];
    
    // Validar que el estado sea uno de los valores permitidos
    $estados_permitidos = ['Pendiente', 'Aprobado', 'Rechazado'];
    if (!in_array($estado, $estados_permitidos)) {
        $error = "Estado no válido";
    } else {
        // Log de inicio del proceso de actualización
        error_log("INICIANDO ACTUALIZACION: ID=$justificacion_id, Estado=$estado, Observacion=$observacion_admin");
        
        // Iniciar transacción
        $conex->autocommit(FALSE);
        $conex->begin_transaction();
        
        // Actualizar el estado en la base de datos
        $sql = "UPDATE justificaciones SET estado = ?, observacion_admin = ?, fecha_revision = NOW() WHERE id = ?";
        error_log("SQL PREPARADO: $sql");
        
        $stmt = $conex->prepare($sql);
        $stmt->bind_param("ssi", $estado, $observacion_admin, $justificacion_id);
        
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            error_log("SQL EJECUTADO: Filas afectadas = $affected_rows");
            
            // Verificar que la actualización fue exitosa
            if ($affected_rows > 0) {
                // Confirmar la transacción explícitamente
                $conex->commit();
                error_log("TRANSACCION CONFIRMADA para ID: $justificacion_id con estado: $estado");
                
                // Crear nueva conexión para verificar el estado guardado
                $verify_conex = mysqli_connect("localhost", "root", "", "sgi_inan");
                mysqli_set_charset($verify_conex, "utf8mb4");
                
                $verify_sql = "SELECT estado FROM justificaciones WHERE id = ?";
                $verify_stmt = $verify_conex->prepare($verify_sql);
                $verify_stmt->bind_param("i", $justificacion_id);
                $verify_stmt->execute();
                $verify_result = $verify_stmt->get_result();
                $verify_row = $verify_result->fetch_assoc();
                
                $estado_verificado = $verify_row ? $verify_row['estado'] : 'NULL';
                error_log("ESTADO VERIFICADO: $estado_verificado para ID: $justificacion_id");
                
                if ($verify_row && $verify_row['estado'] === $estado) {
                    $mensaje = "Justificación actualizada correctamente";
                    error_log("ACTUALIZACION EXITOSA: Estado $estado guardado correctamente para ID: $justificacion_id");
                } else {
                    $error = "Error: El estado no se guardó correctamente. Estado esperado: $estado, Estado encontrado: $estado_verificado";
                    error_log("ERROR DE VERIFICACION: $error");
                }
                
                mysqli_close($verify_conex);
            } else {
                $conex->rollback();
                $error = "No se encontró la justificación o no hubo cambios";
                error_log("ERROR: $error para ID: $justificacion_id");
            }
        } else {
            $conex->rollback();
            $error = "Error al actualizar la justificación: " . $stmt->error;
            error_log("ERROR SQL: $error");
        }
        
        // Restaurar autocommit
        $conex->autocommit(TRUE);
    }
}

// Filtros
$where = "1=1";
$params = [];
$types = "";

if (isset($_GET['fecha']) && !empty($_GET['fecha'])) {
    $where .= " AND DATE(fecha_falta) = ?";
    $params[] = $_GET['fecha'];
    $types .= "s";
}

if (isset($_GET['estado']) && !empty($_GET['estado'])) {
    $where .= " AND estado = ?";
    $params[] = $_GET['estado'];
    $types .= "s";
}

if (isset($_GET['estudiante']) && !empty($_GET['estudiante'])) {
    $where .= " AND estudiante_id LIKE ?";
    $busqueda = "%{$_GET['estudiante']}%";
    $params[] = $busqueda;
    $types .= "s";
}

// Consulta principal - Mostrar estado real de la base de datos
$sql = "SELECT j.id, j.estudiante_id, j.fecha_falta_inicio, j.fecha_falta_fin, 
        j.motivo, j.documento, j.observaciones, j.fecha_solicitud,
        j.observacion_admin, j.fecha_revision,
        COALESCE(j.estado, 'Pendiente') as estado,
        u.nombre_usuario as nombre_estudiante 
        FROM justificaciones j 
        LEFT JOIN usuarios u ON j.estudiante_id = u.id 
        WHERE $where 
        ORDER BY j.fecha_solicitud DESC";
        
echo "<!-- DEBUG: Consultando estados reales de la base de datos -->";
        
// Log de la consulta para debug
error_log("CONSULTA PRINCIPAL: $sql");

$stmt = $conex->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resultado = $stmt->get_result();

// Log de los estados recuperados para debug
if ($resultado->num_rows > 0) {
    $temp_result = $resultado->fetch_all(MYSQLI_ASSOC);
    foreach ($temp_result as $row) {
        error_log("REGISTRO ID: {$row['id']}, ESTADO: {$row['estado']}, FECHA_REVISION: {$row['fecha_revision']}");
    }
    // Recrear el resultado para el uso normal
    $stmt->execute();
    $resultado = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Justificaciones - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Bienestar Institucional
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../dashboard.php">Volver al Inicio</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Administración de Justificaciones</h2>

        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>¡Éxito!</strong> <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>¡Error!</strong> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <form method="GET" class="mb-4">
            <div class="row">
                <div class="col-md-3">
                    <label for="fecha" class="form-label">Fecha</label>
                    <input type="date" class="form-control" id="fecha" name="fecha" value="<?php echo $_GET['fecha'] ?? ''; ?>">
                </div>
                <div class="col-md-3">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-control" id="estado" name="estado">
                        <option value="">Todos</option>
                        <option value="Pendiente" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="Aprobado" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'Aprobado') ? 'selected' : ''; ?>>Aprobado</option>
                        <option value="Rechazado" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'Rechazado') ? 'selected' : ''; ?>>Rechazado</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="estudiante" class="form-label">ID Estudiante</label>
                    <input type="text" class="form-control" id="estudiante" name="estudiante" value="<?php echo $_GET['estudiante'] ?? ''; ?>" placeholder="ID del estudiante">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="admin.php" class="btn btn-secondary ms-2">Limpiar</a>
                </div>
            </div>
        </form>

        <!-- Lista de justificaciones -->
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <!-- En la tabla donde se muestran las justificaciones -->
                    <tr>
                        <th>ID Estudiante</th>
                        <th>Nombre Estudiante</th>
                        <th>Período de Inasistencia</th>
                        <th>Motivo</th>
                        <th>Fecha Solicitud</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $fila['estudiante_id']; ?></td>
                        <td><?php echo $fila['nombre_estudiante']; ?></td>
                        <td><?php 
                            echo $fila['fecha_falta_inicio']; 
                            if ($fila['fecha_falta_fin'] && $fila['fecha_falta_fin'] != $fila['fecha_falta_inicio']) {
                                echo ' al ' . $fila['fecha_falta_fin'];
                            }
                        ?></td>
                        <td><?php echo $fila['motivo']; ?></td>
                        <td><?php echo $fila['fecha_solicitud']; ?></td>
                        <td>
                            <?php
                            switch($fila['estado']) {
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
                    <form id="formEstado" method="POST" class="d-inline">
                        <input type="hidden" name="justificacion_id" id="justificacion_id">
                        <input type="hidden" name="estado" id="estado_input">
                        <textarea name="observacion_admin" id="observacion_admin" class="form-control mb-2" placeholder="Observaciones"></textarea>
                        <button type="button" class="btn btn-success" onclick="actualizarEstado('Aprobado')">Aprobar</button>
                        <button type="button" class="btn btn-danger" onclick="actualizarEstado('Rechazado')">Rechazar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function verDetalle(id) {
        fetch(`obtener_detalle.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('justificacion_id').value = id;
                let contenido = `
                    <p><strong>Estudiante:</strong> ${data.nombre_estudiante}</p>
                    <p><strong>Fecha de Falta:</strong> ${data.fecha_falta}</p>
                    <p><strong>Motivo:</strong> ${data.motivo}</p>
                    <p><strong>Observaciones:</strong> ${data.observaciones}</p>
                    <p><strong>Documento:</strong> ${data.documento ? `<a href="../../../uploads/justificaciones/${data.documento}" target="_blank">Ver documento</a>` : 'No adjuntado'}</p>
                    <p><strong>Estado:</strong> ${data.estado}</p>
                `;
                document.getElementById('detalleContenido').innerHTML = contenido;
                new bootstrap.Modal(document.getElementById('detalleModal')).show();
            })
            .catch(error => console.error('Error:', error));
    }

    async function actualizarEstado(estado) {
        document.getElementById('estado_input').value = estado;
        const form = document.getElementById('formEstado');
        const formData = new FormData(form);
        const justificacionId = document.getElementById('justificacion_id').value;
        
        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });
            
            if (response.ok) {
                // Verificar si la respuesta contiene un mensaje de éxito
                const responseText = await response.text();
                
                if (responseText.includes('actualizada correctamente') || responseText.includes('Justificación actualizada')) {
                    alert('Estado actualizado correctamente');
                    // Recargar la página para mostrar los cambios reales de la base de datos
                    window.location.reload();
                } else {
                    alert('Error: No se pudo confirmar la actualización');
                    console.error('Respuesta del servidor:', responseText);
                }
            } else {
                alert('Error al actualizar el estado');
                console.error('Error al actualizar el estado');
            }
        } catch (error) {
            alert('Error al procesar la solicitud');
            console.error('Error:', error);
        }
    }
    </script>
</body>
</html>