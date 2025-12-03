-- Agregar campos adicionales a la tabla fichas_estudiantes

-- Campos de información personal
ALTER TABLE fichas_estudiantes 
ADD COLUMN apellidos VARCHAR(255) AFTER fecha_nacimiento;

ALTER TABLE fichas_estudiantes 
ADD COLUMN nombres VARCHAR(255) AFTER apellidos;

ALTER TABLE fichas_estudiantes 
ADD COLUMN tipo_documento ENUM(
    'cedula',
    'pasaporte'
) AFTER nombres;

ALTER TABLE fichas_estudiantes 
ADD COLUMN numero_identificacion VARCHAR(20) AFTER tipo_documento;

ALTER TABLE fichas_estudiantes 
ADD COLUMN sexo ENUM(
    'masculino',
    'femenino'
) AFTER numero_identificacion;

ALTER TABLE fichas_estudiantes 
ADD COLUMN nacionalidad VARCHAR(100) AFTER sexo;

ALTER TABLE fichas_estudiantes 
ADD COLUMN etnia ENUM(
    'afroamericano',
    'negro',
    'mulato',
    'indigena',
    'montubio',
    'mestizo',
    'blanco',
    'otra'
) AFTER nacionalidad;

ALTER TABLE fichas_estudiantes 
ADD COLUMN etnia_otra VARCHAR(100) AFTER etnia;

ALTER TABLE fichas_estudiantes 
ADD COLUMN tipo_sangre ENUM(
    'A+',
    'A-',
    'B+',
    'B-',
    'AB+',
    'AB-',
    'O+',
    'O-'
) AFTER etnia_otra;

-- Modificar campo estado_civil para incluir todas las opciones
ALTER TABLE fichas_estudiantes 
MODIFY COLUMN estado_civil ENUM(
    'soltero',
    'casado',
    'viudo',
    'divorciado',
    'union_de_hecho'
);

-- Agregar campos de domicilio
ALTER TABLE fichas_estudiantes ADD COLUMN provincia VARCHAR(100);
ALTER TABLE fichas_estudiantes ADD COLUMN canton VARCHAR(100);
ALTER TABLE fichas_estudiantes ADD COLUMN celular VARCHAR(20);
ALTER TABLE fichas_estudiantes ADD COLUMN email_institucional VARCHAR(255);

-- Agregar campos de vivienda
ALTER TABLE fichas_estudiantes ADD COLUMN tenencia_vivienda ENUM('alquilada', 'propia', 'de_un_familiar', 'prestada', 'compartida', 'otra');
ALTER TABLE fichas_estudiantes ADD COLUMN tipo_vivienda ENUM('casa', 'villa', 'departamento', 'finca', 'cuarto_arriendo', 'residencia_estudiantil');
ALTER TABLE fichas_estudiantes ADD COLUMN material_vivienda ENUM('ladrillo', 'bloque', 'madera', 'adobe', 'otra');
ALTER TABLE fichas_estudiantes ADD COLUMN estructura_fisica ENUM('terminada', 'en_obra');
ALTER TABLE fichas_estudiantes ADD COLUMN servicios_basicos SET('agua_potable', 'electricidad', 'alcantarillado', 'recoleccion_basura', 'internet');
ALTER TABLE fichas_estudiantes ADD COLUMN descripcion_vivienda TEXT;
ALTER TABLE fichas_estudiantes ADD COLUMN numero_banios INT;
ALTER TABLE fichas_estudiantes ADD COLUMN numero_dormitorios INT;

-- Agregar campos de discapacidad
ALTER TABLE fichas_estudiantes ADD COLUMN tiene_discapacidad ENUM('si', 'no');
ALTER TABLE fichas_estudiantes ADD COLUMN tiene_carnet_conadis ENUM('si', 'no');
ALTER TABLE fichas_estudiantes ADD COLUMN tipo_discapacidad ENUM('visual', 'auditiva', 'intelectual', 'fisica', 'ninguna', 'otra');

-- Bienes Familiares
ALTER TABLE fichas_estudiantes ADD COLUMN num_propiedades_no_renteras INT DEFAULT 0;
ALTER TABLE fichas_estudiantes ADD COLUMN num_propiedades_vacacionales INT DEFAULT 0;
ALTER TABLE fichas_estudiantes ADD COLUMN num_propiedades_renteras INT DEFAULT 0;
ALTER TABLE fichas_estudiantes ADD COLUMN num_vehiculos_familiares INT DEFAULT 0;
ALTER TABLE fichas_estudiantes ADD COLUMN valor_avaluo_vehiculos DECIMAL(10,2) DEFAULT 0.00;
ALTER TABLE fichas_estudiantes ADD COLUMN num_lineas_telefonicas INT DEFAULT 0;
ALTER TABLE fichas_estudiantes ADD COLUMN tiene_tv_cable BOOLEAN DEFAULT FALSE;
ALTER TABLE fichas_estudiantes ADD COLUMN tiene_internet BOOLEAN DEFAULT FALSE;

