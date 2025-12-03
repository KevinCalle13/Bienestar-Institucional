<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger todos los campos del formulario
    $estudiante_id = $_POST['estudiante_id'];
    $campos = [
        'apellidos', 'nombres', 'tipo_documento', 'numero_identificacion', 'sexo', 'nacionalidad', 'etnia', 'etnia_otra', 'tipo_sangre',
        'fecha_nacimiento', 'lugar_nacimiento', 'direccion_residencia', 'telefono',
        'email_personal', 'estado_civil', 'campus_extension', 'carrera', 'modalidad_estudio', 'programa_academico', 'semestre',
        'promedio_actual', 'provincia', 'canton', 'celular', 'email_institucional',
        'tiene_discapacidad', 'tiene_carnet_conadis', 'tipo_discapacidad', 'tipo_discapacidad_otra', 'porcentaje_discapacidad',
        'estrato', 'ocupacion', 'personas_dependientes',
        'ingreso_mensual', 'eps', 'grupo_sanguineo', 'alergias',
        'medicamentos_actuales', 'enfermedades_cronicas', 'nombre_contacto_emergencia',
        'parentesco_contacto', 'telefono_contacto', 'actividades_extracurriculares',
        'intereses_personales', 'observaciones'
    ];

    // Verificar si ya existe una ficha para este estudiante
    $check_sql = "SELECT id FROM fichas_estudiantes WHERE estudiante_id = ?";
    $check_stmt = $conex->prepare($check_sql);
    $check_stmt->bind_param("i", $estudiante_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $error = "Ya existe una ficha para este estudiante.";
    } else {
        // Construir la consulta SQL de inserción
        $sql = "INSERT INTO fichas_estudiantes (estudiante_id, " . implode(", ", $campos) . ", creado_por, fecha_creacion, ultima_actualizacion) VALUES (?, " . str_repeat("?, ", count($campos)) . "?, NOW(), NOW())";
        
        $params = [$estudiante_id];
        $types = "i";
        
        foreach ($campos as $campo) {
            $params[] = $_POST[$campo];
            $types .= "s";
        }
        
        // Agregar creado_por
        $params[] = $_SESSION['id'];
        $types .= "i";

        // Ejecutar la inserción
        $stmt = $conex->prepare($sql);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            header("Location: ver_ficha.php?id=" . $stmt->insert_id);
            exit;
        } else {
            $error = "Error al crear la ficha.";
        }
    }
}

// Obtener lista de estudiantes sin ficha
$sql = "SELECT u.id, u.nombre_usuario, u.cedula 
        FROM usuarios u 
        LEFT JOIN fichas_estudiantes f ON u.id = f.estudiante_id 
        WHERE u.rol = 'estudiante' AND f.id IS NULL";
