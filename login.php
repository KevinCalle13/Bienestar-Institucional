<?php
session_start();
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cedula = mysqli_real_escape_string($conex, $_POST['cedula']);
    $password = mysqli_real_escape_string($conex, $_POST['password']);
    
    $query = "SELECT * FROM usuarios WHERE cedula = '$cedula' AND contraseña = '$password'";
    $resultado = mysqli_query($conex, $query);
    
    if($row = mysqli_fetch_assoc($resultado)) {
        $_SESSION['id'] = $row['id'];
        $_SESSION['nombre_usuario'] = $row['nombre_usuario'];
        $_SESSION['rol'] = $row['rol'];
        
        // Agregar registro de depuración
        error_log("Login exitoso - Usuario: " . $_SESSION['nombre_usuario'] . " Rol: " . $_SESSION['rol']);
        
        switch($_SESSION['rol']) {
            case 'superadmin':
                header("Location: modulos/superadmin/dashboard.php");
                break;
            case 'admin_bienestar':
                header("Location: modulos/bienestar/dashboard.php");
                break;
            case 'admin_talentohumano':
                header("Location: modulos/Talento_Humano/admin_talento/index.php");
                break;
            case 'estudiante':
                header("Location: modulos/estudiantes/dashboard.php");
                break;
            case 'administrativo':
                header("Location: modulos/administrativo/dashboard.php");
                break;
            default:
                error_log("Rol no reconocido: " . $_SESSION['rol']);
                header("Location: error.php");
        }
        exit();
    } else {
        error_log("Intento de login fallido - Cédula: " . $cedula);
        $error = "Cédula o contraseña incorrectos";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIG - Sistema INTEGRAL DE GESTIÓN INAN</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="login-container">
        <img src="assets/logo_inan.jpg" alt="INAN Logo" class="logo">
        <h1 class="sgi-title">SIG - INSTITUTO SUPERIOR TECNOLOGICO INAN</h1>
        
        <?php if(isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <input type="text" name="cedula" placeholder="Número de Cédula" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" placeholder="Contraseña" required>
            </div>
            <button type="submit" class="btn-login">Iniciar Sesión</button>
        </form>
    </div>
</body>
</html>