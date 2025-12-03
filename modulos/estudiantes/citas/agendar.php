<?php
session_start();
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar ficha socioeconómica obligatoria
requiereFichaSocioeconomica($_SESSION['id'], $conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Cita - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.css' rel='stylesheet'>
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Portal Estudiante
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="historial.php">Mis Citas</a>
                <a class="nav-link" href="../dashboard.php">Volver al Menú</a>
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Agendar Cita</h2>
        <div class="row">
            <div class="col-md-8">
                <div id="calendario"></div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Reservar Cita</h5>
                        <form id="formReserva" style="display: none;">
                            <div class="mb-3">
                                    <?php
                                    $sql = "SELECT id, nombre_usuario FROM usuarios WHERE rol = 'profesional' ORDER BY nombre_usuario";
                                    $resultado = $conex->query($sql);
                                    while ($row = $resultado->fetch_assoc()) {
                                        echo "<option value='{$row['id']}'>{$row['nombre_usuario']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="fecha" class="form-label">Fecha y Hora</label>
                                <input type="text" class="form-control" id="fecha" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="motivo" class="form-label">Motivo de la Cita</label>
                                <textarea class="form-control" id="motivo" name="motivo" required></textarea>
                            </div>
                            <input type="hidden" id="fecha_hora" name="fecha_hora">
                            <button type="submit" class="btn btn-primary">Reservar Cita</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales-all.js'></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendario');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            locale: 'es',
            initialView: 'timeGridWeek',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            slotMinTime: '08:00:00',
            slotMaxTime: '20:00:00',
            allDaySlot: false,
            slotDuration: '01:00:00',
            eventMinHeight: 60,  // Altura mínima para todos los eventos
            eventShortHeight: 60,  // Altura para eventos cortos
            eventOverlap: false,  // Evita superposición de eventos
            selectable: true,
            selectMirror: true,
            events: 'obtener_citas.php',
            select: function(info) {
                var now = new Date();
                var selectedDate = info.start;

                if (selectedDate < now) {
                    alert('No se pueden agendar citas en fechas pasadas');
                    calendar.unselect();
                    return;
                }

                document.getElementById('fecha').value = info.startStr.substring(0, 16);
                document.getElementById('fecha_hora').value = info.startStr;
                document.getElementById('formReserva').style.display = 'block';
            },
            eventClick: function(info) {
                alert('Esta hora ya está reservada');
            }
        });
        calendar.render();

        document.getElementById('formReserva').addEventListener('submit', function(e) {
            e.preventDefault();
            var formData = new FormData(this);
            formData.append('estudiante_id', '<?php echo $_SESSION["id"]; ?>');

            fetch('guardar_cita.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Cita agendada exitosamente');
                    calendar.refetchEvents();
                    this.reset();
                    this.style.display = 'none';
                } else {
                    alert('Error al agendar la cita: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
            });
        });
    });
    </script>
</body>
</html>
<style>
    #calendario {
        max-width: 800px;
        max-height: auto;
        margin: 0 auto;
    }
    .fc {
        max-height: 500px;
        overflow-y: auto;
    }
</style>