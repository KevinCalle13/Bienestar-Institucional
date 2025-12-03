<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['id'])) {
        $error = "Error: ID de usuario no disponible";
    } else {
        $estudiante_id = $_SESSION['id'];
        $fecha_falta_inicio = $_POST['fecha_falta_inicio'];
        $fecha_falta_fin = $_POST['fecha_falta_fin'];
        $motivo = $_POST['motivo'];
        $observaciones = $_POST['observaciones'];
        
        // Manejo del archivo
        $documento = '';
        if (isset($_FILES['documento']) && $_FILES['documento']['error'] === UPLOAD_ERR_OK) {
            $archivo_temporal = $_FILES['documento']['tmp_name'];
            $nombre_archivo = $_FILES['documento']['name'];
            $extension = pathinfo($nombre_archivo, PATHINFO_EXTENSION);
            $documento = uniqid() . '.' . $extension;
            move_uploaded_file($archivo_temporal, '../../../uploads/justificaciones/' . $documento);
        }
        
        $sql = "INSERT INTO justificaciones (estudiante_id, fecha_falta_inicio, fecha_falta_fin, motivo, documento, observaciones, estado, fecha_solicitud) 
                VALUES (?, ?, ?, ?, ?, ?, 'Pendiente', NOW())";
        $stmt = $conex->prepare($sql);
        $stmt->bind_param("isssss", $estudiante_id, $fecha_falta_inicio, $fecha_falta_fin, $motivo, $documento, $observaciones);
        
        if ($stmt->execute()) {
            $mensaje = "Justificación enviada correctamente";
        } else {
            $error = "Error al enviar la justificación";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud de Justificación - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Portal Estudiantil
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../dashboard.php">Volver al Inicio</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Solicitud de Justificación de Inasistencia</h2>
        
        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success"><?php echo $mensaje; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="mt-4">
            <div class="mb-3">
                <label for="fecha_falta_inicio" class="form-label">Fecha Inicial de la Inasistencia</label>
                <input type="date" class="form-control" id="fecha_falta_inicio" name="fecha_falta_inicio" required>
            </div>

            <div class="mb-3">
                <label for="fecha_falta_fin" class="form-label">Fecha Final de la Inasistencia</label>
                <input type="date" class="form-control" id="fecha_falta_fin" name="fecha_falta_fin" required>
            </div>

            <div class="mb-3">
                <label for="motivo" class="form-label">Motivo de la Justificación</label>
                <select class="form-control" id="motivo" name="motivo" required>
                    <option value="">Seleccione un motivo</option>
                    <option value="Enfermedad">Enfermedad</option>
                    <option value="Problema Familiar">Problema Familiar</option>
                    <option value="Trámites">Trámites</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="documento" class="form-label">Documento de Respaldo</label>
                <input type="file" class="form-control" id="documento" name="documento" accept=".pdf,.jpg,.jpeg,.png" required>
                <small class="text-muted">Formatos permitidos: PDF, JPG, JPEG, PNG</small>
            </div>

            <div class="mb-3">
                <label for="observaciones" class="form-label">Observaciones Adicionales</label>
                <textarea class="form-control" id="observaciones" name="observaciones" rows="3"></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Enviar Justificación</button>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const fechaInicio = document.getElementById('fecha_falta_inicio');
        const fechaFin = document.getElementById('fecha_falta_fin');
    
        // Establecer la fecha mínima como la fecha actual
        const today = new Date().toISOString().split('T')[0];
        fechaInicio.min = today;
    
        fechaInicio.addEventListener('change', function() {
            fechaFin.min = fechaInicio.value;
            if (fechaFin.value && fechaFin.value < fechaInicio.value) {
                fechaFin.value = fechaInicio.value;
            }
        });
    
        fechaFin.addEventListener('change', function() {
            if (fechaFin.value < fechaInicio.value) {
                alert('La fecha final no puede ser anterior a la fecha inicial');
                fechaFin.value = fechaInicio.value;
            }
        });
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>