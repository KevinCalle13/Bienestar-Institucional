<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if (!isset($_GET['evento_id'])) {
    header('Location: listar_eventos.php');
    exit;
}

$evento_id = $_GET['evento_id'];

// Obtener información del evento
$query = "SELECT * FROM eventos WHERE id = ?";
$stmt = $conex->prepare($query);
$stmt->bind_param("i", $evento_id);
$stmt->execute();
$evento = $stmt->get_result()->fetch_assoc();

if (!$evento || $evento['estado'] !== 'activo') {
    header('Location: listar_eventos.php');
    exit;
}

// Procesar el registro de asistencia
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = $_POST['codigo'];
    
    // Verificar si el código existe y está pendiente
    $query = "SELECT a.*, u.nombre_usuario 
             FROM asistencias a 
             JOIN usuarios u ON a.estudiante_id = u.id 
             WHERE a.evento_id = ? AND a.codigo_registro = ? AND a.estado = 'pendiente'";
    $stmt = $conex->prepare($query);
    $stmt->bind_param("is", $evento_id, $codigo);
    $stmt->execute();
    $asistencia = $stmt->get_result()->fetch_assoc();

    if ($asistencia) {
        // Confirmar la asistencia
        $query = "UPDATE asistencias 
                 SET estado = 'confirmado', 
                     confirmado_por = ?, 
                     fecha_confirmacion = CURRENT_TIMESTAMP 
                 WHERE id = ?";
        $stmt = $conex->prepare($query);
        $stmt->bind_param("ii", $_SESSION['user_id'], $asistencia['id']);
        
        if ($stmt->execute()) {
            $mensaje = "Asistencia confirmada para " . $asistencia['nombre_usuario'];
            $tipo = "success";
        } else {
            $mensaje = "Error al confirmar la asistencia.";
            $tipo = "danger";
        }
    } else {
        $mensaje = "Código no válido o ya confirmado.";
        $tipo = "warning";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Asistencia - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Registrar Asistencia
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="listar_eventos.php">Volver</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <?php if (isset($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Registrar Asistencia - <?php echo htmlspecialchars($evento['nombre']); ?></h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="codigo" class="form-label">Código de Asistencia</label>
                                <input type="text" class="form-control" id="codigo" name="codigo" 
                                       required maxlength="4" pattern="[0-9]{4}" 
                                       placeholder="Ingrese el código de 4 dígitos">
                            </div>
                            <button type="submit" class="btn btn-primary">Confirmar Asistencia</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enfocar automáticamente el campo de código
        document.getElementById('codigo').focus();
    </script>
</body>
</html>