$result = $conex->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Ficha Estudiantil - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1>Crear Nueva Ficha Estudiantil</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="admin.php" class="btn btn-secondary">Volver</a>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" class="needs-validation" novalidate>
                    <!-- Selección de estudiante -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Seleccionar Estudiante</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Estudiante</label>
                                    <select class="form-control select2" name="estudiante_id" required>
                                        <option value="">Seleccione un estudiante</option>
                                        <?php while ($estudiante = $result->fetch_assoc()): ?>
                                            <option value="<?php echo $estudiante['id']; ?>">
                                                <?php echo htmlspecialchars($estudiante['nombre_usuario'] . ' - ' . $estudiante['cedula']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información personal -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Información Personal</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Apellidos</label>
                                    <input type="text" class="form-control" name="apellidos" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Nombres</label>
                                    <input type="text" class="form-control" name="nombres" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de Documento *</label>
                                    <select class="form-control" name="tipo_documento" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="cedula">Cédula</option>
                                        <option value="pasaporte">Pasaporte</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Número de Identificación *</label>
                                    <input type="text" class="form-control" name="numero_identificacion" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Sexo *</label>
                                    <select class="form-control" name="sexo" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="masculino">Masculino</option>
                                        <option value="femenino">Femenino</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Nacionalidad *</label>
                                    <input type="text" class="form-control" name="nacionalidad" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Etnia *</label>
                                    <select class="form-control" name="etnia" required onchange="toggleEtniaOtra(this.value)">
                                        <option value="">Seleccionar...</option>
                                        <option value="afroamericano">Afroamericano</option>
                                        <option value="negro">Negro</option>
                                        <option value="mulato">Mulato</option>
                                        <option value="indigena">Indígena</option>
                                        <option value="montubio">Montubio</option>
                                        <option value="mestizo">Mestizo</option>
                                        <option value="blanco">Blanco</option>
                                        <option value="otra">Otra</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de Sangre *</label>
                                    <select class="form-control" name="tipo_sangre" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="A+">A+</option>
                                        <option value="A-">A-</option>
                                        <option value="B+">B+</option>
                                        <option value="B-">B-</option>
                                        <option value="AB+">AB+</option>
                                        <option value="AB-">AB-</option>
                                        <option value="O+">O+</option>
                                        <option value="O-">O-</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3" id="etnia_otra_row" style="display: none;">
                                <div class="col-md-6">
                                    <label class="form-label">Especificar Etnia</label>
                                    <input type="text" class="form-control" name="etnia_otra" placeholder="Especifique la etnia">
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Fecha de Nacimiento *</label>
                                    <input type="date" class="form-control" name="fecha_nacimiento" required>
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Lugar de Nacimiento</label>
                                    <input type="text" class="form-control" name="lugar_nacimiento" required>
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Dirección</label>
                                    <input type="text" class="form-control" name="direccion_residencia" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Email Personal</label>
                                    <input type="email" class="form-control" name="email_personal" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Estado Civil *</label>
                                    <select class="form-control" name="estado_civil" required>
                                        <option value="">Seleccione...</option>
                                        <option value="soltero">Soltero</option>
                                        <option value="casado">Casado</option>
                                        <option value="viudo">Viudo</option>
                                        <option value="divorciado">Divorciado</option>
                                        <option value="union_de_hecho">Unión de Hecho</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información académica -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Información Académica</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Campus o Extensión</label>
                                    <select class="form-control" name="campus_extension" required>
                                        <option value="">Seleccione campus o extensión...</option>
                                        <option value="campus_cuenca">Campus Cuenca</option>
                                        <option value="campus_gualaceo">Campus Gualaceo</option>
                                        <option value="extension_giron">Extensión Girón</option>
                                        <option value="extension_santa_isabel">Extensión Santa Isabel</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Carrera</label>
                                    <select class="form-control" name="carrera" required>
                                        <option value="">Seleccione carrera...</option>
                                        <option value="administracion">Administración</option>
                                        <option value="contabilidad_asesoria_tributaria">Contabilidad y Asesoría Tributaria</option>
                                        <option value="marketing_digital_comercio_electronico">Marketing Digital y Comercio Electrónico</option>
                                        <option value="desarrollo_software">Desarrollo de Software</option>
                                        <option value="produccion_conduccion_radio">Producción y Conducción de Radio</option>
                                        <option value="enfermeria">Enfermería</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Modalidad de Estudio</label>
                                    <select class="form-control" name="modalidad_estudio" required>
                                        <option value="">Seleccione modalidad...</option>
                                        <option value="presencial">Presencial</option>
                                        <option value="online">Online</option>
                                        <option value="hibrida">Híbrida</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Programa Académico</label>
                                    <input type="text" class="form-control" name="programa_academico" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Semestre</label>
                                    <input type="number" class="form-control" name="semestre" required min="1" max="10">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Promedio Actual</label>
                                    <input type="number" class="form-control" name="promedio_actual" required step="0.01" min="0" max="5">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Datos del Domicilio -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Datos del Domicilio</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Provincia *</label>
                                    <input type="text" class="form-control" name="provincia" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Cantón *</label>
                                    <input type="text" class="form-control" name="canton" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Celular *</label>
                                    <input type="tel" class="form-control" name="celular" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">E-mail Personal *</label>
                                    <input type="email" class="form-control" name="email_personal" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">E-mail Institucional</label>
                                    <input type="email" class="form-control" name="email_institucional">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Discapacidad -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Información de Discapacidad</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">¿Tiene discapacidad? *</label>
                                    <select class="form-control" name="tiene_discapacidad" required onchange="toggleDiscapacidadFields()">
                                        <option value="">Seleccionar...</option>
                                        <option value="si">Sí</option>
                                        <option value="no">No</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="carnet_conadis_field" style="display: none;">
                                    <label class="form-label">¿Tiene carnet de CONADIS?</label>
                                    <select class="form-control" name="tiene_carnet_conadis">
                                        <option value="">Seleccionar...</option>
                                        <option value="si">Sí</option>
                                        <option value="no">No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3" id="tipo_discapacidad_row" style="display: none;">
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de discapacidad</label>
                                    <select class="form-control" name="tipo_discapacidad" onchange="toggleTipoDiscapacidadOtra()">
                                        <option value="">Seleccionar...</option>
                                        <option value="visual">Visual</option>
                                        <option value="auditiva">Auditiva</option>
                                        <option value="intelectual">Intelectual</option>
                                        <option value="fisica">Física</option>
                                        <option value="ninguna">Ninguna</option>
                                        <option value="otra">Otra</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="tipo_discapacidad_otra_field" style="display: none;">
                                    <label class="form-label">Especifique el tipo de discapacidad</label>
                                    <input type="text" class="form-control" name="tipo_discapacidad_otra">
                                </div>
                            </div>
                            <div class="row mb-3" id="porcentaje_discapacidad_row" style="display: none;">
                                <div class="col-md-6">
                                    <label class="form-label">Porcentaje de discapacidad</label>
                                    <select class="form-control" name="porcentaje_discapacidad">
                                        <option value="">Seleccionar...</option>
                                        <option value="hasta_30">Hasta el 30%</option>
                                        <option value="hasta_50">Hasta el 50%</option>
                                        <option value="hasta_75">Hasta el 75%</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Parentescos Familiares -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4><i class="fas fa-users"></i> Parentescos Familiares</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">En caso de emergencia comunicarse con (Nombres y Apellidos) *</label>
                                    <input type="text" class="form-control" name="contacto_emergencia_nombres" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Parentesco *</label>
                                    <input type="text" class="form-control" name="contacto_emergencia_parentesco" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Celular *</label>
                                    <input type="tel" class="form-control" name="contacto_emergencia_celular" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="contacto_emergencia_telefono">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Correo Electrónico</label>
                                    <input type="email" class="form-control" name="contacto_emergencia_email">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Datos Académicos -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4><i class="fas fa-graduation-cap"></i> Datos Académicos</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">¿De qué colegio proviene? *</label>
                                    <input type="text" class="form-control" name="colegio_nombre" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de Colegio *</label>
                                    <select class="form-control" name="colegio_tipo" required>
                                        <option value="">Seleccione tipo...</option>
                                        <option value="fiscal">Fiscal</option>
                                        <option value="fiscomicional">Fiscomicional</option>
                                        <option value="particular">Particular</option>
                                        <option value="municipal">Municipal</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Ubicación del Colegio *</label>
                                    <input type="text" class="form-control" name="colegio_ubicacion" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Parroquia/Zona *</label>
                                    <select class="form-control" name="colegio_parroquia_zona" required>
                                        <option value="">Seleccione zona...</option>
                                        <option value="rural">Zona Rural</option>
                                        <option value="urbana">Zona Urbana</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Año de Graduación *</label>
                                    <input type="number" class="form-control" name="colegio_anio_graduacion" min="1900" max="2099" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">¿Ha cursado otra carrera en el instituto? *</label>
                                    <select class="form-control" name="otra_carrera_instituto" required onchange="toggleOtraCarrera(this.value)">
                                        <option value="">Seleccione...</option>
                                        <option value="si">Sí</option>
                                        <option value="no">No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3" id="otra_carrera_field" style="display: none;">
                                <div class="col-md-12">
                                    <label class="form-label">¿Cuál carrera cursó? *</label>
                                    <input type="text" class="form-control" name="otra_carrera_nombre">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">¿Ha sido diagnosticado con dificultades de aprendizaje? *</label>
                                    <select class="form-control" name="dificultades_aprendizaje" required>
                                        <option value="">Seleccione...</option>
                                        <option value="si">Sí</option>
                                        <option value="no">No</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Financiamiento de la carrera *</label>
                                    <select class="form-control" name="financiamiento_carrera" required>
                                        <option value="">Seleccione...</option>
                                        <option value="fondos_propios">Fondos propios</option>
                                        <option value="ayuda_padres">Ayuda de sus padres</option>
                                        <option value="otro">Otro</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label class="form-label">Si mantiene un crédito educativo, indique el nombre de la institución financiera</label>
                                    <input type="text" class="form-control" name="credito_educativo_institucion">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información socioeconómica -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Información Socioeconómica</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <label class="form-label">Estrato</label>
                                    <input type="number" class="form-control" name="estrato" required min="1" max="6">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Ocupación</label>
                                    <input type="text" class="form-control" name="ocupacion">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Personas Dependientes</label>
                                    <input type="number" class="form-control" name="personas_dependientes" required min="0">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Ingreso Mensual</label>
                                    <input type="number" class="form-control" name="ingreso_mensual" required min="0" step="0.01">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de salud -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Información de Salud</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">EPS</label>
                                    <input type="text" class="form-control" name="eps" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Grupo Sanguíneo</label>
                                    <input type="text" class="form-control" name="grupo_sanguineo" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Alergias</label>
                                    <textarea class="form-control" name="alergias" rows="3"></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Medicamentos Actuales</label>
                                    <textarea class="form-control" name="medicamentos_actuales" rows="3"></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Enfermedades Crónicas</label>
                                    <textarea class="form-control" name="enfermedades_cronicas" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de contacto de emergencia -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Contacto de Emergencia</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" class="form-control" name="nombre_contacto_emergencia" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Parentesco</label>
                                    <input type="text" class="form-control" name="parentesco_contacto" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono_contacto" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información adicional -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Información Adicional</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Actividades Extracurriculares</label>
                                    <textarea class="form-control" name="actividades_extracurriculares" rows="3"></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Intereses Personales</label>
                                    <textarea class="form-control" name="intereses_personales" rows="3"></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Observaciones</label>
                                    <textarea class="form-control" name="observaciones" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mb-4">
                        <button type="submit" class="btn btn-primary">Crear Ficha</button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        // Función para mostrar/ocultar campo otra carrera
        function toggleOtraCarrera(value) {
            const otraCarreraField = document.getElementById('otra_carrera_field');
            const otraCarreraNombre = document.querySelector('input[name="otra_carrera_nombre"]');
            
            if (value === 'si') {
                otraCarreraField.style.display = 'block';
                otraCarreraNombre.required = true;
            } else {
                otraCarreraField.style.display = 'none';
                otraCarreraNombre.required = false;
                otraCarreraNombre.value = '';
            }
        }

        // Función para mostrar/ocultar campo etnia otra
        function toggleEtniaOtra(value) {
            const etniaOtraRow = document.getElementById('etnia_otra_row');
            if (value === 'otra') {
                etniaOtraRow.style.display = 'block';
                document.querySelector('input[name="etnia_otra"]').required = true;
            } else {
                etniaOtraRow.style.display = 'none';
                document.querySelector('input[name="etnia_otra"]').required = false;
                document.querySelector('input[name="etnia_otra"]').value = '';
            }
        }
        
        // Inicializar Select2
        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap-5'
            });
        });

        // Validación del formulario
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
        
        // Función para mostrar/ocultar campos de discapacidad
        function toggleDiscapacidadFields() {
            const tieneDiscapacidad = document.querySelector('select[name="tiene_discapacidad"]').value;
            const carnetField = document.getElementById('carnet_conadis_field');
            const tipoDiscapacidadRow = document.getElementById('tipo_discapacidad_row');
            const porcentajeDiscapacidadRow = document.getElementById('porcentaje_discapacidad_row');
            
            if (tieneDiscapacidad === 'si') {
                carnetField.style.display = 'block';
                tipoDiscapacidadRow.style.display = 'flex';
                porcentajeDiscapacidadRow.style.display = 'flex';
            } else {
                carnetField.style.display = 'none';
                tipoDiscapacidadRow.style.display = 'none';
                porcentajeDiscapacidadRow.style.display = 'none';
                
                // Limpiar valores cuando se ocultan
                document.querySelector('select[name="tiene_carnet_conadis"]').value = '';
                document.querySelector('select[name="tipo_discapacidad"]').value = '';
                document.querySelector('input[name="tipo_discapacidad_otra"]').value = '';
                document.querySelector('select[name="porcentaje_discapacidad"]').value = '';
                
                // Ocultar campo de tipo discapacidad otra
                document.getElementById('tipo_discapacidad_otra_field').style.display = 'none';
            }
        }
        
        // Función para mostrar/ocultar campo de tipo discapacidad otra
        function toggleTipoDiscapacidadOtra() {
            const tipoDiscapacidad = document.querySelector('select[name="tipo_discapacidad"]').value;
            const otraField = document.getElementById('tipo_discapacidad_otra_field');
            
            if (tipoDiscapacidad === 'otra') {
                otraField.style.display = 'block';
                document.querySelector('input[name="tipo_discapacidad_otra"]').required = true;
            } else {
                otraField.style.display = 'none';
                document.querySelector('input[name="tipo_discapacidad_otra"]').required = false;
                document.querySelector('input[name="tipo_discapacidad_otra"]').value = '';
            }
        }
    </script>
</body>
</html>