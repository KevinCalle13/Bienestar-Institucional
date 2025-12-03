document.addEventListener('DOMContentLoaded', function() {
    // Menú desplegable para móviles
    const menuIcon = document.querySelector('.menu-icon');
    const menu = document.querySelector('.menu');
    
    if (menuIcon) {
        menuIcon.addEventListener('click', function() {
            menu.classList.toggle('active');
        });
    }
    
    // Cerrar menú al hacer clic fuera de él
    document.addEventListener('click', function(event) {
        if (menu && !event.target.closest('nav') && menu.classList.contains('active')) {
            menu.classList.remove('active');
        }
    });
    
    // Animación para elementos que aparecen
    const fadeElements = document.querySelectorAll('.fade-in');
    fadeElements.forEach(element => {
        element.style.opacity = '0';
        setTimeout(() => {
            element.style.opacity = '1';
        }, 100);
    });
    
    // Manejo de formularios si existen
    const userForm = document.getElementById('user-form');
    if (userForm) {
        setupFormValidation(userForm);
        setupDependentFields();
    }
    
    // Configuración de selectores de sucursal y área si existen
    const sucursalSelect = document.getElementById('sucursal');
    const areaSelect = document.getElementById('area');
    
    if (sucursalSelect && areaSelect) {
        sucursalSelect.addEventListener('change', function() {
            const sucursalId = this.value;
            
            if (sucursalId) {
                // Habilitar el selector de área
                areaSelect.disabled = false;
                
                // Cargar dinámicamente las áreas según la sucursal seleccionada
                fetch(`obtener_areas.php?id_sucursal=${sucursalId}`)
                    .then(response => response.json())
                    .then(data => {
                        // Limpiar opciones actuales
                        areaSelect.innerHTML = '<option value="">Seleccione un area</option>';
                        
                        // Agregar nuevas opciones
                        data.forEach(area => {
                            const option = document.createElement('option');
                            option.value = area.id;
                            option.textContent = area.nombre;
                            areaSelect.appendChild(option);
                        });
                    })
                    .catch(error => {
                        console.error('Error al cargar áreas:', error);
                        areaSelect.innerHTML = '<option value="">Error al cargar áreas</option>';
                    });
            } else {
                // Si no hay sucursal seleccionada, deshabilitar el selector de área
                areaSelect.disabled = true;
                areaSelect.innerHTML = '<option value="">Seleccione un area</option>';
            }
        });
        
        areaSelect.addEventListener('change', function() {
            const areaId = this.value;
            const areaText = this.options[this.selectedIndex].text;
            
            if (areaId) {
                // Actualizar campos ocultos en los formularios
                const sucursalId = sucursalSelect.value;
                const sucursalText = sucursalSelect.options[sucursalSelect.selectedIndex].text;
                
                // Actualizar campos ocultos en todos los formularios
                const adminIdSucursal = document.getElementById('admin-id-sucursal');
                const adminIdArea = document.getElementById('admin-id-area');
                const docentesIdSucursal = document.getElementById('docentes-id-sucursal');
                const docentesIdArea = document.getElementById('docentes-id-area');
                const facturacionIdSucursal = document.getElementById('facturacion-id-sucursal');
                const facturacionIdArea = document.getElementById('facturacion-id-area');
                
                // Actualizar formulario de administración
                if (adminIdSucursal && adminIdArea) {
                    adminIdSucursal.value = sucursalId;
                    adminIdArea.value = areaId;
                }
                
                // Actualizar formulario de docentes
                if (docentesIdSucursal && docentesIdArea) {
                    docentesIdSucursal.value = sucursalId;
                    docentesIdArea.value = areaId;
                }
                
                // Actualizar formulario de facturación
                if (facturacionIdSucursal && facturacionIdArea) {
                    facturacionIdSucursal.value = sucursalId;
                    facturacionIdArea.value = areaId;
                }
                
                // Determinar qué formulario mostrar según el área seleccionada
                let formId = null;
                
                if (areaText.toLowerCase().includes('administracion') || areaText.toLowerCase().includes('administración')) {
                    formId = 'form-administracion';
                } else if (areaText.toLowerCase().includes('docente')) {
                    formId = 'form-docentes';
                } else if (areaText.toLowerCase().includes('facturacion') || areaText.toLowerCase().includes('facturación')) {
                    formId = 'form-facturacion';
                }
                
                // Ocultar todos los formularios
                const allForms = document.querySelectorAll('.form-container');
                allForms.forEach(form => {
                    form.style.display = 'none';
                });
                
                // Mostrar el formulario correspondiente
                if (formId) {
                    const formContainer = document.getElementById(formId);
                    if (formContainer) {
                        formContainer.classList.add('fade-in');
                        formContainer.style.display = 'block';
                    }
                }
                
                // Cargar el siguiente número disponible para el área seleccionada
                fetch(`obtener_siguiente_numero.php?id_area=${areaId}`)
                    .then(response => response.json())
                    .then(data => {
                        // Actualizar el campo número en todos los formularios
                        const numeroInputs = document.querySelectorAll('input[name="numero"]');
                        numeroInputs.forEach(input => {
                            input.value = data.numero;
                        });
                    })
                    .catch(error => {
                        console.error('Error al obtener número:', error);
                    });
            }
        });
    }
});

