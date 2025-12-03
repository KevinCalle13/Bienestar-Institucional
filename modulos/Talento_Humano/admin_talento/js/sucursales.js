/**
 * JavaScript para la gestión de sucursales y áreas
 * Sistema de Gestión y Administración - Talento Humano
 */

document.addEventListener('DOMContentLoaded', function() {
    // Elementos del DOM
    const accionSelector = document.getElementById('accion-sucursales');
    const formAgregar = document.getElementById('form-agregar-sucursal');
    const formEditar = document.getElementById('form-editar-sucursal');
    const formGestionarAreas = document.getElementById('form-gestionar-areas');
    const formEliminar = document.getElementById('form-eliminar-sucursal');
    const agregarAreaBtn = document.getElementById('agregar-area');
    const agregarAreaEditarBtn = document.getElementById('agregar-area-editar');
    const seleccionarSucursal = document.getElementById('seleccionar-sucursal');
    const seleccionarSucursalAreas = document.getElementById('seleccionar-sucursal-areas');
    const seleccionarSucursalEliminar = document.getElementById('seleccionar-sucursal-eliminar');
    
    // Event listeners
    if (accionSelector) {
        accionSelector.addEventListener('change', manejarCambioAccion);
    }
    
    if (agregarAreaBtn) {
        agregarAreaBtn.addEventListener('click', agregarArea);
    }
    
    if (agregarAreaEditarBtn) {
        agregarAreaEditarBtn.addEventListener('click', agregarAreaEditar);
    }
    
    if (seleccionarSucursal) {
        seleccionarSucursal.addEventListener('change', cargarDatosSucursal);
    }
    
    if (seleccionarSucursalAreas) {
        seleccionarSucursalAreas.addEventListener('change', cargarAreasSucursal);
    }
    
    if (seleccionarSucursalEliminar) {
        seleccionarSucursalEliminar.addEventListener('change', cargarDatosSucursalEliminar);
    }
    
    // Event listener para verificar usuarios
    const verificarUsuariosBtn = document.getElementById('verificar-usuarios-btn');
    if (verificarUsuariosBtn) {
        verificarUsuariosBtn.addEventListener('click', verificarUsuariosAsociados);
    }
    
    // Manejar cambio de acción
    function manejarCambioAccion() {
        const accion = accionSelector.value;
        
        // Ocultar todos los formularios
        if (formAgregar) formAgregar.style.display = 'none';
        if (formEditar) formEditar.style.display = 'none';
        if (formGestionarAreas) formGestionarAreas.style.display = 'none';
        if (formEliminar) formEliminar.style.display = 'none';
        
        // Mostrar el formulario correspondiente
        switch (accion) {
            case 'agregar':
                if (formAgregar) {
                    formAgregar.style.display = 'block';
                    limpiarFormularioAgregar();
                }
                break;
            case 'editar':
                if (formEditar) {
                    formEditar.style.display = 'block';
                    limpiarFormularioEditar();
                }
                break;
            case 'gestionar-areas':
                if (formGestionarAreas) {
                    formGestionarAreas.style.display = 'block';
                    limpiarFormularioGestionarAreas();
                }
                break;
            case 'eliminar':
                if (formEliminar) {
                    formEliminar.style.display = 'block';
                    limpiarFormularioEliminar();
                }
                break;
        }
    }
    
    // Agregar nueva área en formulario de agregar
    function agregarArea() {
        const container = document.getElementById('areas-container');
        if (!container) return;
        
        const areaItem = document.createElement('div');
        areaItem.className = 'area-item';
        areaItem.innerHTML = `
            <input type="text" name="area_nombre[]" placeholder="Nombre del área" required>
            <button type="button" class="btn-eliminar-area" onclick="eliminarArea(this)">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        container.appendChild(areaItem);
        
        // Mostrar botones de eliminar si hay más de un área
        actualizarBotonesEliminar(container);
    }
    
    // Agregar nueva área en formulario de editar
    function agregarAreaEditar() {
        const container = document.getElementById('editar-areas');
        if (!container) return;
        
        const areaItem = document.createElement('div');
        areaItem.className = 'area-item';
        areaItem.innerHTML = `
            <input type="text" name="area_nueva[]" placeholder="Nombre del área" required>
            <button type="button" class="btn-eliminar-area" onclick="eliminarAreaEditar(this)">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        container.appendChild(areaItem);
    }
    
    // Cargar datos de sucursal para editar
    function cargarDatosSucursal() {
        const sucursalId = seleccionarSucursal.value;
        const container = document.getElementById('editar-sucursal-container');
        const nombreInput = document.getElementById('editar-nombre-sucursal');
        
        if (!sucursalId) {
            if (container) container.style.display = 'none';
            return;
        }
        
        // Obtener datos de la sucursal
        fetch('obtener_sucursal.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `sucursal_id=${sucursalId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (nombreInput) nombreInput.value = data.sucursal.nombre;
                const tipoInput = document.getElementById('editar-tipo-sucursal');
                const telefonoInput = document.getElementById('editar-telefono-sucursal');
                const mailInput = document.getElementById('editar-mail-sucursal');
                const direccionInput = document.getElementById('editar-direccion-sucursal');
                
                if (tipoInput) tipoInput.value = data.sucursal.tipo || '';
                if (telefonoInput) telefonoInput.value = data.sucursal.telefono || '';
                if (mailInput) mailInput.value = data.sucursal.mail || '';
                if (direccionInput) direccionInput.value = data.sucursal.direccion || '';
                
                if (container) container.style.display = 'block';
            } else {
                alert('Error al cargar los datos de la sucursal: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar los datos de la sucursal.');
        });
    }
    
    // Cargar áreas de sucursal
    function cargarAreasSucursal() {
        const sucursalId = seleccionarSucursalAreas.value;
        const container = document.getElementById('areas-sucursal-container');
        const areasContainer = document.getElementById('editar-areas');
        
        if (!sucursalId) {
            if (container) container.style.display = 'none';
            return;
        }
        
        // Obtener áreas de la sucursal
        fetch('obtener_areas_sucursal.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `sucursal_id=${sucursalId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (areasContainer) {
                    areasContainer.innerHTML = '';
                    
                    data.areas.forEach(area => {
                        const areaItem = document.createElement('div');
                        areaItem.className = 'area-item';
                        areaItem.innerHTML = `
                            <input type="hidden" name="area_existente[]" value="${area.id_area}">
                            <input type="text" name="nombre_existente[]" value="${area.nombre}" required>
                        `;
                        areasContainer.appendChild(areaItem);
                    });
                }
                
                if (container) container.style.display = 'block';
            } else {
                alert('Error al cargar las áreas: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar las áreas.');
        });
    }
    
    // Limpiar formulario de agregar
    function limpiarFormularioAgregar() {
        const form = document.getElementById('nueva-sucursal-form');
        if (form) {
            form.reset();
            const container = document.getElementById('areas-container');
            if (container) {
                container.innerHTML = `
                    <div class="area-item">
                        <input type="text" name="area_nombre[]" placeholder="Nombre del área" required>
                        <button type="button" class="btn-eliminar-area" onclick="eliminarArea(this)" style="display: none;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            }
        }
    }
    
    // Limpiar formulario de editar
    function limpiarFormularioEditar() {
        const form = document.getElementById('editar-sucursal-form');
        if (form) {
            form.reset();
            const container = document.getElementById('editar-sucursal-container');
            if (container) container.style.display = 'none';
        }
    }
    
    // Limpiar formulario de gestionar áreas
    function limpiarFormularioGestionarAreas() {
        const form = document.getElementById('gestionar-areas-form');
        if (form) {
            form.reset();
            const container = document.getElementById('areas-sucursal-container');
            if (container) container.style.display = 'none';
        }
    }
    
    // Cargar datos de sucursal para eliminar
    function cargarDatosSucursalEliminar() {
        const sucursalId = seleccionarSucursalEliminar.value;
        const container = document.getElementById('eliminar-sucursal-container');
        const infoContainer = document.getElementById('info-sucursal-eliminar');
        const confirmacionInput = document.getElementById('confirmacion-eliminar');
        
        if (!sucursalId) {
            if (container) container.style.display = 'none';
            return;
        }
        
        // Obtener datos de la sucursal
        fetch('obtener_sucursal.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `sucursal_id=${sucursalId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (infoContainer) {
                    infoContainer.innerHTML = `
                        <p><strong>Nombre:</strong> ${data.sucursal.nombre}</p>
                        <p><strong>Tipo:</strong> ${data.sucursal.tipo || 'No especificado'}</p>
                        <p><strong>Teléfono:</strong> ${data.sucursal.telefono || 'No especificado'}</p>
                        <p><strong>Email:</strong> ${data.sucursal.mail || 'No especificado'}</p>
                        <p><strong>Dirección:</strong> ${data.sucursal.direccion || 'No especificado'}</p>
                    `;
                }
                
                if (confirmacionInput) confirmacionInput.value = '';
                if (container) container.style.display = 'block';
            } else {
                alert('Error al cargar los datos de la sucursal: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar los datos de la sucursal.');
        });
    }
    
    // Limpiar formulario de eliminar
    function limpiarFormularioEliminar() {
        const form = document.getElementById('eliminar-sucursal-form');
        if (form) {
            form.reset();
            const container = document.getElementById('eliminar-sucursal-container');
            if (container) container.style.display = 'none';
        }
        
        // Ocultar pasos 2 y 3
        const paso2 = document.getElementById('paso-2-eliminar');
        const paso3Form = document.getElementById('eliminar-sucursal-form');
        if (paso2) paso2.style.display = 'none';
        if (paso3Form) paso3Form.style.display = 'none';
        
        // Mostrar paso 1
        const paso1 = document.getElementById('paso-1-eliminar');
        if (paso1) paso1.style.display = 'block';
    }
    
    
    // Actualizar botones de eliminar
    function actualizarBotonesEliminar(container) {
        const items = container.querySelectorAll('.area-item');
        const botones = container.querySelectorAll('.btn-eliminar-area');
        
        botones.forEach(boton => {
            boton.style.display = items.length > 1 ? 'inline-block' : 'none';
        });
    }
});

