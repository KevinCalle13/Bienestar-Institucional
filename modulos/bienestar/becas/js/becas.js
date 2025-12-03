function procesarSolicitud(solicitudId, accion) {
    const observaciones = document.getElementById(`observaciones_${solicitudId}`).value.trim();
    
    if (!observaciones) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Por favor, ingrese las observaciones'
        });
        return;
    }

    Swal.fire({
        title: '¿Está seguro?',
        text: `¿Desea ${accion} esta solicitud de beca?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, continuar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('solicitudId', solicitudId);
            formData.append('accion', accion);
            formData.append('observaciones', observaciones);

            fetch('procesar_solicitud.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: data.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Ocurrió un error al procesar la solicitud'
                });
            });
        }
    });
}

function renovarBeca(solicitudId) {
    Swal.fire({
        title: 'Renovar Beca',
        html: `
            <div class="form-group">
                <label for="nueva_fecha_fin">Nueva fecha de finalización:</label>
                <input type="date" id="nueva_fecha_fin" class="form-control" required>
            </div>
            <div class="form-group mt-3">
                <label for="observaciones_renovacion">Observaciones:</label>
                <textarea id="observaciones_renovacion" class="form-control" rows="3" required></textarea>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Renovar',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            const nuevaFechaFin = document.getElementById('nueva_fecha_fin').value;
            const observaciones = document.getElementById('observaciones_renovacion').value.trim();
            
            if (!nuevaFechaFin || !observaciones) {
                Swal.showValidationMessage('Por favor complete todos los campos');
                return false;
            }
            
            return { nuevaFechaFin, observaciones };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('solicitudId', solicitudId);
            formData.append('nueva_fecha_fin', result.value.nuevaFechaFin);
            formData.append('observaciones', result.value.observaciones);

            fetch('renovar_beca.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: data.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Ocurrió un error al renovar la beca'
                });
            });
        }
    });
}

function verArchivo(rutaArchivo) {
    window.open(rutaArchivo, '_blank');
}