<?php
require_once 'check_session.php';
require_once '../../conexion.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienestar Institucional INAN - SIG</title>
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
                SIG - Bienestar Institucional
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
        <h1>Panel de Control - Departamento de Bienestar Institucional</h1>
        <div class="row mt-4">
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_asistencia.png" alt="Control de Asistencia" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Control de Asistencia</h5>
                        <p class="card-text">Gestionar la asistencia de estudiantes</p>
                        <a href="asistencia/index.php" class="btn btn-primary">Gestionar</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_falta.png" alt="Justificación de Faltas" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Justificación de Faltas</h5>
                        <p class="card-text">Administrar justificaciones de inasistencias</p>
                        <a href="justificacionfaltas/admin.php" class="btn btn-primary">Gestionar</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_cita.avif" alt="Agendamiento de Citas" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Agendamiento de Citas</h5>
                        <p class="card-text">Gestionar citas de atención</p>
                        <a href="citas/admin.php" class="btn btn-primary">Gestionar</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_ficha.png" alt="Ficha Socioeconómica" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Ficha Socioeconómica</h5>
                        <p class="card-text">Administrar fichas socioeconómicas</p>
                        <a href="fichas/admin.php" class="btn btn-primary">Gestionar</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_beca.svg" alt="Gestión de Becas" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Gestión de Becas</h5>
                        <p class="card-text">Administrar solicitudes de becas</p>
                        <a href="becas/admin.php" class="btn btn-primary">Gestionar</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="../../assets/logo_reporte.svg" alt="Gestión de Reportes" 
                             class="card-img-top mb-3 modulo-img">
                        <h5 class="card-title">Gestión de Reportes</h5>
                        <p class="card-text">Administrar reportes y quejas</p>
                        <a href="reportes/admin.php" class="btn btn-primary">Gestionar</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <svg class="card-img-top mb-3 modulo-img" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M19 4H5C3.89543 4 3 4.89543 3 6V20C3 21.1046 3.89543 22 5 22H19C20.1046 22 21 21.1046 21 20V6C21 4.89543 20.1046 4 19 4Z" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M16 2V6" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M8 2V6" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M3 10H21" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M8 14H8.01" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M12 14H12.01" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M16 14H16.01" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M8 18H8.01" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M12 18H12.01" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M16 18H16.01" stroke="#2196F3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <h5 class="card-title">Actividades Institucionales</h5>
                        <p class="card-text">Gestionar actividades del instituto</p>
                        <a href="actividades/index.php" class="btn btn-primary">Gestionar</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
