<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'admin_talentohumano' && $_SESSION['rol'] !== 'superadmin') || !isset($_SESSION['nombre_usuario'])) {
    header("Location: ../../login.php");
    exit();
}
?>