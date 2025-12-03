<?php
// Redirección automática a la carpeta contra
header('Location: contra/index.php');
exit();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Cabecera y menú de navegación -->
    <header>
        <div class="logo-container">
            <a href="index.php">
                <img src="images/logoinan.png" alt="Logo INAN" class="logo">
            </a>
            <h1>Sistema de Gestión y Administración - Talento Humano</h1>
        </div>
        <nav>
            <div class="menu-toggle">
                <i class="fas fa-bars"></i>
            </div>
            <ul class="nav-menu">
                <li><a href="usuarios.php">USUARIOS</a></li>
                <li><a href="perfiles.php">PERFILES</a></li>
                <li><a href="contratos.php" class="active">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
            </ul>
        </nav>
    </header>

    <!-- Contenido principal -->
    <main>
        <section class="content-section">
            <h2>Gestión de Contratos</h2>
            <p>Esta sección está en desarrollo. Próximamente podrá gestionar los contratos del sistema.</p>
            
            <div class="placeholder-content">
                <i class="fas fa-file-contract fa-5x"></i>
                <p>Funcionalidad en construcción</p>
            </div>
        </section>
    </main>

    <!-- Pie de página -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Sistema de Gestión y Administración - Talento Humano</p>
    </footer>

    <!-- Scripts -->
    <script src="js/script.js"></script>
</body>
</html>