// Función para configurar la validación de formularios
function setupFormValidation(form) {
    form.addEventListener('submit', function(event) {
        let isValid = true;
        
        // Validar campos requeridos
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                highlightInvalidField(field, 'Este campo es obligatorio');
            } else {
                removeHighlight(field);
            }
        });
        
        // Validar CI/PASS (cédula ecuatoriana o pasaporte)
        const ciField = form.querySelector('[name="ci_pass"]');
        if (ciField && ciField.value.trim()) {
            if (!validateCIorPassport(ciField.value)) {
                isValid = false;
                highlightInvalidField(ciField, 'Ingrese una cédula o pasaporte válido');
            }
        }
        
        // Validar porcentaje de discapacidad (1-100)
        const discapacidadField = form.querySelector('[name="discapacidad"]');
        const porcentajeField = form.querySelector('[name="porcentaje_discapacidad"]');
        
        if (discapacidadField && porcentajeField && discapacidadField.value === 'SI') {
            const porcentaje = parseInt(porcentajeField.value);
            if (isNaN(porcentaje) || porcentaje < 1 || porcentaje > 100) {
                isValid = false;
                highlightInvalidField(porcentajeField, 'Ingrese un porcentaje entre 1 y 100');
            }
        }
        
        // Validar correo electrónico
        const emailField = form.querySelector('[name="correo_electronico"]');
        if (emailField && emailField.value.trim()) {
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(emailField.value)) {
                isValid = false;
                highlightInvalidField(emailField, 'Ingrese un correo electrónico válido');
            }
        }
        
        // Si no es válido, prevenir envío del formulario
        if (!isValid) {
            event.preventDefault();
        }
    });
}

// Función para configurar campos dependientes
function setupDependentFields() {
    // Configurar dependencia entre discapacidad y campos relacionados
    const discapacidadField = document.querySelector('[name="discapacidad"]');
    if (discapacidadField) {
        const porcentajeField = document.querySelector('[name="porcentaje_discapacidad"]');
        const tipoField = document.querySelector('[name="tipo_discapacidad"]');
        const conadisField = document.querySelector('[name="numero_conadis"]');
        
        function updateDiscapacidadFields() {
            const isDisabled = discapacidadField.value !== 'SI';
            
            if (porcentajeField) {
                porcentajeField.disabled = isDisabled;
                if (isDisabled) porcentajeField.value = '';
            }
            
            if (tipoField) {
                tipoField.disabled = isDisabled;
                if (isDisabled) tipoField.value = 'No aplica';
            }
            
            if (conadisField) {
                conadisField.disabled = isDisabled;
                if (isDisabled) conadisField.value = '';
            }
        }
        
        discapacidadField.addEventListener('change', updateDiscapacidadFields);
        // Inicializar estado
        updateDiscapacidadFields();
    }
    
    // Configurar dependencia entre provincia y ciudad
    const provinciaField = document.querySelector('[name="provincia"]');
    const ciudadField = document.querySelector('[name="ciudad"]');
    
    if (provinciaField && ciudadField) {
        provinciaField.addEventListener('change', function() {
            // Aquí se cargarían las ciudades según la provincia seleccionada
            // Por ahora, simplemente habilitamos el campo
            ciudadField.disabled = false;
            ciudadField.innerHTML = '<option value="">Seleccione una ciudad</option>';
            
            // Ejemplo de carga de ciudades (esto se reemplazaría con datos reales)
            if (provinciaField.value) {
                loadCitiesByProvince(provinciaField.value, ciudadField);
            }
        });
    }
}

