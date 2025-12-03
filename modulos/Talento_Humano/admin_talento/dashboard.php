<?php
require_once '../check_session.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Talento Humano</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <a href="index.php">
                <img src="images/logoinan.png" alt="Logo INAN" class="logo">
            </a>
            <h1>Dashboard - Talento Humano</h1>
        </div>
        <nav>
            <div class="menu-icon">
                <i class="fas fa-bars"></i>
            </div>
            <ul class="menu">
                <li><a href="usuarios.php">USUARIOS</a></li>
                <li><a href="perfiles.php">PERFILES</a></li>
                <li><a href="sucursales.php">SUCURSALES</a></li>
                <li><a href="contratos_nuevo.php">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="evaluacion_docente.php">EVALUACIÓN DOCENTE</a></li>
                <li><a href="../../logout.php">CERRAR SESIÓN</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="welcome-container">
            <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></h2>
            <p>Panel de administración de Talento Humano</p>
            
            <div class="dashboard-cards">
                <div class="card">
                    <i class="fas fa-users"></i>
                    <h3>Gestión de Usuarios</h3>
                    <p>Administrar usuarios del sistema</p>
                    <a href="usuarios.php" class="btn">Acceder</a>
                </div>
                
                <div class="card">
                    <i class="fas fa-user-tie"></i>
                    <h3>Perfiles</h3>
                    <p>Gestionar perfiles de empleados</p>
                    <a href="perfiles.php" class="btn">Acceder</a>
                </div>
                
                <div class="card">
                    <i class="fas fa-building"></i>
                    <h3>Sucursales</h3>
                    <p>Administrar sucursales</p>
                    <a href="sucursales.php" class="btn">Acceder</a>
                </div>
                
                <div class="card">
                    <i class="fas fa-file-contract"></i>
                    <h3>Contratos</h3>
                    <p>Gestión de contratos</p>
                    <a href="contratos_nuevo.php" class="btn">Acceder</a>
                </div>
                
                <div class="card">
                    <i class="fas fa-calendar-check"></i>
                    <h3>Permisos</h3>
                    <p>Gestionar permisos y vacaciones</p>
                    <a href="permisos.php" class="btn">Acceder</a>
                </div>
                
                <div class="card">
                    <i class="fas fa-book"></i>
                    <h3>Manual de Procesos</h3>
                    <p>Consultar manual de procesos</p>
                    <a href="manual.php" class="btn">Acceder</a>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2025 Sistema de Gestión y Administración - Talento Humano</p>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>