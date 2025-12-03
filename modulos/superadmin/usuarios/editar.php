<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if(!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = mysqli_real_escape_string($conex, $_GET['id']);
$query = "SELECT * FROM usuarios WHERE id = '$id'";
$resultado = mysqli_query($conex, $query);
$usuario = mysqli_fetch_assoc($resultado);

if(!$usuario) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cedula = mysqli_real_escape_string($conex, $_POST['cedula']);
    $nombre_usuario = mysqli_real_escape_string($conex, $_POST['usuario']);
    $rol = mysqli_real_escape_string($conex, $_POST['rol']);
    
    // Procesar la foto de perfil si se ha subido una nueva
    $query = "UPDATE usuarios SET cedula = '$cedula', nombre_usuario = '$nombre_usuario', rol = '$rol'";
    
    if(isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        // Crear directorio si no existe
        $directorio = '../../../uploads/fotos_perfil/';
        if (!file_exists($directorio)) {
            mkdir($directorio, 0755, true);
        }
        
        $foto_nombre = time() . '_' . $_FILES['foto_perfil']['name'];
        $foto_ruta = $directorio . $foto_nombre;
        
        if(move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $foto_ruta)) {
            // Si existe una foto anterior, la eliminamos
            if(!empty($usuario['foto_perfil'])) {
                $foto_anterior = $directorio . $usuario['foto_perfil'];
                if(file_exists($foto_anterior)) {
                    unlink($foto_anterior);
                }
            }
            $query .= ", foto_perfil = '$foto_nombre'";
        } else {
            $error = "Error al subir la imagen";
        }
    }
    
    if(isset($_POST['password']) && !empty($_POST['password'])) {
        $password = mysqli_real_escape_string($conex, $_POST['password']);
        $query .= ", contraseña = '$password'";
    }
    
    $query .= " WHERE id = '$id'";
    
    if(mysqli_query($conex, $query)) {
        header("Location: index.php");
        exit();
    } else {
        $error = "Error al actualizar el usuario: " . mysqli_error($conex);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">SGI - Editar Usuario</a>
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
                        <h4 class="mb-0">Editar Usuario</h4>
                    </div>
                    <div class="card-body">
                        <?php if(isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="cedula" class="form-label">Cédula</label>
                                <input type="text" class="form-control" id="cedula" name="cedula" value="<?php echo $usuario['cedula']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="usuario" class="form-label">Nombre de Usuario</label>
                                <input type="text" class="form-control" id="usuario" name="usuario" value="<?php echo $usuario['nombre_usuario']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña (dejar en blanco para mantener la actual)</label>
                                <input type="password" class="form-control" id="password" name="password">
                            </div>
                            <div class="mb-3">
                                <label for="foto_perfil" class="form-label">Foto de Perfil</label>
                                <input type="file" class="form-control" id="foto_perfil" name="foto_perfil" accept="image/*">
                                <?php if(!empty($usuario['foto_perfil'])): ?>
                                    <div class="mt-2">
                                        <img src="../../../uploads/fotos_perfil/<?php echo $usuario['foto_perfil']; ?>?v=<?php echo time(); ?>" alt="Foto de perfil" class="img-thumbnail" style="max-width: 150px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label for="rol" class="form-label">Rol</label>
                                <select class="form-control" id="rol" name="rol" required>
                                    <option value="superadmin" <?php echo $usuario['rol'] == 'superadmin' ? 'selected' : ''; ?>>Superadmin</option>
                                    <option value="admin_bienestar" <?php echo $usuario['rol'] == 'admin_bienestar' ? 'selected' : ''; ?>>Admin Bienestar</option>
                                    <option value="admin_talentoh" <?php echo $usuario['rol'] == 'admin_talentoh' ? 'selected' : ''; ?>>Admin Talento Humano</option>
                                    <option value="estudiante" <?php echo $usuario['rol'] == 'estudiante' ? 'selected' : ''; ?>>Estudiante</option>
                                    <option value="administrativo" <?php echo $usuario['rol'] == 'administrativo' ? 'selected' : ''; ?>>Administrativo</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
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