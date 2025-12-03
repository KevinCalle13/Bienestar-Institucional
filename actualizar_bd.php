<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualizar Base de Datos - Fichas Estudiantes (Campos Completos)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3>Actualización de Base de Datos - Fichas Estudiantes (Campos Completos)</h3>
                    </div>
                    <div class="card-body">
                        <?php
                        if (isset($_POST['ejecutar'])) {
                            require_once 'conexion.php';
                            
                            echo '<div class="alert alert-info">Ejecutando actualizaciones...</div>';
                            
                            try {
                                // Agregar nuevas columnas a la tabla fichas_estudiantes
                                $queries = [
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN apellidos VARCHAR(255) AFTER fecha_nacimiento",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN nombres VARCHAR(255) AFTER apellidos",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tipo_documento ENUM('cedula', 'pasaporte') AFTER nombres",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN numero_identificacion VARCHAR(20) AFTER tipo_documento",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN sexo ENUM('masculino', 'femenino') AFTER numero_identificacion",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN nacionalidad VARCHAR(100) AFTER sexo",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN etnia ENUM('afroamericano', 'negro', 'mulato', 'indigena', 'montubio', 'mestizo', 'blanco', 'otra') AFTER nacionalidad",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN etnia_otra VARCHAR(100) AFTER etnia",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tipo_sangre ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') AFTER etnia_otra",
                                    "ALTER TABLE fichas_estudiantes MODIFY COLUMN estado_civil ENUM('soltero', 'casado', 'viudo', 'divorciado', 'union_de_hecho')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN campus_extension ENUM('campus_cuenca', 'campus_gualaceo', 'extension_giron', 'extension_santa_isabel') AFTER programa_academico",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN carrera ENUM('administracion', 'contabilidad_asesoria_tributaria', 'marketing_digital_comercio_electronico', 'desarrollo_software', 'produccion_conduccion_radio', 'enfermeria') AFTER campus_extension",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN modalidad_estudio ENUM('presencial', 'online', 'hibrida') AFTER carrera",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN provincia VARCHAR(100)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN canton VARCHAR(100)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN celular VARCHAR(20)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN email_institucional VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tenencia_vivienda ENUM('alquilada', 'propia', 'de_un_familiar', 'prestada', 'compartida', 'otra')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tipo_vivienda ENUM('casa', 'villa', 'departamento', 'finca', 'cuarto_arriendo', 'residencia_estudiantil')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN material_vivienda ENUM('ladrillo', 'bloque', 'madera', 'adobe', 'otra')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN estructura_fisica ENUM('terminada', 'en_obra')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN servicios_basicos SET('agua_potable', 'electricidad', 'alcantarillado', 'recoleccion_basura', 'internet')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN descripcion_vivienda TEXT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN numero_banios INT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN numero_dormitorios INT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tiene_discapacidad ENUM('si', 'no')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tiene_carnet_conadis ENUM('si', 'no')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tipo_discapacidad ENUM('visual', 'auditiva', 'intelectual', 'fisica', 'ninguna', 'otra')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tipo_discapacidad_otra VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN porcentaje_discapacidad ENUM('hasta_30', 'hasta_50', 'hasta_75')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_nombres VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_parentesco VARCHAR(100)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_celular VARCHAR(20)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_telefono VARCHAR(20)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_email VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN colegio_nombre VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN colegio_tipo ENUM('fiscal', 'fiscomicional', 'particular', 'municipal')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN colegio_ubicacion VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN colegio_parroquia_zona ENUM('rural', 'urbana')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN colegio_anio_graduacion YEAR",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN otra_carrera_instituto ENUM('si', 'no')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN otra_carrera_nombre VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN dificultades_aprendizaje ENUM('si', 'no')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN financiamiento_carrera ENUM('fondos_propios', 'ayuda_padres', 'otro')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN credito_educativo_institucion VARCHAR(255)",
                                    // Bienes Familiares
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN num_propiedades_no_renteras INT DEFAULT 0",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN num_propiedades_vacacionales INT DEFAULT 0",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN num_propiedades_renteras INT DEFAULT 0",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN num_vehiculos_familiares INT DEFAULT 0",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN valor_avaluo_vehiculos DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN num_lineas_telefonicas INT DEFAULT 0",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tiene_tv_cable BOOLEAN DEFAULT FALSE",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tiene_internet BOOLEAN DEFAULT FALSE",
                                    // Información Laboral del Estudiante
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tiene_trabajo BOOLEAN DEFAULT FALSE",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN sector_trabajo ENUM('publico', 'privado', 'autonomo', 'social_comunitario') NULL",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN lugar_trabajo VARCHAR(255) NULL",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN telefono_empresa VARCHAR(20) NULL",
                                    // Datos del Padre
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN padre_nombres VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN padre_identificacion VARCHAR(20)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN padre_edad INT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN padre_estado_civil ENUM('casado', 'divorciado', 'viudo', 'soltero', 'union_libre')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN padre_observacion ENUM('vive', 'fallecido', 'discapacidad', 'enfermedad_catastrofica', 'migrante')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN padre_nivel_formacion ENUM('primaria', 'secundaria', 'tercer_nivel', 'posgrado', 'doctoral', 'ninguno')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN padre_ocupacion VARCHAR(255)",
                                    // Datos de la Madre
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN madre_nombres VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN madre_identificacion VARCHAR(20)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN madre_edad INT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN madre_estado_civil ENUM('casado', 'divorciado', 'viudo', 'soltero', 'union_libre')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN madre_observacion ENUM('vive', 'fallecido', 'discapacidad', 'enfermedad_catastrofica', 'migrante')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN madre_nivel_formacion ENUM('primaria', 'secundaria', 'tercer_nivel', 'posgrado', 'doctoral', 'ninguno')",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN madre_ocupacion VARCHAR(255)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN madre_es_jefe_familia BOOLEAN DEFAULT FALSE",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN fecha_nacimiento_jefe_familia DATE",
                                    // Ingresos del Grupo Familiar
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN ingresos_salarios DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN ingresos_independiente DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN ingresos_pensiones DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN ingresos_rentas DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN otros_ingresos DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN total_ingresos DECIMAL(10,2) DEFAULT 0.00",
                                    // Egresos del Grupo Familiar
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN egresos_iess DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN egresos_predial DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN egresos_alimentacion DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN egresos_servicios DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN egresos_vivienda DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN egresos_articulos_aseo DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN egresos_vestuario DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN total_egresos DECIMAL(10,2) DEFAULT 0.00",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN dinero_disponible DECIMAL(10,2) DEFAULT 0.00",
                                    // Situación de la Salud de la Familia
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN servicios_medicos VARCHAR(100)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN frecuencia_visita_medica VARCHAR(50)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN vacuna_covid_6_meses VARCHAR(10)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN marca_vacuna_covid VARCHAR(50)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN covid_diagnostico_3_meses VARCHAR(10)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN esta_embarazada VARCHAR(10)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN semanas_embarazo INT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN control_prenatal VARCHAR(10)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN riesgo_embarazo TEXT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN alergico_medicamento TEXT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN diagnostico_enfermedad TEXT",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN afectaciones_mentales VARCHAR(100)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tratamiento_psicologico VARCHAR(10)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tratamiento_psiquiatrico VARCHAR(10)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN tratamiento_neurologico VARCHAR(10)",
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN perdida_familiar_pandemia VARCHAR(10)",
                                    // Campo de Movilidad del Estudiante
                                    "ALTER TABLE fichas_estudiantes ADD COLUMN medio_transporte VARCHAR(50)"
                                ];
                                
                                $field_names = [
                                    'apellidos',
                                    'nombres', 
                                    'tipo_documento',
                                    'numero_identificacion',
                                    'sexo',
                                    'nacionalidad',
                                    'etnia',
                                    'etnia_otra',
                                    'tipo_sangre',
                                    'estado_civil (modificado)',
                                    'campus_extension',
                                    'carrera',
                                    'modalidad_estudio',
                                    'provincia',
                                    'canton',
                                    'celular',
                                    'email_institucional',
                                    'tenencia_vivienda',
                                    'tipo_vivienda',
                                    'material_vivienda',
                                    'estructura_fisica',
                                    'servicios_basicos',
                                    'descripcion_vivienda',
                                    'numero_banios',
                                    'numero_dormitorios',
                                    'tiene_discapacidad',
                                    'tiene_carnet_conadis',
                                    'tipo_discapacidad',
                                    'tipo_discapacidad_otra',
                                    'porcentaje_discapacidad',
                                    'contacto_emergencia_nombres',
                                    'contacto_emergencia_parentesco',
                                    'contacto_emergencia_celular',
                                    'contacto_emergencia_telefono',
                                    'contacto_emergencia_email',
                                    'colegio_nombre',
                                    'colegio_tipo',
                                    'colegio_ubicacion',
                                    'colegio_parroquia_zona',
                                    'colegio_anio_graduacion',
                                    'otra_carrera_instituto',
                                    'otra_carrera_nombre',
                                    'dificultades_aprendizaje',
                                    'financiamiento_carrera',
                                    'credito_educativo_institucion',
                                    // Bienes Familiares
                                    'num_propiedades_no_renteras',
                                    'num_propiedades_vacacionales',
                                    'num_propiedades_renteras',
                                    'num_vehiculos_familiares',
                                    'valor_avaluo_vehiculos',
                                    'num_lineas_telefonicas',
                                    'tiene_tv_cable',
                                    'tiene_internet',
                                    // Información Laboral del Estudiante
                                    'tiene_trabajo',
                                    'sector_trabajo',
                                    'lugar_trabajo',
                                    'telefono_empresa',
                                    // Datos del Padre
                                    'padre_nombres',
                                    'padre_identificacion',
                                    'padre_edad',
                                    'padre_estado_civil',
                                    'padre_observacion',
                                    'padre_nivel_formacion',
                                    'padre_ocupacion',
                                    // Datos de la Madre
                                    'madre_nombres',
                                    'madre_identificacion',
                                    'madre_edad',
                                    'madre_estado_civil',
                                    'madre_observacion',
                                    'madre_nivel_formacion',
                                    'madre_ocupacion',
                                    'madre_es_jefe_familia',
                                    'fecha_nacimiento_jefe_familia',
                                    // Ingresos del Grupo Familiar
                                    'ingresos_salarios',
                                    'ingresos_independiente',
                                    'ingresos_pensiones',
                                    'ingresos_rentas',
                                    'otros_ingresos',
                                    'total_ingresos',
                                    // Egresos del Grupo Familiar
                                    'egresos_iess',
                                    'egresos_predial',
                                    'egresos_alimentacion',
                                    'egresos_servicios',
                                    'egresos_vivienda',
                                    'egresos_articulos_aseo',
                                    'egresos_vestuario',
                                    'total_egresos',
                                    'dinero_disponible',
                                    // Situación de la Salud de la Familia
                                    'servicios_medicos',
                                    'frecuencia_visita_medica',
                                    'vacuna_covid_6_meses',
                                    'marca_vacuna_covid',
                                    'covid_diagnostico_3_meses',
                                    'esta_embarazada',
                                    'semanas_embarazo',
                                    'control_prenatal',
                                    'riesgo_embarazo',
                                    'alergico_medicamento',
                                    'diagnostico_enfermedad',
                                    'afectaciones_mentales',
                                    'tratamiento_psicologico',
                                    'tratamiento_psiquiatrico',
                                    'tratamiento_neurologico',
                                    'perdida_familiar_pandemia',
                                    // Movilidad del Estudiante
                                    'medio_transporte'
                                ];
                                
                                foreach ($queries as $index => $query) {
                                    if ($conex->query($query) === TRUE) {
                                        echo '<div class="alert alert-success">✓ Campo ' . $field_names[$index] . ' procesado exitosamente.</div>';
                                    } else {
                                        echo '<div class="alert alert-warning">Campo ' . $field_names[$index] . ': ' . $conex->error . '</div>';
                                    }
                                }
                                
                                // Crear índices
                                $indices = [
                                    'idx_apellidos' => 'apellidos',
                                    'idx_nombres' => 'nombres', 
                                    'idx_tipo_documento' => 'tipo_documento',
                                    'idx_numero_identificacion' => 'numero_identificacion',
                                    'idx_sexo' => 'sexo',
                                    'idx_nacionalidad' => 'nacionalidad',
                                    'idx_etnia' => 'etnia',
                                    'idx_tipo_sangre' => 'tipo_sangre',
                                    'idx_campus_extension' => 'campus_extension',
                                    'idx_carrera' => 'carrera',
                                    'idx_modalidad_estudio' => 'modalidad_estudio',
                                    'idx_provincia' => 'provincia',
                                    'idx_canton' => 'canton',
                                    'idx_tiene_discapacidad' => 'tiene_discapacidad',
                                    'idx_tipo_discapacidad' => 'tipo_discapacidad',
                                    'idx_contacto_emergencia_nombres' => 'contacto_emergencia_nombres',
                                    'idx_contacto_emergencia_celular' => 'contacto_emergencia_celular',
                                    'idx_colegio_nombre' => 'colegio_nombre',
                                    'idx_colegio_tipo' => 'colegio_tipo',
                                    'idx_otra_carrera_instituto' => 'otra_carrera_instituto',
                                    'idx_dificultades_aprendizaje' => 'dificultades_aprendizaje',
                                    'idx_financiamiento_carrera' => 'financiamiento_carrera',
                                    // Índices para Bienes Familiares
                                    'idx_num_propiedades_renteras' => 'num_propiedades_renteras',
                                    'idx_num_vehiculos_familiares' => 'num_vehiculos_familiares',
                                    // Índices para Información Laboral
                                    'idx_tiene_trabajo' => 'tiene_trabajo',
                                    'idx_sector_trabajo' => 'sector_trabajo',
                                    // Índices para Datos del Padre
                                    'idx_padre_nombres' => 'padre_nombres',
                                    'idx_padre_identificacion' => 'padre_identificacion',
                                    'idx_padre_estado_civil' => 'padre_estado_civil',
                                    'idx_padre_observacion' => 'padre_observacion',
                                    'idx_padre_nivel_formacion' => 'padre_nivel_formacion',
                                    // Índices para Datos de la Madre
                                    'idx_madre_nombres' => 'madre_nombres',
                                    'idx_madre_identificacion' => 'madre_identificacion',
                                    'idx_madre_estado_civil' => 'madre_estado_civil',
                                    'idx_madre_observacion' => 'madre_observacion',
                                    'idx_madre_nivel_formacion' => 'madre_nivel_formacion',
                                    'idx_madre_es_jefe_familia' => 'madre_es_jefe_familia'
                                ];
                                
                                foreach ($indices as $indice => $campo) {
                                    $sql_indice = "CREATE INDEX $indice ON fichas_estudiantes($campo)";
                                    if ($conex->query($sql_indice) === TRUE) {
                                        echo '<div class="alert alert-success">✓ Índice ' . $indice . ' creado exitosamente.</div>';
                                    } else {
                                        echo '<div class="alert alert-warning">Índice ' . $indice . ': ' . $conex->error . '</div>';
                                    }
                                }
                                
                                echo '<div class="alert alert-primary mt-3"><strong>¡Actualización de la base de datos completada!</strong></div>';
                                
                            } catch (Exception $e) {
                                echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
                            }
                            
                            $conex->close();
                        } else {
                        ?>
                            <p>Este script agregará múltiples campos nuevos a la tabla <code>fichas_estudiantes</code>.</p>
                            <p><strong>Campos a agregar:</strong></p>
                            <ul>
                                <li><strong>Información Personal:</strong> Apellidos, Nombres, Tipo de Documento, Número de Identificación, Sexo, Nacionalidad, Etnia, Tipo de Sangre</li>
                                <li><strong>Campus/Extensión:</strong> Campus Cuenca, Campus Gualaceo, Extensión Girón, Extensión Santa Isabel</li>
                                <li><strong>Carrera:</strong> Administración, Contabilidad y Asesoría Tributaria, Marketing Digital y Comercio Electrónico, Desarrollo de Software, Producción y Conducción de Radio, Enfermería</li>
                                <li><strong>Modalidad de Estudio:</strong> Presencial, Online, Híbrida</li>
                            </ul>
                            
                            <form method="POST">
                                <button type="submit" name="ejecutar" class="btn btn-primary btn-lg">
                                    <i class="fas fa-database"></i> Ejecutar Actualización
                                </button>
                            </form>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
</body>
</html>