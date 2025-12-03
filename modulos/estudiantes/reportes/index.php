<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

// Obtener los reportes del estudiante (incluyendo anónimos)
$sql = "SELECT * FROM reportes 
        WHERE estudiante = ? OR 
        (estudiante = CONCAT('ANON_', ?) AND estado != 'Eliminado')
        ORDER BY fecha_creacion DESC";

$stmt = $conex->prepare($sql);
$id_estudiante = $_SESSION['id'];
$stmt->bind_param("ss", $id_estudiante, $id_estudiante);
$stmt->execute();
$resultado = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Reportes - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <?php include '../sidebar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Mis Reportes</h2>
            <a href="crear.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Nuevo Reporte
            </a>
        </div>

        <?php if ($resultado->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Asunto</th>
                            <th>Estado</th>
                            <th>Presentado como</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($reporte = $resultado->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($reporte['fecha_creacion'])); ?></td>
                                <td><?php echo htmlspecialchars($reporte['tipo']); ?></td>
                                <td><?php echo htmlspecialchars($reporte['asunto']); ?></td>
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
                                <td>
                                    <?php 
                                    echo strpos($reporte['estudiante'], 'ANON_') === 0 ? 
                                        'Anónimo' : 
                                        'Identificado';
                                    ?>
                                </td>
                                <td>
                                    <a href="ver.php?id=<?php echo $reporte['id']; ?>" 
                                       class="btn btn-sm btn-info text-white">
                                        Ver Detalles
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                No tienes reportes registrados. ¿Deseas crear uno nuevo?
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>