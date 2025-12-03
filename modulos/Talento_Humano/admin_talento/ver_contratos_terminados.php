<?php
// Verificar sesión
require_once '../check_session.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'Administrador') {
    header('Location: login.php');
    exit();
}

$carpeta_contratos = __DIR__ . '/contratos_terminados/';
$archivos_contratos = [];

// Leer archivos de contratos terminados
if (is_dir($carpeta_contratos)) {
    $archivos = scandir($carpeta_contratos);
    foreach ($archivos as $archivo) {
        if (pathinfo($archivo, PATHINFO_EXTENSION) === 'txt' && strpos($archivo, 'contrato_terminado_') === 0) {
            $ruta_completa = $carpeta_contratos . $archivo;
            $archivos_contratos[] = [
                'nombre' => $archivo,
                'ruta' => $ruta_completa,
                'fecha_modificacion' => filemtime($ruta_completa),
                'tamaño' => filesize($ruta_completa)
            ];
        }
    }
    
    // Ordenar por fecha de modificación (más reciente primero)
    usort($archivos_contratos, function($a, $b) {
        return $b['fecha_modificacion'] - $a['fecha_modificacion'];
    });
}

// Leer contenido de un archivo específico si se solicita
$contenido_archivo = '';
$archivo_seleccionado = '';
if (isset($_GET['ver']) && !empty($_GET['ver'])) {
    $archivo_solicitado = basename($_GET['ver']); // Seguridad: solo el nombre del archivo
    $ruta_archivo = $carpeta_contratos . $archivo_solicitado;
    
    if (file_exists($ruta_archivo) && strpos($archivo_solicitado, 'contrato_terminado_') === 0) {
        $contenido_archivo = file_get_contents($ruta_archivo);
        $archivo_seleccionado = $archivo_solicitado;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contratos Terminados - Sistema de Gestión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>Navegación</span>
                    </h6>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-home"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="usuarios.php">
                                <i class="fas fa-users"></i> Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="ver_contratos_terminados.php">
                                <i class="fas fa-file-contract"></i> Contratos Terminados
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Contratos Terminados</h1>
                </div>

                <?php if (empty($archivos_contratos)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No se encontraron registros de contratos terminados.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <!-- Lista de archivos -->
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-list"></i> Archivos de Contratos (<?php echo count($archivos_contratos); ?>)
                                    </h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($archivos_contratos as $archivo): ?>
                                            <?php 
                                                $id_usuario = str_replace(['contrato_terminado_', '.txt'], '', $archivo['nombre']);
                                                $clase_activa = ($archivo['nombre'] === $archivo_seleccionado) ? 'active' : '';
                                            ?>
                                            <a href="?ver=<?php echo urlencode($archivo['nombre']); ?>" 
                                               class="list-group-item list-group-item-action <?php echo $clase_activa; ?>">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h6 class="mb-1">Usuario ID: <?php echo htmlspecialchars($id_usuario); ?></h6>
                                                    <small><?php echo date('d/m/Y H:i', $archivo['fecha_modificacion']); ?></small>
                                                </div>
                                                <p class="mb-1">
                                                    <small class="text-muted">
                                                        <i class="fas fa-file-alt"></i> <?php echo number_format($archivo['tamaño'] / 1024, 2); ?> KB
                                                    </small>
                                                </p>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contenido del archivo -->
                        <div class="col-md-8">
                            <?php if (!empty($contenido_archivo)): ?>
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-file-contract"></i> <?php echo htmlspecialchars($archivo_seleccionado); ?>
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <pre class="bg-light p-3 rounded" style="white-space: pre-wrap; font-family: 'Courier New', monospace;"><?php echo htmlspecialchars($contenido_archivo); ?></pre>
                                    </div>
                                    <div class="card-footer">
                                        <a href="<?php echo 'contratos_terminados/' . urlencode($archivo_seleccionado); ?>" 
                                           class="btn btn-primary btn-sm" download>
                                            <i class="fas fa-download"></i> Descargar Archivo
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-file-contract fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">Selecciona un archivo para ver su contenido</h5>
                                        <p class="text-muted">Haz clic en cualquier archivo de la lista para visualizar la información del contrato terminado.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>