// Funciones globales
function eliminarArea(boton) {
    const areaItem = boton.closest('.area-item');
    const container = areaItem.parentNode;
    
    if (container.children.length > 1) {
        areaItem.remove();
        
        // Actualizar botones de eliminar
        const items = container.querySelectorAll('.area-item');
        const botones = container.querySelectorAll('.btn-eliminar-area');
        
        botones.forEach(btn => {
            btn.style.display = items.length > 1 ? 'inline-block' : 'none';
        });
    }
}

function eliminarAreaEditar(boton) {
    const areaItem = boton.closest('.area-item');
    areaItem.remove();
}

// Función eliminada - ya no se permite eliminar áreas
function marcarParaEliminar(boton, idArea) {
    // Esta función ha sido deshabilitada
    return false;
}

function deshacerEliminacion(boton, idArea) {
    // Esta función ha sido deshabilitada
    return false;
}

// Validar confirmación de eliminación
function validarConfirmacionEliminacion() {
    const confirmacion = document.getElementById('confirmacion-eliminar').value.trim();
    const botonEliminar = document.getElementById('btn-confirmar-eliminar');
    
    if (confirmacion.toLowerCase() === 'eliminar') {
        botonEliminar.disabled = false;
        botonEliminar.classList.remove('btn-disabled');
        botonEliminar.classList.add('btn-danger');
    } else {
        botonEliminar.disabled = true;
        botonEliminar.classList.add('btn-disabled');
        botonEliminar.classList.remove('btn-danger');
    }
}

