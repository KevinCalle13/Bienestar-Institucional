<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'];
    $asunto = $_POST['asunto'];
    $descripcion = $_POST['descripcion'];
    $es_anonimo = isset($_POST['es_anonimo']) ? 1 : 0;
    
    // Determinar el identificador del estudiante
    $estudiante = $es_anonimo ? 'ANON_' . $_SESSION['id'] : $_SESSION['id'];
    
    $sql = "INSERT INTO reportes (tipo, asunto, descripcion, estudiante, estado, fecha_creacion) 
            VALUES (?, ?, ?, ?, 'Pendiente', NOW())";
            
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("ssss", $tipo, $asunto, $descripcion, $estudiante);
    
    if ($stmt->execute()) {
        header('Location: index.php');
        exit;
    } else {
        $mensaje = "Error al crear el reporte.";
        $tipo_mensaje = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Nuevo Reporte - SIG</title>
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
                        <h3 class="card-title">Crear Nuevo Reporte</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($mensaje): ?>
                            <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                                <?php echo $mensaje; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="tipo" class="form-label">Tipo de Reporte</label>
                                <select class="form-select" id="tipo" name="tipo" required>
                                    <option value="">Seleccione un tipo...</option>
                                    <option value="Queja">Queja</option>
                                    <option value="Sugerencia">Sugerencia</option>
                                    <option value="Reclamo">Reclamo</option>
                                    <option value="Denuncia">Denuncia</option>
                                    <option value="Felicitación">Felicitación</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="asunto" class="form-label">Asunto</label>
                                <input type="text" class="form-control" id="asunto" name="asunto" 
                                       required maxlength="255">
                            </div>

                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" 
                                          rows="5" required></textarea>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="es_anonimo" 
                                       name="es_anonimo">
                                <label class="form-check-label" for="es_anonimo">
                                    Presentar este reporte de forma anónima
                                </label>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    Enviar Reporte
                                </button>
                                <a href="index.php" class="btn btn-secondary">Cancelar</a>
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