<?php
/**
 * Sistema de Evaluación Docente
 * Permite crear y gestionar cuestionarios con preguntas de opción múltiple
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Variables para mensajes
$mensaje = '';
$tipo_mensaje = '';

// Procesar eliminación de cuestionario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_cuestionario'])) {
    $cuestionario_id = intval($_POST['eliminar_cuestionario']);
    
    // Eliminar cuestionario (las preguntas y opciones se eliminan automáticamente por CASCADE)
    $sql_eliminar = "DELETE FROM cuestionarios WHERE id = ?";
    $stmt_eliminar = $conexion->prepare($sql_eliminar);
    
    if ($stmt_eliminar) {
        $stmt_eliminar->bind_param('i', $cuestionario_id);
        
        if ($stmt_eliminar->execute()) {
            $mensaje = 'Cuestionario eliminado exitosamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al eliminar el cuestionario: ' . $stmt_eliminar->error;
            $tipo_mensaje = 'error';
        }
        
        $stmt_eliminar->close();
    } else {
        $mensaje = 'Error en la preparación de la consulta de eliminación: ' . $conexion->error;
        $tipo_mensaje = 'error';
    }
}

// Procesar formulario de nuevo cuestionario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_cuestionario'])) {
    $titulo = trim($_POST['titulo']);
    $descripcion = trim($_POST['descripcion']);
    $preguntas = $_POST['preguntas'] ?? [];
    
    // Validar campos requeridos
    if (empty($titulo) || empty($descripcion) || empty($preguntas)) {
        $mensaje = 'Todos los campos son obligatorios y debe haber al menos una pregunta';
        $tipo_mensaje = 'error';
    } else {
        // Insertar cuestionario
        $sql = "INSERT INTO cuestionarios (titulo, descripcion, fecha_creacion) VALUES (?, ?, NOW())";
        $stmt = $conexion->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param('ss', $titulo, $descripcion);
            
            if ($stmt->execute()) {
                $cuestionario_id = $conexion->insert_id;
                
                // Insertar preguntas
                $sql_pregunta = "INSERT INTO preguntas (cuestionario_id, pregunta, orden) VALUES (?, ?, ?)";
                $stmt_pregunta = $conexion->prepare($sql_pregunta);
                
                $sql_opcion = "INSERT INTO opciones_respuesta (pregunta_id, opcion, valor) VALUES (?, ?, ?)";
                $stmt_opcion = $conexion->prepare($sql_opcion);
                
                $error_preguntas = false;
                
                foreach ($preguntas as $orden => $pregunta_data) {
                    $pregunta_texto = trim($pregunta_data['texto']);
                    $opciones = $pregunta_data['opciones'] ?? [];
                    
                    if (!empty($pregunta_texto) && !empty($opciones)) {
                        $orden_pregunta = $orden + 1;
                        $stmt_pregunta->bind_param('isi', $cuestionario_id, $pregunta_texto, $orden_pregunta);
                        
                        if ($stmt_pregunta->execute()) {
                            $pregunta_id = $conexion->insert_id;
                            
                            // Insertar opciones
                            foreach ($opciones as $valor => $opcion_texto) {
                                if (!empty(trim($opcion_texto))) {
                                    $opcion_limpia = trim($opcion_texto);
                                    $valor_opcion = $valor + 1;
                                    $stmt_opcion->bind_param('isi', $pregunta_id, $opcion_limpia, $valor_opcion);
                                    $stmt_opcion->execute();
                                }
                            }
                        } else {
                            $error_preguntas = true;
                            break;
                        }
                    }
                }
                
                if (!$error_preguntas) {
                    $mensaje = 'Cuestionario creado exitosamente';
                    $tipo_mensaje = 'success';
                } else {
                    $mensaje = 'Error al crear las preguntas del cuestionario';
                    $tipo_mensaje = 'error';
                }
                
                $stmt_pregunta->close();
                $stmt_opcion->close();
            } else {
                $mensaje = 'Error al crear el cuestionario: ' . $stmt->error;
                $tipo_mensaje = 'error';
            }
            
            $stmt->close();
        } else {
            $mensaje = 'Error en la preparación de la consulta: ' . $conexion->error;
            $tipo_mensaje = 'error';
        }
    }
}

// Obtener cuestionarios existentes
$cuestionarios = [];
$sql_cuestionarios = "SELECT c.*, COUNT(p.id) as total_preguntas 
                     FROM cuestionarios c 
                     LEFT JOIN preguntas p ON c.id = p.cuestionario_id 
                     GROUP BY c.id 
                     ORDER BY c.fecha_creacion DESC";
$resultado = $conexion->query($sql_cuestionarios);
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $cuestionarios[] = $fila;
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
    <title>Evaluación Docente - Sistema de Gestión</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .evaluacion-container {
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
            height: 80px;
            resize: vertical;
        }
        
        .preguntas-container {
            border: 2px dashed #ddd;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .pregunta-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #007bff;
        }
        
        .pregunta-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .pregunta-numero {
            font-weight: bold;
            color: #007bff;
        }
        
        .btn-eliminar-pregunta {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .opciones-container {
            margin-top: 15px;
        }
        
        .opcion-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .opcion-item input {
            flex: 1;
            margin-right: 10px;
        }
        
        .btn-eliminar-opcion {
            background: #6c757d;
            color: white;
            border: none;
            padding: 5px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 11px;
        }
        
        .btn-agregar {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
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
        
        .cuestionarios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .cuestionario-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .cuestionario-card:hover {
            transform: translateY(-2px);
        }
        
        .cuestionario-titulo {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .cuestionario-descripcion {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .cuestionario-stats {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 14px;
            color: #888;
        }
        
        .cuestionario-acciones {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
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
        }
        
        .btn-editar:hover {
            background: #218838;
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
            margin-top: 30px;
        }
        
        .cuestionario-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 25px;
            transition: transform 0.3s;
        }
        
        .cuestionario-card:hover {
            transform: translateY(-5px);
        }
        
        .cuestionario-titulo {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .cuestionario-descripcion {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .cuestionario-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #eee;
            font-size: 14px;
            color: #666;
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
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="evaluacion_docente.php" class="active">EVALUACIÓN DOCENTE</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="evaluacion-container">
            <h2><i class="fas fa-clipboard-list"></i> Sistema de Evaluación Docente</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>
            
            <!-- Formulario para crear nuevo cuestionario -->
            <div class="form-container">
                <h3><i class="fas fa-plus-circle"></i> Crear Nuevo Cuestionario</h3>
                
                <form method="POST" id="formCuestionario">
                    <div class="form-group">
                        <label for="titulo">Título del Cuestionario:</label>
                        <input type="text" id="titulo" name="titulo" required placeholder="Ej: Evaluación Docente Semestre 2025-1">
                    </div>
                    
                    <div class="form-group">
                        <label for="descripcion">Descripción:</label>
                        <textarea id="descripcion" name="descripcion" required placeholder="Describe el propósito y alcance de esta evaluación"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Preguntas del Cuestionario:</label>
                        <div class="preguntas-container" id="preguntasContainer">
                            <div class="pregunta-item" data-pregunta="0">
                                <div class="pregunta-header">
                                    <span class="pregunta-numero">Pregunta 1</span>
                                    <button type="button" class="btn-eliminar-pregunta" onclick="eliminarPregunta(0)" style="display: none;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                <input type="text" name="preguntas[0][texto]" placeholder="Escriba la pregunta aquí" required>
                                <div class="opciones-container">
                                    <label style="font-size: 14px; margin-bottom: 10px; display: block;">Opciones de respuesta:</label>
                                    <div class="opcion-item">
                                        <input type="text" name="preguntas[0][opciones][0]" placeholder="Opción 1" required>
                                        <button type="button" class="btn-eliminar-opcion" onclick="eliminarOpcion(this)" style="display: none;">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <div class="opcion-item">
                                        <input type="text" name="preguntas[0][opciones][1]" placeholder="Opción 2" required>
                                        <button type="button" class="btn-eliminar-opcion" onclick="eliminarOpcion(this)" style="display: none;">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                <button type="button" class="btn-agregar" onclick="agregarOpcion(0)">
                                    <i class="fas fa-plus"></i> Agregar Opción
                                </button>
                            </div>
                        </div>
                        
                        <button type="button" class="btn-agregar" onclick="agregarPregunta()">
                            <i class="fas fa-plus"></i> Agregar Pregunta
                        </button>
                    </div>
                    
                    <button type="submit" name="crear_cuestionario" class="btn-primary">
                        <i class="fas fa-save"></i> Crear Cuestionario
                    </button>
                </form>
            </div>
            
            <!-- Lista de cuestionarios existentes -->
            <div class="cuestionarios-section">
                <h3><i class="fas fa-list"></i> Cuestionarios Creados</h3>
                
                <?php if (empty($cuestionarios)): ?>
                    <p style="text-align: center; color: #666; padding: 40px;">No hay cuestionarios creados aún.</p>
                <?php else: ?>
                    <div class="cuestionarios-grid">
                        <?php foreach ($cuestionarios as $cuestionario): ?>
                            <div class="cuestionario-card">
                                <div class="cuestionario-titulo"><?php echo htmlspecialchars($cuestionario['titulo']); ?></div>
                                <div class="cuestionario-descripcion">
                                    <?php echo nl2br(htmlspecialchars($cuestionario['descripcion'])); ?>
                                </div>
                                <div class="cuestionario-stats">
                                    <span><i class="fas fa-question-circle"></i> <?php echo $cuestionario['total_preguntas']; ?> preguntas</span>
                                    <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($cuestionario['fecha_creacion'])); ?></span>
                                </div>
                                <div class="cuestionario-acciones">
                                    <button class="btn-editar" onclick="editarCuestionario(<?php echo $cuestionario['id']; ?>)">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <button class="btn-eliminar" onclick="eliminarCuestionario(<?php echo $cuestionario['id']; ?>)">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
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
        let contadorPreguntas = 1;
        
        function agregarPregunta() {
            const container = document.getElementById('preguntasContainer');
            const nuevaPregunta = document.createElement('div');
            nuevaPregunta.className = 'pregunta-item';
            nuevaPregunta.setAttribute('data-pregunta', contadorPreguntas);
            
            nuevaPregunta.innerHTML = `
                <div class="pregunta-header">
                    <span class="pregunta-numero">Pregunta ${contadorPreguntas + 1}</span>
                    <button type="button" class="btn-eliminar-pregunta" onclick="eliminarPregunta(${contadorPreguntas})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <input type="text" name="preguntas[${contadorPreguntas}][texto]" placeholder="Escriba la pregunta aquí" required>
                <div class="opciones-container">
                    <label style="font-size: 14px; margin-bottom: 10px; display: block;">Opciones de respuesta:</label>
                    <div class="opcion-item">
                        <input type="text" name="preguntas[${contadorPreguntas}][opciones][0]" placeholder="Opción 1" required>
                        <button type="button" class="btn-eliminar-opcion" onclick="eliminarOpcion(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="opcion-item">
                        <input type="text" name="preguntas[${contadorPreguntas}][opciones][1]" placeholder="Opción 2" required>
                        <button type="button" class="btn-eliminar-opcion" onclick="eliminarOpcion(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <button type="button" class="btn-agregar" onclick="agregarOpcion(${contadorPreguntas})">
                    <i class="fas fa-plus"></i> Agregar Opción
                </button>
            `;
            
            container.appendChild(nuevaPregunta);
            contadorPreguntas++;
            actualizarBotonesEliminar();
        }
        
        function eliminarPregunta(indice) {
            const pregunta = document.querySelector(`[data-pregunta="${indice}"]`);
            if (pregunta) {
                pregunta.remove();
                actualizarNumeracionPreguntas();
                actualizarBotonesEliminar();
            }
        }
        
        function agregarOpcion(indicePregunta) {
            const pregunta = document.querySelector(`[data-pregunta="${indicePregunta}"]`);
            const opcionesContainer = pregunta.querySelector('.opciones-container');
            const opciones = opcionesContainer.querySelectorAll('.opcion-item');
            const nuevoIndice = opciones.length;
            
            const nuevaOpcion = document.createElement('div');
            nuevaOpcion.className = 'opcion-item';
            nuevaOpcion.innerHTML = `
                <input type="text" name="preguntas[${indicePregunta}][opciones][${nuevoIndice}]" placeholder="Opción ${nuevoIndice + 1}" required>
                <button type="button" class="btn-eliminar-opcion" onclick="eliminarOpcion(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            // Insertar la nueva opción al final del contenedor de opciones
            opcionesContainer.appendChild(nuevaOpcion);
            actualizarBotonesEliminarOpciones(indicePregunta);
        }
        
        function eliminarOpcion(boton) {
            const opcionItem = boton.parentNode;
            const pregunta = opcionItem.closest('.pregunta-item');
            const indicePregunta = pregunta.getAttribute('data-pregunta');
            
            opcionItem.remove();
            actualizarBotonesEliminarOpciones(indicePregunta);
        }
        
        function actualizarNumeracionPreguntas() {
            const preguntas = document.querySelectorAll('.pregunta-item');
            preguntas.forEach((pregunta, index) => {
                const numero = pregunta.querySelector('.pregunta-numero');
                numero.textContent = `Pregunta ${index + 1}`;
            });
        }
        
        function actualizarBotonesEliminar() {
            const preguntas = document.querySelectorAll('.pregunta-item');
            preguntas.forEach((pregunta, index) => {
                const botonEliminar = pregunta.querySelector('.btn-eliminar-pregunta');
                if (preguntas.length > 1) {
                    botonEliminar.style.display = 'inline-block';
                } else {
                    botonEliminar.style.display = 'none';
                }
            });
        }
        
        function actualizarBotonesEliminarOpciones(indicePregunta) {
            const pregunta = document.querySelector(`[data-pregunta="${indicePregunta}"]`);
            const opciones = pregunta.querySelectorAll('.opcion-item');
            
            opciones.forEach((opcion, index) => {
                const botonEliminar = opcion.querySelector('.btn-eliminar-opcion');
                if (opciones.length > 2) {
                    botonEliminar.style.display = 'inline-block';
                } else {
                    botonEliminar.style.display = 'none';
                }
            });
        }
        
        // Inicializar botones al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            actualizarBotonesEliminar();
            actualizarBotonesEliminarOpciones(0);
        });
        
        function editarCuestionario(id) {
            // Redirigir a una página de edición o mostrar modal
            window.location.href = `editar_cuestionario.php?id=${id}`;
        }
        
        function eliminarCuestionario(id) {
            if (confirm('¿Está seguro de que desea eliminar este cuestionario? Esta acción no se puede deshacer.')) {
                // Enviar solicitud de eliminación
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'eliminar_cuestionario';
                inputId.value = id;
                
                form.appendChild(inputId);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>