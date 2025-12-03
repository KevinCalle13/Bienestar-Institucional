<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if (!isset($_GET['id'])) {
    header('Location: admin.php');
    exit;
}

$ficha_id = $_GET['id'];

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger todos los campos del formulario
    $campos = [
        'apellidos', 'nombres', 'tipo_documento', 'numero_identificacion', 'sexo', 'nacionalidad',
        'fecha_nacimiento', 'lugar_nacimiento', 'direccion_residencia', 'telefono',
        'email_personal', 'estado_civil', 'campus_extension', 'carrera', 'modalidad_estudio', 'programa_academico', 'semestre',
        'promedio_actual', 'provincia', 'canton', 'celular', 'email_institucional',
        'tiene_discapacidad', 'tiene_carnet_conadis', 'tipo_discapacidad', 'tipo_discapacidad_otra', 'porcentaje_discapacidad',
        'estrato', 'ocupacion', 'personas_dependientes',
        'ingreso_mensual', 'eps', 'grupo_sanguineo', 'alergias',
        'medicamentos_actuales', 'enfermedades_cronicas', 'nombre_contacto_emergencia',
        'parentesco_contacto', 'telefono_contacto', 'actividades_extracurriculares',
        'intereses_personales', 'observaciones', 'estado'
    ];

    // Construir la consulta SQL de actualización
    $sql = "UPDATE fichas_estudiantes SET ";
    $updates = [];
    $params = [];
    $types = "";

    foreach ($campos as $campo) {
        if (isset($_POST[$campo])) {
            $updates[] = "$campo = ?";
            $params[] = $_POST[$campo];
            $types .= "s";
        }
    }

    // No agregamos campos de auditoría porque no existen en la tabla

    $sql .= implode(", ", $updates);
    $sql .= " WHERE id = ?";
    $params[] = $ficha_id;
    $types .= "i";

    // Ejecutar la actualización
    $stmt = $conex->prepare($sql);
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        header("Location: ver_ficha.php?id=$ficha_id&actualizado=1");
        exit;
    } else {
        $error = "Error al actualizar la ficha.";
    }
}

// Obtener datos actuales de la ficha
$sql = "SELECT f.*, u.nombre_usuario, u.cedula
        FROM fichas_estudiantes f
        INNER JOIN usuarios u ON f.estudiante_id = u.id
        WHERE f.id = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $ficha_id);
$stmt->execute();
$ficha = $stmt->get_result()->fetch_assoc();

