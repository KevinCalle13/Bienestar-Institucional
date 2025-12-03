// JavaScript para la administración completa de matrices

document.addEventListener('DOMContentLoaded', function() {
    // Variables globales
    let currentTab = 'matrices';
    let matrices = [];
    let currentMatrizId = null;
    
    // Elementos del DOM
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabPanes = document.querySelectorAll('.tab-pane');
    const matricesGrid = document.getElementById('matrices-grid');
    const matrizCamposSelect = document.getElementById('matriz-campos-select');
    const matrizInfoSelect = document.getElementById('matriz-info-select');
    
    // Modales
    const matrizModal = document.getElementById('matriz-modal');
    const campoModal = document.getElementById('campo-modal');
    const infoModal = document.getElementById('info-modal');
    
    // Inicialización
    init();
    
    function init() {
        setupEventListeners();
        cargarMatrices();
    }
    
    function setupEventListeners() {
        // Pestañas
        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                const tabId = button.getAttribute('data-tab');
                switchTab(tabId);
            });
        });
        
        // Botones principales
        document.getElementById('nueva-matriz-btn').addEventListener('click', () => {
            abrirModalMatriz();
        });
        
        document.getElementById('nuevo-campo-btn').addEventListener('click', () => {
            abrirModalCampo();
        });
        
        document.getElementById('nueva-info-btn').addEventListener('click', () => {
            abrirModalInfo();
        });
        
        // Selectores de matriz
        matrizCamposSelect.addEventListener('change', (e) => {
            if (e.target.value) {
                currentMatrizId = e.target.value;
                cargarCampos(e.target.value);
                document.getElementById('campos-content').style.display = 'block';
            } else {
                document.getElementById('campos-content').style.display = 'none';
            }
        });
        
        matrizInfoSelect.addEventListener('change', (e) => {
            if (e.target.value) {
                currentMatrizId = e.target.value;
                cargarInformacion(e.target.value);
                document.getElementById('informacion-content').style.display = 'block';
            } else {
                document.getElementById('informacion-content').style.display = 'none';
            }
        });
        
        // Modales
        setupModalEventListeners();
    }
    
    function setupModalEventListeners() {
        // Modal Matriz
        document.getElementById('matriz-modal-close').addEventListener('click', () => {
            cerrarModal(matrizModal);
        });
        
        document.getElementById('matriz-cancel-btn').addEventListener('click', () => {
            cerrarModal(matrizModal);
        });
        
        document.getElementById('matriz-form').addEventListener('submit', (e) => {
            e.preventDefault();
            guardarMatriz();
        });
        
        // Modal Campo
        document.getElementById('campo-modal-close').addEventListener('click', () => {
            cerrarModal(campoModal);
        });
        
        document.getElementById('campo-cancel-btn').addEventListener('click', () => {
            cerrarModal(campoModal);
        });
        
        document.getElementById('campo-form').addEventListener('submit', (e) => {
            e.preventDefault();
            guardarCampo();
        });
        
        // Modal Info
        document.getElementById('info-modal-close').addEventListener('click', () => {
            cerrarModal(infoModal);
        });
        
        document.getElementById('info-cancel-btn').addEventListener('click', () => {
            cerrarModal(infoModal);
        });
        
        document.getElementById('info-form').addEventListener('submit', (e) => {
            e.preventDefault();
            guardarInformacion();
        });
        
        // Cerrar modales al hacer clic fuera
        [matrizModal, campoModal, infoModal].forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    cerrarModal(modal);
                }
            });
        });
    }
    
    function switchTab(tabId) {
        // Actualizar botones
        tabButtons.forEach(btn => btn.classList.remove('active'));
        document.querySelector(`[data-tab="${tabId}"]`).classList.add('active');
        
        // Actualizar contenido
        tabPanes.forEach(pane => pane.classList.remove('active'));
        document.getElementById(`${tabId}-tab`).classList.add('active');
        
        currentTab = tabId;
        
        // Cargar datos según la pestaña
        if (tabId === 'matrices') {
            cargarMatrices();
        } else if (tabId === 'campos' || tabId === 'informacion') {
            cargarMatricesEnSelectores();
        }
    }
    
    // Funciones para matrices
    async function cargarMatrices() {
        try {
            matricesGrid.innerHTML = '<div class="loading">Cargando matrices...</div>';
            
            const response = await fetch('api/admin_matrices.php?action=get_matrices');
            const data = await response.json();
            
            if (data.success) {
                matrices = data.matrices;
                renderMatrices(matrices);
            } else {
                matricesGrid.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Error al cargar matrices</p></div>';
            }
        } catch (error) {
            console.error('Error:', error);
            matricesGrid.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Error de conexión</p></div>';
        }
    }
    
    function renderMatrices(matrices) {
        if (matrices.length === 0) {
            matricesGrid.innerHTML = '<div class="empty-state"><i class="fas fa-table"></i><p>No hay matrices registradas</p></div>';
            return;
        }
        
        matricesGrid.innerHTML = matrices.map(matriz => `
            <div class="matriz-card ${matriz.activa == '0' ? 'inactive' : ''}">
                <h3>${matriz.nombre}</h3>
                <div class="descripcion">${matriz.descripcion || 'Sin descripción'}</div>
                <div class="ubicacion"><i class="fas fa-map-marker-alt"></i> ${matriz.ubicacion || 'Sin ubicación'}</div>
                <div class="stats">
                    <span><i class="fas fa-list"></i> ${matriz.total_campos || 0} campos</span>
                    <span><i class="fas fa-info-circle"></i> ${matriz.total_info || 0} info</span>
                </div>
                <div class="actions">
                    <button class="btn-small btn-edit" onclick="editarMatriz(${matriz.id})">
                        <i class="fas fa-edit"></i> Editar
                    </button>
                    <button class="btn-small btn-toggle ${matriz.activa == '0' ? 'inactive' : ''}" 
                            onclick="toggleMatriz(${matriz.id}, ${matriz.activa})">
                        <i class="fas fa-${matriz.activa == '1' ? 'eye-slash' : 'eye'}"></i> 
                        ${matriz.activa == '1' ? 'Desactivar' : 'Activar'}
                    </button>
                    <button class="btn-small btn-delete" onclick="eliminarMatriz(${matriz.id})">
                        <i class="fas fa-trash"></i> Eliminar
                    </button>
                </div>
            </div>
        `).join('');
    }
    
    async function cargarMatricesEnSelectores() {
        try {
            const response = await fetch('api/admin_matrices.php?action=get_matrices');
            const data = await response.json();
            
            if (data.success) {
                const options = data.matrices
                    .filter(m => m.activa == '1')
                    .map(m => `<option value="${m.id}">${m.nombre}</option>`)
                    .join('');
                
                matrizCamposSelect.innerHTML = '<option value="">Seleccione una sucursal</option>' + options;
                matrizInfoSelect.innerHTML = '<option value="">Seleccione una sucursal</option>' + options;
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }
    
    // Funciones para campos
    async function cargarCampos(matrizId) {
        try {
            const camposList = document.getElementById('campos-list');
            camposList.innerHTML = '<div class="loading">Cargando campos...</div>';
            
            const response = await fetch(`api/admin_matrices.php?action=get_campos&matriz_id=${matrizId}`);
            const data = await response.json();
            
            if (data.success) {
                renderCampos(data.campos);
            } else {
                camposList.innerHTML = '<div class="empty-state"><i class="fas fa-list"></i><p>No hay campos registrados</p></div>';
            }
        } catch (error) {
            console.error('Error:', error);
            document.getElementById('campos-list').innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Error al cargar campos</p></div>';
        }
    }
    
    function renderCampos(campos) {
        const camposList = document.getElementById('campos-list');
        
        if (campos.length === 0) {
            camposList.innerHTML = '<div class="empty-state"><i class="fas fa-list"></i><p>No hay campos registrados</p></div>';
            return;
        }
        
        camposList.innerHTML = campos.map(campo => `
            <div class="campo-item ${campo.activo == '0' ? 'inactive' : ''}">
                <div class="item-info">
                    <h4>${campo.nombre}</h4>
                    <div class="details">
                        Tipo: ${campo.tipo_campo} | Orden: ${campo.orden} | 
                        ${campo.requerido == '1' ? 'Requerido' : 'Opcional'}
                    </div>
                </div>
                <div class="item-actions">
                    <button class="btn-small btn-edit" onclick="editarCampo(${campo.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-small btn-toggle ${campo.activo == '0' ? 'inactive' : ''}" 
                            onclick="toggleCampo(${campo.id}, ${campo.activo})">
                        <i class="fas fa-${campo.activo == '1' ? 'eye-slash' : 'eye'}"></i>
                    </button>
                    <button class="btn-small btn-delete" onclick="eliminarCampo(${campo.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }
    
    // Funciones para información
    async function cargarInformacion(matrizId) {
        try {
            const infoList = document.getElementById('info-list');
            infoList.innerHTML = '<div class="loading">Cargando información...</div>';
            
            const response = await fetch(`api/admin_matrices.php?action=get_informacion&matriz_id=${matrizId}`);
            const data = await response.json();
            
            if (data.success) {
                renderInformacion(data.informacion);
            } else {
                infoList.innerHTML = '<div class="empty-state"><i class="fas fa-info-circle"></i><p>No hay información registrada</p></div>';
            }
        } catch (error) {
            console.error('Error:', error);
            document.getElementById('info-list').innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Error al cargar información</p></div>';
        }
    }
    
    function renderInformacion(informacion) {
        const infoList = document.getElementById('info-list');
        
        if (informacion.length === 0) {
            infoList.innerHTML = '<div class="empty-state"><i class="fas fa-info-circle"></i><p>No hay información registrada</p></div>';
            return;
        }
        
        infoList.innerHTML = informacion.map(info => `
            <div class="info-item ${info.activo == '0' ? 'inactive' : ''}">
                <div class="item-info">
                    <h4>${info.titulo}</h4>
                    <div class="details">
                        Tipo: ${info.tipo} | Posición: ${info.posicion} | Orden: ${info.orden}<br>
                        ${info.contenido ? info.contenido.substring(0, 100) + '...' : 'Sin contenido'}
                    </div>
                </div>
                <div class="item-actions">
                    <button class="btn-small btn-edit" onclick="editarInformacion(${info.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-small btn-toggle ${info.activo == '0' ? 'inactive' : ''}" 
                            onclick="toggleInformacion(${info.id}, ${info.activo})">
                        <i class="fas fa-${info.activo == '1' ? 'eye-slash' : 'eye'}"></i>
                    </button>
                    <button class="btn-small btn-delete" onclick="eliminarInformacion(${info.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }
    
    // Funciones de modal
    function abrirModal(modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    
    function cerrarModal(modal) {
        modal.classList.remove('show');
        document.body.style.overflow = 'auto';
    }
    
    function abrirModalMatriz(matrizId = null) {
        const form = document.getElementById('matriz-form');
        const title = document.getElementById('matriz-modal-title');
        
        form.reset();
        
        if (matrizId) {
            title.textContent = 'Editar Matriz';
            cargarDatosMatriz(matrizId);
        } else {
            title.textContent = 'Nueva Matriz';
            document.getElementById('matriz-activa').checked = true;
        }
        
        abrirModal(matrizModal);
    }
    
    function abrirModalCampo(campoId = null) {
        const form = document.getElementById('campo-form');
        const title = document.getElementById('campo-modal-title');
        
        form.reset();
        document.getElementById('campo-matriz-id').value = currentMatrizId;
        
        if (campoId) {
            title.textContent = 'Editar Campo';
            cargarDatosCampo(campoId);
        } else {
            title.textContent = 'Nuevo Campo';
            document.getElementById('campo-activo').checked = true;
        }
        
        abrirModal(campoModal);
    }
    
    function abrirModalInfo(infoId = null) {
        const form = document.getElementById('info-form');
        const title = document.getElementById('info-modal-title');
        
        form.reset();
        document.getElementById('info-matriz-id').value = currentMatrizId;
        
        if (infoId) {
            title.textContent = 'Editar Información';
            cargarDatosInformacion(infoId);
        } else {
            title.textContent = 'Nueva Información';
            document.getElementById('info-activo').checked = true;
        }
        
        abrirModal(infoModal);
    }
    
    // Funciones de guardado
    async function guardarMatriz() {
        const form = document.getElementById('matriz-form');
        const formData = new FormData(form);
        formData.append('action', 'save_matriz');
        
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                cerrarModal(matrizModal);
                cargarMatrices();
                mostrarMensaje('Matriz guardada exitosamente', 'success');
            } else {
                mostrarMensaje(data.message || 'Error al Guardar sucursal', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    }
    
    async function guardarCampo() {
        const form = document.getElementById('campo-form');
        const formData = new FormData(form);
        formData.append('action', 'save_campo');
        
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                cerrarModal(campoModal);
                cargarCampos(currentMatrizId);
                mostrarMensaje('Campo guardado exitosamente', 'success');
            } else {
                mostrarMensaje(data.message || 'Error al guardar campo', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    }
    
    async function guardarInformacion() {
        const form = document.getElementById('info-form');
        const formData = new FormData(form);
        formData.append('action', 'save_informacion');
        
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                cerrarModal(infoModal);
                cargarInformacion(currentMatrizId);
                mostrarMensaje('Información guardada exitosamente', 'success');
            } else {
                mostrarMensaje(data.message || 'Error al guardar información', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    }
    
    // Funciones auxiliares
    function mostrarMensaje(mensaje, tipo) {
        // Implementar sistema de notificaciones
        alert(mensaje); // Temporal
    }
    
    // Funciones globales para los botones
    window.editarMatriz = function(id) {
        abrirModalMatriz(id);
    };
    
    window.editarCampo = function(id) {
        abrirModalCampo(id);
    };
    
    window.editarInformacion = function(id) {
        abrirModalInfo(id);
    };
    
    window.toggleMatriz = async function(id, estado) {
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=toggle_matriz&id=${id}&estado=${estado}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                cargarMatrices();
                mostrarMensaje('Estado actualizado', 'success');
            } else {
                mostrarMensaje('Error al actualizar estado', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    };
    
    window.toggleCampo = async function(id, estado) {
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=toggle_campo&id=${id}&estado=${estado}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                cargarCampos(currentMatrizId);
                mostrarMensaje('Estado actualizado', 'success');
            } else {
                mostrarMensaje('Error al actualizar estado', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    };
    
    window.toggleInformacion = async function(id, estado) {
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=toggle_informacion&id=${id}&estado=${estado}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                cargarInformacion(currentMatrizId);
                mostrarMensaje('Estado actualizado', 'success');
            } else {
                mostrarMensaje('Error al actualizar estado', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    };
    
    window.eliminarMatriz = async function(id) {
        if (!confirm('¿Está seguro de que desea eliminar esta matriz? Esta acción no se puede deshacer.')) {
            return;
        }
        
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=delete_matriz&id=${id}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                cargarMatrices();
                mostrarMensaje('Matriz eliminada exitosamente', 'success');
            } else {
                mostrarMensaje(data.message || 'Error al eliminar matriz', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    };
    
    window.eliminarCampo = async function(id) {
        if (!confirm('¿Está seguro de que desea eliminar este campo?')) {
            return;
        }
        
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=delete_campo&id=${id}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                cargarCampos(currentMatrizId);
                mostrarMensaje('Campo eliminado exitosamente', 'success');
            } else {
                mostrarMensaje(data.message || 'Error al eliminar campo', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    };
    
    window.eliminarInformacion = async function(id) {
        if (!confirm('¿Está seguro de que desea eliminar esta información?')) {
            return;
        }
        
        try {
            const response = await fetch('api/admin_matrices.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=delete_informacion&id=${id}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                cargarInformacion(currentMatrizId);
                mostrarMensaje('Información eliminada exitosamente', 'success');
            } else {
                mostrarMensaje(data.message || 'Error al eliminar información', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarMensaje('Error de conexión', 'error');
        }
    };
    
    // Funciones para cargar datos en modales de edición
    async function cargarDatosMatriz(id) {
        try {
            const response = await fetch(`api/admin_matrices.php?action=get_matriz&id=${id}`);
            const data = await response.json();
            
            if (data.success) {
                const matriz = data.matriz;
                document.getElementById('matriz-id').value = matriz.id;
                document.getElementById('matriz-nombre').value = matriz.nombre;
                document.getElementById('matriz-descripcion').value = matriz.descripcion || '';
                document.getElementById('matriz-ubicacion').value = matriz.ubicacion || '';
                document.getElementById('matriz-activa').checked = matriz.activa == '1';
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }
    
    async function cargarDatosCampo(id) {
        try {
            const response = await fetch(`api/admin_matrices.php?action=get_campo&id=${id}`);
            const data = await response.json();
            
            if (data.success) {
                const campo = data.campo;
                document.getElementById('campo-id').value = campo.id;
                document.getElementById('campo-nombre').value = campo.nombre;
                document.getElementById('campo-tipo').value = campo.tipo_campo;
                document.getElementById('campo-orden').value = campo.orden;
                document.getElementById('campo-requerido').checked = campo.requerido == '1';
                document.getElementById('campo-activo').checked = campo.activo == '1';
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }
    
    async function cargarDatosInformacion(id) {
        try {
            const response = await fetch(`api/admin_matrices.php?action=get_info&id=${id}`);
            const data = await response.json();
            
            if (data.success) {
                const info = data.informacion;
                document.getElementById('info-id').value = info.id;
                document.getElementById('info-titulo').value = info.titulo;
                document.getElementById('info-contenido').value = info.contenido || '';
                document.getElementById('info-tipo').value = info.tipo;
                document.getElementById('info-posicion').value = info.posicion;
                document.getElementById('info-orden').value = info.orden;
                document.getElementById('info-activo').checked = info.activo == '1';
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }
});