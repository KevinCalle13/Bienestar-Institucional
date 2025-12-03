<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

$query = "SELECT * FROM usuarios";
$resultado = mysqli_query($conex, $query);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/datatables@1.10.18/media/css/jquery.dataTables.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">SGI - Gestión de Usuarios</a>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Gestión de Usuarios</h1>
            <a href="crear.php" class="btn btn-success">Crear Nuevo Usuario</a>
        </div>

        <div class="card">
            <div class="card-body">
                <table id="usuariosTable" class="table table-striped">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>ID</th>
                            <th>Cédula</th>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($resultado)): ?>
                        <tr>
                            <td>
                                <?php if(!empty($row['foto_perfil'])): ?>
                                    <img src="../../../uploads/fotos_perfil/<?php echo htmlspecialchars($row['foto_perfil']); ?>?v=<?php echo time(); ?>" alt="Foto de perfil" class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                    <img src="../../../assets/default-avatar.png" alt="Foto por defecto" class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;">
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['id']); ?></td>
                            <td><?php echo htmlspecialchars($row['cedula']); ?></td>
                            <td><?php echo htmlspecialchars($row['nombre_usuario']); ?></td>
                            <td><?php echo htmlspecialchars($row['rol']); ?></td>
                            <td>
                                <a href="editar.php?id=<?php echo htmlspecialchars($row['id']); ?>" class="btn btn-primary btn-sm">Editar</a>
                                <button onclick="eliminarUsuario(<?php echo htmlspecialchars($row['id']); ?>)" class="btn btn-danger btn-sm">Eliminar</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.24/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#usuariosTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json'
                }
            });
        });

        function eliminarUsuario(id) {
            if(confirm('¿Está seguro de que desea eliminar este usuario?')) {
                window.location.href = 'eliminar.php?id=' + id;
            }
        }
    </script>
</body>
</html>