// Confirmar eliminación de sucursal
function confirmarEliminacionSucursal() {
    const sucursalSelect = document.getElementById('seleccionar-sucursal-eliminar');
    const confirmacion = document.getElementById('confirmacion-eliminar').value.trim();
    
    if (!sucursalSelect.value) {
        alert('Debe seleccionar una sucursal para eliminar.');
        return false;
    }
    
    if (confirmacion.toLowerCase() !== 'eliminar') {
        alert('Debe escribir "ELIMINAR" para confirmar la eliminación.');
        return false;
    }
    
    const sucursalNombre = sucursalSelect.options[sucursalSelect.selectedIndex].text;
    
    return confirm(`¿Está completamente seguro de que desea eliminar la sucursal "${sucursalNombre}"?\n\nEsta acción NO se puede deshacer y eliminará:\n- La sucursal\n- Todas las áreas asociadas\n\n¡ESTA ACCIÓN ES PERMANENTE!`);
}

// Verificar usuarios asociados a la sucursal
function verificarUsuariosAsociados() {
    const seleccionarSucursalEliminar = document.getElementById('seleccionar-sucursal-eliminar');
    const verificarUsuariosBtn = document.getElementById('verificar-usuarios-btn');
    const sucursalId = seleccionarSucursalEliminar.value;
    
    if (!sucursalId) {
        alert('Debe seleccionar una sucursal primero.');
        return;
    }
    
    // Mostrar indicador de carga
    verificarUsuariosBtn.disabled = true;
    verificarUsuariosBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
    
    fetch('verificar_usuarios_sucursal.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `sucursal_id=${sucursalId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarResultadoVerificacion(data);
        } else {
            alert('Error al verificar usuarios: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al verificar usuarios asociados.');
    })
    .finally(() => {
        verificarUsuariosBtn.disabled = false;
        verificarUsuariosBtn.innerHTML = 'Verificar Usuarios Asociados';
    });
}

