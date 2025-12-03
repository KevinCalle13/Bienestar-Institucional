<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);

if (!isset($_GET['evento_id'])) {
    header('Location: index.php');
    exit;
}

$evento_id = $_GET['evento_id'];
$estudiante_id = $_SESSION['id'];

// Verificar si el evento existe y está activo
$query = "SELECT * FROM eventos WHERE id = ? AND estado = 'activo'";
$stmt = $conex->prepare($query);
$stmt->bind_param("i", $evento_id);
$stmt->execute();
$evento = $stmt->get_result()->fetch_assoc();

if (!$evento) {
    header('Location: index.php');
    exit;
}

// Verificar si ya tiene una asistencia registrada para este evento
$query = "SELECT * FROM asistencias WHERE evento_id = ? AND estudiante_id = ?";
$stmt = $conex->prepare($query);
$stmt->bind_param("ii", $evento_id, $estudiante_id);
$stmt->execute();
$asistencia_existente = $stmt->get_result()->fetch_assoc();

if ($asistencia_existente) {
    $mensaje = "Ya tienes una asistencia registrada para este evento. Tu código es: " . $asistencia_existente['codigo_registro'];
    $tipo = "info";
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Generar código aleatorio de 4 dígitos
    $codigo = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
    
    // Registrar la asistencia
    $query = "INSERT INTO asistencias (evento_id, estudiante_id, codigo_registro) VALUES (?, ?, ?)";
    $stmt = $conex->prepare($query);
    $stmt->bind_param("iis", $evento_id, $estudiante_id, $codigo);
    
    if ($stmt->execute()) {
        $mensaje = "Asistencia registrada exitosamente. Tu código es: " . $codigo;
        $tipo = "success";
    } else {
        $mensaje = "Error al registrar la asistencia.";
        $tipo = "danger";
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
                <a class="nav-link" href="index.php">Volver</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <?php if (isset($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Registrar Asistencia</h4>
                    </div>
                    <div class="card-body">
                        <h5><?php echo htmlspecialchars($evento['nombre']); ?></h5>
                        <p class="text-muted">
                            Fecha: <?php echo date('d/m/Y', strtotime($evento['fecha'])); ?><br>
                            Hora: <?php echo date('H:i', strtotime($evento['hora'])); ?><br>
                            Lugar: <?php echo htmlspecialchars($evento['lugar']); ?>
                        </p>
                        <hr>
                        <?php if ($asistencia_existente): ?>
                            <div class="alert alert-info">
                                <h5>Tu código de asistencia:</h5>
                                <div class="display-4 text-center my-3"><?php echo $asistencia_existente['codigo_registro']; ?></div>
                                <p class="mb-0">Muestra este código al personal de bienestar institucional para confirmar tu asistencia.</p>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="">
                                <p>Al hacer clic en el botón, se generará un código único de asistencia que deberás mostrar al personal de bienestar institucional.</p>
                                <button type="submit" class="btn btn-primary btn-lg w-100">Registrar Mi Asistencia</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>