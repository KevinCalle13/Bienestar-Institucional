<?php
// Incluir configuración de base de datos
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

$mensaje = '';
$error = '';
$oferta = null;

// Verificar si se proporcionó un ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: oferta_laboral.php');
    exit();
}

$oferta_id = intval($_GET['id']);

// Obtener datos de la oferta
$stmt = $conexion->prepare("SELECT * FROM ofertas_laborales WHERE id = ?");
$stmt->bind_param("i", $oferta_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: oferta_laboral.php');
    exit();
}

$oferta = $result->fetch_assoc();
$stmt->close();

// Procesar formulario de actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo']);
    $fecha_publicacion = $_POST['fecha_publicacion'];
    $fecha_postulacion = $_POST['fecha_postulacion'];
    $detalles = trim($_POST['detalles']);
    $imagen_actual = $oferta['imagen'];
    $nueva_imagen = $imagen_actual;
    
    // Validar campos requeridos
    if (empty($titulo) || empty($fecha_publicacion) || empty($fecha_postulacion) || empty($detalles)) {
        $error = 'Todos los campos son obligatorios.';
    } else {
        // Procesar nueva imagen si se subió
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $directorio_imagenes = 'imagenes_ofertas/';
            
            // Crear directorio si no existe
            if (!is_dir($directorio_imagenes)) {
                mkdir($directorio_imagenes, 0755, true);
            }
            
            $extension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($extension, $extensiones_permitidas)) {
                $nombre_archivo = 'oferta_' . $oferta_id . '_' . time() . '.' . $extension;
                $ruta_completa = $directorio_imagenes . $nombre_archivo;
                
                if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_completa)) {
                    // Eliminar imagen anterior si existe
                    if ($imagen_actual && file_exists($directorio_imagenes . $imagen_actual)) {
                        unlink($directorio_imagenes . $imagen_actual);
                    }
                    $nueva_imagen = $nombre_archivo;
                } else {
                    $error = 'Error al subir la nueva imagen.';
                }
            } else {
                $error = 'Formato de imagen no válido. Use JPG, JPEG, PNG o GIF.';
            }
        }
        
        // Actualizar en la base de datos si no hay errores
        if (empty($error)) {
            $stmt = $conexion->prepare("UPDATE ofertas_laborales SET titulo = ?, fecha_publicacion = ?, fecha_postulacion = ?, imagen = ?, detalles = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $titulo, $fecha_publicacion, $fecha_postulacion, $nueva_imagen, $detalles, $oferta_id);
            
            if ($stmt->execute()) {
                $mensaje = 'Oferta laboral actualizada exitosamente.';
                // Actualizar datos locales
                $oferta['titulo'] = $titulo;
                $oferta['fecha_publicacion'] = $fecha_publicacion;
                $oferta['fecha_postulacion'] = $fecha_postulacion;
                $oferta['imagen'] = $nueva_imagen;
                $oferta['detalles'] = $detalles;
            } else {
                $error = 'Error al actualizar la oferta laboral: ' . $conexion->error;
            }
            $stmt->close();
        }
    }
}

// Cerrar conexión
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Oferta Laboral - Sistema de Gestión</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            height: 120px;
            resize: vertical;
        }
        
        .imagen-actual {
            margin-top: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        
        .imagen-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: transform 0.3s;
            margin-right: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .navigation {
            text-align: center;
            margin-top: 20px;
        }
        
        .navigation a {
            color: #667eea;
            text-decoration: none;
            margin: 0 15px;
            font-weight: bold;
        }
        
        .navigation a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-edit"></i> Editar Oferta Laboral</h1>
            <p>Modifique los datos de la oferta laboral</p>
        </div>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="titulo">
                        <i class="fas fa-briefcase"></i> Título de la Oferta:
                    </label>
                    <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($oferta['titulo']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="fecha_publicacion">
                        <i class="fas fa-calendar"></i> Fecha de Publicación:
                    </label>
                    <input type="date" id="fecha_publicacion" name="fecha_publicacion" value="<?php echo $oferta['fecha_publicacion']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="fecha_postulacion">
                        <i class="fas fa-calendar-check"></i> Fecha de Postulación:
                    </label>
                    <input type="date" id="fecha_postulacion" name="fecha_postulacion" value="<?php echo $oferta['fecha_postulacion']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="imagen">
                        <i class="fas fa-image"></i> Nueva Imagen (opcional):
                    </label>
                    <input type="file" id="imagen" name="imagen" accept="image/*">
                    
                    <?php if ($oferta['imagen']): ?>
                        <div class="imagen-actual">
                            <strong>Imagen actual:</strong><br>
                            <img src="imagenes_ofertas/<?php echo htmlspecialchars($oferta['imagen']); ?>" 
                                 alt="Imagen actual" class="imagen-preview">
                            <p><small>Seleccione una nueva imagen solo si desea cambiarla</small></p>
                        </div>
                    <?php else: ?>
                        <div class="imagen-actual">
                            <p><i class="fas fa-info-circle"></i> Esta oferta no tiene imagen actualmente</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="detalles">
                        <i class="fas fa-align-left"></i> Detalles de la Oferta:
                    </label>
                    <textarea id="detalles" name="detalles" required><?php echo htmlspecialchars($oferta['detalles']); ?></textarea>
                </div>
                
                <div style="text-align: center;">
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Actualizar Oferta
                    </button>
                    <a href="oferta_laboral.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
        
        <div class="navigation">
            <a href="index.php"><i class="fas fa-home"></i> Inicio</a>
            <a href="oferta_laboral.php"><i class="fas fa-briefcase"></i> Ofertas Laborales</a>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>