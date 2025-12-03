<?php
/**
 * Sistema de Gestión de Ofertas Laborales
 * Permite crear y gestionar publicaciones laborales
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Variables para mensajes
$mensaje = '';
$tipo_mensaje = '';

// Procesar eliminación de oferta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_oferta'])) {
    $oferta_id = intval($_POST['eliminar_oferta']);
    
    // Obtener información de la imagen para eliminarla
    $sql_imagen = "SELECT imagen FROM ofertas_laborales WHERE id = ?";
    $stmt_imagen = $conexion->prepare($sql_imagen);
    $stmt_imagen->bind_param('i', $oferta_id);
    $stmt_imagen->execute();
    $resultado_imagen = $stmt_imagen->get_result();
    
    if ($fila_imagen = $resultado_imagen->fetch_assoc()) {
        $imagen_archivo = $fila_imagen['imagen'];
        
        // Eliminar oferta de la base de datos
        $sql_eliminar = "DELETE FROM ofertas_laborales WHERE id = ?";
        $stmt_eliminar = $conexion->prepare($sql_eliminar);
        
        if ($stmt_eliminar) {
            $stmt_eliminar->bind_param('i', $oferta_id);
            
            if ($stmt_eliminar->execute()) {
                // Eliminar imagen del servidor si existe
                if (!empty($imagen_archivo) && file_exists('imagenes_ofertas/' . $imagen_archivo)) {
                    unlink('imagenes_ofertas/' . $imagen_archivo);
                }
                
                $mensaje = 'Oferta laboral eliminada exitosamente';
                $tipo_mensaje = 'success';
            } else {
                $mensaje = 'Error al eliminar la oferta laboral: ' . $stmt_eliminar->error;
                $tipo_mensaje = 'error';
            }
            
            $stmt_eliminar->close();
        } else {
            $mensaje = 'Error en la preparación de la consulta de eliminación: ' . $conexion->error;
            $tipo_mensaje = 'error';
        }
    }
    
    $stmt_imagen->close();
}

// Procesar formulario de nueva oferta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_oferta'])) {
    $titulo = trim($_POST['titulo']);
    $fecha_publicacion = $_POST['fecha_publicacion'];
    $fecha_postulacion = $_POST['fecha_postulacion'];
    $detalles = trim($_POST['detalles']);
    $imagen_nombre = '';
    
    // Validar campos requeridos
    if (empty($titulo) || empty($fecha_publicacion) || empty($fecha_postulacion) || empty($detalles)) {
        $mensaje = 'Todos los campos son obligatorios';
        $tipo_mensaje = 'error';
    } else {
        // Procesar imagen si se subió
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $directorio_imagenes = 'imagenes_ofertas/';
            if (!file_exists($directorio_imagenes)) {
                mkdir($directorio_imagenes, 0777, true);
            }
            
            $extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $imagen_nombre = 'oferta_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
            $ruta_imagen = $directorio_imagenes . $imagen_nombre;
            
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_imagen)) {
                // Imagen subida correctamente
            } else {
                $mensaje = 'Error al subir la imagen';
                $tipo_mensaje = 'error';
            }
        }
        
        if (empty($mensaje)) {
            // Insertar oferta en la base de datos
            $sql = "INSERT INTO ofertas_laborales (titulo, fecha_publicacion, fecha_postulacion, detalles, imagen, fecha_creacion) VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $conexion->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param('sssss', $titulo, $fecha_publicacion, $fecha_postulacion, $detalles, $imagen_nombre);
                
                if ($stmt->execute()) {
                    $mensaje = 'Oferta laboral creada exitosamente';
                    $tipo_mensaje = 'success';
                } else {
                    $mensaje = 'Error al crear la oferta laboral: ' . $stmt->error;
                    $tipo_mensaje = 'error';
                }
                
                $stmt->close();
            } else {
                $mensaje = 'Error en la preparación de la consulta: ' . $conexion->error;
                $tipo_mensaje = 'error';
            }
        }
    }
}

// Obtener ofertas existentes
$ofertas = [];
$sql_ofertas = "SELECT * FROM ofertas_laborales ORDER BY fecha_publicacion DESC";
$resultado = $conexion->query($sql_ofertas);
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $ofertas[] = $fila;
    }
}

$conexion->close();
?>

<?php
// Verificar sesión
require_once '../check_session.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Ofertas Laborales - Sistema de Gestión</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .oferta-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group textarea {
            height: 120px;
            resize: vertical;
        }
        
        .btn-primary {
            background-color: #007bff;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #0056b3;
        }
        
        .ofertas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .oferta-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s;
        }
        
        .oferta-card:hover {
            transform: translateY(-5px);
        }
        
        .oferta-imagen {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background-color: #f8f9fa;
        }
        
        .oferta-content {
            padding: 20px;
        }
        
        .oferta-titulo {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .oferta-fecha {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .oferta-detalles {
            color: #555;
            line-height: 1.6;
        }
        
        .mensaje {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .mensaje.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .mensaje.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .no-imagen {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 200px;
            background-color: #f8f9fa;
            color: #6c757d;
            font-size: 48px;
        }
        
        .oferta-acciones {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .btn-editar {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-editar:hover {
            background: #218838;
            color: white;
        }
        
        .btn-eliminar {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        
        .btn-eliminar:hover {
            background: #c82333;
        }
    </style>
</head>
<body>
    <header>
        <div class="logo-container">
            <a href="index.php">
                <img src="images/logoinan.png" alt="Logo INAN" class="logo">
            </a>
            <h1>Sistema de Gestión y Administración - Talento Humano</h1>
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
                <li><a href="oferta_laboral.php" class="active">OFERTA LABORAL</a></li>
                <li><a href="evaluacion_docente.php">EVALUACIÓN DOCENTE</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="oferta-container">
            <h2><i class="fas fa-briefcase"></i> Gestión de Ofertas Laborales</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>
            
            <!-- Formulario para crear nueva oferta -->
            <div class="form-container">
                <h3><i class="fas fa-plus-circle"></i> Crear Nueva Oferta Laboral</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="titulo">Título del Puesto:</label>
                        <input type="text" id="titulo" name="titulo" required placeholder="Ej: Desarrollador Full Stack">
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_publicacion">Fecha de Publicación:</label>
                        <input type="date" id="fecha_publicacion" name="fecha_publicacion" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_postulacion">Fecha Postulación:</label>
                        <input type="date" id="fecha_postulacion" name="fecha_postulacion" required>
                        <small style="color: #666;">Fecha límite para recibir postulaciones</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="imagen">Imagen (opcional):</label>
                        <input type="file" id="imagen" name="imagen" accept="image/*">
                        <small style="color: #666;">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 5MB</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="detalles">Detalles de la Oferta:</label>
                        <textarea id="detalles" name="detalles" required placeholder="Describe los requisitos, responsabilidades, beneficios, etc."></textarea>
                    </div>
                    
                    <button type="submit" name="crear_oferta" class="btn-primary">
                        <i class="fas fa-save"></i> Crear Oferta Laboral
                    </button>
                </form>
            </div>
            
            <!-- Lista de ofertas existentes -->
            <div class="ofertas-section">
                <h3><i class="fas fa-list"></i> Ofertas Laborales Publicadas</h3>
                
                <?php if (empty($ofertas)): ?>
                    <p style="text-align: center; color: #666; padding: 40px;">No hay ofertas laborales publicadas aún.</p>
                <?php else: ?>
                    <div class="ofertas-grid">
                        <?php foreach ($ofertas as $oferta): ?>
                            <div class="oferta-card">
                                <?php if (!empty($oferta['imagen'])): ?>
                                    <img src="imagenes_ofertas/<?php echo htmlspecialchars($oferta['imagen']); ?>" 
                                         alt="<?php echo htmlspecialchars($oferta['titulo']); ?>" 
                                         class="oferta-imagen">
                                <?php else: ?>
                                    <div class="no-imagen">
                                        <i class="fas fa-briefcase"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="oferta-content">
                                    <div class="oferta-titulo"><?php echo htmlspecialchars($oferta['titulo']); ?></div>
                                    <div class="oferta-fecha">
                                        <i class="fas fa-calendar"></i> 
                                        <?php echo date('d/m/Y', strtotime($oferta['fecha_publicacion'])); ?>
                                    </div>
                                    <div class="oferta-detalles">
                                        <?php echo nl2br(htmlspecialchars(substr($oferta['detalles'], 0, 150))); ?>
                                        <?php if (strlen($oferta['detalles']) > 150): ?>
                                            <span style="color: #007bff;">... Ver más</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="oferta-acciones">
                                        <a href="editar_oferta.php?id=<?php echo $oferta['id']; ?>" class="btn-editar">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <button class="btn-eliminar" onclick="eliminarOferta(<?php echo $oferta['id']; ?>)">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <footer>
        <p>&copy; 2025 Sistema de Gestión y Administración - Talento Humano</p>
    </footer>
    
    <script src="js/script.js"></script>
    <script>
        function eliminarOferta(id) {
            if (confirm('¿Está seguro de que desea eliminar esta oferta laboral? Esta acción no se puede deshacer.')) {
                // Enviar solicitud de eliminación
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'eliminar_oferta';
                inputId.value = id;
                
                form.appendChild(inputId);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>