// Mostrar resultado de la verificación
function mostrarResultadoVerificacion(data) {
    const container = document.getElementById('usuarios-asociados-container');
    const paso2 = document.getElementById('paso-2-eliminar');
    
    if (!container || !paso2) return;
    
    if (data.usuarios_count === 0) {
        // No hay usuarios asociados, proceder directamente a la eliminación
        container.innerHTML = `
            <div class="success-message" style="background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i>
                <strong>¡Perfecto!</strong> La sucursal "${data.sucursal_nombre}" no tiene usuarios asociados y puede ser eliminada directamente.
            </div>
            <div class="form-row">
                <div class="form-col">
                    <button type="button" class="btn" onclick="procederEliminacionDirecta()">Proceder con la Eliminación</button>
                    <button type="button" class="btn btn-secondary" onclick="cancelarEliminacion()">Cancelar</button>
                </div>
            </div>
        `;
    } else {
        // Hay usuarios asociados, mostrar opciones de reasignación
        let usuariosHtml = data.usuarios_asociados.map(usuario => `
            <tr>
                <td>
                    <input type="checkbox" class="usuario-checkbox" value="${usuario.id_usuario}" 
                           data-area="${usuario.area_nombre}" checked>
                </td>
                <td>${usuario.nombre_completo}</td>
                <td>${usuario.area_nombre}</td>
            </tr>
        `).join('');
        
        let sucursalesOptions = data.otras_sucursales.map(sucursal => 
            `<option value="${sucursal.id_sucursal}">${sucursal.nombre}</option>`
        ).join('');
        
        container.innerHTML = `
            <div class="warning-message" style="background-color: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>¡Atención!</strong> La sucursal "${data.sucursal_nombre}" tiene ${data.usuarios_count} usuario(s) asociado(s). 
                Debe reasignar estos usuarios a otra sucursal antes de eliminarla.
            </div>
            
            <div class="form-group">
                <label><strong>Usuarios asociados:</strong></label>
                <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 5px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead style="background-color: #f8f9fa; position: sticky; top: 0;">
                            <tr>
                                <th style="padding: 10px; border-bottom: 1px solid #ddd; width: 50px;">
                                    <input type="checkbox" id="select-all-usuarios" checked>
                                </th>
                                <th style="padding: 10px; border-bottom: 1px solid #ddd; text-align: left;">Usuario</th>
                                <th style="padding: 10px; border-bottom: 1px solid #ddd; text-align: left;">Área</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${usuariosHtml}
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="form-group">
                <label for="nueva-sucursal-select" class="required">Reasignar usuarios seleccionados a:</label>
                <select id="nueva-sucursal-select" class="form-control" required>
                    <option value="">Seleccione una sucursal</option>
                    ${sucursalesOptions}
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <button type="button" class="btn" onclick="reasignarUsuarios()">Reasignar Usuarios Seleccionados</button>
                    <button type="button" class="btn btn-secondary" onclick="cancelarEliminacion()">Cancelar</button>
                </div>
            </div>
        `;
        
        // Agregar event listener para select all
        const selectAllCheckbox = document.getElementById('select-all-usuarios');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.usuario-checkbox');
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
            });
        }
    }
    
    paso2.style.display = 'block';
}

