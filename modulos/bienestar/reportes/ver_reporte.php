<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once 'config.php';

if (!isset($_GET['id'])) {
    header('Location: admin.php');
    exit;
}

$reporte_id = $_GET['id'];

// Procesar actualización si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_estado = $_POST['estado'];
    $nuevo_responsable = $_POST['responsable'];
    $observaciones = $_POST['observaciones'];
    
    // Verificar que el responsable esté activo antes de asignarlo
    $check_responsable = "SELECT id FROM responsables_reportes WHERE id = ? AND estado = 'activo'";
    $stmt_check = $conex->prepare($check_responsable);
    $stmt_check->bind_param("i", $nuevo_responsable);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $sql_update = "UPDATE reportes SET 
                       estado = ?,
                       responsable_id = ?,
                       observaciones = ?,
                       fecha_respuesta = NOW()
                       WHERE id = ?";
                       
        $stmt_update = $conex->prepare($sql_update);
        $stmt_update->bind_param("sisi", $nuevo_estado, $nuevo_responsable, $observaciones, $reporte_id);
        
        if ($stmt_update->execute()) {
            header('Location: admin.php');
            exit;
        }
    } else {
        // El responsable no está activo o no existe
        $error_msg = "El responsable seleccionado no está disponible.";
    }
}

// Obtener detalles del reporte
$sql = "SELECT r.*, 
        CASE 
            WHEN r.estudiante LIKE 'ANON_%' THEN 'Anónimo'
            ELSE u.nombre_usuario 
        END as nombre_estudiante,
        resp.nombre as nombre_responsable
        FROM reportes r
        LEFT JOIN usuarios u ON r.estudiante = CAST(u.id AS CHAR) COLLATE utf8mb4_unicode_ci
        LEFT JOIN responsables_reportes resp ON r.responsable_id = resp.id AND resp.estado = 'activo'
        WHERE r.id = ?";

$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $reporte_id);
$stmt->execute();
$reporte = $stmt->get_result()->fetch_assoc();

if (!$reporte) {
    header('Location: admin.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Reporte - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <?php include '../sidebar.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Gestionar Reporte #<?php echo $reporte_id; ?></h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error_msg)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo htmlspecialchars($error_msg); ?>
                        </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <h5>Detalles del Reporte</h5>
                            <dl class="row">
                                <dt class="col-sm-3">Fecha de Creación</dt>
                                <dd class="col-sm-9"><?php echo date('d/m/Y H:i', strtotime($reporte['fecha_creacion'])); ?></dd>
                                
                                <dt class="col-sm-3">Tipo</dt>
                                <dd class="col-sm-9"><?php echo htmlspecialchars($reporte['tipo']); ?></dd>
                                
                                <dt class="col-sm-3">Asunto</dt>
                                <dd class="col-sm-9"><?php echo htmlspecialchars($reporte['asunto']); ?></dd>
                                
                                <dt class="col-sm-3">Descripción</dt>
                                <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($reporte['descripcion'])); ?></dd>
                                
                                <dt class="col-sm-3">Estudiante</dt>
                                <dd class="col-sm-9"><?php echo htmlspecialchars($reporte['nombre_estudiante']); ?></dd>
                            </dl>
                        </div>

                        <form method="POST" class="mb-4">
                            <div class="mb-3">
                                <label for="estado" class="form-label">Estado del Reporte</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="Pendiente" <?php echo $reporte['estado'] === 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                    <option value="En Proceso" <?php echo $reporte['estado'] === 'En Proceso' ? 'selected' : ''; ?>>En Proceso</option>
                                    <option value="Resuelto" <?php echo $reporte['estado'] === 'Resuelto' ? 'selected' : ''; ?>>Resuelto</option>
                                    <option value="Cerrado" <?php echo $reporte['estado'] === 'Cerrado' ? 'selected' : ''; ?>>Cerrado</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="responsable" class="form-label">Asignar Responsable</label>
                                <select class="form-select" id="responsable" name="responsable" required>
                                    <option value="">Seleccionar responsable...</option>
                                    <?php 
                                    // Solo obtener responsables activos
                                    $sql_responsables = "SELECT id, nombre FROM responsables_reportes WHERE estado = 'activo' ORDER BY nombre";
                                    $result_responsables = $conex->query($sql_responsables);
                                    while ($resp = $result_responsables->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo htmlspecialchars($resp['id']); ?>"
                                                <?php echo $reporte['responsable_id'] == $resp['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($resp['nombre']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="observaciones" class="form-label">Observaciones</label>
                                <textarea class="form-control" id="observaciones" name="observaciones" rows="4"><?php echo htmlspecialchars($reporte['observaciones'] ?? ''); ?></textarea>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="admin.php" class="btn btn-secondary">Volver</a>
                                <div>
                                    <a href="generar_doc_reporte.php?id=<?php echo $reporte_id; ?>" class="btn btn-success me-2">
                                        <i class="fas fa-file-word"></i> Descargar Word
                                    </a>
                                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>