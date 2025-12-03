<?php
/**
 * Gestión de Sucursales y Áreas
 * Sistema de Gestión y Administración - Talento Humano
 */

// Verificar sesión
require_once '../check_session.php';

// Incluir configuración de base de datos
require_once 'config/db.php';

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Conectar a la base de datos
$conexion = conectarDB();

// Obtener mensaje de sesión si existe
$mensaje = isset($_SESSION['mensaje']) ? $_SESSION['mensaje'] : '';
$tipo_mensaje = isset($_SESSION['tipo_mensaje']) ? $_SESSION['tipo_mensaje'] : '';

// Limpiar mensajes de sesión
unset($_SESSION['mensaje']);
unset($_SESSION['tipo_mensaje']);

// Obtener sucursales para el selector
$sucursales = [];
$sql_sucursales = "SELECT id_sucursal, nombre FROM sucursal ORDER BY nombre";
$resultado_sucursales = $conexion->query($sql_sucursales);
if ($resultado_sucursales) {
    while ($fila = $resultado_sucursales->fetch_assoc()) {
        $sucursales[] = $fila;
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Sucursales - Sistema de Gestión y Administración</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/matrices.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
                <li><a href="sucursales.php" class="active">SUCURSALES</a></li>
                <li><a href="contratos_nuevo.php">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="evaluacion_docente.php">EVALUACION DOCENTE</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="matrices-container fade-in">
            <h2>Gestión de Sucursales y Áreas</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo htmlspecialchars($tipo_mensaje); ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>
            
            <!-- Selector de acción -->
            <div class="action-selector">
                <select id="accion-sucursales" class="form-control">
                    <option value="">Seleccione una acción</option>
                    <option value="agregar">Agregar nueva sucursal</option>
                    <option value="editar">Editar sucursal existente</option>
                    <option value="gestionar-areas">Gestionar áreas de sucursal</option>
                    <option value="gestionar-cargos">Gestionar cargos</option>
                    <option value="eliminar">Eliminar sucursal</option>
                </select>
            </div>
            
            <!-- Formulario para agregar nueva sucursal -->
            <div id="form-agregar-sucursal" class="form-container" style="display: none;">
                <div class="form-header">
                    <h3>Agregar Nueva Sucursal</h3>
                </div>
                <form id="nueva-sucursal-form" method="post" action="procesar_sucursal.php">
                    <input type="hidden" name="accion" value="agregar">
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="nombre-sucursal" class="required">Nombre de la Sucursal:</label>
                                <input type="text" id="nombre-sucursal" name="nombre_sucursal" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="tipo-sucursal">Tipo:</label>
                                <input type="text" id="tipo-sucursal" name="tipo_sucursal">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="telefono-sucursal">Teléfono:</label>
                                <input type="text" id="telefono-sucursal" name="telefono_sucursal">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="mail-sucursal">Correo Electrónico:</label>
                                <input type="email" id="mail-sucursal" name="mail_sucursal">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="direccion-sucursal">Dirección:</label>
                                <input type="text" id="direccion-sucursal" name="direccion_sucursal">
                            </div>
                        </div>
                        <div class="form-col">
                            <!-- Espacio vacío para mantener el diseño -->
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label>Áreas de la Sucursal:</label>
                                <div id="areas-container">
                                    <div class="area-item">
                                        <input type="text" name="area_nombre[]" placeholder="Nombre del área" required>
                                        <button type="button" class="btn-eliminar-area" onclick="eliminarArea(this)" style="display: none;">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                <button type="button" id="agregar-area" class="btn btn-secondary">
                                    <i class="fas fa-plus"></i> Agregar Área
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <button type="submit" class="btn">Guardar Sucursal</button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Formulario para editar sucursal existente -->
            <div id="form-editar-sucursal" class="form-container" style="display: none;">
                <div class="form-header">
                    <h3>Editar Sucursal Existente</h3>
                </div>
                <form id="editar-sucursal-form" method="post" action="procesar_sucursal.php">
                    <input type="hidden" name="accion" value="editar">
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="seleccionar-sucursal" class="required">Seleccione una sucursal:</label>
                                <select id="seleccionar-sucursal" name="sucursal_id" required>
                                    <option value="">Seleccione una sucursal</option>
                                    <?php foreach ($sucursales as $sucursal): ?>
                                        <option value="<?php echo $sucursal['id_sucursal']; ?>">
                                            <?php echo htmlspecialchars($sucursal['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div id="editar-sucursal-container" style="display: none;">
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="editar-nombre-sucursal" class="required">Nombre de la Sucursal:</label>
                                    <input type="text" id="editar-nombre-sucursal" name="nombre_sucursal" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="editar-tipo-sucursal">Tipo:</label>
                                    <input type="text" id="editar-tipo-sucursal" name="tipo_sucursal">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="editar-telefono-sucursal">Teléfono:</label>
                                    <input type="text" id="editar-telefono-sucursal" name="telefono_sucursal">
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="editar-mail-sucursal">Correo Electrónico:</label>
                                    <input type="email" id="editar-mail-sucursal" name="mail_sucursal">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="editar-direccion-sucursal">Dirección:</label>
                                    <input type="text" id="editar-direccion-sucursal" name="direccion_sucursal">
                                </div>
                            </div>
                            <div class="form-col">
                                <!-- Espacio vacío para mantener el diseño -->
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <button type="submit" class="btn">Guardar Cambios</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Formulario para gestionar áreas -->
            <div id="form-gestionar-areas" class="form-container" style="display: none;">
                <div class="form-header">
                    <h3>Gestionar Áreas de Sucursal</h3>
                </div>
                <form id="gestionar-areas-form" method="post" action="procesar_sucursal.php">
                    <input type="hidden" name="accion" value="gestionar-areas">
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="seleccionar-sucursal-areas" class="required">Seleccione una sucursal:</label>
                                <select id="seleccionar-sucursal-areas" name="sucursal_id" required>
                                    <option value="">Seleccione una sucursal</option>
                                    <?php foreach ($sucursales as $sucursal): ?>
                                        <option value="<?php echo $sucursal['id_sucursal']; ?>">
                                            <?php echo htmlspecialchars($sucursal['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div id="areas-sucursal-container" style="display: none;">
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label>Áreas de la Sucursal:</label>
                                    <div id="editar-areas">
                                        <!-- Las áreas se cargarán dinámicamente aquí -->
                                    </div>
                                    <button type="button" id="agregar-area-editar" class="btn btn-secondary">
                                        <i class="fas fa-plus"></i> Agregar Área
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <button type="submit" class="btn">Guardar Cambios</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Formulario para gestionar cargos -->
            <div id="form-gestionar-cargos" class="form-container" style="display: none;">
                <div class="form-header">
                    <h3>Gestionar Cargos</h3>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label>Acciones de Cargos:</label>
                            <select id="accion-cargos" class="form-control">
                                <option value="">Seleccione una acción</option>
                                <option value="agregar-cargo">Agregar nuevo cargo</option>
                                <option value="editar-cargo">Editar cargo existente</option>
                                <option value="eliminar-cargo">Eliminar cargo</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Agregar nuevo cargo -->
                <div id="form-agregar-cargo" style="display: none;">
                    <form method="post" action="procesar_sucursal.php">
                        <input type="hidden" name="accion" value="agregar-cargo">
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="nuevo-cargo" class="required">Nombre del Cargo:</label>
                                    <input type="text" id="nuevo-cargo" name="cargo_coordinacion" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <button type="submit" class="btn">Agregar Cargo</button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Editar cargo existente -->
                <div id="form-editar-cargo" style="display: none;">
                    <form method="post" action="procesar_sucursal.php">
                        <input type="hidden" name="accion" value="editar-cargo">
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="seleccionar-cargo-editar" class="required">Seleccione un cargo:</label>
                                    <select id="seleccionar-cargo-editar" name="id_cargo" required>
                                        <option value="">Cargando cargos...</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="editar-cargo-nombre" class="required">Nuevo nombre del cargo:</label>
                                    <input type="text" id="editar-cargo-nombre" name="cargo_coordinacion" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <button type="submit" class="btn">Guardar Cambios</button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Eliminar cargo -->
                <div id="form-eliminar-cargo" style="display: none;">
                    <form method="post" action="procesar_sucursal.php">
                        <input type="hidden" name="accion" value="eliminar-cargo">
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="seleccionar-cargo-eliminar" class="required">Seleccione un cargo:</label>
                                    <select id="seleccionar-cargo-eliminar" name="id_cargo" required>
                                        <option value="">Cargando cargos...</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="warning-message" style="background-color: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>¡Advertencia!</strong> Esta acción eliminará permanentemente el cargo. Los usuarios asociados a este cargo perderán la asignación.
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <button type="submit" class="btn" style="background-color: #dc3545; border-color: #dc3545;" onclick="return confirm('¿Está seguro de que desea eliminar este cargo?');">Eliminar Cargo</button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Lista de cargos existentes -->
                <div id="lista-cargos" style="margin-top: 20px;">
                    <h4>Cargos Existentes:</h4>
                    <div id="cargos-container">
                        <!-- Se llenará dinámicamente con JavaScript -->
                    </div>
                </div>
            </div>
            
            <!-- Formulario para eliminar sucursal -->
            <div id="form-eliminar-sucursal" class="form-container" style="display: none;">
                <div class="form-header">
                    <h3>Eliminar Sucursal</h3>
                </div>
                
                <!-- Paso 1: Seleccionar sucursal -->
                <div id="paso-1-eliminar">
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="seleccionar-sucursal-eliminar" class="required">Seleccione una sucursal:</label>
                                <select id="seleccionar-sucursal-eliminar" name="sucursal_id" required>
                                    <option value="">Seleccione una sucursal</option>
                                    <?php foreach ($sucursales as $sucursal): ?>
                                        <option value="<?php echo $sucursal['id_sucursal']; ?>">
                                            <?php echo htmlspecialchars($sucursal['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <button type="button" id="verificar-usuarios-btn" class="btn">Verificar Usuarios Asociados</button>
                        </div>
                    </div>
                </div>
                
                <!-- Paso 2: Mostrar usuarios asociados y opciones de reasignación -->
                <div id="paso-2-eliminar" style="display: none;">
                    <div id="usuarios-asociados-container">
                        <!-- Se llenará dinámicamente con JavaScript -->
                    </div>
                </div>
                
                <!-- Paso 3: Confirmación final -->
                <form id="eliminar-sucursal-form" method="post" action="procesar_eliminar_sucursal.php" style="display: none;">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" id="sucursal-id-eliminar" name="sucursal_id">
                    
                    <div id="eliminar-sucursal-container" style="display: none;">
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <div class="warning-message" style="background-color: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <strong>¡Advertencia!</strong> Esta acción eliminará permanentemente la sucursal y todas sus áreas asociadas. Esta acción no se puede deshacer.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label>Información de la sucursal a eliminar:</label>
                                    <div id="info-sucursal-eliminar" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; border: 1px solid #dee2e6;">
                                        <!-- La información se cargará dinámicamente aquí -->
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="confirmar-eliminacion" class="required">Para confirmar la eliminación, escriba "ELIMINAR":</label>
                                    <input type="text" id="confirmar-eliminacion" name="confirmar_eliminacion" required placeholder="Escriba ELIMINAR para confirmar">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <button type="submit" class="btn" style="background-color: #dc3545; border-color: #dc3545;" onclick="return confirmarEliminacion();">Eliminar Sucursal</button>
                                <button type="button" class="btn btn-secondary" onclick="cancelarEliminacion();">Cancelar</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2025 Sistema de Gestión y Administración - Talento Humano</p>
    </footer>

    <script src="js/script.js"></script>
    <script src="js/sucursales.js"></script>
</body>
</html>