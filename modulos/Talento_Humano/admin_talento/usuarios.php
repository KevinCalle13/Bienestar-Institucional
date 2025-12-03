<?php
// Verificar sesión
require_once '../check_session.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - Sistema de Gestión y Administración</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/matrices.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <a href="index.php">
                <img src="images/logoinan.png" alt="Logo INAN" class="logo">
            </a>
            <h1>Sistema de Gestión y Administración - Talento Humano</h1>
        </div>
        <nav>
            <div class="menu-icon">
                <i class="fas fa-bars"></i>
            </div>
            <ul class="menu">
                <li><a href="usuarios.php" class="active">USUARIOS</a></li>
                <li><a href="perfiles.php">PERFILES</a></li>
                <li><a href="sucursales.php">SUCURSALES</a></li>
                <li><a href="contratos_nuevo.php">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="evaluacion_docente.php">EVALUACION DOCENTE</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="selector-container fade-in">
            <h3>Seleccione Sucursal</h3>
            <select id="sucursal" name="id_sucursal" class="form-control">
                <option value="">Seleccione una sucursal</option>
                <?php
                // Incluir archivo de configuración de base de datos
                require_once 'config/db.php';
                
                // Conectar a la base de datos
                $conexion = conectarDB();
                
                // Consultar todas las sucursales
                $sql = "SELECT id_sucursal, nombre FROM sucursal ORDER BY nombre";
                $resultado = $conexion->query($sql);
                
                // Si hay resultados, mostrar opciones
                if ($resultado && $resultado->num_rows > 0) {
                    while ($fila = $resultado->fetch_assoc()) {
                        echo "<option value=\"" . $fila['id_sucursal'] . "\">" . $fila['nombre'] . "</option>";
                    }
                }
                ?>
            </select>
            
            <h3>Seleccione Area</h3>
            <select id="area" name="id_area" class="form-control" disabled>
                <option value="">Seleccione un area</option>
                <!-- Las opciones se cargarán dinámicamente con JavaScript -->
            </select>
        </div>
        
        <!-- Formulario para Administración -->
        <div id="form-administracion" class="form-container" style="display: none;">
            <div class="form-header">
                <h2>Registro de Usuario - Administración</h2>
            </div>
            <form id="admin-form" method="post" action="procesar_usuario.php" enctype="multipart/form-data">
                <input type="hidden" name="id_sucursal" id="admin-id-sucursal">
                <input type="hidden" name="id_area" id="admin-id-area">
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-numero" class="required">N°</label>
                            <input type="text" id="admin-numero" name="numero" required readonly placeholder="#">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-primer-nombre" class="required">PRIMER NOMBRE</label>
                            <input type="text" id="admin-primer-nombre" name="primer_nombre" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-primer-apellido" class="required">PRIMER APELLIDO</label>
                            <input type="text" id="admin-primer-apellido" name="primer_apellido" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-segundo-nombre">SEGUNDO NOMBRE</label>
                            <input type="text" id="admin-segundo-nombre" name="segundo_nombre">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-segundo-apellido">SEGUNDO APELLIDO</label>
                            <input type="text" id="admin-segundo-apellido" name="segundo_apellido">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio vacío para mantener el diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-ci-pass" class="required">CI/PASS</label>
                            <input type="text" id="admin-ci-pass" name="ci_pass" required>
                            <div id="admin-ci-pass-error" class="error-message" style="display: none; color: red; font-size: 0.8rem; margin-top: 5px;"></div>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-num-contrato" class="required">NÚMERO DE CONTRATO DE ACUERDO AL MINISTERIO DE TRABAJO</label>
                            <input type="text" id="admin-num-contrato" name="num_contrato" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-fecha-contrato" class="required">TIPO CONTRATO</label>
                            <select id="admin-fecha-contrato" name="fecha_contrato_tipo" required>
                                <option value="">Seleccione una opción</option>
                                <option value="Indefinido">Indefinido</option>
                                <option value="Terminado (No labora)" disabled>Terminado (No labora)</option>
                                <option value="Facturación">Facturación</option>
                                <option value="Ocasional">Ocasional</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div id="admin-fecha-inicio-indefinido" class="form-row" style="display: none !important;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-fecha-inicio-contrato" class="required">FECHA DE INICIO DE CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="admin-fecha-inicio-contrato" name="fecha_inicio_contrato" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <input type="hidden" name="fecha_contrato" id="admin-fecha-contrato-hidden">
                
                <div id="admin-fechas-especificas" class="form-row" style="display: none;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-fecha-inicio-especifica" class="required">FECHA INICIO DE CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="admin-fecha-inicio-especifica" name="fecha_inicio_especifica" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-fecha-fin-especifica" class="required">FECHA FINALIZACIÓN DEL CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="admin-fecha-fin-especifica" name="fecha_fin_especifica" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-relacion-iess" class="required">RELACIÓN CON EL IESS</label>
                            <select id="admin-relacion-iess" name="relacion_iess" required>
                                <option value="">Seleccione una opción</option>
                                <option value="De dependencia">De dependencia</option>
                                <option value="Sin relacion de dependencia">Sin relación de dependencia</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-actividad" class="required">ACTIVIDAD</label>
                            <input type="text" id="admin-actividad" name="actividad" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-actividad-sectorial" class="required">ACTIVIDAD SECTORIAL</label>
                            <input type="text" id="admin-actividad-sectorial" name="actividad_sectorial" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-tiempo-dedicacion" class="required">TIEMPO DE DEDICACIÓN</label>
                            <select id="admin-tiempo-dedicacion" name="tiempo_dedicacion" required>
                                <option value="">Seleccione una opción</option>
                                <option value="Tiempo Completo">Tiempo Completo</option>
                                <option value="Medio Tiempo">Medio Tiempo</option>
                                <option value="Tiempo Parcial">Tiempo Parcial</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-cargos" class="required">CARGOS</label>
                            <div class="cargos-container">
                                <select id="admin-cargos" name="cargos[]" multiple class="form-control cargos-select" required>
                                    <!-- Las opciones se cargarán dinámicamente -->
                                </select>
                                <small style="color: #666; font-size: 0.8rem;">Mantenga presionado Ctrl (Cmd en Mac) para seleccionar múltiples cargos</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-fecha-nacimiento" class="required">FECHA DE NACIMIENTO</label>
                            <div class="date-input">
                                <input type="text" id="admin-fecha-nacimiento" name="fecha_nacimiento" class="datepicker" required>
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-estado-civil" class="required">ESTADO CIVIL</label>
                            <select id="admin-estado-civil" name="estado_civil" required>
                                <option value="">Seleccione</option>
                                <option value="Casado(a)">Casado(a)</option>
                                <option value="Divorciado(a)">Divorciado(a)</option>
                                <option value="Soltero(a)">Soltero(a)</option>
                                <option value="Viudo(a)">Viudo(a)</option>
                                <option value="Union Libre">Unión Libre</option>
                                <option value="Union de hecho">Unión de hecho</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-nacionalidad" class="required">NACIONALIDAD</label>
                            <select id="admin-nacionalidad" name="nacionalidad" required>
                                <option value="">Seleccione una opción</option>
                                <option value="Ecuatoriano">Ecuatoriano</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-provincia" class="required">PROVINCIA</label>
                            <select id="admin-provincia" name="provincia" required>
                                <option value="">Seleccione una provincia</option>
                                <option value="Azuay">Azuay</option>
                                <option value="Bolívar">Bolívar</option>
                                <option value="Cañar">Cañar</option>
                                <option value="Carchi">Carchi</option>
                                <option value="Chimborazo">Chimborazo</option>
                                <option value="Cotopaxi">Cotopaxi</option>
                                <option value="El Oro">El Oro</option>
                                <option value="Esmeraldas">Esmeraldas</option>
                                <option value="Galápagos">Galápagos</option>
                                <option value="Guayas">Guayas</option>
                                <option value="Imbabura">Imbabura</option>
                                <option value="Loja">Loja</option>
                                <option value="Los Ríos">Los Ríos</option>
                                <option value="Manabí">Manabí</option>
                                <option value="Morona Santiago">Morona Santiago</option>
                                <option value="Napo">Napo</option>
                                <option value="Orellana">Orellana</option>
                                <option value="Pastaza">Pastaza</option>
                                <option value="Pichincha">Pichincha</option>
                                <option value="Santa Elena">Santa Elena</option>
                                <option value="Santo Domingo de los Tsáchilas">Santo Domingo de los Tsáchilas</option>
                                <option value="Sucumbíos">Sucumbíos</option>
                                <option value="Tungurahua">Tungurahua</option>
                                <option value="Zamora Chinchipe">Zamora Chinchipe</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Campos adicionales para nacionalidad "Otro" -->
                <div id="admin-nacionalidad-otro" class="form-row" style="display: none;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-nacionalidad-manual" class="required">NACIONALIDAD (Manual)</label>
                            <input type="text" id="admin-nacionalidad-manual" name="nacionalidad_manual">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-provincia-manual" class="required">PROVINCIA (Manual)</label>
                            <input type="text" id="admin-provincia-manual" name="provincia_manual">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-ciudad" class="required">CIUDAD</label>
                            <select id="admin-ciudad" name="ciudad" required disabled>
                                <option value="">Seleccione una ciudad</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-direccion" class="required">DIRECCIÓN</label>
                            <input type="text" id="admin-direccion" name="direccion" required>
                        </div>
                    </div>
                </div>
                
                <!-- Campo adicional para ciudad manual -->
                <div id="admin-ciudad-manual-row" class="form-row" style="display: none;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-ciudad-manual" class="required">CIUDAD (Manual)</label>
                            <input type="text" id="admin-ciudad-manual" name="ciudad_manual">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-telefono-fijo">TELÉFONO FIJO</label>
                            <input type="text" id="admin-telefono-fijo" name="telefono_fijo">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-celular" class="required">CELULAR</label>
                            <input type="text" id="admin-celular" name="celular" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-correo" class="required">CORREO ELECTRÓNICO</label>
                            <input type="email" id="admin-correo" name="correo_electronico" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-tercer-nivel">TERCER NIVEL</label>
                            <input type="text" id="admin-tercer-nivel" name="tercer_nivel">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-tecnologado">TECNOLOGADO</label>
                            <input type="text" id="admin-tecnologado" name="tecnologado">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-maestria">MAESTRÍA</label>
                            <input type="text" id="admin-maestria" name="maestria">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-doctorado">DOCTORADO</label>
                            <input type="text" id="admin-doctorado" name="doctorado">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-discapacidad" class="required">DISCAPACIDAD</label>
                            <select id="admin-discapacidad" name="discapacidad" required>
                                <option value="">Seleccione</option>
                                <option value="SI">SI</option>
                                <option value="NO">NO</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-porcentaje-discapacidad">PORCENTAJE DE DISCAPACIDAD</label>
                            <div class="percentage-input">
                                <input type="number" id="admin-porcentaje-discapacidad" name="porcentaje_discapacidad" min="1" max="100" disabled>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-tipo-discapacidad">TIPO DE DISCAPACIDAD</label>
                            <select id="admin-tipo-discapacidad" name="tipo_discapacidad" disabled>
                                <option value="No aplica">No aplica</option>
                                <option value="Sordera Profunda">Sordera Profunda</option>
                                <option value="Hipoacusia">Hipoacusia</option>
                                <option value="Ceguera">Ceguera</option>
                                <option value="Baja Vision">Baja Visión</option>
                                <option value="Sordoceguera">Sordoceguera</option>
                                <option value="Discapacidad Intelectual">Discapacidad Intelectual</option>
                                <option value="Discapacidad Psicosocial">Discapacidad Psicosocial</option>
                                <option value="Discapacidad Multiple">Discapacidad Múltiple</option>
                                <option value="Discapacidad Fisica o Motora">Discapacidad Física o Motora</option>
                                <option value="Paralisis Cerebral">Parálisis Cerebral</option>
                                <option value="Lecion Neuromuscular">Lesión Neuromuscular</option>
                                <option value="Deficiencia Cognitiva">Deficiencia Cognitiva</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-numero-conadis">NÚMERO CONADIS</label>
                            <input type="text" id="admin-numero-conadis" name="numero_conadis" disabled>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-sueldo">SUELDO</label>
                            <input type="number" id="admin-sueldo" name="sueldo" step="0.01" min="0" placeholder="Ingrese el sueldo">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-periodo-academico">PERIODO ACADÉMICO</label>
                            <input type="text" id="admin-periodo-academico" name="periodo_academico" placeholder="Ej: 2024-2025">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-ubicacion-trabajo">UBICACIÓN (Donde trabaja)</label>
                            <input type="text" id="admin-ubicacion-trabajo" name="ubicacion_trabajo" placeholder="Ej: Oficina Central, Sucursal Norte">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-foto-perfil">FOTO DE PERFIL (Opcional)</label>
                            <input type="file" id="admin-foto-perfil" name="foto_perfil" accept="image/*">
                            <small style="color: #666; font-size: 0.8rem;">Formatos: JPG, PNG, GIF. Tamaño máximo: 2MB</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="admin-contrasena" class="required">CONTRASEÑA</label>
                            <input type="password" id="admin-contrasena" name="contrasena" required placeholder="Ingrese la contraseña">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <button type="submit" class="btn">Guardar</button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Formulario para Docentes -->
        <div id="form-docentes" class="form-container" style="display: none;">
            <div class="form-header">
                <h2>Registro de Usuario - Docentes</h2>
            </div>
            <form id="docentes-form" method="post" action="procesar_usuario.php" enctype="multipart/form-data">
                <input type="hidden" name="id_sucursal" id="docentes-id-sucursal">
                <input type="hidden" name="id_area" id="docentes-id-area">
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-numero" class="required">N°</label>
                            <input type="text" id="docentes-numero" name="numero" required readonly placeholder="#">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-primer-nombre" class="required">PRIMER NOMBRE</label>
                            <input type="text" id="docentes-primer-nombre" name="primer_nombre" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-primer-apellido" class="required">PRIMER APELLIDO</label>
                            <input type="text" id="docentes-primer-apellido" name="primer_apellido" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-segundo-nombre">SEGUNDO NOMBRE</label>
                            <input type="text" id="docentes-segundo-nombre" name="segundo_nombre">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-segundo-apellido">SEGUNDO APELLIDO</label>
                            <input type="text" id="docentes-segundo-apellido" name="segundo_apellido">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-ci-pass" class="required">CI/PASS</label>
                            <input type="text" id="docentes-ci-pass" name="ci_pass" required>
                            <div id="docentes-ci-pass-error" class="error-message" style="display: none; color: red; font-size: 0.8rem; margin-top: 5px;"></div>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-num-contrato" class="required">NÚMERO DE CONTRATO DE ACUERDO AL MINISTERIO DE TRABAJO</label>
                            <input type="text" id="docentes-num-contrato" name="num_contrato" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-fecha-contrato" class="required">TIPO CONTRATO</label>
                            <select id="docentes-fecha-contrato" name="fecha_contrato_tipo" required>
                                <option value="">Seleccione una opción</option>
                                <option value="Indefinido">Indefinido</option>
                                <option value="Terminado (No labora)" disabled>Terminado (No labora)</option>
                                <option value="Facturación">Facturación</option>
                                <option value="Ocasional">Ocasional</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div id="docentes-fecha-inicio-indefinido" class="form-row" style="display: none !important;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-fecha-inicio-contrato" class="required">FECHA DE INICIO DE CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="docentes-fecha-inicio-contrato" name="fecha_inicio_contrato" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <input type="hidden" name="fecha_contrato" id="docentes-fecha-contrato-hidden">
                
                <div id="docentes-fechas-especificas" class="form-row" style="display: none;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-fecha-inicio-especifica" class="required">FECHA INICIO DE CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="docentes-fecha-inicio-especifica" name="fecha_inicio_especifica" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-fecha-fin-especifica" class="required">FECHA FINALIZACIÓN DEL CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="docentes-fecha-fin-especifica" name="fecha_fin_especifica" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-relacion-iess" class="required">RELACIÓN CON EL IESS</label>
                            <select id="docentes-relacion-iess" name="relacion_iess" required>
                                <option value="">Seleccione</option>
                                <option value="De dependencia">De dependencia</option>
                                <option value="Sin relación de dependencia">Sin relación de dependencia</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-actividad" class="required">ACTIVIDAD</label>
                            <input type="text" id="docentes-actividad" name="actividad" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-actividad-sectorial" class="required">ACTIVIDAD SECTORIAL</label>
                            <input type="text" id="docentes-actividad-sectorial" name="actividad_sectorial" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-tiempo-dedicacion" class="required">TIEMPO DE DEDICACIÓN</label>
                            <select id="docentes-tiempo-dedicacion" name="tiempo_dedicacion" required>
                                <option value="">Seleccione</option>
                                <option value="Tiempo Completo">Tiempo Completo</option>
                                <option value="Medio Tiempo">Medio Tiempo</option>
                                <option value="Tiempo Parcial">Tiempo Parcial</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-cargos" class="required">CARGOS</label>
                            <select id="docentes-cargos" name="cargos[]" multiple required>
                                <!-- Las opciones se cargarán dinámicamente desde la base de datos -->
                            </select>
                            <small class="form-help">Mantenga presionado Ctrl (Cmd en Mac) para seleccionar múltiples cargos</small>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-fecha-nacimiento" class="required">FECHA DE NACIMIENTO</label>
                            <div class="date-input">
                                <input type="text" id="docentes-fecha-nacimiento" name="fecha_nacimiento" class="datepicker" required>
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-estado-civil" class="required">ESTADO CIVIL</label>
                            <select id="docentes-estado-civil" name="estado_civil" required>
                                <option value="">Seleccione</option>
                                <option value="Casado(a)">Casado(a)</option>
                                <option value="Divorciado(a)">Divorciado(a)</option>
                                <option value="Soltero(a)">Soltero(a)</option>
                                <option value="Viudo(a)">Viudo(a)</option>
                                <option value="Union Libre">Unión Libre</option>
                                <option value="Union de hecho">Unión de hecho</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-nacionalidad" class="required">NACIONALIDAD</label>
                            <select id="docentes-nacionalidad" name="nacionalidad" required>
                                <option value="">Seleccione una opción</option>
                                <option value="Ecuatoriano">Ecuatoriano</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-provincia" class="required">PROVINCIA</label>
                            <select id="docentes-provincia" name="provincia" required>
                                <option value="">Seleccione una provincia</option>
                                <option value="Azuay">Azuay</option>
                                <option value="Bolívar">Bolívar</option>
                                <option value="Cañar">Cañar</option>
                                <option value="Carchi">Carchi</option>
                                <option value="Chimborazo">Chimborazo</option>
                                <option value="Cotopaxi">Cotopaxi</option>
                                <option value="El Oro">El Oro</option>
                                <option value="Esmeraldas">Esmeraldas</option>
                                <option value="Galápagos">Galápagos</option>
                                <option value="Guayas">Guayas</option>
                                <option value="Imbabura">Imbabura</option>
                                <option value="Loja">Loja</option>
                                <option value="Los Ríos">Los Ríos</option>
                                <option value="Manabí">Manabí</option>
                                <option value="Morona Santiago">Morona Santiago</option>
                                <option value="Napo">Napo</option>
                                <option value="Orellana">Orellana</option>
                                <option value="Pastaza">Pastaza</option>
                                <option value="Pichincha">Pichincha</option>
                                <option value="Santa Elena">Santa Elena</option>
                                <option value="Santo Domingo de los Tsáchilas">Santo Domingo de los Tsáchilas</option>
                                <option value="Sucumbíos">Sucumbíos</option>
                                <option value="Tungurahua">Tungurahua</option>
                                <option value="Zamora Chinchipe">Zamora Chinchipe</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Campos adicionales para nacionalidad "Otro" -->
                <div id="docentes-nacionalidad-otro" class="form-row" style="display: none;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-nacionalidad-manual" class="required">NACIONALIDAD (Manual)</label>
                            <input type="text" id="docentes-nacionalidad-manual" name="nacionalidad_manual">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-provincia-manual" class="required">PROVINCIA (Manual)</label>
                            <input type="text" id="docentes-provincia-manual" name="provincia_manual">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-ciudad" class="required">CIUDAD</label>
                            <select id="docentes-ciudad" name="ciudad" required disabled>
                                <option value="">Seleccione una ciudad</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-direccion" class="required">DIRECCIÓN</label>
                            <input type="text" id="docentes-direccion" name="direccion" required>
                        </div>
                    </div>
                </div>
                
                <!-- Campo adicional para ciudad manual -->
                <div id="docentes-ciudad-manual-row" class="form-row" style="display: none;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-ciudad-manual" class="required">CIUDAD (Manual)</label>
                            <input type="text" id="docentes-ciudad-manual" name="ciudad_manual">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-telefono-fijo">TELÉFONO FIJO</label>
                            <input type="text" id="docentes-telefono-fijo" name="telefono_fijo">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-celular" class="required">CELULAR</label>
                            <input type="text" id="docentes-celular" name="celular" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-correo" class="required">CORREO ELECTRÓNICO</label>
                            <input type="email" id="docentes-correo" name="correo_electronico" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-tercer-nivel">TERCER NIVEL</label>
                            <input type="text" id="docentes-tercer-nivel" name="tercer_nivel">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-tecnologado">TECNOLOGADO</label>
                            <input type="text" id="docentes-tecnologado" name="tecnologado">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-maestria">MAESTRÍA</label>
                            <input type="text" id="docentes-maestria" name="maestria">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-doctorado">DOCTORADO</label>
                            <input type="text" id="docentes-doctorado" name="doctorado">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-discapacidad" class="required">DISCAPACIDAD</label>
                            <select id="docentes-discapacidad" name="discapacidad" required>
                                <option value="">Seleccione</option>
                                <option value="SI">SI</option>
                                <option value="NO">NO</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-porcentaje-discapacidad">PORCENTAJE DE DISCAPACIDAD</label>
                            <div class="percentage-input">
                                <input type="number" id="docentes-porcentaje-discapacidad" name="porcentaje_discapacidad" min="1" max="100" disabled>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-tipo-discapacidad">TIPO DE DISCAPACIDAD</label>
                            <select id="docentes-tipo-discapacidad" name="tipo_discapacidad" disabled>
                                <option value="No aplica">No aplica</option>
                                <option value="Sordera Profunda">Sordera Profunda</option>
                                <option value="Hipoacusia">Hipoacusia</option>
                                <option value="Ceguera">Ceguera</option>
                                <option value="Baja Vision">Baja Visión</option>
                                <option value="Sordoceguera">Sordoceguera</option>
                                <option value="Discapacidad Intelectual">Discapacidad Intelectual</option>
                                <option value="Discapacidad Psicosocial">Discapacidad Psicosocial</option>
                                <option value="Discapacidad Multiple">Discapacidad Múltiple</option>
                                <option value="Discapacidad Fisica o Motora">Discapacidad Física o Motora</option>
                                <option value="Paralisis Cerebral">Parálisis Cerebral</option>
                                <option value="Lecion Neuromuscular">Lesión Neuromuscular</option>
                                <option value="Deficiencia Cognitiva">Deficiencia Cognitiva</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-numero-conadis">NÚMERO CONADIS</label>
                            <input type="text" id="docentes-numero-conadis" name="numero_conadis" disabled>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-sueldo">SUELDO</label>
                            <input type="number" id="docentes-sueldo" name="sueldo" step="0.01" min="0" placeholder="Ingrese el sueldo">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-periodo-academico">PERIODO ACADÉMICO</label>
                            <input type="text" id="docentes-periodo-academico" name="periodo_academico" placeholder="Ej: 2024-2025">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-ubicacion-trabajo">UBICACIÓN (Donde trabaja)</label>
                            <input type="text" id="docentes-ubicacion-trabajo" name="ubicacion_trabajo" placeholder="Ej: Oficina Central, Sucursal Norte">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-foto-perfil">FOTO DE PERFIL (Opcional)</label>
                            <input type="file" id="docentes-foto-perfil" name="foto_perfil" accept="image/*">
                            <small style="color: #666; font-size: 0.8rem;">Formatos: JPG, PNG, GIF. Tamaño máximo: 2MB</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="docentes-contrasena" class="required">CONTRASEÑA</label>
                            <input type="password" id="docentes-contrasena" name="contrasena" required placeholder="Ingrese la contraseña">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <button type="submit" class="btn">Guardar</button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Formulario para Facturación -->
        <div id="form-facturacion" class="form-container" style="display: none;">
            <div class="form-header">
                <h2>Registro de Usuario - Facturación</h2>
            </div>
            <form id="facturacion-form" method="post" action="procesar_usuario.php" enctype="multipart/form-data">
                <input type="hidden" name="id_sucursal" id="facturacion-id-sucursal">
                <input type="hidden" name="id_area" id="facturacion-id-area">
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-numero" class="required">N°</label>
                            <input type="text" id="facturacion-numero" name="numero" required readonly placeholder="#">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-primer-nombre" class="required">PRIMER NOMBRE</label>
                            <input type="text" id="facturacion-primer-nombre" name="primer_nombre" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-primer-apellido" class="required">PRIMER APELLIDO</label>
                            <input type="text" id="facturacion-primer-apellido" name="primer_apellido" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-segundo-nombre">SEGUNDO NOMBRE</label>
                            <input type="text" id="facturacion-segundo-nombre" name="segundo_nombre">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-segundo-apellido">SEGUNDO APELLIDO</label>
                            <input type="text" id="facturacion-segundo-apellido" name="segundo_apellido">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-ci-pass" class="required">CI/PASS</label>
                            <input type="text" id="facturacion-ci-pass" name="ci_pass" required>
                            <div id="facturacion-ci-pass-error" class="error-message" style="display: none; color: red; font-size: 0.8rem; margin-top: 5px;"></div>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-num-contrato" class="required">NÚMERO DE CONTRATO DE ACUERDO AL MINISTERIO DE TRABAJO</label>
                            <input type="text" id="facturacion-num-contrato" name="num_contrato" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-fecha-contrato" class="required">TIPO CONTRATO</label>
                            <select id="facturacion-fecha-contrato" name="fecha_contrato_tipo" required>
                                <option value="">Seleccione una opción</option>
                                <option value="Indefinido">Indefinido</option>
                                <option value="Facturación">Facturación</option>
                                <option value="Ocasional">Ocasional</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div id="facturacion-fecha-inicio-indefinido" class="form-row" style="display: none !important;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-fecha-inicio-contrato" class="required">FECHA DE INICIO DE CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="facturacion-fecha-inicio-contrato" name="fecha_inicio_contrato" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <input type="hidden" name="fecha_contrato" id="facturacion-fecha-contrato-hidden">
                
                <div id="facturacion-fechas-especificas" class="form-row" style="display: none;">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-fecha-inicio-especifica" class="required">FECHA INICIO DE CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="facturacion-fecha-inicio-especifica" name="fecha_inicio_especifica" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-fecha-fin-especifica" class="required">FECHA FINALIZACIÓN DEL CONTRATO</label>
                            <div class="date-input">
                                <input type="text" id="facturacion-fecha-fin-especifica" name="fecha_fin_especifica" class="datepicker">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-tiempo-dedicacion" class="required">TIEMPO DE DEDICACIÓN</label>
                            <select id="facturacion-tiempo-dedicacion" name="tiempo_dedicacion" required>
                                <option value="">Seleccione</option>
                                <option value="Tiempo Completo">Tiempo Completo</option>
                                <option value="Medio Tiempo">Medio Tiempo</option>
                                <option value="Tiempo Parcial">Tiempo Parcial</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-fecha-nacimiento" class="required">FECHA DE NACIMIENTO</label>
                            <div class="date-input">
                                <input type="text" id="facturacion-fecha-nacimiento" name="fecha_nacimiento" class="datepicker" required>
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-cargos" class="required">CARGOS</label>
                            <select id="facturacion-cargos" name="cargos[]" multiple required>
                                <!-- Las opciones se cargarán dinámicamente desde la base de datos -->
                            </select>
                            <small class="form-help">Mantenga presionado Ctrl (Cmd en Mac) para seleccionar múltiples cargos</small>
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-estado-civil" class="required">ESTADO CIVIL</label>
                            <select id="facturacion-estado-civil" name="estado_civil" required>
                                <option value="">Seleccione</option>
                                <option value="Casado(a)">Casado(a)</option>
                                <option value="Divorciado(a)">Divorciado(a)</option>
                                <option value="Soltero(a)">Soltero(a)</option>
                                <option value="Viudo(a)">Viudo(a)</option>
                                <option value="Union Libre">Unión Libre</option>
                                <option value="Union de hecho">Unión de hecho</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-nacionalidad" class="required">NACIONALIDAD</label>
                            <select id="facturacion-nacionalidad" name="nacionalidad" required>
                                <option value="">Seleccione</option>
                                <option value="Ecuatoriano">Ecuatoriano</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div id="facturacion-nacionalidad-otro" style="display: none;">
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="facturacion-nacionalidad-manual" class="required">NACIONALIDAD (Manual)</label>
                                <input type="text" id="facturacion-nacionalidad-manual" name="nacionalidad_manual" disabled>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="facturacion-provincia-manual" class="required">PROVINCIA (Manual)</label>
                                <input type="text" id="facturacion-provincia-manual" name="provincia_manual" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="facturacion-ciudad-manual" class="required">CIUDAD (Manual)</label>
                                <input type="text" id="facturacion-ciudad-manual" name="ciudad_manual" disabled>
                            </div>
                        </div>
                        <div class="form-col">
                            <!-- Espacio para mantener diseño -->
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-provincia" class="required">PROVINCIA</label>
                            <select id="facturacion-provincia" name="provincia" required>
                                <option value="">Seleccione una provincia</option>
                                <option value="Azuay">Azuay</option>
                                <option value="Bolívar">Bolívar</option>
                                <option value="Cañar">Cañar</option>
                                <option value="Carchi">Carchi</option>
                                <option value="Chimborazo">Chimborazo</option>
                                <option value="Cotopaxi">Cotopaxi</option>
                                <option value="El Oro">El Oro</option>
                                <option value="Esmeraldas">Esmeraldas</option>
                                <option value="Galápagos">Galápagos</option>
                                <option value="Guayas">Guayas</option>
                                <option value="Imbabura">Imbabura</option>
                                <option value="Loja">Loja</option>
                                <option value="Los Ríos">Los Ríos</option>
                                <option value="Manabí">Manabí</option>
                                <option value="Morona Santiago">Morona Santiago</option>
                                <option value="Napo">Napo</option>
                                <option value="Orellana">Orellana</option>
                                <option value="Pastaza">Pastaza</option>
                                <option value="Pichincha">Pichincha</option>
                                <option value="Santa Elena">Santa Elena</option>
                                <option value="Santo Domingo de los Tsáchilas">Santo Domingo de los Tsáchilas</option>
                                <option value="Sucumbíos">Sucumbíos</option>
                                <option value="Tungurahua">Tungurahua</option>
                                <option value="Zamora Chinchipe">Zamora Chinchipe</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-ciudad" class="required">CIUDAD</label>
                            <select id="facturacion-ciudad" name="ciudad" required disabled>
                                <option value="">Seleccione una ciudad</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-direccion" class="required">DIRECCIÓN</label>
                            <input type="text" id="facturacion-direccion" name="direccion" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-telefono-fijo">TELÉFONO FIJO</label>
                            <input type="text" id="facturacion-telefono-fijo" name="telefono_fijo">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-celular" class="required">CELULAR</label>
                            <input type="text" id="facturacion-celular" name="celular" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-correo" class="required">CORREO ELECTRÓNICO</label>
                            <input type="email" id="facturacion-correo" name="correo_electronico" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-tercer-nivel">TERCER NIVEL</label>
                            <input type="text" id="facturacion-tercer-nivel" name="tercer_nivel">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-tecnologado">TECNOLOGADO</label>
                            <input type="text" id="facturacion-tecnologado" name="tecnologado">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-maestria">MAESTRÍA</label>
                            <input type="text" id="facturacion-maestria" name="maestria">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-doctorado">DOCTORADO</label>
                            <input type="text" id="facturacion-doctorado" name="doctorado">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-discapacidad" class="required">DISCAPACIDAD</label>
                            <select id="facturacion-discapacidad" name="discapacidad" required>
                                <option value="">Seleccione</option>
                                <option value="SI">SI</option>
                                <option value="NO">NO</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-porcentaje-discapacidad">PORCENTAJE DE DISCAPACIDAD</label>
                            <div class="percentage-input">
                                <input type="number" id="facturacion-porcentaje-discapacidad" name="porcentaje_discapacidad" min="1" max="100" disabled>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-tipo-discapacidad">TIPO DE DISCAPACIDAD</label>
                            <select id="facturacion-tipo-discapacidad" name="tipo_discapacidad" disabled>
                                <option value="No aplica">No aplica</option>
                                <option value="Sordera Profunda">Sordera Profunda</option>
                                <option value="Hipoacusia">Hipoacusia</option>
                                <option value="Ceguera">Ceguera</option>
                                <option value="Baja Vision">Baja Visión</option>
                                <option value="Sordoceguera">Sordoceguera</option>
                                <option value="Discapacidad Intelectual">Discapacidad Intelectual</option>
                                <option value="Discapacidad Psicosocial">Discapacidad Psicosocial</option>
                                <option value="Discapacidad Multiple">Discapacidad Múltiple</option>
                                <option value="Discapacidad Fisica o Motora">Discapacidad Física o Motora</option>
                                <option value="Paralisis Cerebral">Parálisis Cerebral</option>
                                <option value="Lecion Neuromuscular">Lesión Neuromuscular</option>
                                <option value="Deficiencia Cognitiva">Deficiencia Cognitiva</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-numero-conadis">NÚMERO CONADIS</label>
                            <input type="text" id="facturacion-numero-conadis" name="numero_conadis" disabled>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-sueldo">SUELDO</label>
                            <input type="number" id="facturacion-sueldo" name="sueldo" step="0.01" min="0" placeholder="Ingrese el sueldo">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-periodo-academico">PERIODO ACADÉMICO</label>
                            <input type="text" id="facturacion-periodo-academico" name="periodo_academico" placeholder="Ej: 2024-2025">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-ubicacion-trabajo">UBICACIÓN (Donde trabaja)</label>
                            <input type="text" id="facturacion-ubicacion-trabajo" name="ubicacion_trabajo" placeholder="Ej: Oficina Central, Sucursal Norte">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-foto-perfil">FOTO DE PERFIL (Opcional)</label>
                            <input type="file" id="facturacion-foto-perfil" name="foto_perfil" accept="image/*">
                            <small style="color: #666; font-size: 0.8rem;">Formatos: JPG, PNG, GIF. Tamaño máximo: 2MB</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="facturacion-contrasena" class="required">CONTRASEÑA</label>
                            <input type="password" id="facturacion-contrasena" name="contrasena" required placeholder="Ingrese la contraseña">
                        </div>
                    </div>
                    <div class="form-col">
                        <!-- Espacio para mantener diseño -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <button type="submit" class="btn">Guardar</button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; 2025 Sistema de Gestión y Administración - Talento Humano</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="js/script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Importar el locale español para flatpickr
            const Spanish = {
                weekdays: {
                    shorthand: ["Dom", "Lun", "Mar", "Mié", "Jue", "Vie", "Sáb"],
                    longhand: ["Domingo", "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado"]
                },
                months: {
                    shorthand: ["Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"],
                    longhand: ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"]
                },
                firstDayOfWeek: 1,
                ordinal: () => "º",
                rangeSeparator: " a ",
                time_24hr: true
            };
            
            // Registrar el locale español
            flatpickr.localize(Spanish);
            
            // Inicializar datepickers
            flatpickr(".datepicker", {
                dateFormat: "d/m/Y"
            });
            
            // Configurar validación de CI/PASS para todos los formularios
            setupCIPassValidation('admin-ci-pass', 'admin-ci-pass-error');
            setupCIPassValidation('docentes-ci-pass', 'docentes-ci-pass-error');
            setupCIPassValidation('facturacion-ci-pass', 'facturacion-ci-pass-error');
            
            // Manejo de selección de sucursal y área
            const sucursalSelect = document.getElementById('sucursal');
            const areaSelect = document.getElementById('area');
            const formAdministracion = document.getElementById('form-administracion');
            const formDocentes = document.getElementById('form-docentes');
            const formFacturacion = document.getElementById('form-facturacion');
            
            // Campos ocultos para sucursal y área
            const adminIdSucursal = document.getElementById('admin-id-sucursal');
            const adminIdArea = document.getElementById('admin-id-area');
            const docentesIdSucursal = document.getElementById('docentes-id-sucursal');
            const docentesIdArea = document.getElementById('docentes-id-area');
            const facturacionIdSucursal = document.getElementById('facturacion-id-sucursal');
            const facturacionIdArea = document.getElementById('facturacion-id-area');
            
            // Configurar validación de formularios en el envío
            setupFormSubmitValidation('admin-form', 'admin-ci-pass');
            setupFormSubmitValidation('docentes-form', 'docentes-ci-pass');
            setupFormSubmitValidation('facturacion-form', 'facturacion-ci-pass');
            
            // Esta funcionalidad ahora se maneja en script.js
            // Mantener este código como respaldo en caso de que script.js no se cargue correctamente
            if (!window.sucursalAreaHandlersInitialized) {
                sucursalSelect.addEventListener('change', function() {
                    if (sucursalSelect.value) {
                        areaSelect.disabled = false;
                        
                        // Cargar dinámicamente las áreas según la sucursal seleccionada
                        fetch(`obtener_areas.php?id_sucursal=${sucursalSelect.value}`)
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
                        areaSelect.disabled = true;
                        areaSelect.innerHTML = '<option value="">Seleccione un area</option>';
                        hideAllForms();
                    }
                });
                
                areaSelect.addEventListener('change', function() {
                    console.log('Área seleccionada:', areaSelect.value);
                    console.log('Sucursal seleccionada:', sucursalSelect.value);
                    console.log('Form Administracion element:', formAdministracion);
                    console.log('Form Docentes element:', formDocentes);
                    console.log('Form Facturacion element:', formFacturacion);
                    
                    hideAllForms();
                    
                    if (areaSelect.value && sucursalSelect.value) {
                        // Establecer los valores de sucursal y área en los campos ocultos
                        if (adminIdSucursal && adminIdArea) {
                            adminIdSucursal.value = sucursalSelect.value;
                            adminIdArea.value = areaSelect.value;
                        }
                        if (docentesIdSucursal && docentesIdArea) {
                            docentesIdSucursal.value = sucursalSelect.value;
                            docentesIdArea.value = areaSelect.value;
                        }
                        if (facturacionIdSucursal && facturacionIdArea) {
                            facturacionIdSucursal.value = sucursalSelect.value;
                            facturacionIdArea.value = areaSelect.value;
                        }
                    
                        // Obtener el nombre del área seleccionada
                        const areaText = areaSelect.options[areaSelect.selectedIndex].text;
                        console.log('Texto del área seleccionada:', areaText);
                        
                        // Mostrar el formulario correspondiente según el nombre del área
                        if (areaText.toLowerCase().includes('administracion') || areaText.toLowerCase().includes('administración')) {
                            console.log('Mostrando formulario de Administracion');
                            if (formAdministracion) {
                                formAdministracion.style.display = 'block';
                                console.log('Formulario de Administracion mostrado');
                            } else {
                                console.error('Elemento form-administracion no encontrado');
                            }
                        } else if (areaText.toLowerCase().includes('docente')) {
                            console.log('Mostrando formulario de Docentes');
                            if (formDocentes) {
                                formDocentes.style.display = 'block';
                                console.log('Formulario de Docentes mostrado');
                            } else {
                                console.error('Elemento form-docentes no encontrado');
                            }
                        } else if (areaText.toLowerCase().includes('facturacion') || areaText.toLowerCase().includes('facturación')) {
                            console.log('Mostrando formulario de Facturacion');
                            if (formFacturacion) {
                                formFacturacion.style.display = 'block';
                                console.log('Formulario de Facturacion mostrado');
                            } else {
                                console.error('Elemento form-facturacion no encontrado');
                            }
                        } else {
                            // Para áreas personalizadas de nuevas sucursales, usar formulario de Administración
                            console.log('Área personalizada detectada, mostrando formulario de Administracion');
                            if (formAdministracion) {
                                formAdministracion.style.display = 'block';
                                console.log('Formulario de Administracion mostrado para área personalizada');
                            } else {
                                console.error('Elemento form-administracion no encontrado');
                            }
                        }
                    } else {
                        console.log('Área o sucursal no seleccionadas');
                    }
                });
            }
            
            function hideAllForms() {
                if (formAdministracion) formAdministracion.style.display = 'none';
                if (formDocentes) formDocentes.style.display = 'none';
                if (formFacturacion) formFacturacion.style.display = 'none';
            }
            
            // Marcar que los manejadores de eventos ya se han inicializado
            window.sucursalAreaHandlersInitialized = true;
            
            // Configurar campos dependientes para cada formulario
            setupDiscapacidadFields('admin');
            setupDiscapacidadFields('docentes');
            setupDiscapacidadFields('facturacion');
            
            setupProvinciaFields('admin');
            setupProvinciaFields('docentes');
            setupProvinciaFields('facturacion');
            
            // Configurar campos de fecha contrato para cada formulario
            setupFechaContratoFields('admin');
            setupFechaContratoFields('docentes');
            setupFechaContratoFields('facturacion');
            
            // Configurar campos de nacionalidad para cada formulario
            setupNacionalidadFields('admin');
            setupNacionalidadFields('docentes');
            setupNacionalidadFields('facturacion');
            
            function setupDiscapacidadFields(prefix) {
                const discapacidadField = document.getElementById(`${prefix}-discapacidad`);
                const porcentajeField = document.getElementById(`${prefix}-porcentaje-discapacidad`);
                const tipoField = document.getElementById(`${prefix}-tipo-discapacidad`);
                const conadisField = document.getElementById(`${prefix}-numero-conadis`);
                
                if (discapacidadField) {
                    discapacidadField.addEventListener('change', function() {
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
                    });
                }
            }
            
            function setupProvinciaFields(prefix) {
                const provinciaField = document.getElementById(`${prefix}-provincia`);
                const ciudadField = document.getElementById(`${prefix}-ciudad`);
                
                if (provinciaField && ciudadField) {
                    provinciaField.addEventListener('change', function() {
                        ciudadField.disabled = !provinciaField.value;
                        ciudadField.innerHTML = '<option value="">Seleccione una ciudad</option>';
                        
                        if (provinciaField.value) {
                            // Cargar ciudades según la provincia seleccionada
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
                            
                            const cities = citiesByProvince[provinciaField.value] || [];
                            
                            cities.forEach(city => {
                                const option = document.createElement('option');
                                option.value = city;
                                option.textContent = city;
                                ciudadField.appendChild(option);
                            });
                        }
                    });
                }
            }
            
            // Función para validar cédula ecuatoriana
            function validarCedulaEcuatoriana(cedula) {
                // Verificar longitud
                if (cedula.length !== 10) {
                    return false;
                }
                
                // Verificar que todos sean dígitos
                if (!/^\d{10}$/.test(cedula)) {
                    return false;
                }
                
                // Verificar código de provincia (primeros dos dígitos)
                const provinciaCode = parseInt(cedula.substring(0, 2));
                if (provinciaCode < 1 || provinciaCode > 24) {
                    return false;
                }
                
                // Verificar tercer dígito (menor a 6 para personas naturales)
                if (parseInt(cedula.charAt(2)) > 6) {
                    return false;
                }
                
                // Aplicar algoritmo de validación
                const coeficientes = [2, 1, 2, 1, 2, 1, 2, 1, 2];
                let suma = 0;
                
                // Multiplicar cada dígito por su coeficiente y sumar los resultados
                for (let i = 0; i < 9; i++) {
                    let producto = parseInt(cedula.charAt(i)) * coeficientes[i];
                    
                    // Si el producto es mayor a 9, restar 9
                    if (producto > 9) {
                        producto -= 9;
                    }
                    
                    suma += producto;
                }
                
                // Calcular el dígito verificador
                let residuo = suma % 10;
                let digitoVerificador = (residuo === 0) ? 0 : 10 - residuo;
                
                // Comparar el dígito verificador calculado con el último dígito de la cédula
                return digitoVerificador === parseInt(cedula.charAt(9));
            }
            
            // Función para validar pasaporte
            function validarPasaporte(pasaporte) {
                // Validación simple: alfanumérico de 6-12 caracteres
                return /^[A-Za-z0-9]{6,12}$/.test(pasaporte) && !/^\d{10}$/.test(pasaporte);
            }
            
            // Función para configurar la validación de CI/PASS
            function setupCIPassValidation(inputId, errorId) {
                const inputField = document.getElementById(inputId);
                const errorElement = document.getElementById(errorId);
                
                if (inputField && errorElement) {
                    // Validar cuando el campo pierde el foco
                    inputField.addEventListener('blur', function() {
                        validateCIPass(inputField, errorElement);
                    });
                    
                    // Validar cuando el usuario escribe (después de un breve retraso)
                    let typingTimer;
                    inputField.addEventListener('input', function() {
                        clearTimeout(typingTimer);
                        typingTimer = setTimeout(function() {
                            validateCIPass(inputField, errorElement);
                        }, 500); // Esperar 500ms después de que el usuario deje de escribir
                    });
                }
            }
            
            // Función para validar CI/PASS y mostrar mensajes de error
            function validateCIPass(inputField, errorElement) {
                const value = inputField.value.trim();
                
                // Limpiar mensaje de error anterior
                errorElement.style.display = 'none';
                inputField.style.borderColor = '';
                
                if (value === '') {
                    // Campo vacío, no mostrar error aún (se manejará con la validación de HTML5)
                    return true; // Retornar true para indicar que no hay error de validación
                }
                
                // Verificar si el valor es simplemente 'a', lo cual causa error de duplicidad
                if (value === 'a') {
                    errorElement.textContent = 'El valor "a" no es válido como CI/PASS. Por favor ingrese un valor válido.';
                    errorElement.style.display = 'block';
                    inputField.style.borderColor = 'red';
                    return false;
                }
                
                // Verificar si es cédula o pasaporte
                if (/^\d{10}$/.test(value)) {
                    // Es un formato de cédula, validar según el algoritmo
                    if (!validarCedulaEcuatoriana(value)) {
                        errorElement.textContent = 'La cédula ingresada no es válida. Verifique el número.';
                        errorElement.style.display = 'block';
                        inputField.style.borderColor = 'red';
                        return false; // Retornar false para indicar error de validación
                    }
                    return true; // Cédula válida
                } else if (/^[A-Za-z0-9]{6,12}$/.test(value)) {
                    // Es un formato de pasaporte, no necesita validación adicional
                    return true; // Pasaporte válido
                } else {
                    // No cumple con ningún formato válido
                    errorElement.textContent = 'Ingrese una cédula ecuatoriana (10 dígitos) o un pasaporte válido (6-12 caracteres alfanuméricos).';
                    errorElement.style.display = 'block';
                    inputField.style.borderColor = 'red';
                    return false; // Retornar false para indicar error de validación
                }
            }
            
            // Función para configurar la validación en el envío del formulario
            function setupFormSubmitValidation(formId, ciPassFieldId) {
                const form = document.getElementById(formId);
                const ciPassField = document.getElementById(ciPassFieldId);
                const errorElement = document.getElementById(ciPassFieldId + '-error');
                
                if (form && ciPassField && errorElement) {
                    form.addEventListener('submit', function(event) {
                        // Validar el campo CI/PASS
                        const isValid = validateCIPass(ciPassField, errorElement);
                        
                        // Si no es válido, prevenir el envío del formulario
                        if (!isValid) {
                            event.preventDefault();
                            // Hacer scroll al campo con error para que el usuario lo vea
                            ciPassField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    });
                }
            }
            
            // Función para configurar el dropdown de fecha contrato
            function setupFechaContratoFields(prefix) {
                const fechaContratoField = document.getElementById(`${prefix}-fecha-contrato`);
                const fechasEspecificasDiv = document.getElementById(`${prefix}-fechas-especificas`);
                const fechaInicioIndefinidoDiv = document.getElementById(`${prefix}-fecha-inicio-indefinido`);
                const fechaContratoHidden = document.getElementById(`${prefix}-fecha-contrato-hidden`);
                
                if (fechaContratoField) {
                    fechaContratoField.addEventListener('change', function() {
                        const tipoContrato = fechaContratoField.value;
                        
                        // Ocultar todos los campos adicionales primero
                        if (fechasEspecificasDiv) {
                            fechasEspecificasDiv.style.setProperty('display', 'none', 'important');
                        }
                        if (fechaInicioIndefinidoDiv) {
                            fechaInicioIndefinidoDiv.style.setProperty('display', 'none', 'important');
                        }
                        
                        if (tipoContrato === 'Indefinido') {
                            // Mostrar campo de fecha de inicio para indefinido
                            if (fechaInicioIndefinidoDiv) {
                                fechaInicioIndefinidoDiv.style.setProperty('display', 'flex', 'important');
                                const fechaInicioContrato = document.getElementById(`${prefix}-fecha-inicio-contrato`);
                                if (fechaInicioContrato) fechaInicioContrato.required = true;
                            }
                        } else if (tipoContrato === 'Facturación') {
                            // Mostrar campos de fechas específicas
                            if (fechasEspecificasDiv) {
                                fechasEspecificasDiv.style.setProperty('display', 'flex', 'important');
                                const fechaInicioEspecifica = document.getElementById(`${prefix}-fecha-inicio-especifica`);
                                const fechaFinEspecifica = document.getElementById(`${prefix}-fecha-fin-especifica`);
                                if (fechaInicioEspecifica) fechaInicioEspecifica.required = true;
                                if (fechaFinEspecifica) fechaFinEspecifica.required = true;
                            }
                        } else if (tipoContrato === 'Ocasional') {
                            // Para contratos ocasionales, calcular automáticamente 6 meses
                            // No mostrar campos adicionales, se calcula automáticamente
                        } else {
                            // Limpiar campos cuando no se necesitan
                            const fechaInicioContrato = document.getElementById(`${prefix}-fecha-inicio-contrato`);
                            const fechaInicioEspecifica = document.getElementById(`${prefix}-fecha-inicio-especifica`);
                            const fechaFinEspecifica = document.getElementById(`${prefix}-fecha-fin-especifica`);
                            
                            if (fechaInicioContrato) {
                                fechaInicioContrato.required = false;
                                fechaInicioContrato.value = '';
                            }
                            if (fechaInicioEspecifica) {
                                fechaInicioEspecifica.required = false;
                                fechaInicioEspecifica.value = '';
                            }
                            if (fechaFinEspecifica) {
                                fechaFinEspecifica.required = false;
                                fechaFinEspecifica.value = '';
                            }
                        }
                        
                        // Actualizar campo hidden
                        updateFechaContratoHidden(prefix);
                    });
                    
                    // Event listener para el campo de fecha de inicio de contrato indefinido
                    const fechaInicioContrato = document.getElementById(`${prefix}-fecha-inicio-contrato`);
                    if (fechaInicioContrato) {
                        fechaInicioContrato.addEventListener('change', function() {
                            updateFechaContratoHidden(prefix);
                        });
                    }
                }
            }
            
            // Función para actualizar el campo hidden de fecha_contrato
            function updateFechaContratoHidden(prefix) {
                const tipoContrato = document.getElementById(`${prefix}-fecha-contrato`).value;
                const fechaInicio = document.getElementById(`${prefix}-fecha-inicio-contrato`).value;
                const hiddenField = document.getElementById(`${prefix}-fecha-contrato-hidden`);
                
                if (tipoContrato === 'Indefinido' && fechaInicio) {
                    // Convertir fecha de DD/MM/YYYY a DD-MM-YYYY sin agregar /Indefinido
                    const fechaFormateada = fechaInicio.replace(/\//g, '-');
                    hiddenField.value = fechaFormateada;
                } else if (tipoContrato === 'Ocasional') {
                    // Calcular automáticamente 6 meses desde hoy
                    const hoy = new Date();
                    const fechaFin = new Date(hoy);
                    fechaFin.setMonth(fechaFin.getMonth() + 6);
                    
                    // Formatear fechas como DD-MM-YYYY
                    const formatearFecha = (fecha) => {
                        const dia = fecha.getDate().toString().padStart(2, '0');
                        const mes = (fecha.getMonth() + 1).toString().padStart(2, '0');
                        const año = fecha.getFullYear();
                        return `${dia}-${mes}-${año}`;
                    };
                    
                    const fechaInicioFormateada = formatearFecha(hoy);
                    const fechaFinFormateada = formatearFecha(fechaFin);
                    
                    hiddenField.value = `${fechaInicioFormateada}/${fechaFinFormateada}`;
                } else {
                    // Para otros tipos de contrato, limpiar el campo de fecha
                    hiddenField.value = '';
                }
            }
            
            // Función para cargar el siguiente número automáticamente por matriz
            function cargarSiguienteNumero(campo, inputId) {
                const matrizSelect = document.getElementById('sucursal');
                const matriz = matrizSelect ? matrizSelect.value : '';
                
                if (!matriz) {
                    // Si no hay matriz seleccionada, limpiar el campo
                    document.getElementById(inputId).value = '';
                    return;
                }
                
                fetch('obtener_siguiente_numero.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'campo=' + encodeURIComponent(campo) + '&matriz=' + encodeURIComponent(matriz)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById(inputId).value = data.numero;
                    } else {
                        console.error('Error al obtener el siguiente número:', data.error);
                        // Valor por defecto en caso de error
                        document.getElementById(inputId).value = 1;
                    }
                })
                .catch(error => {
                    console.error('Error en la petición:', error);
                    // Valor por defecto en caso de error
                    document.getElementById(inputId).value = 1;
                });
            }
            
            // Función para actualizar números cuando cambia la matriz
            function actualizarNumerosPorMatriz() {
                cargarSiguienteNumero('Administracion', 'admin-numero');
                cargarSiguienteNumero('Docentes', 'docentes-numero');
                cargarSiguienteNumero('Facturacion', 'facturacion-numero');
            }
            
            // Event listener para cuando cambie la matriz
            const matrizSelect = document.getElementById('sucursal');
            if (matrizSelect) {
                matrizSelect.addEventListener('change', actualizarNumerosPorMatriz);
            }
            
            // Función para cargar cargos dinámicamente
            function cargarCargos() {
                fetch('obtener_cargos.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && Array.isArray(data.cargos)) {
                        data = data.cargos; // Usar el array de cargos del objeto respuesta
                        // Cargar cargos en todos los formularios
                        const selectores = ['admin-cargos', 'docentes-cargos', 'facturacion-cargos'];
                        
                        selectores.forEach(selectorId => {
                            const select = document.getElementById(selectorId);
                            if (select) {
                                // Limpiar opciones existentes
                                select.innerHTML = '';
                                
                                // Agregar opciones de cargos
                                data.forEach(cargo => {
                                    const option = document.createElement('option');
                                    option.value = cargo.id_cargo;
                                    option.textContent = cargo.nombre_cargo;
                                    select.appendChild(option);
                                });
                            }
                        });
                    } else {
                        console.error('Error al cargar cargos: Formato de respuesta inválido');
                    }
                })
                .catch(error => {
                    console.error('Error en la petición de cargos:', error);
                });
            }
            
            // Cargar cargos al inicializar la página
            cargarCargos();
            
            // Función para configurar el dropdown de nacionalidad
            function setupNacionalidadFields(prefix) {
                const nacionalidadField = document.getElementById(`${prefix}-nacionalidad`);
                const nacionalidadOtroDiv = document.getElementById(`${prefix}-nacionalidad-otro`);
                const ciudadManualRow = document.getElementById(`${prefix}-ciudad-manual-row`);
                const provinciaField = document.getElementById(`${prefix}-provincia`);
                const ciudadField = document.getElementById(`${prefix}-ciudad`);
                
                if (nacionalidadField) {
                    nacionalidadField.addEventListener('change', function() {
                        if (nacionalidadField.value === 'Otro') {
                            // Mostrar campos manuales
                            if (nacionalidadOtroDiv) nacionalidadOtroDiv.style.display = 'block';
                            if (ciudadManualRow) ciudadManualRow.style.display = 'flex';
                            
                            // Deshabilitar dropdowns de provincia y ciudad
                            if (provinciaField) {
                                provinciaField.disabled = true;
                                provinciaField.required = false;
                            }
                            if (ciudadField) {
                                ciudadField.disabled = true;
                                ciudadField.required = false;
                            }
                            
                            // Habilitar y hacer requeridos los campos manuales
                            const nacionalidadManual = document.getElementById(`${prefix}-nacionalidad-manual`);
                            const provinciaManual = document.getElementById(`${prefix}-provincia-manual`);
                            const ciudadManual = document.getElementById(`${prefix}-ciudad-manual`);
                            if (nacionalidadManual) {
                                nacionalidadManual.disabled = false;
                                nacionalidadManual.required = true;
                            }
                            if (provinciaManual) {
                                provinciaManual.disabled = false;
                                provinciaManual.required = true;
                            }
                            if (ciudadManual) {
                                ciudadManual.disabled = false;
                                ciudadManual.required = true;
                            }
                        } else {
                            // Ocultar campos manuales
                            if (nacionalidadOtroDiv) nacionalidadOtroDiv.style.display = 'none';
                            if (ciudadManualRow) ciudadManualRow.style.display = 'none';
                            
                            // Habilitar dropdowns de provincia y ciudad
                            if (provinciaField) {
                                provinciaField.disabled = false;
                                provinciaField.required = true;
                            }
                            if (ciudadField) {
                                ciudadField.required = true;
                            }
                            
                            // Deshabilitar y limpiar los campos manuales
                            const nacionalidadManual = document.getElementById(`${prefix}-nacionalidad-manual`);
                            const provinciaManual = document.getElementById(`${prefix}-provincia-manual`);
                            const ciudadManual = document.getElementById(`${prefix}-ciudad-manual`);
                            if (nacionalidadManual) {
                                nacionalidadManual.disabled = true;
                                nacionalidadManual.required = false;
                                nacionalidadManual.value = '';
                            }
                            if (provinciaManual) {
                                provinciaManual.disabled = true;
                                provinciaManual.required = false;
                                provinciaManual.value = '';
                            }
                            if (ciudadManual) {
                                ciudadManual.disabled = true;
                                ciudadManual.required = false;
                                ciudadManual.value = '';
                            }
                        }
                    });
                }
            }
        });
    </script>
</body>
</html>