-- Información Laboral del Estudiante
ALTER TABLE fichas_estudiantes ADD COLUMN tiene_trabajo BOOLEAN DEFAULT FALSE;
ALTER TABLE fichas_estudiantes ADD COLUMN sector_trabajo ENUM('publico', 'privado', 'autonomo', 'social_comunitario') NULL;
ALTER TABLE fichas_estudiantes ADD COLUMN lugar_trabajo VARCHAR(255) NULL;
ALTER TABLE fichas_estudiantes ADD COLUMN telefono_empresa VARCHAR(20) NULL;
ALTER TABLE fichas_estudiantes ADD COLUMN tipo_discapacidad_otra VARCHAR(255);

-- Datos del Padre
ALTER TABLE fichas_estudiantes ADD COLUMN padre_nombres VARCHAR(255);
ALTER TABLE fichas_estudiantes ADD COLUMN padre_identificacion VARCHAR(20);
ALTER TABLE fichas_estudiantes ADD COLUMN padre_edad INT;
ALTER TABLE fichas_estudiantes ADD COLUMN padre_estado_civil ENUM('casado', 'divorciado', 'viudo', 'soltero', 'union_libre');
ALTER TABLE fichas_estudiantes ADD COLUMN padre_observacion ENUM('vive', 'fallecido', 'discapacidad', 'enfermedad_catastrofica', 'migrante');
ALTER TABLE fichas_estudiantes ADD COLUMN padre_nivel_formacion ENUM('primaria', 'secundaria', 'tercer_nivel', 'posgrado', 'doctoral', 'ninguno');
ALTER TABLE fichas_estudiantes ADD COLUMN padre_ocupacion VARCHAR(255);

-- Campos de Ingresos del Grupo Familiar
ALTER TABLE fichas_estudiantes ADD COLUMN ingresos_salarios DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN ingresos_independiente DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN ingresos_pensiones DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN ingresos_rentas DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN otros_ingresos DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN total_ingresos DECIMAL(10,2);

-- Campos de Egresos del Grupo Familiar
ALTER TABLE fichas_estudiantes ADD COLUMN egresos_iess DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN egresos_predial DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN egresos_alimentacion DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN egresos_servicios DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN egresos_vivienda DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN egresos_articulos_aseo DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN egresos_vestuario DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN total_egresos DECIMAL(10,2);
ALTER TABLE fichas_estudiantes ADD COLUMN dinero_disponible DECIMAL(10,2);

-- Campos de Situación de la Salud de la Familia
ALTER TABLE fichas_estudiantes ADD COLUMN servicios_medicos VARCHAR(100);
ALTER TABLE fichas_estudiantes ADD COLUMN frecuencia_visita_medica VARCHAR(50);
ALTER TABLE fichas_estudiantes ADD COLUMN vacuna_covid_6_meses VARCHAR(10);
ALTER TABLE fichas_estudiantes ADD COLUMN marca_vacuna_covid VARCHAR(50);
ALTER TABLE fichas_estudiantes ADD COLUMN covid_diagnostico_3_meses VARCHAR(10);
ALTER TABLE fichas_estudiantes ADD COLUMN esta_embarazada VARCHAR(10);
ALTER TABLE fichas_estudiantes ADD COLUMN semanas_embarazo INT;
ALTER TABLE fichas_estudiantes ADD COLUMN control_prenatal VARCHAR(10);
ALTER TABLE fichas_estudiantes ADD COLUMN riesgo_embarazo TEXT;
ALTER TABLE fichas_estudiantes ADD COLUMN alergico_medicamento TEXT;
ALTER TABLE fichas_estudiantes ADD COLUMN diagnostico_enfermedad TEXT;
ALTER TABLE fichas_estudiantes ADD COLUMN afectaciones_mentales VARCHAR(100);
ALTER TABLE fichas_estudiantes ADD COLUMN tratamiento_psicologico VARCHAR(10);
ALTER TABLE fichas_estudiantes ADD COLUMN tratamiento_psiquiatrico VARCHAR(10);
ALTER TABLE fichas_estudiantes ADD COLUMN tratamiento_neurologico VARCHAR(10);
ALTER TABLE fichas_estudiantes ADD COLUMN perdida_familiar_pandemia VARCHAR(10);