// Reasignar usuarios seleccionados
function reasignarUsuarios() {
    const checkboxes = document.querySelectorAll('.usuario-checkbox:checked');
    const nuevaSucursalSelect = document.getElementById('nueva-sucursal-select');
    
    if (checkboxes.length === 0) {
        alert('Debe seleccionar al menos un usuario para reasignar.');
        return;
    }
    
    if (!nuevaSucursalSelect.value) {
        alert('Debe seleccionar una sucursal de destino.');
        return;
    }
    
    const usuarios = Array.from(checkboxes).map(checkbox => ({
        id_usuario: checkbox.value,
        area_nombre: checkbox.getAttribute('data-area')
    }));
    
    const nuevaSucursalNombre = nuevaSucursalSelect.options[nuevaSucursalSelect.selectedIndex].text;
    
    if (!confirm(`¿Está seguro de reasignar ${usuarios.length} usuario(s) a la sucursal "${nuevaSucursalNombre}"?`)) {
        return;
    }
    
    // Mostrar indicador de carga
    const btnReasignar = event.target;
    btnReasignar.disabled = true;
    btnReasignar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Reasignando...';
    
    fetch('reasignar_usuarios_sucursal.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `usuarios=${encodeURIComponent(JSON.stringify(usuarios))}&nueva_sucursal_id=${nuevaSucursalSelect.value}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            // Verificar nuevamente los usuarios después de la reasignación
            verificarUsuariosAsociados();
        } else {
            alert('Error al reasignar usuarios: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al reasignar usuarios.');
    })
    .finally(() => {
        btnReasignar.disabled = false;
        btnReasignar.innerHTML = 'Reasignar Usuarios Seleccionados';
    });
}

// Proceder con eliminación directa (sin usuarios asociados)
function procederEliminacionDirecta() {
    const sucursalSelect = document.getElementById('seleccionar-sucursal-eliminar');
    const sucursalId = sucursalSelect.value;
    const sucursalNombre = sucursalSelect.options[sucursalSelect.selectedIndex].text;
    
    // Ocultar paso 2 y mostrar paso 3 (confirmación final)
    const paso2 = document.getElementById('paso-2-eliminar');
    const paso3Form = document.getElementById('eliminar-sucursal-form');
    const sucursalIdInput = document.getElementById('sucursal-id-eliminar');
    
    if (paso2) paso2.style.display = 'none';
    if (paso3Form) {
        paso3Form.style.display = 'block';
        // Establecer el ID de la sucursal en el formulario
        if (sucursalIdInput) sucursalIdInput.value = sucursalId;
        
        // Mostrar el contenedor de confirmación
        const container = document.getElementById('eliminar-sucursal-container');
        if (container) container.style.display = 'block';
    }
}

