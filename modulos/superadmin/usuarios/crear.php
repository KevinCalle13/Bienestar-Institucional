<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cedula = mysqli_real_escape_string($conex, $_POST['cedula']);
    $usuario = mysqli_real_escape_string($conex, $_POST['usuario']);
    $password = mysqli_real_escape_string($conex, $_POST['password']);
    $rol = mysqli_real_escape_string($conex, $_POST['rol']);

    $foto_nombre = null;
    if(isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $foto_nombre = time() . '_' . $_FILES['foto_perfil']['name'];
        $foto_ruta = '../../../uploads/fotos_perfil/' . $foto_nombre;
        
        if(!move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $foto_ruta)) {
            $error = "Error al subir la imagen";
            $foto_nombre = null;
        }
    }

    $query = "INSERT INTO usuarios (cedula, nombre_usuario, contraseña, rol, foto_perfil) VALUES ('$cedula', '$usuario', '$password', '$rol', " . ($foto_nombre ? "'$foto_nombre'" : "NULL") . ")";
    
    if(mysqli_query($conex, $query)) {
        header("Location: index.php");
        exit();
    } else {
        $error = "Error al crear el usuario: " . mysqli_error($conex);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Usuario - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">SGI - Crear Usuario</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Volver</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Crear Nuevo Usuario</h4>
                    </div>
                    <div class="card-body">
                        <?php if(isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="cedula" class="form-label">Cédula</label>
                                <input type="text" class="form-control" id="cedula" name="cedula" required>
                            </div>
                            <div class="mb-3">
                                <label for="usuario" class="form-label">Nombre de Usuario</label>
                                <input type="text" class="form-control" id="usuario" name="usuario" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="foto_perfil" class="form-label">Foto de Perfil</label>
                                <input type="file" class="form-control" id="foto_perfil" name="foto_perfil" accept="image/*">
                            </div>
                            <div class="mb-3">
                                <label for="rol" class="form-label">Rol</label>
                                <select class="form-control" id="rol" name="rol" required>
                                    <option value="superadmin">Superadmin</option>
                                    <option value="admin_bienestar">Admin Bienestar</option>
                                    <option value="admin_talentohumano">Admin Talento Humano</option>
                                    <option value="estudiante">Estudiante</option>
                                    <option value="administrativo">Administrativo</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Crear Usuario</button>
                            <a href="index.php" class="btn btn-secondary">Cancelar</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>