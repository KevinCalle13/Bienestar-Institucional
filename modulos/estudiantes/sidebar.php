<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="../dashboard.php">
            <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
            SIG - Servicios Estudiantiles
        </a>
        <div class="navbar-nav ms-auto align-items-center">
            <span class="nav-item nav-link text-light me-3">
                <?php echo $_SESSION['nombre_usuario']; ?>
            </span>
            <a class="btn btn-outline-light" href="../../../logout.php">Cerrar Sesión</a>
        </div>
    </div>
</nav>