// Cancelar eliminación
function cancelarEliminacion() {
    const form = document.getElementById('eliminar-sucursal-form');
    const container = document.getElementById('eliminar-sucursal-container');
    
    if (form) form.reset();
    if (container) container.style.display = 'none';
    
    // Ocultar pasos 2 y 3
    const paso2 = document.getElementById('paso-2-eliminar');
    const paso3Form = document.getElementById('eliminar-sucursal-form');
    if (paso2) paso2.style.display = 'none';
    if (paso3Form) paso3Form.style.display = 'none';
    
    // Mostrar paso 1
    const paso1 = document.getElementById('paso-1-eliminar');
    if (paso1) paso1.style.display = 'block';
    
    const accionSelector = document.getElementById('accion-sucursales');
    if (accionSelector) accionSelector.value = '';
    
    // Ocultar todo el formulario de eliminar
    const formEliminar = document.getElementById('form-eliminar-sucursal');
    if (formEliminar) formEliminar.style.display = 'none';
}

// ==================== GESTIÓN DE CARGOS ====================

// Agregar event listener para gestión de cargos
document.addEventListener('DOMContentLoaded', function() {
    const formGestionarCargos = document.getElementById('form-gestionar-cargos');
    const accionCargos = document.getElementById('accion-cargos');
    
    if (accionCargos) {
        accionCargos.addEventListener('change', manejarCambioAccionCargos);
    }
    
    // Cargar cargos al inicializar
    if (formGestionarCargos) {
        cargarCargosExistentes();
    }
});

// Manejar cambio de acción para cargos
function manejarCambioAccionCargos() {
    const accion = document.getElementById('accion-cargos').value;
    
    // Ocultar todos los formularios de cargos
    const formAgregarCargo = document.getElementById('form-agregar-cargo');
    const formEditarCargo = document.getElementById('form-editar-cargo');
    const formEliminarCargo = document.getElementById('form-eliminar-cargo');
    
    if (formAgregarCargo) formAgregarCargo.style.display = 'none';
    if (formEditarCargo) formEditarCargo.style.display = 'none';
    if (formEliminarCargo) formEliminarCargo.style.display = 'none';
    
    // Mostrar el formulario correspondiente
    switch (accion) {
        case 'agregar-cargo':
            if (formAgregarCargo) {
                formAgregarCargo.style.display = 'block';
                limpiarFormularioAgregarCargo();
            }
            break;
        case 'editar-cargo':
            if (formEditarCargo) {
                formEditarCargo.style.display = 'block';
                cargarCargosParaEditar();
            }
            break;
        case 'eliminar-cargo':
            if (formEliminarCargo) {
                formEliminarCargo.style.display = 'block';
                cargarCargosParaEliminar();
            }
            break;
    }
}

// Cargar cargos existentes para mostrar en la lista
function cargarCargosExistentes() {
    fetch('obtener_cargos.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarCargosExistentes(data.cargos);
        } else {
            console.error('Error al cargar cargos:', data.error);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Mostrar cargos existentes en la lista
function mostrarCargosExistentes(cargos) {
    const container = document.getElementById('cargos-container');
    if (!container) return;
    
    if (cargos.length === 0) {
        container.innerHTML = '<p>No hay cargos registrados.</p>';
        return;
    }
    
    let html = '<div class="cargos-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px;">';
    
    cargos.forEach(cargo => {
        html += `
            <div class="cargo-item" style="background-color: #f8f9fa; padding: 10px; border-radius: 5px; border: 1px solid #dee2e6;">
                <strong>${cargo.cargo_coordinacion}</strong>
                <br>
                <small>ID: ${cargo.id_cargo}</small>
            </div>
        `;
    });
    
    html += '</div>';
    container.innerHTML = html;
}

// Cargar cargos para editar
function cargarCargosParaEditar() {
    const select = document.getElementById('seleccionar-cargo-editar');
    if (!select) return;
    
    select.innerHTML = '<option value="">Cargando cargos...</option>';
    
    fetch('obtener_cargos.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            select.innerHTML = '<option value="">Seleccione un cargo</option>';
            data.cargos.forEach(cargo => {
                // Usar id_cargo que viene del servidor
                select.innerHTML += `<option value="${cargo.id_cargo}">${cargo.cargo_coordinacion}</option>`;
                console.log('Cargo cargado para editar:', cargo); // Para depuración
            });
            
            // Agregar event listener para cargar datos del cargo seleccionado
            select.addEventListener('change', function() {
                const cargoId = this.value;
                if (cargoId) {
                    const cargoSeleccionado = data.cargos.find(c => c.id_cargo == cargoId);
                    if (cargoSeleccionado) {
                        const inputNombre = document.getElementById('editar-cargo-nombre');
                        if (inputNombre) {
                            inputNombre.value = cargoSeleccionado.cargo_coordinacion;
                        }
                    }
                }
            });
        } else {
            select.innerHTML = '<option value="">Error al cargar cargos</option>';
            console.error('Error en la respuesta:', data.error);
        }
    })
    .catch(error => {
        console.error('Error al cargar cargos:', error);
        select.innerHTML = '<option value="">Error al cargar cargos</option>';
    });
}

