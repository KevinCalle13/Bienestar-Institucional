<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// No verificar ficha aquí ya que esta es la página para completarla
requiereFichaSocioeconomica($_SESSION['id'], $conex, true);

// Obtener la información de la ficha del estudiante actual
$estudiante_id = $_SESSION['id'];
$query = "SELECT * FROM fichas_estudiantes WHERE estudiante_id = ? AND estado = 'activo' ORDER BY fecha_creacion DESC LIMIT 1";
$stmt = mysqli_prepare($conex, $query);
mysqli_stmt_bind_param($stmt, "i", $estudiante_id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$ficha = mysqli_fetch_assoc($resultado);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualizar Ficha Socioeconómica - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Ficha Socioeconómica
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../dashboard.php">Volver al Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1>Actualizar Ficha Socioeconómica</h1>
        
        <?php
        // Mostrar mensajes de éxito o error
        if (isset($_GET['success']) && $_GET['success'] == 1) {
            echo '<div class="alert alert-success">La ficha ha sido actualizada exitosamente.</div>';
        } elseif (isset($_GET['error']) && $_GET['error'] == 1) {
            echo '<div class="alert alert-danger">Hubo un error al actualizar la ficha. Por favor, intente nuevamente.</div>';
        }
        
        if($ficha): ?>
            <div class="alert alert-info">
                Tu última actualización fue el <?php echo date('d/m/Y', strtotime($ficha['fecha_creacion'])); ?>
            </div>
        <?php endif; ?>

        <form action="procesar_ficha.php" method="POST" class="mt-4">
            <div class="row mb-3">
                <div class="col-md-6">
                    <h3>Información Personal</h3>
                    <div class="mb-3">
                        <label for="direccion" class="form-label">Dirección Actual</label>
                        <input type="text" class="form-control" id="direccion" name="direccion_residencia" value="<?php echo htmlspecialchars($ficha['direccion_residencia'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="tel" class="form-control" id="telefono" name="telefono" value="<?php echo htmlspecialchars($ficha['telefono'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Correo Electrónico</label>
                        <input type="email" class="form-control" id="email" name="email_personal" value="<?php echo htmlspecialchars($ficha['email_personal'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="col-md-6">
                    <h3>Información Socioeconómica</h3>
                    <div class="mb-3">
                        <label for="estrato" class="form-label">Estrato Socioeconómico</label>
                        <select class="form-select" id="estrato" name="estrato" required>
                            <?php
                            $estratos = range(1, 6);
                            foreach($estratos as $e) {
                                $selected = ($ficha['estrato'] ?? '') == $e ? 'selected' : '';
                                echo "<option value=\"$e\" $selected>$e</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ingreso_mensual" class="form-label">Ingreso Mensual</label>
                        <input type="number" step="0.01" class="form-control" id="ingreso_mensual" name="ingreso_mensual" value="<?php echo htmlspecialchars($ficha['ingreso_mensual'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="personas_dependientes" class="form-label">Personas Dependientes</label>
                        <input type="number" class="form-control" id="personas_dependientes" name="personas_dependientes" value="<?php echo htmlspecialchars($ficha['personas_dependientes'] ?? ''); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-12">
                    <h3>Información Académica</h3>
                    <div class="mb-3">
                        <label for="programa_academico" class="form-label">Programa Académico</label>
                        <input type="text" class="form-control" id="programa_academico" name="programa_academico" value="<?php echo htmlspecialchars($ficha['programa_academico'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="semestre" class="form-label">Semestre Actual</label>
                        <select class="form-select" id="semestre" name="semestre" required>
                            <?php
                            $semestres = range(1, 10);
                            foreach($semestres as $s) {
                                $selected = ($ficha['semestre'] ?? '') == $s ? 'selected' : '';
                                echo "<option value=\"$s\" $selected>$s</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-12">
                    <h3>Información de Salud</h3>
                    <div class="mb-3">
                        <label for="eps" class="form-label">EPS</label>
                        <input type="text" class="form-control" id="eps" name="eps" value="<?php echo htmlspecialchars($ficha['eps'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="alergias" class="form-label">Alergias</label>
                        <textarea class="form-control" id="alergias" name="alergias" rows="2"><?php echo htmlspecialchars($ficha['alergias'] ?? ''); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="enfermedades_cronicas" class="form-label">Enfermedades Crónicas</label>
                        <textarea class="form-control" id="enfermedades_cronicas" name="enfermedades_cronicas" rows="2"><?php echo htmlspecialchars($ficha['enfermedades_cronicas'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                <button type="submit" class="btn btn-primary">Actualizar Ficha</button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>