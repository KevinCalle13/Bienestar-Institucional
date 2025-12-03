<?php
require_once 'check_session.php';
require_once '../../conexion.php';
require_once 'verificar_ficha.php';

// Verificar si el estudiante tiene ficha socioeconómica completada
$estudiante_id = $_SESSION['id'];
if (!verificarFichaSocioeconomica($estudiante_id, $conex)) {
    header("Location: fichas/completar_obligatorio.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Servicios Estudiantiles - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../css/superadmin.css" rel="stylesheet">
    <style>
        .modulo-img {
            width: 128px;
            height: 128px;
            transition: transform 0.3s ease-in-out;
        }
        
        .modulo-img:hover {
            transform: scale(1.2) rotate(5deg);
            cursor: pointer;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Portal Estudiantil
            </a>
            <div class="navbar-nav ms-auto align-items-center">
                <?php
                $nombre_usuario = $_SESSION['nombre_usuario'];
                $query = "SELECT foto_perfil FROM usuarios WHERE nombre_usuario = ?";
                $stmt = mysqli_prepare($conex, $query);
                mysqli_stmt_bind_param($stmt, "s", $nombre_usuario);
                mysqli_stmt_execute($stmt);
                $resultado = mysqli_stmt_get_result($stmt);
                $usuario = mysqli_fetch_assoc($resultado);
                ?>
                <?php if(!empty($usuario['foto_perfil'])): ?>
                    <img src="../../uploads/fotos_perfil/<?php echo htmlspecialchars($usuario['foto_perfil']); ?>?v=<?php echo time(); ?>" alt="Foto de perfil" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                <?php else: ?>
                    <img src="../../assets/default-avatar.png" alt="Foto por defecto" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                <?php endif; ?>
                <span class="nav-item nav-link text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
                <a class="nav-link" href="../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1>Panel de Control - Portal Estudiantil</h1>
        <div class="row mt-4">
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_asistencia.png" alt="Registro de Asistencia" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Registro de Asistencia</h5>
                        <p class="card-text">Consulta tu registro de asistencia</p>
                        <a href="asistencia/index.php" class="btn btn-primary">Ver Registro</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_falta.png" alt="Justificación de Faltas" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Justificación de Faltas</h5>
                        <p class="card-text">Solicita justificación de inasistencias</p>
                        <div class="d-grid gap-2">
                            <a href="justificacionfaltas/solicitud.php" class="btn btn-primary">Solicitar</a>
                            <a href="justificacionfaltas/historial.php" class="btn btn-secondary">Ver Historial</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_cita.avif" alt="Agendamiento de Citas" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Agendamiento de Citas</h5>
                        <p class="card-text">Agenda citas con bienestar estudiantil</p>
                        <a href="citas/agendar.php" class="btn btn-primary">Agendar</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_ficha.png" alt="Ficha Socioeconómica" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Ficha Socioeconómica</h5>
                        <p class="card-text">Consulta y actualiza tu información socioeconómica</p>
                        <div class="d-grid gap-2">
                            <a href="fichas/ver_datos.php" class="btn btn-primary btn-lg">Ver Mis Datos</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_beca.svg" alt="Becas Estudiantiles" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Becas Estudiantiles</h5>
                        <p class="card-text">Solicita y gestiona tus becas</p>
                        <div class="d-grid gap-2">
                            <a href="becas/solicitud.php" class="btn btn-primary">Solicitar Beca</a>
                            <a href="becas/historial.php" class="btn btn-secondary">Ver Mis Becas</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_reporte.svg" alt="Reportes" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Reportes</h5>
                        <p class="card-text">Gestiona tus reportes y quejas</p>
                        <a href="reportes/index.php" class="btn btn-primary">Ver Reportes</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_actividades.svg" alt="Actividades Institucionales" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Actividades Institucionales</h5>
                        <p class="card-text">Consulta las actividades disponibles</p>
                        <a href="actividades/index.php" class="btn btn-primary">Ver Actividades</a>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>