document.addEventListener('DOMContentLoaded', function() {
    // Referencias a elementos del DOM
    const accionSelect = document.getElementById('accion-matrices');
    const formAgregarMatriz = document.getElementById('form-agregar-matriz');
    const formEditarMatriz = document.getElementById('form-editar-matriz');
    const seleccionarMatriz = document.getElementById('seleccionar-matriz');
    const editarCamposContainer = document.getElementById('editar-campos-container');
    const camposContainer = document.getElementById('campos-container');
    const editarCampos = document.getElementById('editar-campos');
    const btnAgregarCampo = document.getElementById('agregar-campo');
    const btnAgregarCampoEditar = document.getElementById('agregar-campo-editar');
    
    // Contador para IDs únicos de campos
    let contadorCampos = 0;
    let contadorCamposEditar = 0;
    
    // Manejar cambio en el selector de acción
    if (accionSelect) {
        accionSelect.addEventListener('change', function() {
            // Ocultar todos los formularios
            formAgregarMatriz.style.display = 'none';
            formEditarMatriz.style.display = 'none';
            
            // Mostrar el formulario correspondiente
            if (this.value === 'agregar') {
                formAgregarMatriz.style.display = 'block';
            } else if (this.value === 'editar') {
                formEditarMatriz.style.display = 'block';
                cargarMatrices();
            }
        });
    }
    
    // Manejar selección de matriz para editar
    if (seleccionarMatriz) {
        seleccionarMatriz.addEventListener('change', function() {
            if (this.value) {
                // Cargar datos de la matriz seleccionada
                cargarDatosMatriz(this.value);
                editarCamposContainer.style.display = 'block';
            } else {
                editarCamposContainer.style.display = 'none';
            }
        });
    }
    
    // Agregar campo en formulario de nueva matriz
    if (btnAgregarCampo) {
        btnAgregarCampo.addEventListener('click', function() {
            agregarCampo(camposContainer, contadorCampos++);
        });
        
        // Agregar un campo inicial
        agregarCampo(camposContainer, contadorCampos++);
    }
    
    // Agregar campo en formulario de editar matriz
    if (btnAgregarCampoEditar) {
        btnAgregarCampoEditar.addEventListener('click', function() {
            agregarCampo(editarCampos, contadorCamposEditar++, true);
        });
    }
    
    // Función para agregar un nuevo campo
    function agregarCampo(container, id, isEditing = false) {
        const campoDiv = document.createElement('div');
        campoDiv.className = 'campo-item';
        campoDiv.dataset.id = id;
        
        const inputPrefix = isEditing ? 'editar_campo_' : 'campo_';
        
        campoDiv.innerHTML = `
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <input type="text" name="${inputPrefix}nombre[]" placeholder="Nombre del campo" required>
                    </div>
                </div>
                <div class="form-col-small">
                    <button type="button" class="btn-eliminar-campo" data-id="${id}">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
        
        container.appendChild(campoDiv);
        
        // Agregar evento para eliminar campo
        const btnEliminar = campoDiv.querySelector('.btn-eliminar-campo');
        btnEliminar.addEventListener('click', function() {
            const campoId = this.getAttribute('data-id');
            const campoAEliminar = container.querySelector(`.campo-item[data-id="${campoId}"]`);
            if (campoAEliminar) {
                container.removeChild(campoAEliminar);
            }
        });
    }
    
    // Función para cargar las matrices disponibles
    function cargarMatrices() {
        // Limpiar opciones actuales
        seleccionarMatriz.innerHTML = '<option value="">Seleccione una sucursal</option>';
        
        // Realizar petición AJAX para obtener las matrices
        fetch('obtener_matrices.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Agregar cada matriz como opción
                    data.matrices.forEach(matriz => {
                        const option = document.createElement('option');
                        option.value = matriz.id;
                        option.textContent = matriz.nombre;
                        seleccionarMatriz.appendChild(option);
                    });
                } else {
                    console.error('Error al cargar matrices:', data.message);
                }
            })
            .catch(error => {
                console.error('Error en la petición:', error);
            });
    }
    
    // Función para cargar los datos de una matriz específica
    function cargarDatosMatriz(matrizId) {
        // Limpiar campos actuales
        editarCampos.innerHTML = '';
        contadorCamposEditar = 0;
        
        // Realizar petición AJAX para obtener los datos de la matriz
        fetch(`obtener_matriz.php?id=${matrizId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Establecer nombre de la matriz
                    document.getElementById('editar-nombre-matriz').value = data.matriz.nombre;
                    
                    // Agregar cada campo
                    data.matriz.campos.forEach(campo => {
                        const campoDiv = document.createElement('div');
                        campoDiv.className = 'campo-item';
                        campoDiv.dataset.id = contadorCamposEditar;
                        campoDiv.dataset.campoId = campo.id;
                        
                        campoDiv.innerHTML = `
                            <div class="form-row">
                                <div class="form-col">
                                    <div class="form-group">
                                        <input type="hidden" name="editar_campo_id[]" value="${campo.id}">
                                        <input type="text" name="editar_campo_nombre[]" value="${campo.nombre}" placeholder="Nombre del campo" required>
                                    </div>
                                </div>
                                <div class="form-col-small">
                                    <button type="button" class="btn-eliminar-campo" data-id="${contadorCamposEditar}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                        
                        editarCampos.appendChild(campoDiv);
                        
                        // Agregar evento para eliminar campo
                        const btnEliminar = campoDiv.querySelector('.btn-eliminar-campo');
                        btnEliminar.addEventListener('click', function() {
                            const campoId = this.getAttribute('data-id');
                            const campoAEliminar = editarCampos.querySelector(`.campo-item[data-id="${campoId}"]`);
                            if (campoAEliminar) {
                                editarCampos.removeChild(campoAEliminar);
                            }
                        });
                        
                        contadorCamposEditar++;
                    });
                } else {
                    console.error('Error al cargar datos de la matriz:', data.message);
                }
            })
            .catch(error => {
                console.error('Error en la petición:', error);
            });
    }
});