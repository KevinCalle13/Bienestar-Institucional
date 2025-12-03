<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración Completa de Matrices - Sistema de Gestión</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/admin_matrices.css">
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
                <li><a href="sucursales.php">MATRICES</a></li>
                <li><a href="admin_matrices.php" class="active">ADMIN MATRICES</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="admin-container">
            <h1><i class="fas fa-cogs"></i> Administración Completa de Matrices</h1>
            
            <!-- Pestañas de navegación -->
            <div class="tabs-container">
                <div class="tabs">
                    <button class="tab-button active" data-tab="matrices">Gestión de Matrices</button>
                    <button class="tab-button" data-tab="campos">Gestión de Campos</button>
                    <button class="tab-button" data-tab="informacion">Cuadros de Información</button>
                </div>
            </div>

            <!-- Contenido de las pestañas -->
            <div class="tab-content">
                
                <!-- Pestaña: Gestión de Matrices -->
                <div id="matrices-tab" class="tab-pane active">
                    <div class="section-header">
                        <h2><i class="fas fa-table"></i> Gestión de Matrices</h2>
                        <button class="btn btn-primary" id="nueva-matriz-btn">
                            <i class="fas fa-plus"></i> Nueva Matriz
                        </button>
                    </div>
                    
                    <div class="matrices-grid" id="matrices-grid">
                        <!-- Las matrices se cargarán dinámicamente aquí -->
                    </div>
                </div>

                <!-- Pestaña: Gestión de Campos -->
                <div id="campos-tab" class="tab-pane">
                    <div class="section-header">
                        <h2><i class="fas fa-list"></i> Gestión de Campos</h2>
                        <div class="matriz-selector">
                            <label for="matriz-campos-select">Seleccionar Matriz:</label>
                            <select id="matriz-campos-select">
                                <option value="">Seleccione una sucursal</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="campos-content" style="display: none;">
                        <div class="campos-actions">
                            <button class="btn btn-primary" id="nuevo-campo-btn">
                                <i class="fas fa-plus"></i> Nuevo Campo
                            </button>
                        </div>
                        
                        <div class="campos-list" id="campos-list">
                            <!-- Los campos se cargarán dinámicamente aquí -->
                        </div>
                    </div>
                </div>

                <!-- Pestaña: Cuadros de Información -->
                <div id="informacion-tab" class="tab-pane">
                    <div class="section-header">
                        <h2><i class="fas fa-info-circle"></i> Cuadros de Información</h2>
                        <div class="matriz-selector">
                            <label for="matriz-info-select">Seleccionar Matriz:</label>
                            <select id="matriz-info-select">
                                <option value="">Seleccione una sucursal</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="informacion-content" style="display: none;">
                        <div class="info-actions">
                            <button class="btn btn-primary" id="nueva-info-btn">
                                <i class="fas fa-plus"></i> Nueva Información
                            </button>
                        </div>
                        
                        <div class="info-list" id="info-list">
                            <!-- La información se cargará dinámicamente aquí -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal para Matriz -->
        <div id="matriz-modal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="matriz-modal-title">Nueva Matriz</h3>
                    <span class="close" id="matriz-modal-close">&times;</span>
                </div>
                <form id="matriz-form">
                    <input type="hidden" id="matriz-id" name="matriz_id">
                    <div class="form-group">
                        <label for="matriz-nombre" class="required">Nombre de la Matriz:</label>
                        <input type="text" id="matriz-nombre" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label for="matriz-descripcion">Descripción:</label>
                        <textarea id="matriz-descripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="matriz-ubicacion">Ubicación:</label>
                        <input type="text" id="matriz-ubicacion" name="ubicacion">
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="matriz-activa" name="activa" checked>
                            Matriz Activa
                        </label>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" id="matriz-cancel-btn">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal para Campo -->
        <div id="campo-modal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="campo-modal-title">Nuevo Campo</h3>
                    <span class="close" id="campo-modal-close">&times;</span>
                </div>
                <form id="campo-form">
                    <input type="hidden" id="campo-id" name="campo_id">
                    <input type="hidden" id="campo-matriz-id" name="matriz_id">
                    <div class="form-group">
                        <label for="campo-nombre" class="required">Nombre del Campo:</label>
                        <input type="text" id="campo-nombre" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label for="campo-tipo">Tipo de Campo:</label>
                        <select id="campo-tipo" name="tipo_campo">
                            <option value="texto">Texto</option>
                            <option value="numero">Número</option>
                            <option value="fecha">Fecha</option>
                            <option value="email">Email</option>
                            <option value="telefono">Teléfono</option>
                            <option value="select">Lista de Selección</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="campo-orden">Orden:</label>
                        <input type="number" id="campo-orden" name="orden" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="campo-requerido" name="requerido">
                            Campo Requerido
                        </label>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="campo-activo" name="activo" checked>
                            Campo Activo
                        </label>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" id="campo-cancel-btn">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal para Información -->
        <div id="info-modal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="info-modal-title">Nueva Información</h3>
                    <span class="close" id="info-modal-close">&times;</span>
                </div>
                <form id="info-form">
                    <input type="hidden" id="info-id" name="info_id">
                    <input type="hidden" id="info-matriz-id" name="matriz_id">
                    <div class="form-group">
                        <label for="info-titulo" class="required">Título:</label>
                        <input type="text" id="info-titulo" name="titulo" required>
                    </div>
                    <div class="form-group">
                        <label for="info-contenido">Contenido:</label>
                        <textarea id="info-contenido" name="contenido" rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="info-tipo">Tipo:</label>
                        <select id="info-tipo" name="tipo">
                            <option value="informacion">Información</option>
                            <option value="instruccion">Instrucción</option>
                            <option value="advertencia">Advertencia</option>
                            <option value="nota">Nota</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="info-posicion">Posición:</label>
                        <select id="info-posicion" name="posicion">
                            <option value="superior">Superior</option>
                            <option value="inferior">Inferior</option>
                            <option value="lateral">Lateral</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="info-orden">Orden:</label>
                        <input type="number" id="info-orden" name="orden" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="info-activo" name="activo" checked>
                            Información Activa
                        </label>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" id="info-cancel-btn">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="js/admin_matrices.js"></script>
</body>
</html>