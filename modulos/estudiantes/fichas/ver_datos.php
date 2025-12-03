<?php
require_once '../check_session.php';
require_once '../../../conexion.php';
require_once '../verificar_ficha.php';

// Verificar que el estudiante tenga ficha socioeconómica
requiereFichaSocioeconomica($_SESSION['id'], $conex, true);

// Obtener la información de la ficha del estudiante actual
$estudiante_id = $_SESSION['id'];
$query = "SELECT * FROM fichas_estudiantes WHERE estudiante_id = ? AND estado = 'activo' ORDER BY fecha_creacion DESC LIMIT 1";
$stmt = mysqli_prepare($conex, $query);
mysqli_stmt_bind_param($stmt, "i", $estudiante_id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$ficha = mysqli_fetch_assoc($resultado);

// Obtener información del usuario
$query_usuario = "SELECT nombre_usuario FROM usuarios WHERE id = ?";
$stmt_usuario = mysqli_prepare($conex, $query_usuario);
mysqli_stmt_bind_param($stmt_usuario, "i", $estudiante_id);
mysqli_stmt_execute($stmt_usuario);
$resultado_usuario = mysqli_stmt_get_result($stmt_usuario);
$usuario = mysqli_fetch_assoc($resultado_usuario);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Ficha Socioeconómica - SIG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../../css/superadmin.css" rel="stylesheet">
    <style>
        .info-card {
            border-left: 4px solid #007bff;
            margin-bottom: 20px;
        }
        .info-label {
            font-weight: bold;
            color: #495057;
        }
        .info-value {
            color: #212529;
        }
        .section-title {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../../../assets/logo_inan.jpg" alt="INAN Logo" class="navbar-logo">
                SIG - Mi Ficha Socioeconómica
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../dashboard.php">Volver al Menú</a>
                <a class="nav-link" href="actualizar.php">Actualizar Datos</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">Mi Ficha Socioeconómica</h1>
                
                <?php if ($ficha): ?>
                    <!-- Información Personal -->
                    <div class="section-title">
                        <h3 class="mb-0"><i class="fas fa-user"></i> Información Personal</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Usuario:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($usuario['nombre_usuario'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Apellidos:</div>
                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['apellidos'] ?? 'No especificado'); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Nombres:</div>
                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['nombres'] ?? 'No especificado'); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Tipo de Documento:</div>
                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['tipo_documento'] ?? 'No especificado'); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Número de Identificación:</div>
                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['numero_identificacion'] ?? 'No especificado'); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Sexo:</div>
                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['sexo'] ?? 'No especificado'); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Email Personal:</div>
                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['email_personal'] ?? 'No especificado'); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Email Institucional:</div>
                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['email_institucional'] ?? 'No especificado'); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Fecha de Nacimiento:</div>
                        <div class="col-sm-6 info-value"><?php echo $ficha['fecha_nacimiento'] ? date('d/m/Y', strtotime($ficha['fecha_nacimiento'])) : 'No especificado'; ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Lugar de Nacimiento:</div>
                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['lugar_nacimiento'] ?? 'No especificado'); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-6 info-label">Estado Civil:</div>
                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['estado_civil'] ?? 'No especificado')); ?></div>
                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Provincia:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['provincia'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Cantón:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['canton'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Dirección:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['direccion_residencia'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Teléfono:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['telefono'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Celular:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['celular'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información Académica -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-graduation-cap"></i> Información Académica</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Programa Académico:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['programa_academico'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Campus/Extensión:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['campus_extension'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Carrera:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['carrera'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Modalidad de Estudio:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['modalidad_estudio'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Semestre:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['semestre'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Promedio Actual:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['promedio_actual'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información Socioeconómica -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-chart-line"></i> Información Socioeconómica</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Estrato:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['estrato'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Ocupación:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['ocupacion'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Personas Dependientes:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['personas_dependientes'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Ingreso Mensual:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['ingreso_mensual'] ?? 0, 2); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Salud -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-heartbeat"></i> Información de Salud</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">EPS:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['eps'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Grupo Sanguíneo:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['tipo_sangre'] ?? $ficha['grupo_sanguineo'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Alergias:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['alergias'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Medicamentos Actuales:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['medicamentos_actuales'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Enfermedades Crónicas:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['enfermedades_cronicas'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Discapacidad -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-wheelchair"></i> Información de Discapacidad</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tiene Discapacidad:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['tiene_discapacidad'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tiene Carnet CONADIS:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['tiene_carnet_conadis'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tipo de Discapacidad:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['tipo_discapacidad'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tipo Discapacidad (Otra):</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['tipo_discapacidad_otra'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Porcentaje de Discapacidad:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['porcentaje_discapacidad'] ?? 'No especificado')); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contacto de Emergencia -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-phone-alt"></i> Contacto de Emergencia</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Nombre:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['nombre_contacto_emergencia'] ?? $ficha['contacto_emergencia_nombres'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Parentesco:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['parentesco_contacto'] ?? $ficha['contacto_emergencia_parentesco'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Teléfono:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['telefono_contacto'] ?? $ficha['contacto_emergencia_telefono'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Celular:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['contacto_emergencia_celular'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Email:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['contacto_emergencia_email'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información Educativa Secundaria -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-school"></i> Información Educativa Secundaria</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Nombre del Colegio:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['colegio_nombre'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tipo de Colegio:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['colegio_tipo'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Ubicación del Colegio:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['colegio_ubicacion'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Parroquia/Zona:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['colegio_parroquia_zona'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Año de Graduación:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['colegio_anio_graduacion'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Otra Carrera en Instituto:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['otra_carrera_instituto'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Nombre Otra Carrera:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['otra_carrera_nombre'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Dificultades de Aprendizaje:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['dificultades_aprendizaje'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Financiamiento de Carrera:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['financiamiento_carrera'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Institución Crédito Educativo:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['credito_educativo_institucion'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Vivienda -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-home"></i> Información de Vivienda</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tenencia de Vivienda:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['tenencia_vivienda'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tipo de Vivienda:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['tipo_vivienda'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Material de Vivienda:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst($ficha['material_vivienda'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Estructura Física:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['estructura_fisica'] ?? 'No especificado')); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Servicios Básicos:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['servicios_basicos'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Descripción de Vivienda:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['descripcion_vivienda'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Número de Baños:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['numero_banios'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Número de Dormitorios:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['numero_dormitorios'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información Laboral -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-briefcase"></i> Información Laboral</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tiene Trabajo:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['tiene_trabajo'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Sector de Trabajo:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['sector_trabajo'] ?? 'No especificado')); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Lugar de Trabajo:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['lugar_trabajo'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Teléfono de Empresa:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['telefono_empresa'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información Familiar -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-users"></i> Información Familiar</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Información del Padre</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Nombres:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['padre_nombres'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Identificación:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['padre_identificacion'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Edad:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['padre_edad'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Estado Civil:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['padre_estado_civil'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Observación:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['padre_observacion'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Nivel de Formación:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['padre_nivel_formacion'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Ocupación:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['padre_ocupacion'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Información de la Madre</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Nombres:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['madre_nombres'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Identificación:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['madre_identificacion'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Edad:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['madre_edad'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Estado Civil:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['madre_estado_civil'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Observación:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['madre_observacion'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Nivel de Formación:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['madre_nivel_formacion'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Ocupación:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['madre_ocupacion'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Es Jefe de Familia:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['madre_es_jefe_familia'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Fecha Nacimiento Jefe Familia:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['fecha_nacimiento_jefe_familia'] ? date('d/m/Y', strtotime($ficha['fecha_nacimiento_jefe_familia'])) : 'No especificado'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información Financiera -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-dollar-sign"></i> Información Financiera</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Ingresos</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Salarios:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['ingresos_salarios'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Independiente:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['ingresos_independiente'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Pensiones:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['ingresos_pensiones'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Rentas:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['ingresos_rentas'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Otros Ingresos:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['otros_ingresos'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label"><strong>Total Ingresos:</strong></div>
                                        <div class="col-sm-6 info-value"><strong>$<?php echo number_format($ficha['total_ingresos'] ?? 0, 2); ?></strong></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Egresos</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">IESS:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['egresos_iess'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Predial:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['egresos_predial'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Alimentación:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['egresos_alimentacion'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Servicios:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['egresos_servicios'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Vivienda:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['egresos_vivienda'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Artículos de Aseo:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['egresos_articulos_aseo'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Vestuario:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['egresos_vestuario'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label"><strong>Total Egresos:</strong></div>
                                        <div class="col-sm-6 info-value"><strong>$<?php echo number_format($ficha['total_egresos'] ?? 0, 2); ?></strong></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label"><strong>Dinero Disponible:</strong></div>
                                        <div class="col-sm-6 info-value"><strong>$<?php echo number_format($ficha['dinero_disponible'] ?? 0, 2); ?></strong></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Salud Familiar -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-heartbeat"></i> Información de Salud Familiar</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Servicios Médicos y Vacunación</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Servicios Médicos:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['servicios_medicos'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Frecuencia Visita Médica:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['frecuencia_visita_medica'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Vacuna COVID (6 meses):</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['vacuna_covid_6_meses'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Marca Vacuna COVID:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['marca_vacuna_covid'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">COVID Diagnóstico (3 meses):</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['covid_diagnostico_3_meses'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Embarazo y Condiciones Especiales</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Está Embarazada:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['esta_embarazada'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Semanas de Embarazo:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['semanas_embarazo'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Control Prenatal:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['control_prenatal'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Riesgo Embarazo:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['riesgo_embarazo'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Alérgico a Medicamento:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['alergico_medicamento'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Diagnósticos y Tratamientos</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Diagnóstico Enfermedad:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['diagnostico_enfermedad'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Afectaciones Mentales:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['afectaciones_mentales'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tratamiento Psicológico:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['tratamiento_psicologico'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tratamiento Psiquiátrico:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['tratamiento_psiquiatrico'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tratamiento Neurológico:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['tratamiento_neurologico'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Otros</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Pérdida Familiar Pandemia:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['perdida_familiar_pandemia'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Medio de Transporte:</div>
                                        <div class="col-sm-6 info-value"><?php echo ucfirst(str_replace('_', ' ', $ficha['medio_transporte'] ?? 'No especificado')); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Bienes Familiares -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-home"></i> Información de Bienes Familiares</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Propiedades</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Propiedades No Renteras:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['num_propiedades_no_renteras'] ?? '0'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Propiedades Vacacionales:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['num_propiedades_vacacionales'] ?? '0'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Propiedades Renteras:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['num_propiedades_renteras'] ?? '0'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-header">
                                    <h5 class="mb-0">Vehículos y Servicios</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Vehículos Familiares:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['num_vehiculos_familiares'] ?? '0'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Valor Avalúo Vehículos:</div>
                                        <div class="col-sm-6 info-value">$<?php echo number_format($ficha['valor_avaluo_vehiculos'] ?? 0, 2); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Líneas Telefónicas:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['num_lineas_telefonicas'] ?? '0'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tiene TV Cable:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['tiene_tv_cable'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Tiene Internet:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['tiene_internet'] ? 'Sí' : 'No'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información Adicional -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-info-circle"></i> Información Adicional</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-sm-3 info-label">Actividades Extracurriculares:</div>
                                        <div class="col-sm-9 info-value"><?php echo nl2br(htmlspecialchars($ficha['actividades_extracurriculares'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-sm-3 info-label">Intereses Personales:</div>
                                        <div class="col-sm-9 info-value"><?php echo nl2br(htmlspecialchars($ficha['intereses_personales'] ?? 'No especificado')); ?></div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-sm-3 info-label">Observaciones:</div>
                                        <div class="col-sm-9 info-value"><?php echo nl2br(htmlspecialchars($ficha['observaciones'] ?? 'No especificado')); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Registro -->
                    <div class="section-title mt-4">
                        <h3 class="mb-0"><i class="fas fa-calendar"></i> Información de Registro</h3>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Fecha de Creación:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['fecha_creacion'] ? date('d/m/Y H:i', strtotime($ficha['fecha_creacion'])) : 'No especificado'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Última Actualización:</div>
                                        <div class="col-sm-6 info-value"><?php echo $ficha['ultima_actualizacion'] ? date('d/m/Y H:i', strtotime($ficha['ultima_actualizacion'])) : 'No especificado'; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Estado:</div>
                                        <div class="col-sm-6 info-value">
                                            <span class="badge bg-<?php echo $ficha['estado'] == 'activo' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($ficha['estado'] ?? 'No especificado'); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card info-card">
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">ID de Ficha:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['id'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">ID de Estudiante:</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['estudiante_id'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Creado por (ID):</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['created_by'] ?? 'No especificado'); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6 info-label">Actualizado por (ID):</div>
                                        <div class="col-sm-6 info-value"><?php echo htmlspecialchars($ficha['updated_by'] ?? 'No especificado'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 text-center">
                        <a href="../dashboard.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-arrow-left"></i> Volver al Dashboard
                        </a>
                    </div>

                <?php else: ?>
                    <div class="alert alert-warning">
                        <h4>No se encontró información de ficha socioeconómica</h4>
                        <p>Parece que aún no has completado tu ficha socioeconómica.</p>
                        <a href="completar_obligatorio.php" class="btn btn-primary">Completar Ficha</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/your-fontawesome-kit.js" crossorigin="anonymous"></script>
</body>
</html>