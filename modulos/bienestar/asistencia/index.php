<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';

if (!isset($_SESSION['nombre_usuario'])) {
    header("Location: ../../../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control de Asistencia - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <style>
        .feature-card {
            transition: transform 0.3s ease-in-out;
            margin-bottom: 20px;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Control de Asistencia
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1 class="text-center mb-4">Sistema de Control de Asistencia</h1>
        
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">📅</div>
                        <h5 class="card-title">Crear Evento</h5>
                        <p class="card-text">Crear nuevos eventos para el control de asistencia</p>
                        <a href="crear_evento.php" class="btn btn-primary">Acceder</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">📋</div>
                        <h5 class="card-title">Gestionar Eventos</h5>
                        <p class="card-text">Ver y gestionar todos los eventos creados</p>
                        <a href="listar_eventos.php" class="btn btn-primary">Acceder</a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">✓</div>
                        <h5 class="card-title">Registrar Asistencias</h5>
                        <p class="card-text">Confirmar asistencias con códigos de estudiantes</p>
                        <a href="listar_eventos.php" class="btn btn-primary">Acceder</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>