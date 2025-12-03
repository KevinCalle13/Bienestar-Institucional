<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

// Obtener la ficha socioeconómica del estudiante
$stmt = $conex->prepare("SELECT * FROM fichas_estudiantes WHERE estudiante_id = ? AND estado = 'activo' LIMIT 1");
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
$ficha = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Obtener el promedio académico y materias reprobadas (esto deberá adaptarse según tu sistema)
$promedio = 0.0;
$materias_reprobadas = 0;

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $motivo = $_POST['motivo'];
    $problemas = $_POST['problemas'] ?? null;
    $promedio = $_POST['promedio'];
    $materias_reprobadas = $_POST['materias_reprobadas'];
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    
    // Procesar archivo
    $archivo = '';
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
        $extension = pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION);
        $archivo = uniqid() . '.' . $extension;
        $ruta_destino = '../../../uploads/becas/' . $archivo;
        
        if (!move_uploaded_file($_FILES['archivo']['tmp_name'], $ruta_destino)) {
            $error = "Error al subir el archivo.";
        }
    }
    
    if (!isset($error)) {
        $stmt = $conex->prepare("INSERT INTO becas_estudiantes (estudiante_id, motivo_solicitud, 
            ingresos_familiares, gastos_familiares, promedio_academico, materias_reprobadas, 
            problemas_familiares, archivo_respaldo, fecha_inicio, fecha_fin, estado) 
            VALUES (?, ?, 0, 0, ?, ?, ?, ?, ?, ?, 'Pendiente')");
        
        $stmt->bind_param("isdiisss", $_SESSION['id'], $motivo, $promedio, $materias_reprobadas, 
            $problemas, $archivo, $fecha_inicio, $fecha_fin);
        
        if ($stmt->execute()) {
            header("Location: index.php?success=1");
            exit;
        } else {
            $error = "Error al guardar la solicitud.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud de Beca - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Solicitud de Beca
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1 class="text-center mb-4">Solicitud de Beca Estudiantil</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Información de la Solicitud</h5>
                    
                    <div class="mb-3">
                        <label for="motivo" class="form-label">Motivo de la Solicitud *</label>
                        <textarea class="form-control" id="motivo" name="motivo" rows="3" required></textarea>
                    </div>



                    <div class="mb-3">
                        <label for="problemas" class="form-label">Problemas Familiares (Opcional)</label>
                        <textarea class="form-control" id="problemas" name="problemas" rows="3"></textarea>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Información Académica</h5>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="promedio" class="form-label">Promedio Académico *</label>
                            <input type="number" step="0.01" min="0" max="10" class="form-control" 
                                id="promedio" name="promedio" value="<?php echo $promedio; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="materias_reprobadas" class="form-label">Materias Reprobadas</label>
                            <input type="number" min="0" class="form-control" id="materias_reprobadas" 
                                name="materias_reprobadas" value="<?php echo $materias_reprobadas; ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Duración de la Beca</h5>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fecha_inicio" class="form-label">Fecha de Inicio *</label>
                            <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fecha_fin" class="form-label">Fecha de Finalización *</label>
                            <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Documentación de Respaldo</h5>
                    
                    <div class="mb-3">
                        <label for="archivo" class="form-label">Archivo de Respaldo (PDF, máximo 5MB) *</label>
                        <input type="file" class="form-control" id="archivo" name="archivo" 
                            accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">Enviar Solicitud</button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación del formulario
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()

        // Validación de fechas
        document.getElementById('fecha_fin').addEventListener('change', function() {
            var inicio = new Date(document.getElementById('fecha_inicio').value)
            var fin = new Date(this.value)
            
            if (fin <= inicio) {
                this.setCustomValidity('La fecha de finalización debe ser posterior a la fecha de inicio')
            } else {
                this.setCustomValidity('')
            }
        })
    </script>
</body>
</html>