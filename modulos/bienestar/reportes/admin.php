<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once 'config.php';

// Obtener filtros
$estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$responsable = isset($_GET['responsable']) ? $_GET['responsable'] : '';

// Construir la consulta SQL base
$sql = "SELECT r.*, 
        CASE 
            WHEN r.estudiante LIKE 'ANON_%' THEN 'Anónimo'
            ELSE u.nombre_usuario 
        END as nombre_estudiante,
        resp.nombre as nombre_responsable
        FROM reportes r
        LEFT JOIN usuarios u ON r.estudiante = CAST(u.id AS CHAR) COLLATE utf8mb4_unicode_ci
        LEFT JOIN responsables_reportes resp ON r.responsable_id = resp.id
        WHERE 1=1";

$params = [];
$types = "";

// Agregar filtros si están presentes
if ($estado) {
    $sql .= " AND r.estado = ?";
    $params[] = $estado;
    $types .= "s";
}

if ($tipo) {
    $sql .= " AND r.tipo = ?";
    $params[] = $tipo;
    $types .= "s";
}

if ($responsable) {
    $sql .= " AND r.responsable_id = ?";
    $params[] = $responsable;
    $types .= "i";
}

$sql .= " ORDER BY r.fecha_creacion DESC";

$stmt = $conex->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Reportes - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <style>
        .table tbody tr {
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .table tbody tr:hover {
            background-color: rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
    <?php include '../sidebar.php'; ?>

    <div class="container-fluid mt-4">
        <h2 class="mb-4">Gestión de Reportes</h2>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="estado" class="form-label">Estado</label>
                        <select class="form-select" id="estado" name="estado">
                            <option value="">Todos</option>
                            <option value="Pendiente" <?php echo $estado === 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="En Proceso" <?php echo $estado === 'En Proceso' ? 'selected' : ''; ?>>En Proceso</option>
                            <option value="Resuelto" <?php echo $estado === 'Resuelto' ? 'selected' : ''; ?>>Resuelto</option>
                            <option value="Cerrado" <?php echo $estado === 'Cerrado' ? 'selected' : ''; ?>>Cerrado</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="tipo" class="form-label">Tipo</label>
                        <select class="form-select" id="tipo" name="tipo">
                            <option value="">Todos</option>
                            <option value="Queja" <?php echo $tipo === 'Queja' ? 'selected' : ''; ?>>Queja</option>
                            <option value="Sugerencia" <?php echo $tipo === 'Sugerencia' ? 'selected' : ''; ?>>Sugerencia</option>
                            <option value="Reclamo" <?php echo $tipo === 'Reclamo' ? 'selected' : ''; ?>>Reclamo</option>
                            <option value="Felicitación" <?php echo $tipo === 'Felicitación' ? 'selected' : ''; ?>>Felicitación</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="responsable" class="form-label">Responsable</label>
                        <select class="form-select" id="responsable" name="responsable">
                            <option value="">Todos</option>
                            <?php 
                            $responsables = obtenerResponsables();
                            foreach ($responsables as $resp): 
                            ?>
                                <option value="<?php echo htmlspecialchars($resp['id']); ?>"
                                        <?php echo $responsable == $resp['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($resp['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary d-block">Filtrar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de reportes -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Asunto</th>
                        <th>Estudiante</th>
                        <th>Estado</th>
                        <th>Responsable</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($reporte = $result->fetch_assoc()): ?>
                        <tr onclick="window.location='ver_reporte.php?id=<?php echo $reporte['id']; ?>'">
                            <td><?php echo $reporte['id']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($reporte['fecha_creacion'])); ?></td>
                            <td><?php echo htmlspecialchars($reporte['tipo']); ?></td>
                            <td><?php echo htmlspecialchars($reporte['asunto']); ?></td>
                            <td><?php echo htmlspecialchars($reporte['nombre_estudiante']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo match($reporte['estado']) {
                                        'Pendiente' => 'warning',
                                        'En Proceso' => 'info',
                                        'Resuelto' => 'success',
                                        'Cerrado' => 'secondary',
                                        default => 'primary'
                                    };
                                ?>">
                                    <?php echo htmlspecialchars($reporte['estado']); ?>
                                </span>
                            </td>
                            <td><?php echo $reporte['nombre_responsable'] ? htmlspecialchars($reporte['nombre_responsable']) : 'No asignado'; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>