<?php
/**
 * Sistema de Edición de Cuestionarios de Evaluación Docente
 * Permite editar cuestionarios existentes
 */

// Incluir configuración de base de datos
require_once 'config/db.php';

// Conectar a la base de datos
$conexion = conectarDB();

// Variables para mensajes
$mensaje = '';
$tipo_mensaje = '';
$cuestionario = null;
$preguntas = [];

// Verificar si se proporcionó un ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: evaluacion_docente.php');
    exit;
}

$cuestionario_id = intval($_GET['id']);

// Procesar formulario de actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cuestionario'])) {
    $titulo = trim($_POST['titulo']);
    $descripcion = trim($_POST['descripcion']);
    $preguntas_data = $_POST['preguntas'] ?? [];
    
    if (empty($titulo) || empty($descripcion)) {
        $mensaje = 'El título y la descripción son obligatorios';
        $tipo_mensaje = 'error';
    } else {
        // Actualizar cuestionario
        $sql_actualizar = "UPDATE cuestionarios SET titulo = ?, descripcion = ? WHERE id = ?";
        $stmt_actualizar = $conexion->prepare($sql_actualizar);
        
        if ($stmt_actualizar) {
            $stmt_actualizar->bind_param('ssi', $titulo, $descripcion, $cuestionario_id);
            
            if ($stmt_actualizar->execute()) {
                // Eliminar preguntas existentes
                $sql_eliminar_preguntas = "DELETE FROM preguntas WHERE cuestionario_id = ?";
                $stmt_eliminar = $conexion->prepare($sql_eliminar_preguntas);
                $stmt_eliminar->bind_param('i', $cuestionario_id);
                $stmt_eliminar->execute();
                $stmt_eliminar->close();
                
                // Insertar nuevas preguntas
                $sql_pregunta = "INSERT INTO preguntas (cuestionario_id, pregunta, orden) VALUES (?, ?, ?)";
                $stmt_pregunta = $conexion->prepare($sql_pregunta);
                
                $sql_opcion = "INSERT INTO opciones_respuesta (pregunta_id, opcion, valor) VALUES (?, ?, ?)";
                $stmt_opcion = $conexion->prepare($sql_opcion);
                
                $error_preguntas = false;
                
                foreach ($preguntas_data as $orden => $pregunta_data) {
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
                    $mensaje = 'Cuestionario actualizado exitosamente';
                    $tipo_mensaje = 'success';
                } else {
                    $mensaje = 'Error al actualizar las preguntas del cuestionario';
                    $tipo_mensaje = 'error';
                }
                
                $stmt_pregunta->close();
                $stmt_opcion->close();
            } else {
                $mensaje = 'Error al actualizar el cuestionario: ' . $stmt_actualizar->error;
                $tipo_mensaje = 'error';
            }
            
            $stmt_actualizar->close();
        } else {
            $mensaje = 'Error en la preparación de la consulta: ' . $conexion->error;
            $tipo_mensaje = 'error';
        }
    }
}

// Obtener datos del cuestionario
$sql_cuestionario = "SELECT * FROM cuestionarios WHERE id = ?";
$stmt_cuestionario = $conexion->prepare($sql_cuestionario);
$stmt_cuestionario->bind_param('i', $cuestionario_id);
$stmt_cuestionario->execute();
$resultado_cuestionario = $stmt_cuestionario->get_result();

if ($resultado_cuestionario->num_rows === 0) {
    header('Location: evaluacion_docente.php');
    exit;
}

$cuestionario = $resultado_cuestionario->fetch_assoc();
$stmt_cuestionario->close();

// Obtener preguntas y opciones
$sql_preguntas = "SELECT p.*, o.id as opcion_id, o.opcion, o.valor 
                 FROM preguntas p 
                 LEFT JOIN opciones_respuesta o ON p.id = o.pregunta_id 
                 WHERE p.cuestionario_id = ? 
                 ORDER BY p.orden, o.valor";
$stmt_preguntas = $conexion->prepare($sql_preguntas);
$stmt_preguntas->bind_param('i', $cuestionario_id);
$stmt_preguntas->execute();
$resultado_preguntas = $stmt_preguntas->get_result();

while ($fila = $resultado_preguntas->fetch_assoc()) {
    $pregunta_id = $fila['id'];
    
    if (!isset($preguntas[$pregunta_id])) {
        $preguntas[$pregunta_id] = [
            'id' => $fila['id'],
            'pregunta' => $fila['pregunta'],
            'orden' => $fila['orden'],
            'opciones' => []
        ];
    }
    
    if ($fila['opcion_id']) {
        $preguntas[$pregunta_id]['opciones'][] = [
            'id' => $fila['opcion_id'],
            'opcion' => $fila['opcion'],
            'valor' => $fila['valor']
        ];
    }
}