// Cargar cargos para eliminar
function cargarCargosParaEliminar() {
    const select = document.getElementById('seleccionar-cargo-eliminar');
    if (!select) return;
    
    select.innerHTML = '<option value="">Cargando cargos...</option>';
    
    fetch('obtener_cargos.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            select.innerHTML = '<option value="">Seleccione un cargo</option>';
            data.cargos.forEach(cargo => {
                // Usar id_cargo que viene del servidor
                select.innerHTML += `<option value="${cargo.id_cargo}">${cargo.cargo_coordinacion}</option>`;
                console.log('Cargo cargado:', cargo); // Para depuración
            });
        } else {
            select.innerHTML = '<option value="">Error al cargar cargos</option>';
            console.error('Error en la respuesta:', data.error);
        }
    })
    .catch(error => {
        console.error('Error al cargar cargos:', error);
        select.innerHTML = '<option value="">Error al cargar cargos</option>';
    });
}

// Limpiar formulario de agregar cargo
function limpiarFormularioAgregarCargo() {
    const input = document.getElementById('nuevo-cargo');
    if (input) input.value = '';
}

// Agregar event listener para actualizar la lista después de operaciones
document.addEventListener('DOMContentLoaded', function() {
    // Interceptar envío de formularios de cargos para actualizar la lista
    const formAgregarCargo = document.querySelector('#form-agregar-cargo form');
    const formEditarCargo = document.querySelector('#form-editar-cargo form');
    const formEliminarCargo = document.querySelector('#form-eliminar-cargo form');
    
    if (formAgregarCargo) {
        formAgregarCargo.addEventListener('submit', function(e) {
            setTimeout(() => {
                cargarCargosExistentes();
            }, 1000);
        });
    }
    
    if (formEditarCargo) {
        formEditarCargo.addEventListener('submit', function(e) {
            setTimeout(() => {
                cargarCargosExistentes();
            }, 1000);
        });
    }
    
    if (formEliminarCargo) {
        formEliminarCargo.addEventListener('submit', function(e) {
            setTimeout(() => {
                cargarCargosExistentes();
            }, 1000);
        });
    }
});

// Agregar gestión de cargos al selector principal
document.addEventListener('DOMContentLoaded', function() {
    const accionSelector = document.getElementById('accion-sucursales');
    const formGestionarCargos = document.getElementById('form-gestionar-cargos');
    
    if (accionSelector && formGestionarCargos) {
        // Agregar event listener para mostrar/ocultar formulario de cargos
        const originalHandler = accionSelector.onchange;
        accionSelector.addEventListener('change', function() {
            if (this.value === 'gestionar-cargos') {
                formGestionarCargos.style.display = 'block';
                cargarCargosExistentes();
            } else {
                formGestionarCargos.style.display = 'none';
            }
        });
    }
});