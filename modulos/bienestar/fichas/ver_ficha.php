<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if (!isset($_GET['id'])) {
    header('Location: admin.php');
    exit;
}

$ficha_id = $_GET['id'];

// Obtener detalles de la ficha
$sql = "SELECT f.*, 
        u.nombre_usuario, u.cedula,
        c.nombre_usuario as creador,
        m.nombre_usuario as modificador
        FROM fichas_estudiantes f
        INNER JOIN usuarios u ON f.estudiante_id = u.id
        LEFT JOIN usuarios c ON f.created_by = c.id
        LEFT JOIN usuarios m ON f.updated_by = m.id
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
    <title>Ver Ficha Estudiantil - SGI</title>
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
                    <h1>Ficha Estudiantil</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="admin.php" class="btn btn-secondary me-2">Volver</a>
                        <a href="editar_ficha.php?id=<?php echo $ficha_id; ?>" class="btn btn-warning">Editar</a>
                    </div>
                </div>

                <!-- Información del estudiante -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h4>Información del Estudiante</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Apellidos:</strong> <?php echo htmlspecialchars($ficha['apellidos'] ?? 'No especificado'); ?></p>
                                <p><strong>Nombres:</strong> <?php echo htmlspecialchars($ficha['nombres'] ?? 'No especificado'); ?></p>
                                <p><strong>Tipo de Documento:</strong> 
                                    <?php 
                                    $tipo_doc_labels = [
                                        'cedula' => 'Cédula',
                                        'pasaporte' => 'Pasaporte'
                                    ];
                                    echo $tipo_doc_labels[$ficha['tipo_documento']] ?? 'No especificado';
                                    ?>
                                </p>
                                <p><strong>Número de Identificación:</strong> <?php echo htmlspecialchars($ficha['numero_identificacion'] ?? 'No especificado'); ?></p>
                                <p><strong>Sexo:</strong> 
                                    <?php 
                                    $sexo_labels = [
                                        'masculino' => 'Masculino',
                                        'femenino' => 'Femenino'
                                    ];
                                    echo $sexo_labels[$ficha['sexo']] ?? 'No especificado';
                                    ?>
                                </p>
                                <p><strong>Nacionalidad:</strong> <?php echo htmlspecialchars($ficha['nacionalidad'] ?? 'No especificado'); ?></p>
                                <p><strong>Etnia:</strong> 
                                    <?php 
                                    $etnia_labels = [
                                        'afroamericano' => 'Afroamericano',
                                        'negro' => 'Negro',
                                        'mulato' => 'Mulato',
                                        'indigena' => 'Indígena',
                                        'montubio' => 'Montubio',
                                        'mestizo' => 'Mestizo',
                                        'blanco' => 'Blanco',
                                        'otra' => 'Otra'
                                    ];
                                    if (isset($ficha['etnia'])) {
                                        if ($ficha['etnia'] == 'otra' && !empty($ficha['etnia_otra'])) {
                                            echo 'Otra: ' . htmlspecialchars($ficha['etnia_otra']);
                                        } else {
                                            echo $etnia_labels[$ficha['etnia']] ?? 'No especificado';
                                        }
                                    } else {
                                        echo 'No especificado';
                                    }
                                    ?>
                                </p>
                                <p><strong>Tipo de Sangre:</strong> <?php echo htmlspecialchars($ficha['tipo_sangre'] ?? 'No especificado'); ?></p>
                                <p><strong>Fecha de Nacimiento:</strong> <?php echo $ficha['fecha_nacimiento']; ?></p>
                                <p><strong>Lugar de Nacimiento:</strong> <?php echo htmlspecialchars($ficha['lugar_nacimiento']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Estado Civil:</strong> 
                                    <?php 
                                    $estado_civil_labels = [
                                        'soltero' => 'Soltero',
                                        'casado' => 'Casado',
                                        'viudo' => 'Viudo',
                                        'divorciado' => 'Divorciado',
                                        'union_de_hecho' => 'Unión de Hecho'
                                    ];
                                    echo $estado_civil_labels[$ficha['estado_civil']] ?? ucfirst($ficha['estado_civil']);
                                    ?>
                                </p>
                                <p><strong>Dirección:</strong> <?php echo htmlspecialchars($ficha['direccion_residencia']); ?></p>
                                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($ficha['telefono']); ?></p>
                                <p><strong>Email Personal:</strong> <?php echo htmlspecialchars($ficha['email_personal']); ?></p>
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
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Campus/Extensión:</strong> 
                                    <?php 
                                    $campus_labels = [
                                        'campus_cuenca' => 'Campus Cuenca',
                                        'campus_gualaceo' => 'Campus Gualaceo',
                                        'extension_giron' => 'Extensión Girón',
                                        'extension_santa_isabel' => 'Extensión Santa Isabel'
                                    ];
                                    echo $campus_labels[$ficha['campus_extension']] ?? $ficha['campus_extension'];
                                    ?>
                                </p>
                                <p><strong>Carrera:</strong> 
                                    <?php 
                                    $carrera_labels = [
                                        'administracion' => 'Administración',
                                        'contabilidad_asesoria_tributaria' => 'Contabilidad y Asesoría Tributaria',
                                        'marketing_digital_comercio_electronico' => 'Marketing Digital y Comercio Electrónico',
                                        'desarrollo_software' => 'Desarrollo de Software',
                                        'produccion_conduccion_radio' => 'Producción y Conducción de Radio',
                                        'enfermeria' => 'Enfermería'
                                    ];
                                    echo $carrera_labels[$ficha['carrera']] ?? $ficha['carrera'];
                                    ?>
                                </p>
                                <p><strong>Modalidad de Estudio:</strong> 
                                    <?php 
                                    $modalidad_labels = [
                                        'presencial' => 'Presencial',
                                        'online' => 'Online',
                                        'hibrida' => 'Híbrida'
                                    ];
                                    echo $modalidad_labels[$ficha['modalidad_estudio']] ?? ($ficha['modalidad_estudio'] ?? 'No especificado');
                                    ?>
                                </p>
                                <p><strong>Programa Académico:</strong> <?php echo htmlspecialchars($ficha['programa_academico']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Semestre:</strong> <?php echo $ficha['semestre']; ?></p>
                                <p><strong>Promedio Actual:</strong> <?php echo number_format($ficha['promedio_actual'], 2); ?></p>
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
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Estrato:</strong> <?php echo $ficha['estrato']; ?></p>
                                <p><strong>Ocupación:</strong> <?php echo htmlspecialchars($ficha['ocupacion']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Personas Dependientes:</strong> <?php echo $ficha['personas_dependientes']; ?></p>
                                <p><strong>Ingreso Mensual:</strong> $<?php echo number_format($ficha['ingreso_mensual'], 2); ?></p>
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
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>EPS:</strong> <?php echo htmlspecialchars($ficha['eps']); ?></p>
                                <p><strong>Grupo Sanguíneo:</strong> <?php echo htmlspecialchars($ficha['grupo_sanguineo']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Alergias:</strong> <?php echo nl2br(htmlspecialchars($ficha['alergias'])); ?></p>
                                <p><strong>Medicamentos Actuales:</strong> <?php echo nl2br(htmlspecialchars($ficha['medicamentos_actuales'])); ?></p>
                                <p><strong>Enfermedades Crónicas:</strong> <?php echo nl2br(htmlspecialchars($ficha['enfermedades_cronicas'])); ?></p>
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
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Nombre:</strong> <?php echo htmlspecialchars($ficha['nombre_contacto_emergencia']); ?></p>
                                <p><strong>Parentesco:</strong> <?php echo htmlspecialchars($ficha['parentesco_contacto']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($ficha['telefono_contacto']); ?></p>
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
                        <p><strong>Actividades Extracurriculares:</strong></p>
                        <p><?php echo nl2br(htmlspecialchars($ficha['actividades_extracurriculares'])); ?></p>
                        
                        <p><strong>Intereses Personales:</strong></p>
                        <p><?php echo nl2br(htmlspecialchars($ficha['intereses_personales'])); ?></p>
                        
                        <p><strong>Observaciones:</strong></p>
                        <p><?php echo nl2br(htmlspecialchars($ficha['observaciones'])); ?></p>
                    </div>
                </div>

                <!-- Información de registro -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h4>Información de Registro</h4>
                    </div>
                    <div class="card-body">
                        <p><strong>Estado:</strong> 
                            <span class="badge bg-<?php echo $ficha['estado'] === 'activo' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($ficha['estado']); ?>
                            </span>
                        </p>
                        <p><strong>Fecha de Creación:</strong> <?php echo $ficha['fecha_creacion']; ?></p>
                        <p><strong>Última Actualización:</strong> <?php echo $ficha['ultima_actualizacion']; ?></p>
                        <p><strong>Creado por:</strong> <?php echo htmlspecialchars($ficha['creador']); ?></p>
                        <p><strong>Última modificación por:</strong> <?php echo htmlspecialchars($ficha['modificador']); ?></p>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>