// Función para validar cédula ecuatoriana o pasaporte
function validateCIorPassport(value) {
    // Validar pasaporte (alfanumérico de 6-12 caracteres)
    const passportPattern = /^[A-Za-z0-9]{6,12}$/;
    if (passportPattern.test(value) && !/^\d{10}$/.test(value)) {
        return true; // Es un pasaporte válido
    }
    
    // Validar cédula ecuatoriana (10 dígitos)
    if (!/^\d{10}$/.test(value)) {
        return false; // No cumple con el formato de 10 dígitos
    }
    
    // Algoritmo de validación de cédula ecuatoriana
    const digits = value.split('').map(Number);
    
    // Verificar código de provincia (primeros dos dígitos)
    const provinciaCode = parseInt(value.substring(0, 2));
    if (provinciaCode < 1 || provinciaCode > 24) {
        return false;
    }
    
    // Verificar tercer dígito (menor a 6 para personas naturales)
    if (digits[2] > 6) {
        return false;
    }
    
    // Aplicar algoritmo de validación
    let suma = 0;
    for (let i = 0; i < 9; i++) {
        // Aplicar coeficientes 2,1,2,1,2,1,2,1,2 a los primeros 9 dígitos
        let coeficiente = (i % 2 === 0) ? 2 : 1;
        let producto = digits[i] * coeficiente;
        
        // Si el producto es mayor a 9, restar 9
        if (producto > 9) {
            producto -= 9;
        }
        
        suma += producto;
    }
    
    // Calcular el dígito verificador
    let residuo = suma % 10;
    let digitoVerificador;
    
    if (residuo === 0) {
        digitoVerificador = 0;
    } else {
        digitoVerificador = 10 - residuo;
    }
    
    // Comparar el dígito verificador calculado con el último dígito de la cédula
    return digitoVerificador === digits[9];
}

// Función para cargar ciudades según la provincia
function loadCitiesByProvince(province, citySelect) {
    // Datos de ejemplo - en una aplicación real, esto vendría de una API o base de datos
    const citiesByProvince = {
        'Azuay': ['Cuenca', 'Gualaceo', 'Paute', 'Sigsig'],
        'Bolívar': ['Guaranda', 'Chimbo', 'San Miguel'],
        'Cañar': ['Azogues', 'Biblián', 'La Troncal'],
        'Carchi': ['Tulcán', 'Montúfar', 'Espejo'],
        'Chimborazo': ['Riobamba', 'Alausí', 'Guano'],
        'Cotopaxi': ['Latacunga', 'La Maná', 'Salcedo'],
        'El Oro': ['Machala', 'Pasaje', 'Santa Rosa'],
        'Esmeraldas': ['Esmeraldas', 'Quinindé', 'Atacames'],
        'Galápagos': ['San Cristóbal', 'Santa Cruz', 'Isabela'],
        'Guayas': ['Guayaquil', 'Durán', 'Samborondón'],
        'Imbabura': ['Ibarra', 'Otavalo', 'Cotacachi'],
        'Loja': ['Loja', 'Catamayo', 'Macará'],
        'Los Ríos': ['Babahoyo', 'Quevedo', 'Ventanas'],
        'Manabí': ['Portoviejo', 'Manta', 'Chone'],
        'Morona Santiago': ['Macas', 'Sucúa', 'Logroño'],
        'Napo': ['Tena', 'Archidona', 'El Chaco'],
        'Orellana': ['Francisco de Orellana', 'La Joya de los Sachas', 'Loreto'],
        'Pastaza': ['Puyo', 'Mera', 'Santa Clara'],
        'Pichincha': ['Quito', 'Cayambe', 'Mejía'],
        'Santa Elena': ['Santa Elena', 'La Libertad', 'Salinas'],
        'Santo Domingo de los Tsáchilas': ['Santo Domingo'],
        'Sucumbíos': ['Nueva Loja', 'Shushufindi', 'Cascales'],
        'Tungurahua': ['Ambato', 'Baños', 'Pelileo'],
        'Zamora Chinchipe': ['Zamora', 'Yantzaza', 'Centinela del Cóndor']
    };
    
    const cities = citiesByProvince[province] || [];
    
    // Limpiar selector
    citySelect.innerHTML = '<option value="">Seleccione una ciudad</option>';
    
    // Agregar ciudades al selector
    cities.forEach(city => {
        const option = document.createElement('option');
        option.value = city;
        option.textContent = city;
        citySelect.appendChild(option);
    });
}

// Función para resaltar campo inválido
function highlightInvalidField(field, message) {
    field.classList.add('invalid');
    field.style.borderColor = 'red';
    
    // Mostrar mensaje de error
    let errorMessage = field.parentNode.querySelector('.error-message');
    if (!errorMessage) {
        errorMessage = document.createElement('div');
        errorMessage.className = 'error-message';
        errorMessage.style.color = 'red';
        errorMessage.style.fontSize = '0.8rem';
        errorMessage.style.marginTop = '5px';
        field.parentNode.appendChild(errorMessage);
    }
    errorMessage.textContent = message;
}

// Función para quitar resaltado de campo
function removeHighlight(field) {
    field.classList.remove('invalid');
    field.style.borderColor = '';
    
    // Eliminar mensaje de error si existe
    const errorMessage = field.parentNode.querySelector('.error-message');
    if (errorMessage) {
        errorMessage.remove();
    }
}