if (!$ficha) {
    header('Location: admin.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Ficha Estudiantil - SGI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1>Editar Ficha Estudiantil</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="ver_ficha.php?id=<?php echo $ficha_id; ?>" class="btn btn-secondary">Cancelar</a>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" class="needs-validation" novalidate>
                    <!-- Información del estudiante -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Información del Estudiante</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Apellidos</label>
                                    <input type="text" class="form-control" name="apellidos" value="<?php echo htmlspecialchars($ficha['apellidos']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Nombres</label>
                                    <input type="text" class="form-control" name="nombres" value="<?php echo htmlspecialchars($ficha['nombres']); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de Documento *</label>
                                    <select class="form-control" name="tipo_documento" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="cedula" <?php echo ($ficha['tipo_documento'] == 'cedula') ? 'selected' : ''; ?>>Cédula</option>
                                        <option value="pasaporte" <?php echo ($ficha['tipo_documento'] == 'pasaporte') ? 'selected' : ''; ?>>Pasaporte</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Número de Identificación *</label>
                                    <input type="text" class="form-control" name="numero_identificacion" value="<?php echo htmlspecialchars($ficha['numero_identificacion'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Sexo *</label>
                                    <select class="form-control" name="sexo" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="masculino" <?php echo ($ficha['sexo'] == 'masculino') ? 'selected' : ''; ?>>Masculino</option>
                                        <option value="femenino" <?php echo ($ficha['sexo'] == 'femenino') ? 'selected' : ''; ?>>Femenino</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Nacionalidad *</label>
                                    <input type="text" class="form-control" name="nacionalidad" value="<?php echo htmlspecialchars($ficha['nacionalidad'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Etnia *</label>
                                    <select class="form-control" name="etnia" required onchange="toggleEtniaOtra(this.value)">
                                        <option value="">Seleccionar...</option>
                                        <option value="afroamericano" <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'afroamericano') ? 'selected' : ''; ?>>Afroamericano</option>
                                        <option value="negro" <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'negro') ? 'selected' : ''; ?>>Negro</option>
                                        <option value="mulato" <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'mulato') ? 'selected' : ''; ?>>Mulato</option>
                                        <option value="indigena" <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'indigena') ? 'selected' : ''; ?>>Indígena</option>
                                        <option value="montubio" <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'montubio') ? 'selected' : ''; ?>>Montubio</option>
                                        <option value="mestizo" <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'mestizo') ? 'selected' : ''; ?>>Mestizo</option>
                                        <option value="blanco" <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'blanco') ? 'selected' : ''; ?>>Blanco</option>
                                        <option value="otra" <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'otra') ? 'selected' : ''; ?>>Otra</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de Sangre *</label>
                                    <select class="form-control" name="tipo_sangre" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="A+" <?php echo (isset($ficha['tipo_sangre']) && $ficha['tipo_sangre'] == 'A+') ? 'selected' : ''; ?>>A+</option>
                                        <option value="A-" <?php echo (isset($ficha['tipo_sangre']) && $ficha['tipo_sangre'] == 'A-') ? 'selected' : ''; ?>>A-</option>
                                        <option value="B+" <?php echo (isset($ficha['tipo_sangre']) && $ficha['tipo_sangre'] == 'B+') ? 'selected' : ''; ?>>B+</option>
                                        <option value="B-" <?php echo (isset($ficha['tipo_sangre']) && $ficha['tipo_sangre'] == 'B-') ? 'selected' : ''; ?>>B-</option>
                                        <option value="AB+" <?php echo (isset($ficha['tipo_sangre']) && $ficha['tipo_sangre'] == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                                        <option value="AB-" <?php echo (isset($ficha['tipo_sangre']) && $ficha['tipo_sangre'] == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                                        <option value="O+" <?php echo (isset($ficha['tipo_sangre']) && $ficha['tipo_sangre'] == 'O+') ? 'selected' : ''; ?>>O+</option>
                                        <option value="O-" <?php echo (isset($ficha['tipo_sangre']) && $ficha['tipo_sangre'] == 'O-') ? 'selected' : ''; ?>>O-</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3" id="etnia_otra_row" style="display: <?php echo (isset($ficha['etnia']) && $ficha['etnia'] == 'otra') ? 'block' : 'none'; ?>;">
                                <div class="col-md-6">
                                    <label class="form-label">Especificar Etnia</label>
                                    <input type="text" class="form-control" name="etnia_otra" value="<?php echo htmlspecialchars($ficha['etnia_otra'] ?? ''); ?>" placeholder="Especifique la etnia">
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Fecha de Nacimiento *</label>
                                    <input type="date" class="form-control" name="fecha_nacimiento" value="<?php echo $ficha['fecha_nacimiento']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Lugar de Nacimiento</label>
                                    <input type="text" class="form-control" name="lugar_nacimiento" value="<?php echo htmlspecialchars($ficha['lugar_nacimiento']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Dirección</label>
                                    <input type="text" class="form-control" name="direccion_residencia" value="<?php echo htmlspecialchars($ficha['direccion_residencia']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono" value="<?php echo htmlspecialchars($ficha['telefono']); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Email Personal</label>
                                    <input type="email" class="form-control" name="email_personal" value="<?php echo htmlspecialchars($ficha['email_personal']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Estado Civil *</label>
                                    <select class="form-control" name="estado_civil" required>
                                        <option value="">Seleccione...</option>
                                        <option value="soltero" <?php echo ($ficha['estado_civil'] == 'soltero') ? 'selected' : ''; ?>>Soltero</option>
                                        <option value="casado" <?php echo ($ficha['estado_civil'] == 'casado') ? 'selected' : ''; ?>>Casado</option>
                                        <option value="viudo" <?php echo ($ficha['estado_civil'] == 'viudo') ? 'selected' : ''; ?>>Viudo</option>
                                        <option value="divorciado" <?php echo ($ficha['estado_civil'] == 'divorciado') ? 'selected' : ''; ?>>Divorciado</option>
                                        <option value="union_de_hecho" <?php echo ($ficha['estado_civil'] == 'union_de_hecho') ? 'selected' : ''; ?>>Unión de Hecho</option>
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
                                        <option value="campus_cuenca" <?php echo ($ficha['campus_extension'] == 'campus_cuenca') ? 'selected' : ''; ?>>Campus Cuenca</option>
                                        <option value="campus_gualaceo" <?php echo ($ficha['campus_extension'] == 'campus_gualaceo') ? 'selected' : ''; ?>>Campus Gualaceo</option>
                                        <option value="extension_giron" <?php echo ($ficha['campus_extension'] == 'extension_giron') ? 'selected' : ''; ?>>Extensión Girón</option>
                                        <option value="extension_santa_isabel" <?php echo ($ficha['campus_extension'] == 'extension_santa_isabel') ? 'selected' : ''; ?>>Extensión Santa Isabel</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Carrera</label>
                                    <select class="form-control" name="carrera" required>
                                        <option value="">Seleccione carrera...</option>
                                        <option value="administracion" <?php echo ($ficha['carrera'] == 'administracion') ? 'selected' : ''; ?>>Administración</option>
                                        <option value="contabilidad_asesoria_tributaria" <?php echo ($ficha['carrera'] == 'contabilidad_asesoria_tributaria') ? 'selected' : ''; ?>>Contabilidad y Asesoría Tributaria</option>
                                        <option value="marketing_digital_comercio_electronico" <?php echo ($ficha['carrera'] == 'marketing_digital_comercio_electronico') ? 'selected' : ''; ?>>Marketing Digital y Comercio Electrónico</option>
                                        <option value="desarrollo_software" <?php echo ($ficha['carrera'] == 'desarrollo_software') ? 'selected' : ''; ?>>Desarrollo de Software</option>
                                        <option value="produccion_conduccion_radio" <?php echo ($ficha['carrera'] == 'produccion_conduccion_radio') ? 'selected' : ''; ?>>Producción y Conducción de Radio</option>
                                        <option value="enfermeria" <?php echo ($ficha['carrera'] == 'enfermeria') ? 'selected' : ''; ?>>Enfermería</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Modalidad de Estudio</label>
                                    <select class="form-control" name="modalidad_estudio" required>
                                        <option value="">Seleccione modalidad...</option>
                                        <option value="presencial" <?php echo ($ficha['modalidad_estudio'] == 'presencial') ? 'selected' : ''; ?>>Presencial</option>
                                        <option value="online" <?php echo ($ficha['modalidad_estudio'] == 'online') ? 'selected' : ''; ?>>Online</option>
                                        <option value="hibrida" <?php echo ($ficha['modalidad_estudio'] == 'hibrida') ? 'selected' : ''; ?>>Híbrida</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <!-- Espacio vacío para mantener el diseño -->
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Programa Académico</label>
                                    <input type="text" class="form-control" name="programa_academico" value="<?php echo htmlspecialchars($ficha['programa_academico']); ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Semestre</label>
                                    <input type="number" class="form-control" name="semestre" value="<?php echo $ficha['semestre']; ?>" required min="1" max="10">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Promedio Actual</label>
                                    <input type="number" class="form-control" name="promedio_actual" value="<?php echo $ficha['promedio_actual']; ?>" required step="0.01" min="0" max="5">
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
                                    <input type="text" class="form-control" name="provincia" value="<?php echo htmlspecialchars($ficha['provincia'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Cantón *</label>
                                    <input type="text" class="form-control" name="canton" value="<?php echo htmlspecialchars($ficha['canton'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono" value="<?php echo htmlspecialchars($ficha['telefono'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Celular *</label>
                                    <input type="tel" class="form-control" name="celular" value="<?php echo htmlspecialchars($ficha['celular'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">E-mail Personal *</label>
                                    <input type="email" class="form-control" name="email_personal" value="<?php echo htmlspecialchars($ficha['email_personal'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">E-mail Institucional</label>
                                    <input type="email" class="form-control" name="email_institucional" value="<?php echo htmlspecialchars($ficha['email_institucional'] ?? ''); ?>">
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
                                        <option value="si" <?php echo ($ficha['tiene_discapacidad'] ?? '') == 'si' ? 'selected' : ''; ?>>Sí</option>
                                        <option value="no" <?php echo ($ficha['tiene_discapacidad'] ?? '') == 'no' ? 'selected' : ''; ?>>No</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="carnet_conadis_field" style="display: <?php echo ($ficha['tiene_discapacidad'] ?? '') == 'si' ? 'block' : 'none'; ?>;">
                                    <label class="form-label">¿Tiene carnet de CONADIS?</label>
                                    <select class="form-control" name="tiene_carnet_conadis">
                                        <option value="">Seleccionar...</option>
                                        <option value="si" <?php echo ($ficha['tiene_carnet_conadis'] ?? '') == 'si' ? 'selected' : ''; ?>>Sí</option>
                                        <option value="no" <?php echo ($ficha['tiene_carnet_conadis'] ?? '') == 'no' ? 'selected' : ''; ?>>No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3" id="tipo_discapacidad_row" style="display: <?php echo ($ficha['tiene_discapacidad'] ?? '') == 'si' ? 'flex' : 'none'; ?>;">
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de discapacidad</label>
                                    <select class="form-control" name="tipo_discapacidad" onchange="toggleTipoDiscapacidadOtra()">
                                        <option value="">Seleccionar...</option>
                                        <option value="visual" <?php echo ($ficha['tipo_discapacidad'] ?? '') == 'visual' ? 'selected' : ''; ?>>Visual</option>
                                        <option value="auditiva" <?php echo ($ficha['tipo_discapacidad'] ?? '') == 'auditiva' ? 'selected' : ''; ?>>Auditiva</option>
                                        <option value="intelectual" <?php echo ($ficha['tipo_discapacidad'] ?? '') == 'intelectual' ? 'selected' : ''; ?>>Intelectual</option>
                                        <option value="fisica" <?php echo ($ficha['tipo_discapacidad'] ?? '') == 'fisica' ? 'selected' : ''; ?>>Física</option>
                                        <option value="ninguna" <?php echo ($ficha['tipo_discapacidad'] ?? '') == 'ninguna' ? 'selected' : ''; ?>>Ninguna</option>
                                        <option value="otra" <?php echo ($ficha['tipo_discapacidad'] ?? '') == 'otra' ? 'selected' : ''; ?>>Otra</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="tipo_discapacidad_otra_field" style="display: <?php echo ($ficha['tipo_discapacidad'] ?? '') == 'otra' ? 'block' : 'none'; ?>;">
                                    <label class="form-label">Especifique el tipo de discapacidad</label>
                                    <input type="text" class="form-control" name="tipo_discapacidad_otra" value="<?php echo htmlspecialchars($ficha['tipo_discapacidad_otra'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="row mb-3" id="porcentaje_discapacidad_row" style="display: <?php echo ($ficha['tiene_discapacidad'] ?? '') == 'si' ? 'flex' : 'none'; ?>;">
                                <div class="col-md-6">
                                    <label class="form-label">Porcentaje de discapacidad</label>
                                    <select class="form-control" name="porcentaje_discapacidad">
                                        <option value="">Seleccionar...</option>
                                        <option value="hasta_30" <?php echo ($ficha['porcentaje_discapacidad'] ?? '') == 'hasta_30' ? 'selected' : ''; ?>>Hasta el 30%</option>
                                        <option value="hasta_50" <?php echo ($ficha['porcentaje_discapacidad'] ?? '') == 'hasta_50' ? 'selected' : ''; ?>>Hasta el 50%</option>
                                        <option value="hasta_75" <?php echo ($ficha['porcentaje_discapacidad'] ?? '') == 'hasta_75' ? 'selected' : ''; ?>>Hasta el 75%</option>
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
                                    <input type="text" class="form-control" name="contacto_emergencia_nombres" value="<?php echo htmlspecialchars($ficha['contacto_emergencia_nombres']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Parentesco *</label>
                                    <input type="text" class="form-control" name="contacto_emergencia_parentesco" value="<?php echo htmlspecialchars($ficha['contacto_emergencia_parentesco']); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Celular *</label>
                                    <input type="tel" class="form-control" name="contacto_emergencia_celular" value="<?php echo htmlspecialchars($ficha['contacto_emergencia_celular']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="contacto_emergencia_telefono" value="<?php echo htmlspecialchars($ficha['contacto_emergencia_telefono']); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Correo Electrónico</label>
                                    <input type="email" class="form-control" name="contacto_emergencia_email" value="<?php echo htmlspecialchars($ficha['contacto_emergencia_email']); ?>">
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
                                    <input type="text" class="form-control" name="colegio_nombre" value="<?php echo htmlspecialchars($ficha['colegio_nombre']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de Colegio *</label>
                                    <select class="form-control" name="colegio_tipo" required>
                                        <option value="">Seleccione tipo...</option>
                                        <option value="fiscal" <?php echo ($ficha['colegio_tipo'] == 'fiscal') ? 'selected' : ''; ?>>Fiscal</option>
                                        <option value="fiscomicional" <?php echo ($ficha['colegio_tipo'] == 'fiscomicional') ? 'selected' : ''; ?>>Fiscomicional</option>
                                        <option value="particular" <?php echo ($ficha['colegio_tipo'] == 'particular') ? 'selected' : ''; ?>>Particular</option>
                                        <option value="municipal" <?php echo ($ficha['colegio_tipo'] == 'municipal') ? 'selected' : ''; ?>>Municipal</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Ubicación del Colegio *</label>
                                    <input type="text" class="form-control" name="colegio_ubicacion" value="<?php echo htmlspecialchars($ficha['colegio_ubicacion']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Parroquia/Zona *</label>
                                    <select class="form-control" name="colegio_parroquia_zona" required>
                                        <option value="">Seleccione zona...</option>
                                        <option value="rural" <?php echo ($ficha['colegio_parroquia_zona'] == 'rural') ? 'selected' : ''; ?>>Zona Rural</option>
                                        <option value="urbana" <?php echo ($ficha['colegio_parroquia_zona'] == 'urbana') ? 'selected' : ''; ?>>Zona Urbana</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Año de Graduación *</label>
                                    <input type="number" class="form-control" name="colegio_anio_graduacion" value="<?php echo htmlspecialchars($ficha['colegio_anio_graduacion']); ?>" min="1900" max="2099" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">¿Ha cursado otra carrera en el instituto? *</label>
                                    <select class="form-control" name="otra_carrera_instituto" required onchange="toggleOtraCarrera(this.value)">
                                        <option value="">Seleccione...</option>
                                        <option value="si" <?php echo ($ficha['otra_carrera_instituto'] == 'si') ? 'selected' : ''; ?>>Sí</option>
                                        <option value="no" <?php echo ($ficha['otra_carrera_instituto'] == 'no') ? 'selected' : ''; ?>>No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3" id="otra_carrera_field" style="display: <?php echo ($ficha['otra_carrera_instituto'] == 'si') ? 'block' : 'none'; ?>">
                                <div class="col-md-12">
                                    <label class="form-label">¿Cuál carrera cursó? *</label>
                                    <input type="text" class="form-control" name="otra_carrera_nombre" value="<?php echo htmlspecialchars($ficha['otra_carrera_nombre']); ?>" <?php echo ($ficha['otra_carrera_instituto'] == 'si') ? 'required' : ''; ?>>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">¿Ha sido diagnosticado con dificultades de aprendizaje? *</label>
                                    <select class="form-control" name="dificultades_aprendizaje" required>
                                        <option value="">Seleccione...</option>
                                        <option value="si" <?php echo ($ficha['dificultades_aprendizaje'] == 'si') ? 'selected' : ''; ?>>Sí</option>
                                        <option value="no" <?php echo ($ficha['dificultades_aprendizaje'] == 'no') ? 'selected' : ''; ?>>No</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Financiamiento de la carrera *</label>
                                    <select class="form-control" name="financiamiento_carrera" required>
                                        <option value="">Seleccione...</option>
                                        <option value="fondos_propios" <?php echo ($ficha['financiamiento_carrera'] == 'fondos_propios') ? 'selected' : ''; ?>>Fondos propios</option>
                                        <option value="ayuda_padres" <?php echo ($ficha['financiamiento_carrera'] == 'ayuda_padres') ? 'selected' : ''; ?>>Ayuda de sus padres</option>
                                        <option value="otro" <?php echo ($ficha['financiamiento_carrera'] == 'otro') ? 'selected' : ''; ?>>Otro</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label class="form-label">Si mantiene un crédito educativo, indique el nombre de la institución financiera</label>
                                    <input type="text" class="form-control" name="credito_educativo_institucion" value="<?php echo htmlspecialchars($ficha['credito_educativo_institucion']); ?>">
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
                                    <input type="number" class="form-control" name="estrato" value="<?php echo $ficha['estrato']; ?>" required min="1" max="6">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Ocupación</label>
                                    <input type="text" class="form-control" name="ocupacion" value="<?php echo htmlspecialchars($ficha['ocupacion']); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Personas Dependientes</label>
                                    <input type="number" class="form-control" name="personas_dependientes" value="<?php echo $ficha['personas_dependientes']; ?>" required min="0">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Ingreso Mensual</label>
                                    <input type="number" class="form-control" name="ingreso_mensual" value="<?php echo $ficha['ingreso_mensual']; ?>" required min="0" step="0.01">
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
                                    <input type="text" class="form-control" name="eps" value="<?php echo htmlspecialchars($ficha['eps']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Grupo Sanguíneo</label>
                                    <input type="text" class="form-control" name="grupo_sanguineo" value="<?php echo htmlspecialchars($ficha['grupo_sanguineo']); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Alergias</label>
                                    <textarea class="form-control" name="alergias" rows="3"><?php echo htmlspecialchars($ficha['alergias']); ?></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Medicamentos Actuales</label>
                                    <textarea class="form-control" name="medicamentos_actuales" rows="3"><?php echo htmlspecialchars($ficha['medicamentos_actuales']); ?></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Enfermedades Crónicas</label>
                                    <textarea class="form-control" name="enfermedades_cronicas" rows="3"><?php echo htmlspecialchars($ficha['enfermedades_cronicas']); ?></textarea>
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
                                    <input type="text" class="form-control" name="nombre_contacto_emergencia" value="<?php echo htmlspecialchars($ficha['nombre_contacto_emergencia']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Parentesco</label>
                                    <input type="text" class="form-control" name="parentesco_contacto" value="<?php echo htmlspecialchars($ficha['parentesco_contacto']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono_contacto" value="<?php echo htmlspecialchars($ficha['telefono_contacto']); ?>" required>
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
                                    <textarea class="form-control" name="actividades_extracurriculares" rows="3"><?php echo htmlspecialchars($ficha['actividades_extracurriculares']); ?></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Intereses Personales</label>
                                    <textarea class="form-control" name="intereses_personales" rows="3"><?php echo htmlspecialchars($ficha['intereses_personales']); ?></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Observaciones</label>
                                    <textarea class="form-control" name="observaciones" rows="3"><?php echo htmlspecialchars($ficha['observaciones']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Estado de la ficha -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>Estado de la Ficha</h4>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Estado</label>
                                    <select class="form-control" name="estado" required>
                                        <option value="activo" <?php echo $ficha['estado'] === 'activo' ? 'selected' : ''; ?>>Activo</option>
                                        <option value="inactivo" <?php echo $ficha['estado'] === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mb-4">
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleDiscapacidadFields() {
            var tieneDiscapacidad = document.querySelector('select[name="tiene_discapacidad"]').value;
            var carnetField = document.getElementById('carnet_conadis_field');
            var tipoRow = document.getElementById('tipo_discapacidad_row');
            var porcentajeRow = document.getElementById('porcentaje_discapacidad_row');
            
            if (tieneDiscapacidad === 'si') {
                carnetField.style.display = 'block';
                tipoRow.style.display = 'flex';
                porcentajeRow.style.display = 'flex';
            } else {
                carnetField.style.display = 'none';
                tipoRow.style.display = 'none';
                porcentajeRow.style.display = 'none';
                
                // Limpiar valores cuando se ocultan
                document.querySelector('select[name="tiene_carnet_conadis"]').value = '';
                document.querySelector('select[name="tipo_discapacidad"]').value = '';
                document.querySelector('input[name="tipo_discapacidad_otra"]').value = '';
                document.querySelector('select[name="porcentaje_discapacidad"]').value = '';
                
                // Ocultar campo "otra" también
                document.getElementById('tipo_discapacidad_otra_field').style.display = 'none';
            }
        }
        
        function toggleTipoDiscapacidadOtra() {
            var tipoDiscapacidad = document.querySelector('select[name="tipo_discapacidad"]').value;
            var otraField = document.getElementById('tipo_discapacidad_otra_field');
            var otraInput = document.querySelector('input[name="tipo_discapacidad_otra"]');
            
            if (tipoDiscapacidad === 'otra') {
                otraField.style.display = 'block';
                otraInput.required = true;
            } else {
                otraField.style.display = 'none';
                otraInput.required = false;
                otraInput.value = '';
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
    </script>
</body>
</html>