-- Campo de Movilidad del Estudiante
ALTER TABLE fichas_estudiantes ADD COLUMN medio_transporte VARCHAR(50);

-- Datos de la Madre
ALTER TABLE fichas_estudiantes ADD COLUMN madre_nombres VARCHAR(255);
ALTER TABLE fichas_estudiantes ADD COLUMN madre_identificacion VARCHAR(20);
ALTER TABLE fichas_estudiantes ADD COLUMN madre_edad INT;
ALTER TABLE fichas_estudiantes ADD COLUMN madre_estado_civil ENUM('casado', 'divorciado', 'viudo', 'soltero', 'union_libre');
ALTER TABLE fichas_estudiantes ADD COLUMN madre_observacion ENUM('vive', 'fallecido', 'discapacidad', 'enfermedad_catastrofica', 'migrante');
ALTER TABLE fichas_estudiantes ADD COLUMN madre_nivel_formacion ENUM('primaria', 'secundaria', 'tercer_nivel', 'posgrado', 'doctoral', 'ninguno');
ALTER TABLE fichas_estudiantes ADD COLUMN madre_ocupacion VARCHAR(255);
ALTER TABLE fichas_estudiantes ADD COLUMN madre_es_jefe_familia BOOLEAN DEFAULT FALSE;
ALTER TABLE fichas_estudiantes ADD COLUMN fecha_nacimiento_jefe_familia DATE;
ALTER TABLE fichas_estudiantes ADD COLUMN porcentaje_discapacidad ENUM('hasta_30', 'hasta_50', 'hasta_75');

-- Campos de contacto de emergencia
ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_nombres VARCHAR(255);
ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_parentesco VARCHAR(100);
ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_celular VARCHAR(20);
ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_telefono VARCHAR(20);
ALTER TABLE fichas_estudiantes ADD COLUMN contacto_emergencia_email VARCHAR(255);

-- Campos de estudios secundarios
ALTER TABLE fichas_estudiantes ADD COLUMN colegio_nombre VARCHAR(255);
ALTER TABLE fichas_estudiantes ADD COLUMN colegio_tipo ENUM('fiscal', 'fiscomicional', 'particular', 'municipal');
ALTER TABLE fichas_estudiantes ADD COLUMN colegio_ubicacion VARCHAR(255);
ALTER TABLE fichas_estudiantes ADD COLUMN colegio_parroquia_zona ENUM('rural', 'urbana');
ALTER TABLE fichas_estudiantes ADD COLUMN colegio_anio_graduacion YEAR;
ALTER TABLE fichas_estudiantes ADD COLUMN otra_carrera_instituto ENUM('si', 'no');
ALTER TABLE fichas_estudiantes ADD COLUMN otra_carrera_nombre VARCHAR(255);
ALTER TABLE fichas_estudiantes ADD COLUMN dificultades_aprendizaje ENUM('si', 'no');
ALTER TABLE fichas_estudiantes ADD COLUMN financiamiento_carrera ENUM('fondos_propios', 'ayuda_padres', 'otro');
ALTER TABLE fichas_estudiantes ADD COLUMN credito_educativo_institucion VARCHAR(255);

-- Campos académicos
ALTER TABLE fichas_estudiantes 
ADD COLUMN campus_extension ENUM(
    'campus_cuenca', 
    'campus_gualaceo', 
    'extension_giron', 
    'extension_santa_isabel'
) AFTER programa_academico;

ALTER TABLE fichas_estudiantes 
ADD COLUMN carrera ENUM(
    'administracion',
    'contabilidad_asesoria_tributaria',
    'marketing_digital_comercio_electronico', 
    'desarrollo_software',
    'produccion_conduccion_radio',
    'enfermeria'
) AFTER campus_extension;

ALTER TABLE fichas_estudiantes 
ADD COLUMN modalidad_estudio ENUM(
    'presencial',
    'online',
    'hibrida'
) AFTER carrera;

-- Crear índices para los nuevos campos
CREATE INDEX idx_apellidos ON fichas_estudiantes(apellidos);
CREATE INDEX idx_nombres ON fichas_estudiantes(nombres);
CREATE INDEX idx_tipo_documento ON fichas_estudiantes(tipo_documento);
CREATE INDEX idx_campus_extension ON fichas_estudiantes(campus_extension);
CREATE INDEX idx_carrera ON fichas_estudiantes(carrera);
CREATE INDEX idx_modalidad_estudio ON fichas_estudiantes(modalidad_estudio);