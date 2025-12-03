<?php
header('Content-Type: text/html; charset=utf-8');

// Incluir archivo de configuración de base de datos si es necesario
// include 'config/db.php';

// Función para obtener la ruta del archivo de antecedentes
function obtenerRutaArchivo($usuario_id, $tipo) {
    $directorio = "antecedentes/usuario_" . $usuario_id;
    return $directorio . "/" . $tipo . ".txt";
}

// Función para leer datos del archivo
function leerDeArchivo($archivo) {
    if (!file_exists($archivo)) {
        return [];
    }
    
    $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $datos = [];
    
    foreach ($lineas as $linea) {
        $item = json_decode($linea, true);
        if ($item) {
            $datos[] = $item;
        }
    }
    
    return $datos;
}

// Obtener ID de usuario de la URL
$usuario_id = isset($_GET['id']) ? $_GET['id'] : '1'; // Valor predeterminado: 1

// Cargar datos de trayectoria profesional
$archivo = obtenerRutaArchivo($usuario_id, 'trayectoria_profesional');
$trayectoria_profesional = leerDeArchivo($archivo);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Información Laboral</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        :root {
            --color-primary: #3498db;
            --color-secondary: #2c3e50;
            --color-accent: #e74c3c;
            --color-background: #f9f9f9;
            --color-text: #333;
            --color-light: #ecf0f1;
            --color-dark: #2c3e50;
            --color-success: #2ecc71;
            --color-warning: #f39c12;
            --color-danger: #e74c3c;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--color-background);
            color: var(--color-text);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        
        .header-title {
            display: flex;
            align-items: center;
        }
        
        .header-title i {
            margin-right: 10px;
            color: var(--color-primary);
            font-size: 24px;
        }
        
        h1 {
            font-size: 24px;
            color: var(--color-secondary);
        }
        
        .btn {
            display: inline-block;
            padding: 8px 15px;
            background-color: var(--color-primary);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s, transform 0.2s;
        }
        
        .btn:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn i {
            margin-right: 5px;
        }
        
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-radius: 5px;
            overflow: hidden;
        }
        
        .info-table th {
            background-color: var(--color-secondary);
            color: white;
            text-align: left;
            padding: 12px 15px;
            font-weight: 500;
        }
        
        .info-table td {
            padding: 10px 15px;
            border-bottom: 1px solid #eee;
        }
        
        .info-table tr:last-child td {
            border-bottom: none;
        }
        
        .info-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: transform 0.2s, color 0.2s;
            padding: 5px;
        }
        
        .btn-edit {
            color: var(--color-primary);
        }
        
        .btn-delete {
            color: var(--color-danger);
        }
        
        .btn-action:hover {
            transform: scale(1.2);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #777;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #ddd;
        }
        
        .empty-state p {
            font-size: 16px;
            margin-bottom: 20px;
        }
        
        /* Estilos para el modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            width: 80%;
            max-width: 600px;
            position: relative;
            animation: modalFadeIn 0.3s;
        }
        
        @keyframes modalFadeIn {
            from {opacity: 0; transform: translateY(-20px);}
            to {opacity: 1; transform: translateY(0);}
        }
        
        .close-modal {
            position: absolute;
            right: 15px;
            top: 15px;
            font-size: 24px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
            transition: color 0.2s;
        }
        
        .close-modal:hover {
            color: var(--color-danger);
        }
        
        .modal h2 {
            margin-bottom: 20px;
            color: var(--color-secondary);
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--color-dark);
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.2s;
        }
        
        .form-control:focus {
            border-color: var(--color-primary);
            outline: none;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }
        
        .form-actions {
            margin-top: 20px;
            text-align: right;
        }
        
        .btn-guardar {
            background-color: var(--color-success);
            padding: 10px 20px;
        }
        
        .btn-guardar:hover {
            background-color: #27ae60;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-title">
                <i class="fas fa-briefcase"></i>
                <h1>Información Laboral</h1>
            </div>
            <a href="#" class="btn" id="btnRegistrar">
                <i class="fas fa-plus"></i> Registrar información laboral
            </a>
        </header>
        
        <?php if (empty($trayectoria_profesional)): ?>
        <div class="empty-state">
            <i class="fas fa-folder-open"></i>
            <p>No hay información laboral registrada</p>
            <button class="btn" id="btnEmptyRegistrar">
                <i class="fas fa-plus"></i> Registrar ahora
            </button>
        </div>
        <?php else: ?>
        <table class="info-table">
            <thead>
                <tr>
                    <th>Empresa</th>
                    <th>Municipio</th>
                    <th>Ubicación</th>
                    <th>Cargo</th>
                    <th>Sueldo</th>
                    <th>Periodo Académico</th>
                    <th>Fecha de ingreso</th>
                    <th>Fecha de terminación</th>
                    <th>Logros</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trayectoria_profesional as $trabajo): ?>
                <tr>
                    <td><?php echo htmlspecialchars($trabajo['empresa'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($trabajo['municipio'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($trabajo['ubicacion'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($trabajo['cargo'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($trabajo['sueldo'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($trabajo['periodo_academico'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($trabajo['fecha_inicio'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($trabajo['fecha_fin'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($trabajo['descripcion'] ?? ''); ?></td>
                    <td class="actions">
                        <button class="btn-action btn-edit" data-id="<?php echo $trabajo['id']; ?>">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-action btn-delete" data-id="<?php echo $trabajo['id']; ?>">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Modal para registrar/editar información laboral -->
    <div id="modalInformacionLaboral" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2 id="modalTitle">Registrar Información Laboral</h2>
            <form id="formInformacionLaboral">
                <input type="hidden" id="trabajo_id" name="trabajo_id">
                <input type="hidden" name="accion" value="guardar_trayectoria_profesional">
                <input type="hidden" name="usuario_id" value="<?php echo $usuario_id; ?>">
                
                <div class="form-group">
                    <label for="empresa">Empresa:</label>
                    <input type="text" id="empresa" name="empresa" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="municipio">Municipio:</label>
                    <input type="text" id="municipio" name="municipio" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="ubicacion">Ubicación:</label>
                    <input type="text" id="ubicacion" name="ubicacion" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="cargo">Cargo:</label>
                    <input type="text" id="cargo" name="cargo" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="sueldo">Sueldo:</label>
                    <input type="number" step="0.01" id="sueldo" name="sueldo" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="periodo_academico">Periodo Académico:</label>
                    <input type="text" id="periodo_academico" name="periodo_academico" class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="fecha_inicio">Fecha de ingreso:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="fecha_fin">Fecha de terminación:</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Logros:</label>
                    <textarea id="descripcion" name="descripcion" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-guardar">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Elementos DOM
        const btnRegistrar = document.getElementById('btnRegistrar');
        const btnEmptyRegistrar = document.getElementById('btnEmptyRegistrar');
        const modal = document.getElementById('modalInformacionLaboral');
        const closeModal = modal.querySelector('.close-modal');
        const form = document.getElementById('formInformacionLaboral');
        const editButtons = document.querySelectorAll('.btn-edit');
        const deleteButtons = document.querySelectorAll('.btn-delete');

        // Funciones para mostrar/ocultar modal
        function showModal(isEditing = false) {
            const modalTitle = document.getElementById('modalTitle');
            modalTitle.textContent = isEditing ? 'Editar Información Laboral' : 'Registrar Información Laboral';
            modal.style.display = 'block';
        }

        function hideModal() {
            modal.style.display = 'none';
            form.reset();
            document.getElementById('trabajo_id').value = '';
        }

        // Event listeners
        if (btnRegistrar) btnRegistrar.addEventListener('click', showModal);
        if (btnEmptyRegistrar) btnEmptyRegistrar.addEventListener('click', showModal);
        closeModal.addEventListener('click', hideModal);

        // Cerrar modal al hacer clic fuera de él
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                hideModal();
            }
        });

        // Manejar envío del formulario
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(form);
            const trabajoId = document.getElementById('trabajo_id').value;
            
            // Si hay un ID de trabajo, estamos editando un registro existente
            if (trabajoId) {
                // Primero eliminamos el registro existente
                const deleteData = new FormData();
                deleteData.append('accion', 'eliminar_registro');
                deleteData.append('usuario_id', '<?php echo $usuario_id; ?>');
                deleteData.append('tipo', 'trayectoria_profesional');
                deleteData.append('registro_id', trabajoId);
                
                fetch('procesar_antecedentes.php', {
                    method: 'POST',
                    body: deleteData
                })
                .then(response => response.json())
                .then(deleteResult => {
                    if (deleteResult.success) {
                        // Ahora guardamos el registro actualizado
                        return fetch('procesar_antecedentes.php', {
                            method: 'POST',
                            body: formData
                        });
                    } else {
                        throw new Error('Error al eliminar el registro existente: ' + deleteResult.message);
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Información actualizada correctamente');
                        hideModal();
                        // Recargar la página para mostrar los cambios
                        window.location.reload();
                    } else {
                        alert('Error al guardar la información: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error al procesar la solicitud: ' + error.message);
                });
            } else {
                // Estamos creando un nuevo registro
                fetch('procesar_antecedentes.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Información guardada correctamente');
                        hideModal();
                        // Recargar la página para mostrar los cambios
                        window.location.reload();
                    } else {
                        alert('Error al guardar la información: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error al procesar la solicitud: ' + error.message);
                });
            }
        });

        // Configurar botones de edición
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                
                // Cargar los datos del registro a editar
                const formData = new FormData();
                formData.append('accion', 'obtener_registro');
                formData.append('usuario_id', '<?php echo $usuario_id; ?>');
                formData.append('tipo', 'trayectoria_profesional');
                formData.append('registro_id', id);
                
                fetch('procesar_antecedentes.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Llenar el formulario con los datos del registro
                        document.getElementById('trabajo_id').value = data.data.id;
                        document.getElementById('empresa').value = data.data.empresa || '';
                        document.getElementById('municipio').value = data.data.municipio || '';
                        document.getElementById('ubicacion').value = data.data.ubicacion || '';
                        document.getElementById('cargo').value = data.data.cargo || '';
                        document.getElementById('sueldo').value = data.data.sueldo || '';
                        document.getElementById('periodo_academico').value = data.data.periodo_academico || '';
                        document.getElementById('fecha_inicio').value = data.data.fecha_inicio || '';
                        document.getElementById('fecha_fin').value = data.data.fecha_fin || '';
                        document.getElementById('descripcion').value = data.data.descripcion || '';
                        
                        // Mostrar el modal en modo edición
                        showModal(true);
                    } else {
                        alert('Error al cargar los datos: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error al procesar la solicitud: ' + error.message);
                });
            });
        });

        // Configurar botones de eliminación
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                if (confirm('¿Está seguro de que desea eliminar este registro?')) {
                    // Eliminar el registro
                    const formData = new FormData();
                    formData.append('accion', 'eliminar_registro');
                    formData.append('usuario_id', '<?php echo $usuario_id; ?>');
                    formData.append('tipo', 'trayectoria_profesional');
                    formData.append('registro_id', id);
                    
                    fetch('procesar_antecedentes.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Registro eliminado correctamente');
                            // Recargar la página para mostrar los cambios
                            window.location.reload();
                        } else {
                            alert('Error al eliminar el registro: ' + data.message);
                        }
                    })
                    .catch(error => {
                        alert('Error al procesar la solicitud: ' + error.message);
                    });
                }
            });
        });
    </script>
</body>
</html>