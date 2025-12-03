<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

// Obtener todas las fichas con información del estudiante
$sql = "SELECT f.*, u.nombre_usuario, u.cedula 
        FROM fichas_estudiantes f 
        INNER JOIN usuarios u ON f.estudiante_id = u.id 
        WHERE f.estado = 'activo' 
        ORDER BY f.fecha_creacion DESC";
$result = $conex->query($sql);

// Obtener estadísticas generales
$stats_sql = [
    'total_fichas' => "SELECT COUNT(*) as total FROM fichas_estudiantes WHERE estado = 'activo'",
    'promedio_general' => "SELECT AVG(promedio_actual) as promedio FROM fichas_estudiantes WHERE estado = 'activo'",
    'distribucion_programas' => "SELECT programa_academico, COUNT(*) as total 
                                FROM fichas_estudiantes 
                                WHERE estado = 'activo' 
                                GROUP BY programa_academico",
    'distribucion_semestres' => "SELECT semestre, COUNT(*) as total 
                                FROM fichas_estudiantes 
                                WHERE estado = 'activo' 
                                GROUP BY semestre 
                                ORDER BY semestre",
    'distribucion_estratos' => "SELECT estrato, COUNT(*) as total 
                                FROM fichas_estudiantes 
                                WHERE estado = 'activo' 
                                GROUP BY estrato 
                                ORDER BY estrato"
];

$stats = [];
foreach ($stats_sql as $key => $query) {
    $stats[$key] = $conex->query($query);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Fichas Estudiantiles - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1>Administración de Fichas Estudiantiles</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-success" onclick="exportarExcel()">Exportar a Excel</button>
                    </div>
                </div>

                <!-- Estadísticas generales -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">Total de Fichas</h5>
                                <p class="card-text display-4">
                                    <?php 
                                    $total = $stats['total_fichas']->fetch_assoc();
                                    echo $total['total'];
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">Promedio General</h5>
                                <p class="card-text display-4">
                                    <?php 
                                    $promedio = $stats['promedio_general']->fetch_assoc();
                                    echo number_format($promedio['promedio'], 2);
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">Distribución por Programa</h5>
                                <canvas id="programasChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">Distribución por Semestre</h5>
                                <canvas id="semestresChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">Distribución por Estrato</h5>
                                <canvas id="estratosChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de fichas -->
                <div class="card mb-4">
                    <div class="card-body">
                        <table id="fichasTable" class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Estudiante</th>
                                    <th>Cédula</th>
                                    <th>Programa</th>
                                    <th>Semestre</th>
                                    <th>Promedio</th>
                                    <th>Fecha Creación</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($ficha = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($ficha['nombre_usuario']); ?></td>
                                        <td><?php echo htmlspecialchars($ficha['cedula']); ?></td>
                                        <td><?php echo htmlspecialchars($ficha['programa_academico']); ?></td>
                                        <td><?php echo htmlspecialchars($ficha['semestre']); ?></td>
                                        <td><?php echo htmlspecialchars($ficha['promedio_actual']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($ficha['fecha_creacion'])); ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="ver_ficha.php?id=<?php echo $ficha['id']; ?>" class="btn btn-sm btn-info">Ver</a>
                                                <a href="editar_ficha.php?id=<?php echo $ficha['id']; ?>" class="btn btn-sm btn-warning">Editar</a>
                                                <button onclick="confirmarEliminar(<?php echo $ficha['id']; ?>)" class="btn btn-sm btn-danger">Eliminar</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>

    <script>
        // Inicializar DataTable
        $(document).ready(function() {
            $('#fichasTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json'
                },
                order: [[5, 'desc']]
            });
        });

        // Función para confirmar eliminación
        function confirmarEliminar(id) {
            if (confirm('¿Está seguro de que desea eliminar esta ficha?')) {
                window.location.href = 'eliminar_ficha.php?id=' + id;
            }
        }

        // Función para exportar a Excel
        function exportarExcel() {
            window.location.href = 'exportar_fichas.php';
        }

        // Datos para los gráficos
        const programasData = {
            labels: [<?php 
                $programas = [];
                $totales = [];
                while ($row = $stats['distribucion_programas']->fetch_assoc()) {
                    $programas[] = "'" . $row['programa_academico'] . "'";
                    $totales[] = $row['total'];
                }
                echo implode(',', $programas);
            ?>],
            datasets: [{
                data: [<?php echo implode(',', $totales); ?>],
                backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF']
            }]
        };

        const semestresData = {
            labels: [<?php 
                $semestres = [];
                $totales = [];
                while ($row = $stats['distribucion_semestres']->fetch_assoc()) {
                    $semestres[] = "'Semestre " . $row['semestre'] . "'";
                    $totales[] = $row['total'];
                }
                echo implode(',', $semestres);
            ?>],
            datasets: [{
                label: 'Estudiantes por Semestre',
                data: [<?php echo implode(',', $totales); ?>],
                backgroundColor: '#36A2EB'
            }]
        };

        const estratosData = {
            labels: [<?php 
                $estratos = [];
                $totales = [];
                while ($row = $stats['distribucion_estratos']->fetch_assoc()) {
                    $estratos[] = "'Estrato " . $row['estrato'] . "'";
                    $totales[] = $row['total'];
                }
                echo implode(',', $estratos);
            ?>],
            datasets: [{
                label: 'Estudiantes por Estrato',
                data: [<?php echo implode(',', $totales); ?>],
                backgroundColor: '#FFCE56'
            }]
        };

        // Crear gráficos
        new Chart(document.getElementById('programasChart'), {
            type: 'pie',
            data: programasData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });

        new Chart(document.getElementById('semestresChart'), {
            type: 'bar',
            data: semestresData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        new Chart(document.getElementById('estratosChart'), {
            type: 'bar',
            data: estratosData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>