$stmt_preguntas->close();
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cuestionario - Sistema de Gestión</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos específicos para la página de edición */
        header {
            padding: 10px 0;
        }
        
        .header-content {
            padding: 10px 20px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo img {
            height: 60px;
            width: auto;
        }
        
        .logo h1 {
            font-size: 1.5rem;
            margin: 0;
        }
        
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
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
        }
        
        .btn-secondary:hover {
            background-color: #545b62;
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
        <div class="header-content">
            <div class="logo">
                <img src="images/logoinan.png" alt="Logo INAN">
                <h1>Sistema de Gestión y Administración</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php"><i class="fas fa-home"></i> Inicio</a></li>
                    <li><a href="evaluacion_docente.php"><i class="fas fa-clipboard-list"></i> Evaluación Docente</a></li>
                </ul>
            </nav>
        </div>
    </header>
    
    <main>
        <div class="evaluacion-container">
            <h2><i class="fas fa-edit"></i> Editar Cuestionario</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="titulo">Título del Cuestionario:</label>
                        <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($cuestionario['titulo']); ?>" required placeholder="Ej: Evaluación Docente Semestre 2025-1">
                    </div>
                    
                    <div class="form-group">
                        <label for="descripcion">Descripción:</label>
                        <textarea id="descripcion" name="descripcion" required placeholder="Describe el propósito y alcance de esta evaluación"><?php echo htmlspecialchars($cuestionario['descripcion']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Preguntas del Cuestionario:</label>
                        <div class="preguntas-container" id="preguntasContainer">
                            <?php 
                            $contador = 0;
                            foreach ($preguntas as $pregunta): 
                            ?>
                                <div class="pregunta-item" data-pregunta="<?php echo $contador; ?>">
                                    <div class="pregunta-header">
                                        <span class="pregunta-numero">Pregunta <?php echo $contador + 1; ?></span>
                                        <button type="button" class="btn-eliminar-pregunta" onclick="eliminarPregunta(<?php echo $contador; ?>)" <?php echo count($preguntas) <= 1 ? 'style="display: none;"' : ''; ?>>
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    <input type="text" name="preguntas[<?php echo $contador; ?>][texto]" value="<?php echo htmlspecialchars($pregunta['pregunta']); ?>" placeholder="Escriba la pregunta aquí" required>
                                    <div class="opciones-container">
                                        <label style="font-size: 14px; margin-bottom: 10px; display: block;">Opciones de respuesta:</label>
                                        <?php foreach ($pregunta['opciones'] as $idx => $opcion): ?>
                                            <div class="opcion-item">
                                                <input type="text" name="preguntas[<?php echo $contador; ?>][opciones][<?php echo $idx; ?>]" value="<?php echo htmlspecialchars($opcion['opcion']); ?>" placeholder="Opción <?php echo $idx + 1; ?>" required>
                                                <button type="button" class="btn-eliminar-opcion" onclick="eliminarOpcion(this)" <?php echo count($pregunta['opciones']) <= 2 ? 'style="display: none;"' : ''; ?>>
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="btn-agregar" onclick="agregarOpcion(<?php echo $contador; ?>)">
                                        <i class="fas fa-plus"></i> Agregar Opción
                                    </button>
                                </div>
                            <?php 
                            $contador++;
                            endforeach; 
                            ?>
                        </div>
                        
                        <button type="button" class="btn-agregar" onclick="agregarPregunta()">
                            <i class="fas fa-plus"></i> Agregar Pregunta
                        </button>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <a href="evaluacion_docente.php" class="btn-secondary">
                            <i class="fas fa-arrow-left"></i> Cancelar
                        </a>
                        <button type="submit" name="actualizar_cuestionario" class="btn-primary">
                            <i class="fas fa-save"></i> Actualizar Cuestionario
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <footer>
        <p>&copy; 2025 Sistema de Gestión y Administración - Talento Humano</p>
    </footer>
    
    <script src="js/script.js"></script>
    <script>
        let contadorPreguntas = <?php echo count($preguntas); ?>;
        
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
                        <button type="button" class="btn-eliminar-opcion" onclick="eliminarOpcion(this)" style="display: none;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="opcion-item">
                        <input type="text" name="preguntas[${contadorPreguntas}][opciones][1]" placeholder="Opción 2" required>
                        <button type="button" class="btn-eliminar-opcion" onclick="eliminarOpcion(this)" style="display: none;">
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
            <?php foreach (array_keys($preguntas) as $idx => $key): ?>
            actualizarBotonesEliminarOpciones(<?php echo $idx; ?>);
            <?php endforeach; ?>
        });
    </script>
</body>
</html>