    <?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar si ya tiene ficha completada
$estudiante_id = $_SESSION['id'];
if (verificarFichaSocioeconomica($estudiante_id, $conex)) {
    header("Location: ../dashboard.php");
    exit();
}

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Todos los campos que existen en la tabla fichas_estudiantes
    $campos = [
        // Información personal básica
        'fecha_nacimiento', 'apellidos', 'nombres', 'tipo_documento', 'numero_identificacion', 
        'sexo', 'lugar_nacimiento', 'direccion_residencia', 'telefono', 'email_personal', 
        'estado_civil', 'provincia', 'canton', 'celular', 'email_institucional',
        
        // Información académica
        'programa_academico', 'campus_extension', 'carrera', 'modalidad_estudio', 'semestre', 
        'promedio_actual',
        
        // Información socioeconómica
        'estrato', 'ocupacion', 'personas_dependientes', 'ingreso_mensual',
        
        // Información de salud
        'eps', 'grupo_sanguineo', 'alergias', 'medicamentos_actuales', 'enfermedades_cronicas',
        
        // Información de discapacidad
        'tiene_discapacidad', 'tiene_carnet_conadis', 'tipo_discapacidad', 'tipo_discapacidad_otra', 
        'porcentaje_discapacidad',
        
        // Información educativa secundaria
        'colegio_nombre', 'colegio_tipo', 'colegio_ubicacion', 'colegio_parroquia_zona', 
        'colegio_anio_graduacion', 'otra_carrera_instituto', 'otra_carrera_nombre', 
        'dificultades_aprendizaje', 'financiamiento_carrera', 'credito_educativo_institucion',
        
        // Contacto de emergencia
        'nombre_contacto_emergencia', 'parentesco_contacto', 'telefono_contacto',
        'contacto_emergencia_nombres', 'contacto_emergencia_parentesco', 'contacto_emergencia_celular', 
        'contacto_emergencia_telefono', 'contacto_emergencia_email',
        
        // Información de vivienda
        'tenencia_vivienda', 'tipo_vivienda', 'material_vivienda', 'estructura_fisica', 
        'servicios_basicos', 'descripcion_vivienda', 'numero_banios', 'numero_dormitorios',
        
        // Bienes familiares
        'num_propiedades_no_renteras', 'num_propiedades_vacacionales', 'num_propiedades_renteras', 
        'num_vehiculos_familiares', 'valor_avaluo_vehiculos', 'num_lineas_telefonicas', 
        'tiene_tv_cable', 'tiene_internet',
        
        // Información laboral del estudiante
        'tiene_trabajo', 'sector_trabajo', 'lugar_trabajo', 'telefono_empresa',
        
        // Información del padre
        'padre_nombres', 'padre_identificacion', 'padre_edad', 'padre_estado_civil', 
        'padre_observacion', 'padre_nivel_formacion', 'padre_ocupacion',
        
        // Información de la madre
        'madre_nombres', 'madre_identificacion', 'madre_edad', 'madre_estado_civil', 
        'madre_observacion', 'madre_nivel_formacion', 'madre_ocupacion', 'madre_es_jefe_familia',
        'fecha_nacimiento_jefe_familia',
        
        // Información financiera familiar
        'ingresos_salarios', 'ingresos_independiente', 'ingresos_pensiones', 'ingresos_rentas', 
        'otros_ingresos', 'total_ingresos', 'egresos_iess', 'egresos_predial', 'egresos_alimentacion', 
        'egresos_servicios', 'egresos_vivienda', 'egresos_articulos_aseo', 'egresos_vestuario', 
        'total_egresos', 'dinero_disponible',
        
        // Información de salud familiar
        'servicios_medicos', 'frecuencia_visita_medica', 'vacuna_covid_6_meses', 'marca_vacuna_covid', 
        'covid_diagnostico_3_meses', 'esta_embarazada', 'semanas_embarazo', 'control_prenatal', 
        'riesgo_embarazo', 'alergico_medicamento', 'diagnostico_enfermedad', 'afectaciones_mentales', 
        'tratamiento_psicologico', 'tratamiento_psiquiatrico', 'tratamiento_neurologico', 
        'perdida_familiar_pandemia', 'medio_transporte',
        
        // Información adicional
        'actividades_extracurriculares', 'intereses_personales', 'observaciones'
    ];

    // Verificar si ya existe una ficha para este estudiante
    $check_sql = "SELECT id FROM fichas_estudiantes WHERE estudiante_id = ?";
    $check_stmt = $conex->prepare($check_sql);
    $check_stmt->bind_param("i", $estudiante_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $error = "Ya tienes una ficha registrada.";
    } else {
        // Construir la consulta SQL de inserción
        $sql = "INSERT INTO fichas_estudiantes (estudiante_id, " . implode(", ", $campos) . ", created_by, fecha_creacion, ultima_actualizacion) VALUES (?, " . str_repeat("?, ", count($campos)) . "?, NOW(), NOW())";
        
        $stmt = $conex->prepare($sql);
        
        // Preparar los valores
        $valores = [$estudiante_id];
        foreach ($campos as $campo) {
            $valores[] = $_POST[$campo] ?? null;
        }
        $valores[] = $estudiante_id; // created_by
        
        // Crear string de tipos para bind_param
        $tipos = 'i' . str_repeat('s', count($campos)) . 'i';
        
        $stmt->bind_param($tipos, ...$valores);
        
        if ($stmt->execute()) {
            $success = "Ficha socioeconómica registrada exitosamente. Ahora puedes acceder a todas las funciones del sistema.";
            // Redirigir al dashboard después de 3 segundos
            header("refresh:3;url=../dashboard.php");
        } else {
            $error = "Error al registrar la ficha: " . $stmt->error;
        }
        $stmt->close();
    }
    $check_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Completar Ficha Socioeconómica - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <style>
        .required-notice {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(238, 90, 36, 0.3);
        }
        .form-section {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SGI - Ficha Socioeconómica Obligatoria
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../../../logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="required-notice">
            <h2><i class="fas fa-exclamation-triangle"></i> Completar Ficha Socioeconómica</h2>
            <p class="mb-0">Para acceder a todas las funciones del sistema, es <strong>obligatorio</strong> completar tu ficha socioeconómica una sola vez.</p>
            <small>Esta información es confidencial y será utilizada únicamente para fines académicos y de bienestar estudiantil.</small>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
                <div class="mt-2">
                    <div class="spinner-border spinner-border-sm" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    Redirigiendo al dashboard...
                </div>
            </div>
        <?php else: ?>
        
        <form method="POST" class="needs-validation" novalidate>
            <!-- Información Personal -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-user"></i> Información Personal</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Apellidos *</label>
                        <input type="text" class="form-control" name="apellidos" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nombres *</label>
                        <input type="text" class="form-control" name="nombres" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Tipo de Documento *</label>
                        <select class="form-control" name="tipo_documento" required>
                            <option value="">Seleccione tipo...</option>
                            <option value="cedula">Cédula</option>
                            <option value="pasaporte">Pasaporte</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Número de Identificación *</label>
                        <input type="text" class="form-control" name="numero_identificacion" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sexo *</label>
                        <select class="form-control" name="sexo" required>
                            <option value="">Seleccione sexo...</option>
                            <option value="masculino">Masculino</option>
                            <option value="femenino">Femenino</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nacionalidad *</label>
                        <input type="text" class="form-control" name="nacionalidad" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Etnia *</label>
                        <select class="form-control" name="etnia" required onchange="toggleEtniaOtra(this.value)">
                            <option value="">Seleccione etnia...</option>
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
                </div>
                <div class="row mb-3" id="etnia_otra_row" style="display: none;">
                    <div class="col-md-6">
                        <label class="form-label">Especifique otra etnia</label>
                        <input type="text" class="form-control" name="etnia_otra">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tipo de Sangre</label>
                        <select class="form-control" name="tipo_sangre">
                            <option value="">Seleccione tipo...</option>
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
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Fecha de Nacimiento *</label>
                        <input type="date" class="form-control" name="fecha_nacimiento" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Lugar de Nacimiento *</label>
                        <input type="text" class="form-control" name="lugar_nacimiento" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Dirección de Residencia *</label>
                        <input type="text" class="form-control" name="direccion_residencia" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Teléfono *</label>
                        <input type="tel" class="form-control" name="telefono" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Email Personal *</label>
                        <input type="email" class="form-control" name="email_personal" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Institucional</label>
                        <input type="email" class="form-control" name="email_institucional">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Celular *</label>
                        <input type="tel" class="form-control" name="celular" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Estado Civil *</label>
                        <select class="form-control" name="estado_civil" required>
                            <option value="">Seleccionar...</option>
                            <option value="soltero">Soltero</option>
                            <option value="casado">Casado</option>
                            <option value="viudo">Viudo</option>
                            <option value="divorciado">Divorciado</option>
                            <option value="union_de_hecho">Unión de Hecho</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Información Académica -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-graduation-cap"></i> Información Académica</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Campus o Extensión *</label>
                        <select class="form-control" name="campus_extension" required>
                            <option value="">Seleccione campus o extensión...</option>
                            <option value="campus_cuenca">Campus Cuenca</option>
                            <option value="campus_gualaceo">Campus Gualaceo</option>
                            <option value="extension_giron">Extensión Girón</option>
                            <option value="extension_santa_isabel">Extensión Santa Isabel</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Carrera *</label>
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
                        <label class="form-label">Modalidad de Estudio *</label>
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
                        <label class="form-label">Programa Académico *</label>
                        <input type="text" class="form-control" name="programa_academico" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Semestre *</label>
                        <input type="number" class="form-control" name="semestre" required min="1" max="10">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Promedio Actual *</label>
                        <input type="number" class="form-control" name="promedio_actual" required step="0.01" min="0" max="5">
                    </div>
                </div>
            </div>

            <!-- Datos del Domicilio -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-home"></i> Datos del Domicilio</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Tenencia de la vivienda *</label>
                        <select class="form-control" name="tenencia_vivienda" required>
                            <option value="">Seleccionar...</option>
                            <option value="alquilada">Alquilada</option>
                            <option value="propia">Propia</option>
                            <option value="de_un_familiar">De un familiar</option>
                            <option value="prestada">Prestada</option>
                            <option value="compartida">Compartida</option>
                            <option value="otra">Otra</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tipo de vivienda *</label>
                        <select class="form-control" name="tipo_vivienda" required>
                            <option value="">Seleccionar...</option>
                            <option value="casa">Casa</option>
                            <option value="villa">Villa</option>
                            <option value="departamento">Departamento</option>
                            <option value="finca">Finca</option>
                            <option value="cuarto_arriendo">Cuarto de arriendo</option>
                            <option value="residencia_estudiantil">Residencia estudiantil</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Material de la vivienda *</label>
                        <select class="form-control" name="material_vivienda" required>
                            <option value="">Seleccionar...</option>
                            <option value="ladrillo">Ladrillo</option>
                            <option value="bloque">Bloque</option>
                            <option value="madera">Madera</option>
                            <option value="adobe">Adobe</option>
                            <option value="otra">Otra</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Estructura física *</label>
                        <select class="form-control" name="estructura_fisica" required>
                            <option value="">Seleccionar...</option>
                            <option value="terminada">Terminada</option>
                            <option value="en_obra">En obra</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label">Servicios básicos con los que cuenta la vivienda *</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="agua_potable">
                            <label class="form-check-label">Agua potable</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="electricidad">
                            <label class="form-check-label">Electricidad</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="alcantarillado">
                            <label class="form-check-label">Alcantarillado</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="recoleccion_basura">
                            <label class="form-check-label">Recolección de basura</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="internet">
                            <label class="form-check-label">Internet</label>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label">Describa brevemente la parte interna y externa de la vivienda *</label>
                        <textarea class="form-control" name="descripcion_vivienda" rows="3" required></textarea>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Número de baños *</label>
                        <input type="number" class="form-control" name="numero_banios" required min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Número de dormitorios *</label>
                        <input type="number" class="form-control" name="numero_dormitorios" required min="0">
                    </div>
                </div>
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
            </div>

            <!-- Información Socioeconómica -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-chart-line"></i> Información Socioeconómica</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Estrato Socioeconómico *</label>
                        <select class="form-control" name="estrato" required>
                            <option value="">Seleccionar...</option>
                            <option value="1">Estrato 1</option>
                            <option value="2">Estrato 2</option>
                            <option value="3">Estrato 3</option>
                            <option value="4">Estrato 4</option>
                            <option value="5">Estrato 5</option>
                            <option value="6">Estrato 6</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ocupación *</label>
                        <input type="text" class="form-control" name="ocupacion" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Número de Personas Dependientes *</label>
                        <input type="number" class="form-control" name="personas_dependientes" required min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ingreso Mensual Personal *</label>
                        <input type="number" class="form-control" name="ingreso_mensual" required min="0" step="0.01">
                    </div>
                </div>
            </div>

            <!-- Información de Discapacidad -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-universal-access"></i> Información de Discapacidad</h4>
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



            <!-- Información de Salud -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-heartbeat"></i> Información de Salud</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">EPS *</label>
                        <input type="text" class="form-control" name="eps" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Grupo Sanguíneo</label>
                        <select class="form-control" name="grupo_sanguineo">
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

            <!-- Contacto de Emergencia -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-phone"></i> Contacto de Emergencia</h4>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Nombre Contacto *</label>
                        <input type="text" class="form-control" name="nombre_contacto_emergencia" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Parentesco *</label>
                        <input type="text" class="form-control" name="parentesco_contacto" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Teléfono Contacto *</label>
                        <input type="tel" class="form-control" name="telefono_contacto" required>
                    </div>
                </div>
            </div>

            <!-- Parentescos Familiares -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-users"></i> Parentescos Familiares</h4>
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

            <!-- Datos Académicos -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-graduation-cap"></i> Datos Académicos</h4>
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

            <!-- Bienes Familiares -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-home"></i> Bienes Familiares</h4>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Número de propiedades NO renteras *</label>
                        <input type="number" class="form-control" name="num_propiedades_no_renteras" required min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Número de propiedades vacacionales *</label>
                        <input type="number" class="form-control" name="num_propiedades_vacacionales" required min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Número de propiedades renteras/productivas *</label>
                        <input type="number" class="form-control" name="num_propiedades_renteras" required min="0">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Número de vehículos familiares *</label>
                        <input type="number" class="form-control" name="num_vehiculos_familiares" required min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Valor acumulado del avalúo de los vehículos *</label>
                        <input type="number" class="form-control" name="valor_avaluo_vehiculos" required min="0" step="0.01">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Número de líneas telefónicas de la familia *</label>
                        <input type="number" class="form-control" name="num_lineas_telefonicas" required min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">¿Dispone de servicio de TV por cable? *</label>
                        <select class="form-control" name="tiene_tv_cable" required>
                            <option value="">Seleccionar...</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">¿Dispone de internet? *</label>
                        <select class="form-control" name="tiene_internet" required>
                            <option value="">Seleccionar...</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Información Laboral del Estudiante -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-briefcase"></i> Información Laboral del Estudiante</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">¿Usted se encuentra con trabajo? *</label>
                        <select class="form-control" name="tiene_trabajo" required onchange="toggleTrabajoFields(this.value)">
                            <option value="">Seleccionar...</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="col-md-6" id="sector_trabajo_field" style="display: none;">
                        <label class="form-label">Sector *</label>
                        <select class="form-control" name="sector_trabajo">
                            <option value="">Seleccionar...</option>
                            <option value="publico">Público</option>
                            <option value="privado">Privado</option>
                            <option value="autonomo">Autónomo</option>
                            <option value="social_comunitario">Social o Comunitario</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3" id="trabajo_details_fields" style="display: none;">
                    <div class="col-md-6">
                        <label class="form-label">Nombre del lugar donde trabaja *</label>
                        <input type="text" class="form-control" name="lugar_trabajo">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Teléfono de contacto de la empresa *</label>
                        <input type="tel" class="form-control" name="telefono_empresa">
                    </div>
                </div>
            </div>

            <!-- Datos del Padre -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-male"></i> Datos del Padre</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nombres y apellidos *</label>
                        <input type="text" class="form-control" name="padre_nombres" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Cédula/Pasaporte *</label>
                        <input type="text" class="form-control" name="padre_identificacion" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Edad *</label>
                        <input type="number" class="form-control" name="padre_edad" required min="1">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Estado Civil *</label>
                        <select class="form-control" name="padre_estado_civil" required>
                            <option value="">Seleccionar...</option>
                            <option value="casado">Casado</option>
                            <option value="divorciado">Divorciado</option>
                            <option value="viudo">Viudo</option>
                            <option value="soltero">Soltero</option>
                            <option value="union_libre">Unión Libre</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Observación *</label>
                        <select class="form-control" name="padre_observacion" required>
                            <option value="">Seleccionar...</option>
                            <option value="vive">Vive</option>
                            <option value="fallecido">Fallecido</option>
                            <option value="discapacidad">Discapacidad</option>
                            <option value="enfermedad_catastrofica">Enfermedad Catastrófica</option>
                            <option value="migrante">Migrante</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nivel de Formación *</label>
                        <select class="form-control" name="padre_nivel_formacion" required>
                            <option value="">Seleccionar...</option>
                            <option value="primaria">Primaria</option>
                            <option value="secundaria">Secundaria</option>
                            <option value="tercer_nivel">Tercer Nivel</option>
                            <option value="posgrado">Posgrado</option>
                            <option value="doctoral">Doctoral</option>
                            <option value="ninguno">Ninguno</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ocupación *</label>
                        <input type="text" class="form-control" name="padre_ocupacion" required>
                    </div>
                </div>
            </div>

            <!-- Datos de la Madre -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-female"></i> Datos de la Madre</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nombres y apellidos *</label>
                        <input type="text" class="form-control" name="madre_nombres" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Cédula/Pasaporte *</label>
                        <input type="text" class="form-control" name="madre_identificacion" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Edad *</label>
                        <input type="number" class="form-control" name="madre_edad" required min="1">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Estado Civil *</label>
                        <select class="form-control" name="madre_estado_civil" required>
                            <option value="">Seleccionar...</option>
                            <option value="casado">Casado</option>
                            <option value="divorciado">Divorciado</option>
                            <option value="viudo">Viudo</option>
                            <option value="soltero">Soltero</option>
                            <option value="union_libre">Unión Libre</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Observación *</label>
                        <select class="form-control" name="madre_observacion" required>
                            <option value="">Seleccionar...</option>
                            <option value="vive">Vive</option>
                            <option value="fallecido">Fallecido</option>
                            <option value="discapacidad">Discapacidad</option>
                            <option value="enfermedad_catastrofica">Enfermedad Catastrófica</option>
                            <option value="migrante">Migrante</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nivel de Formación *</label>
                        <select class="form-control" name="madre_nivel_formacion" required>
                            <option value="">Seleccionar...</option>
                            <option value="primaria">Primaria</option>
                            <option value="secundaria">Secundaria</option>
                            <option value="tercer_nivel">Tercer Nivel</option>
                            <option value="posgrado">Posgrado</option>
                            <option value="doctoral">Doctoral</option>
                            <option value="ninguno">Ninguno</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ocupación *</label>
                        <input type="text" class="form-control" name="madre_ocupacion" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">¿Es jefe de familia? *</label>
                        <select class="form-control" name="madre_es_jefe_familia" required>
                            <option value="">Seleccionar...</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Fecha de nacimiento del jefe de familia</label>
                        <input type="date" class="form-control" name="fecha_nacimiento_jefe_familia">
                    </div>
                </div>
            </div>

            <!-- Ingresos del Grupo Familiar -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-money-bill-wave"></i> Ingresos del Grupo Familiar</h4>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Ingresos mensuales por salarios *</label>
                        <input type="number" class="form-control" name="ingresos_salarios" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ingresos mensuales por trabajo independiente *</label>
                        <input type="number" class="form-control" name="ingresos_independiente" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ingresos por pensiones *</label>
                        <input type="number" class="form-control" name="ingresos_pensiones" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Ingresos por rentas *</label>
                        <input type="number" class="form-control" name="ingresos_rentas" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Otros ingresos *</label>
                        <input type="number" class="form-control" name="otros_ingresos" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label">Total de ingresos</label>
                        <input type="number" class="form-control" name="total_ingresos" step="0.01" readonly>
                    </div>
                </div>
            </div>

            <!-- Egresos del Grupo Familiar -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-money-bill"></i> Egresos del Grupo Familiar</h4>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Aporte mensual al IESS *</label>
                        <input type="number" class="form-control" name="egresos_iess" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Predial mensual *</label>
                        <input type="number" class="form-control" name="egresos_predial" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Alimentación *</label>
                        <input type="number" class="form-control" name="egresos_alimentacion" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Servicios básicos *</label>
                        <input type="number" class="form-control" name="egresos_servicios" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Arriendo/hipoteca *</label>
                        <input type="number" class="form-control" name="egresos_vivienda" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Artículos de aseo, del hogar y personales *</label>
                        <input type="number" class="form-control" name="egresos_articulos_aseo" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Vestuario *</label>
                        <input type="number" class="form-control" name="egresos_vestuario" step="0.01" min="0" required onchange="calcularTotales()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Total de egresos</label>
                        <input type="number" class="form-control" name="total_egresos" step="0.01" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Dinero disponible</label>
                        <input type="number" class="form-control" name="dinero_disponible" step="0.01" readonly>
                    </div>
                </div>
            </div>

            <!-- Situación de la Salud de la Familia -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-heartbeat"></i> Situación de la Salud de la Familia</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Servicios médicos con los que cuenta la familia *</label>
                        <select class="form-control" name="servicios_medicos" required>
                            <option value="">Seleccionar...</option>
                            <option value="iess">IESS</option>
                            <option value="seguro_privado">Seguro privado</option>
                            <option value="seguro_campesino">Seguro campesino</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">¿Con qué frecuencia asiste un familiar a visita médica? *</label>
                        <select class="form-control" name="frecuencia_visita_medica" required>
                            <option value="">Seleccionar...</option>
                            <option value="una_vez_semana">Una vez por semana</option>
                            <option value="mensualmente">Mensualmente</option>
                            <option value="anualmente">Anualmente</option>
                            <option value="cuando_enferman">Cuando se enferman</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">¿Ha recibido la vacuna del COVID en los últimos 6 meses? *</label>
                        <select class="form-control" name="vacuna_covid_6_meses" required>
                            <option value="">Seleccionar...</option>
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">¿Qué marca de vacuna recibió?</label>
                        <select class="form-control" name="marca_vacuna_covid">
                            <option value="">Seleccionar...</option>
                            <option value="pfizer">Pfizer</option>
                            <option value="sinovac">Sinovac</option>
                            <option value="astrazeneca">AstraZeneca</option>
                            <option value="jassen">Jassen</option>
                            <option value="moderna">Moderna</option>
                            <option value="otra">Otra</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">¿Ha sido diagnosticado con COVID en los últimos 3 meses? *</label>
                        <select class="form-control" name="covid_diagnostico_3_meses" required>
                            <option value="">Seleccionar...</option>
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">¿Está embarazada? *</label>
                        <select class="form-control" name="esta_embarazada" required onchange="toggleEmbarazoFields()">
                            <option value="">Seleccionar...</option>
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3" id="embarazo_fields" style="display: none;">
                    <div class="col-md-4">
                        <label class="form-label">¿Cuántas semanas de embarazo tiene?</label>
                        <input type="number" class="form-control" name="semanas_embarazo" min="1" max="42">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">¿Se encuentra en control prenatal?</label>
                        <select class="form-control" name="control_prenatal">
                            <option value="">Seleccionar...</option>
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Indique el riesgo de su embarazo</label>
                        <textarea class="form-control" name="riesgo_embarazo" rows="2" placeholder="Descripción breve"></textarea>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">¿Es alérgico a algún medicamento?</label>
                        <textarea class="form-control" name="alergico_medicamento" rows="2" placeholder="Especifique medicamentos"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">¿Ha sido diagnosticado con alguna enfermedad?</label>
                        <textarea class="form-control" name="diagnostico_enfermedad" rows="2" placeholder="Especifique enfermedades"></textarea>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">¿Ha sido diagnosticado o sospecha de padecer alguna de estas afectaciones? *</label>
                        <select class="form-control" name="afectaciones_mentales" required>
                            <option value="">Seleccionar...</option>
                            <option value="depresion">Depresión</option>
                            <option value="ansiedad">Ansiedad</option>
                            <option value="trastorno_obsesivo_compulsivo">Trastorno obsesivo compulsivo</option>
                            <option value="trastorno_bipolar">Trastorno bipolar</option>
                            <option value="esquizofrenia">Esquizofrenia</option>
                            <option value="ninguno">Ninguno</option>
                            <option value="otra">Otra</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">¿Se encuentra en tratamiento psicológico? *</label>
                        <select class="form-control" name="tratamiento_psicologico" required>
                            <option value="">Seleccionar...</option>
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">¿Se encuentra en tratamiento psiquiátrico? *</label>
                        <select class="form-control" name="tratamiento_psiquiatrico" required>
                            <option value="">Seleccionar...</option>
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">¿Se encuentra en tratamiento neurológico? *</label>
                        <select class="form-control" name="tratamiento_neurologico" required>
                            <option value="">Seleccionar...</option>
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">¿Ha perdido un familiar cercano durante la pandemia? *</label>
                        <select class="form-control" name="perdida_familiar_pandemia" required>
                            <option value="">Seleccionar...</option>
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Movilidad del Estudiante -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-bus"></i> Movilidad del Estudiante</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">¿Qué medio de transporte utilizará para desplazarse al instituto durante este período académico? *</label>
                        <select class="form-control" name="medio_transporte" required>
                            <option value="">Seleccionar...</option>
                            <option value="vehiculo_propio">Vehículo propio</option>
                            <option value="taxi">Taxi</option>
                            <option value="tranvia">Tranvía</option>
                            <option value="bus">Bus</option>
                            <option value="bicicleta">Bicicleta</option>
                            <option value="otra">Otra</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Información Adicional -->
            <div class="form-section">
                <h4 class="text-primary mb-3"><i class="fas fa-info-circle"></i> Información Adicional</h4>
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

            <div class="text-center mb-4">
                <button type="submit" class="btn btn-primary btn-lg px-5">
                    <i class="fas fa-save"></i> Completar Ficha Socioeconómica
                </button>
            </div>
        </form>
        
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script>
        function toggleOtraCarrera(value) {
            const otraCarreraField = document.getElementById('otra_carrera_field');
            const otraCarreraInput = document.querySelector('input[name="otra_carrera_nombre"]');
            
            if (value === 'si') {
                otraCarreraField.style.display = 'block';
                otraCarreraInput.required = true;
            } else {
                otraCarreraField.style.display = 'none';
                otraCarreraInput.required = false;
                otraCarreraInput.value = '';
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
        
        // Función para mostrar/ocultar campos de trabajo
        function toggleTrabajoFields(value) {
            const sectorField = document.getElementById('sector_trabajo_field');
            const detallesFields = document.getElementById('trabajo_details_fields');
            const sectorSelect = document.querySelector('select[name="sector_trabajo"]');
            const lugarInput = document.querySelector('input[name="lugar_trabajo"]');
            const telefonoInput = document.querySelector('input[name="telefono_empresa"]');

            if (value === '1') {
                sectorField.style.display = 'block';
                detallesFields.style.display = 'block';
                sectorSelect.required = true;
                lugarInput.required = true;
                telefonoInput.required = true;
            } else {
                sectorField.style.display = 'none';
                detallesFields.style.display = 'none';
                sectorSelect.required = false;
                lugarInput.required = false;
                telefonoInput.required = false;
                sectorSelect.value = '';
                lugarInput.value = '';
                telefonoInput.value = '';
            }
        }

        function toggleEmbarazoFields() {
            const embarazadaSelect = document.getElementsByName('esta_embarazada')[0];
            const embarazoFields = document.getElementById('embarazo_fields');
            const semanasInput = document.getElementsByName('semanas_embarazo')[0];
            const controlSelect = document.getElementsByName('control_prenatal')[0];
            
            if (embarazadaSelect.value === 'si') {
                embarazoFields.style.display = 'block';
            } else {
                embarazoFields.style.display = 'none';
                semanasInput.value = '';
                controlSelect.value = '';
                document.getElementsByName('riesgo_embarazo')[0].value = '';
            }
        }

        function calcularTotales() {
            // Calcular total de ingresos
            const ingresosSalarios = parseFloat(document.getElementsByName('ingresos_salarios')[0].value) || 0;
            const ingresosIndependiente = parseFloat(document.getElementsByName('ingresos_independiente')[0].value) || 0;
            const ingresosPensiones = parseFloat(document.getElementsByName('ingresos_pensiones')[0].value) || 0;
            const ingresosRentas = parseFloat(document.getElementsByName('ingresos_rentas')[0].value) || 0;
            const otrosIngresos = parseFloat(document.getElementsByName('otros_ingresos')[0].value) || 0;

            const totalIngresos = ingresosSalarios + ingresosIndependiente + ingresosPensiones + ingresosRentas + otrosIngresos;
            document.getElementsByName('total_ingresos')[0].value = totalIngresos.toFixed(2);

            // Calcular total de egresos
            const egresosIess = parseFloat(document.getElementsByName('egresos_iess')[0].value) || 0;
            const egresosPredial = parseFloat(document.getElementsByName('egresos_predial')[0].value) || 0;
            const egresosAlimentacion = parseFloat(document.getElementsByName('egresos_alimentacion')[0].value) || 0;
            const egresosServicios = parseFloat(document.getElementsByName('egresos_servicios')[0].value) || 0;
            const egresosVivienda = parseFloat(document.getElementsByName('egresos_vivienda')[0].value) || 0;
            const egresosArticulosAseo = parseFloat(document.getElementsByName('egresos_articulos_aseo')[0].value) || 0;
            const egresosVestuario = parseFloat(document.getElementsByName('egresos_vestuario')[0].value) || 0;

            const totalEgresos = egresosIess + egresosPredial + egresosAlimentacion + egresosServicios + egresosVivienda + egresosArticulosAseo + egresosVestuario;
            document.getElementsByName('total_egresos')[0].value = totalEgresos.toFixed(2);

            // Calcular dinero disponible
            const dineroDisponible = totalIngresos - totalEgresos;
            document.getElementsByName('dinero_disponible')[0].value = dineroDisponible.toFixed(2);
        }

        // Validación del formulario
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                            
                            // Mostrar alerta con los campos faltantes
                            var invalidFields = form.querySelectorAll(':invalid');
                            var fieldNames = [];
                            var addedFields = new Set(); // Para evitar duplicados
                            
                            invalidFields.forEach(function(field) {
                                var fieldName = '';
                                
                                // Buscar label por atributo 'for'
                                var label = form.querySelector('label[for="' + field.id + '"]');
                                
                                if (!label && field.name) {
                                    // Buscar label por name si no hay id
                                    label = form.querySelector('label[for="' + field.name + '"]');
                                }
                                
                                if (!label) {
                                    // Buscar el label más cercano en el contenedor padre
                                    var container = field.closest('.form-group, .col-md-6, .col-md-4, .mb-3');
                                    if (container) {
                                        label = container.querySelector('label');
                                    }
                                }
                                
                                if (label) {
                                    fieldName = label.textContent.replace('*', '').trim();
                                } else {
                                    fieldName = field.name || field.id || 'Campo sin nombre';
                                }
                                
                                // Solo agregar si no está duplicado
                                if (fieldName && !addedFields.has(fieldName)) {
                                    fieldNames.push(fieldName);
                                    addedFields.add(fieldName);
                                }
                            });
                            
                            alert('Por favor complete los siguientes campos obligatorios:\n\n' + fieldNames.join('\n'));
                            
                            // Hacer scroll al primer campo inválido
                            if (invalidFields.length > 0) {
                                invalidFields[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                                invalidFields[0].focus();
                            }
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
    </script>
</body>
</html>