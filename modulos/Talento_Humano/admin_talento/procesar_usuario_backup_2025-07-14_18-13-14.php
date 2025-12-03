<?php
/**
 * Procesamiento de formularios de usuarios
 */

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

/**
 * Función para procesar datos específicos de usuarios de Administración
 * @param mysqli $conexion Conexión a la base de datos
 * @param int $id_usuario ID del usuario insertado
 * @param int $id_area ID del área seleccionada
 */
function procesarAdministracion($conexion, $id_usuario, $id_area) {
    // Obtener datos específicos para administración
    $relacion_iess = limpiarDato($_POST['relacion_iess'] ?? '', $conexion);
    $actividad = limpiarDato($_POST['actividad'] ?? '', $conexion);
    $actividad_sectorial = limpiarDato($_POST['actividad_sectorial'] ?? '', $conexion);
    $fecha_contrato_tipo = limpiarDato($_POST['fecha_contrato_tipo'] ?? '', $conexion);
    
    // Procesar fecha de contrato según el tipo
    $fecha_contrato = procesarFechaContrato($conexion, $fecha_contrato_tipo);
    
    // Aquí se pueden insertar datos adicionales en tablas específicas para administración
    // Por ejemplo, en una tabla de detalles_administracion
    
    // Redirigir a la página de confirmación
    header('Location: confirmacion_usuario.php');
    exit;
}

/**
 * Función para procesar datos específicos de usuarios Docentes
 * @param mysqli $conexion Conexión a la base de datos
 * @param int $id_usuario ID del usuario insertado
 * @param int $id_area ID del área seleccionada
 */
function procesarDocentes($conexion, $id_usuario, $id_area) {
    // Obtener datos específicos para docentes
    $tercer_nivel = limpiarDato($_POST['tercer_nivel'] ?? '', $conexion);
    $tecnologado = limpiarDato($_POST['tecnologado'] ?? '', $conexion);
    $maestria = limpiarDato($_POST['maestria'] ?? '', $conexion);
    $doctorado = limpiarDato($_POST['doctorado'] ?? '', $conexion);
    $periodo_academico = limpiarDato($_POST['periodo_academico'] ?? '', $conexion);
    
    // Aquí se pueden insertar datos adicionales en tablas específicas para docentes
    // Por ejemplo, en una tabla de detalles_docentes
    
    // Redirigir a la página de confirmación
    header('Location: confirmacion_usuario.php');
    exit;
}

/**
 * Función para procesar datos específicos de usuarios de Facturación
 * @param mysqli $conexion Conexión a la base de datos
 * @param int $id_usuario ID del usuario insertado
 * @param int $id_area ID del área seleccionada
 */
function procesarFacturacion($conexion, $id_usuario, $id_area) {
    // Obtener datos específicos para facturación
    $sueldo_raw = limpiarDato($_POST['sueldo'] ?? '', $conexion);
    $sueldo = !empty($sueldo_raw) ? $sueldo_raw . '$' : '';
    
    // Aquí se pueden insertar datos adicionales en tablas específicas para facturación
    // Por ejemplo, en una tabla de detalles_facturacion
    
    // Redirigir a la página de confirmación
    header('Location: confirmacion_usuario.php');
    exit;
}

/**
 * Función para procesar datos genéricos de usuarios
 * @param mysqli $conexion Conexión a la base de datos
 * @param int $id_usuario ID del usuario insertado
 * @param int $id_area ID del área seleccionada
 * @param string $nombre_area Nombre del área seleccionada
 */
function procesarGenerico($conexion, $id_usuario, $id_area, $nombre_area) {
    // Procesar datos genéricos para cualquier otro tipo de área
    // Redirigir a la página de confirmación
    header('Location: confirmacion_usuario.php');
    exit;
}

/**
 * Función para procesar la fecha de contrato según el tipo
 * @param mysqli $conexion Conexión a la base de datos
 * @param string $fecha_contrato_tipo Tipo de contrato
 * @return string Fecha de contrato formateada
 */
function procesarFechaContrato($conexion, $fecha_contrato_tipo) {
    if ($fecha_contrato_tipo === 'Facturación') {
        $fecha_inicio = limpiarDato($_POST['fecha_inicio_especifica'] ?? '', $conexion);
        $fecha_fin = limpiarDato($_POST['fecha_fin_especifica'] ?? '', $conexion);
        
        // Formatear las fechas y crear el string combinado
        if (!empty($fecha_inicio) && !empty($fecha_fin)) {
            $fecha_inicio_formateada = date('d-m-Y', strtotime($fecha_inicio));
            $fecha_fin_formateada = date('d-m-Y', strtotime($fecha_fin));
            return $fecha_inicio_formateada . '/' . $fecha_fin_formateada . '/Facturación';
        } else {
            return '';
        }
    } elseif ($fecha_contrato_tipo === 'Ocasional') {
        // Para contratos ocasionales, el valor ya viene calculado desde JavaScript
        return limpiarDato($_POST['fecha_contrato_hidden'] ?? '', $conexion);
    } elseif ($fecha_contrato_tipo === 'Indefinido') {
        return 'Indefinido';
    } elseif ($fecha_contrato_tipo === 'Terminado (No labora)') {
        return 'Terminado (No labora)';
    } else {
        return $fecha_contrato_tipo;
    }
}

// Verificar si se ha enviado el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Obtener y limpiar datos comunes
    $id_sucursal = limpiarDato($_POST['id_sucursal'] ?? '', $conexion);
    $id_area = limpiarDato($_POST['id_area'] ?? '', $conexion);
    
    // Validar que se haya seleccionado sucursal y área
    if (empty($id_sucursal) || empty($id_area)) {
        echo json_encode(['error' => 'Debe seleccionar sucursal y área']);
        exit;
    }
    
    // Verificar que la sucursal y el área existan en la base de datos
    $sql_sucursal = "SELECT nombre FROM sucursal WHERE id_sucursal = ?";
    $stmt_sucursal = $conexion->prepare($sql_sucursal);
    $stmt_sucursal->bind_param("i", $id_sucursal);
    $stmt_sucursal->execute();
    $resultado_sucursal = $stmt_sucursal->get_result();
    
    if ($resultado_sucursal->num_rows === 0) {
        echo json_encode(['error' => 'Sucursal no válida']);
        exit;
    }
    
    $fila_sucursal = $resultado_sucursal->fetch_assoc();
    $nombre_sucursal = $fila_sucursal['nombre'];
    
    $sql_area = "SELECT nombre FROM area WHERE id_area = ? AND id_sucursal = ?";
    $stmt_area = $conexion->prepare($sql_area);
    $stmt_area->bind_param("ii", $id_area, $id_sucursal);
    $stmt_area->execute();
    $resultado_area = $stmt_area->get_result();
    
    if ($resultado_area->num_rows === 0) {
        echo json_encode(['error' => 'Área no válida o no pertenece a la sucursal seleccionada']);
        exit;
    }
    
    $fila_area = $resultado_area->fetch_assoc();
    $nombre_area = $fila_area['nombre'];
    
    // Función para obtener el siguiente número disponible para un área específica
    function obtenerSiguienteNumero($conexion, $id_area) {
        // Consultar el número más alto actual para el área específica
        $sql = "SELECT MAX(numero) as max_numero FROM area_usuario WHERE id_area = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_area);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $row = $result->fetch_assoc()) {
            $max_numero = $row['max_numero'];
            // Si no hay registros o el máximo es null, empezar desde 1
            return ($max_numero === null) ? 1 : $max_numero + 1;
        }
        
        return 1; // Valor por defecto si hay algún error
        
    }
    
    // Obtener la matriz seleccionada (debe venir del formulario)
    $matriz = isset($_POST['matriz']) ? limpiarDato($_POST['matriz'], $conexion) : 'Sin Matriz';
    
    // Obtener el siguiente número para el área específica
    $numero = obtenerSiguienteNumero($conexion, $id_area);
    
    // Usar el número como id_local para compatibilidad
    $id_local = $numero;
    
    // Mantener el número global para compatibilidad (opcional)
    $numero = $id_local; // Usar id_local como número mostrado
    
    // Manejar nombres separados o apellidos_nombres completo
    if (isset($_POST['primer_nombre']) || isset($_POST['primer_apellido'])) {
        $primer_nombre = limpiarDato($_POST['primer_nombre'] ?? '', $conexion);
        $primer_apellido = limpiarDato($_POST['primer_apellido'] ?? '', $conexion);
        $segundo_nombre = limpiarDato($_POST['segundo_nombre'] ?? '', $conexion);
        $segundo_apellido = limpiarDato($_POST['segundo_apellido'] ?? '', $conexion);
        
        // Construir apellidos_nombres completo
        $apellidos_nombres = trim($primer_apellido . ' ' . $segundo_apellido . ' ' . $primer_nombre . ' ' . $segundo_nombre);
    } else {
        $apellidos_nombres = limpiarDato($_POST['apellidos_nombres'] ?? '', $conexion);
    }
    
    $ci_pass = limpiarDato($_POST['ci_pass'] ?? '', $conexion);
    $num_contrato = limpiarDato($_POST['num_contrato'] ?? '', $conexion);
    
    // Manejar fechas de contrato
    $fecha_contrato_tipo = limpiarDato($_POST['fecha_contrato'] ?? '', $conexion);
    $tipo_contrato = $fecha_contrato_tipo; // Asignar el tipo de contrato correctamente
    
    if ($fecha_contrato_tipo === 'Facturación') {
        $fecha_inicio = limpiarDato($_POST['fecha_inicio_especifica'] ?? '', $conexion);
        $fecha_fin = limpiarDato($_POST['fecha_fin_especifica'] ?? '', $conexion);
        
        // Formatear las fechas y crear el string combinado
        if (!empty($fecha_inicio) && !empty($fecha_fin)) {
            $fecha_inicio_formateada = date('d-m-Y', strtotime($fecha_inicio));
            $fecha_fin_formateada = date('d-m-Y', strtotime($fecha_fin));
            $fecha_contrato = $fecha_inicio_formateada . '/' . $fecha_fin_formateada;
        } else {
            $fecha_contrato = '';
        }
    } elseif ($fecha_contrato_tipo === 'Ocasional') {
        // Para contratos ocasionales, el valor ya viene calculado desde JavaScript
        // Obtener el valor del campo hidden que contiene las fechas calculadas
        $fecha_contrato = limpiarDato($_POST['fecha_contrato_hidden'] ?? '', $conexion);
    } elseif ($fecha_contrato_tipo === 'Indefinido') {
        $fecha_inicio_contrato = limpiarDato($_POST['fecha_inicio_contrato'] ?? '', $conexion);
        if (!empty($fecha_inicio_contrato)) {
            $fecha_contrato = date('d-m-Y', strtotime($fecha_inicio_contrato));
        } else {
            $fecha_contrato = '';
        }
        $fecha_inicio = '';
        $fecha_fin = '';
    } elseif ($fecha_contrato_tipo === 'Terminado (No labora)') {
        $fecha_contrato = '';
        $fecha_inicio = '';
        $fecha_fin = '';
    } else {
        $fecha_inicio = limpiarDato($_POST['fecha_inicio'] ?? '', $conexion);
        $fecha_fin = limpiarDato($_POST['fecha_fin'] ?? '', $conexion);
        if (!empty($fecha_inicio) && !empty($fecha_fin)) {
            $fecha_inicio_formateada = date('d-m-Y', strtotime($fecha_inicio));
            $fecha_fin_formateada = date('d-m-Y', strtotime($fecha_fin));
            $fecha_contrato = $fecha_inicio_formateada . '/' . $fecha_fin_formateada;
        } else {
            $fecha_contrato = '';
        }
    }
    
    // Asegurar que las variables de nombres estén definidas
    if (!isset($primer_nombre)) $primer_nombre = '';
    if (!isset($primer_apellido)) $primer_apellido = '';
    if (!isset($segundo_nombre)) $segundo_nombre = '';
    if (!isset($segundo_apellido)) $segundo_apellido = '';
    
    $relacion_iess = isset($_POST['relacion_iess']) ? limpiarDato($_POST['relacion_iess'], $conexion) : '';
    $actividad = isset($_POST['actividad']) ? limpiarDato($_POST['actividad'], $conexion) : '';
    $actividad_sectorial = isset($_POST['actividad_sectorial']) ? limpiarDato($_POST['actividad_sectorial'], $conexion) : '';
    $tiempo_dedicacion = limpiarDato($_POST['tiempo_dedicacion'] ?? '', $conexion);
    $fecha_nacimiento = limpiarDato($_POST['fecha_nacimiento'] ?? '', $conexion);
    $estado_civil = limpiarDato($_POST['estado_civil'] ?? '', $conexion);
    
    // Manejar nacionalidad y campos relacionados
    $nacionalidad_select = limpiarDato($_POST['nacionalidad'] ?? '', $conexion);
    if ($nacionalidad_select === 'Otro') {
        $nacionalidad = limpiarDato($_POST['nacionalidad_manual'] ?? '', $conexion);
        $provincia = limpiarDato($_POST['provincia_manual'] ?? '', $conexion);
        $ciudad = limpiarDato($_POST['ciudad_manual'] ?? '', $conexion);
    } else {
        $nacionalidad = $nacionalidad_select;
        $provincia = limpiarDato($_POST['provincia'] ?? '', $conexion);
        $ciudad = limpiarDato($_POST['ciudad'] ?? '', $conexion);
    }
    $direccion = limpiarDato($_POST['direccion'] ?? '', $conexion);
    $telefono_fijo = limpiarDato($_POST['telefono_fijo'] ?? '', $conexion);
    $celular = limpiarDato($_POST['celular'] ?? '', $conexion);
    $correo_electronico = limpiarDato($_POST['correo_electronico'] ?? '', $conexion);
    $tercer_nivel = limpiarDato($_POST['tercer_nivel'] ?? '', $conexion);
    $tecnologado = limpiarDato($_POST['tecnologado'] ?? '', $conexion);
    $maestria = limpiarDato($_POST['maestria'] ?? '', $conexion);
    $doctorado = limpiarDato($_POST['doctorado'] ?? '', $conexion);
    $discapacidad = limpiarDato($_POST['discapacidad'] ?? '', $conexion);
    $porcentaje_discapacidad = ($discapacidad == 'SI') ? limpiarDato($_POST['porcentaje_discapacidad'] ?? '', $conexion) : '';
    $tipo_discapacidad = ($discapacidad == 'SI') ? limpiarDato($_POST['tipo_discapacidad'] ?? '', $conexion) : '';
    $numero_conadis = ($discapacidad == 'SI') ? limpiarDato($_POST['numero_conadis'] ?? '', $conexion) : '';
    
    // Nuevos campos agregados
    $sueldo_raw = limpiarDato($_POST['sueldo'] ?? '', $conexion);
    $sueldo = !empty($sueldo_raw) ? $sueldo_raw . '$' : ''; // Agregar signo de dólar
    $periodo_academico = limpiarDato($_POST['periodo_academico'] ?? '', $conexion);
    $ubicacion_trabajo = limpiarDato($_POST['ubicacion_trabajo'] ?? '', $conexion);
    
    // Manejo de foto de perfil
    $foto_perfil = '';
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] == 0) {
        $archivo = $_FILES['foto_perfil'];
        $nombre_archivo = $archivo['name'];
        $tipo_archivo = $archivo['type'];
        $tamaño_archivo = $archivo['size'];
        $archivo_temporal = $archivo['tmp_name'];
        
        // Validar tipo de archivo
        $tipos_permitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($tipo_archivo, $tipos_permitidos)) {
            $errores[] = "Tipo de archivo no permitido. Solo se permiten JPG, PNG y GIF";
        }
        
        // Validar tamaño (2MB máximo)
        if ($tamaño_archivo > 2 * 1024 * 1024) {
            $errores[] = "El archivo es demasiado grande. Tamaño máximo: 2MB";
        }
        
        if (empty($errores)) {
            // Crear directorio si no existe
            $directorio_fotos = 'uploads/fotos_perfil/';
            if (!file_exists($directorio_fotos)) {
                mkdir($directorio_fotos, 0777, true);
            }
            
            // Generar nombre único para el archivo
            $extension = pathinfo($nombre_archivo, PATHINFO_EXTENSION);
            $nombre_unico = uniqid() . '_' . time() . '.' . $extension;
            $ruta_destino = $directorio_fotos . $nombre_unico;
            
            // Mover archivo al directorio de destino
            if (move_uploaded_file($archivo_temporal, $ruta_destino)) {
                $foto_perfil = $ruta_destino;
            } else {
                $errores[] = "Error al subir la foto de perfil";
            }
        }
    }
    
    // Validar datos obligatorios
    $errores = [];
    
    if (empty($apellidos_nombres)) {
        $errores[] = "El campo Apellidos y Nombres es obligatorio";
    }
    
    if (empty($ci_pass)) {
        $errores[] = "El campo CI/PASS es obligatorio";
    } elseif (!validarCIoPasaporte($ci_pass)) {
        $errores[] = "El formato de CI/PASS no es válido";
    } elseif ($ci_pass === 'a') {
        $errores[] = "El valor 'a' no es válido para el campo CI/PASS. Por favor ingrese un valor válido.";
    }
    
    // Si hay errores, devolver respuesta con errores
    if (!empty($errores)) {
        echo json_encode(['error' => $errores]);
        exit;
    }
    
    if (empty($num_contrato)) {
        $errores[] = "El número de contrato es obligatorio";
    }
    
    // Validar fechas solo si es contrato con fecha de finalización
    if ($fecha_contrato_tipo === 'Facturación') {
        if (empty($fecha_inicio)) {
            $errores[] = "La fecha de inicio de contrato es obligatoria";
        } elseif (!validarFecha($fecha_inicio)) {
            $errores[] = "El formato de fecha de inicio no es válido";
        }
        
        if (empty($fecha_fin)) {
            $errores[] = "La fecha de finalización de contrato es obligatoria";
        } elseif (!validarFecha($fecha_fin)) {
            $errores[] = "El formato de fecha de finalización no es válido";
        }
    }
    
    if (empty($fecha_nacimiento)) {
        $errores[] = "La fecha de nacimiento es obligatoria";
    } elseif (!validarFecha($fecha_nacimiento)) {
        $errores[] = "El formato de fecha de nacimiento no es válido";
    }
    
    if (empty($estado_civil)) {
        $errores[] = "El estado civil es obligatorio";
    }
    
    if (empty($nacionalidad)) {
        $errores[] = "La nacionalidad es obligatoria";
    }
    
    if (empty($provincia)) {
        $errores[] = "La provincia es obligatoria";
    }
    
    if (empty($ciudad)) {
        $errores[] = "La ciudad es obligatoria";
    }
    
    if (empty($direccion)) {
        $errores[] = "La dirección es obligatoria";
    }
    
    if (empty($celular)) {
        $errores[] = "El número de celular es obligatorio";
    }
    
    if (empty($correo_electronico)) {
        $errores[] = "El correo electrónico es obligatorio";
    } elseif (!filter_var($correo_electronico, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El formato de correo electrónico no es válido";
    }
    
    if (empty($discapacidad)) {
        $errores[] = "Debe indicar si tiene discapacidad";
    }
    
    if ($discapacidad == 'SI') {
        if (empty($porcentaje_discapacidad)) {
            $errores[] = "El porcentaje de discapacidad es obligatorio";
        } elseif (!is_numeric($porcentaje_discapacidad) || $porcentaje_discapacidad < 1 || $porcentaje_discapacidad > 100) {
            $errores[] = "El porcentaje de discapacidad debe ser un número entre 1 y 100";
        }
        
        if (empty($tipo_discapacidad)) {
            $errores[] = "El tipo de discapacidad es obligatorio";
        }
        
        if (empty($numero_conadis)) {
            $errores[] = "El número CONADIS es obligatorio";
        }
    }
    
    // Si hay errores, devolver respuesta con errores
    if (!empty($errores)) {
        echo json_encode(['error' => $errores]);
        exit;
    }
    
    // Formatear fechas para MySQL
    $fecha_inicio_mysql = formatearFechaParaMySQL($fecha_inicio);
    $fecha_fin_mysql = formatearFechaParaMySQL($fecha_fin);
    $fecha_nacimiento_mysql = formatearFechaParaMySQL($fecha_nacimiento);
    
    // Procesar según el área seleccionada
    $tipo_area = strtolower($nombre_area);
    
    // Obtener datos comunes del formulario
    $primer_nombre = limpiarDato($_POST['primer_nombre'] ?? '', $conexion);
    $primer_apellido = limpiarDato($_POST['primer_apellido'] ?? '', $conexion);
    $segundo_nombre = limpiarDato($_POST['segundo_nombre'] ?? '', $conexion);
    $segundo_apellido = limpiarDato($_POST['segundo_apellido'] ?? '', $conexion);
    $ci_pass = limpiarDato($_POST['ci_pass'] ?? '', $conexion);
    $num_contrato = limpiarDato($_POST['num_contrato'] ?? '', $conexion);
    
    // Validar datos obligatorios
    $errores = [];
    
    if (empty($primer_nombre) || empty($primer_apellido)) {
        $errores[] = "Los campos de nombre y apellido son obligatorios";
    }
    
    if (empty($ci_pass)) {
        $errores[] = "El campo CI/PASS es obligatorio";
    } elseif (!validarCIoPasaporte($ci_pass)) {
        $errores[] = "El formato de CI/PASS no es válido";
    } elseif ($ci_pass === 'a') {
        $errores[] = "El valor 'a' no es válido para el campo CI/PASS. Por favor ingrese un valor válido.";
    }
    
    // Si hay errores, devolver respuesta con errores
    if (!empty($errores)) {
        echo json_encode(['error' => $errores]);
        exit;
    }
    
    // Insertar en la tabla usuario
    $sql_usuario = "INSERT INTO usuario (ci_pass, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido,
                   numero_contrato_trabajo, relacion_iess, actividad, actividad_sectorial, tiempo_dedicacion,
                   fecha_nacimiento, estado_civil, nacionalidad, provincia, ciudad, direccion, telefono_fijo,
                   celular, email, tercer_nivel, tecnologiado, maestria, doctorado, discapacidad,
                   porcentaje_discapacidad, tipo_discapacidad, numero_conadis, foto_perfil, sueldo,
                   periodo_academico, ubicacion_trabajo, tipo_contrato, fecha_contrato, cargo)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_usuario = $conexion->prepare($sql_usuario);
    
    if (!$stmt_usuario) {
        echo json_encode(['error' => 'Error en prepare usuario: ' . $conexion->error]);
        exit;
    }
    
    // Convertir fecha de nacimiento a formato MySQL
    $fecha_nacimiento_mysql = '';
    if (!empty($fecha_nacimiento)) {
        $fecha_nacimiento_mysql = date('Y-m-d', strtotime($fecha_nacimiento));
    }
    
    // Convertir fecha_contrato a formato MySQL si es necesario
    $fecha_contrato_mysql = '';
    if (!empty($fecha_contrato)) {
        if ($tipo_contrato === 'Facturación') {
            // Para contratos de facturación, convertir el rango de fechas
            if (strpos($fecha_contrato, '/') !== false) {
                $fechas = explode('/', $fecha_contrato);
                $fecha_inicio = $fechas[0];
                $fecha_fin = $fechas[1];
                
                // Convertir fechas de DD-MM-YYYY a YYYY-MM-DD
                if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $fecha_inicio, $matches_inicio)) {
                    $fecha_inicio_mysql = $matches_inicio[3] . '-' . $matches_inicio[2] . '-' . $matches_inicio[1];
                }
                
                if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $fecha_fin, $matches_fin)) {
                    $fecha_fin_mysql = $matches_fin[3] . '-' . $matches_fin[2] . '-' . $matches_fin[1];
                }
                
                $fecha_contrato_mysql = $fecha_inicio_mysql . '/' . $fecha_fin_mysql;
            }
        } elseif ($tipo_contrato === 'Ocasional') {
            // Para contratos ocasionales, procesar el rango de fechas
            if (strpos($fecha_contrato, '/') !== false) {
                $fechas = explode('/', $fecha_contrato);
                $fecha_inicio = $fechas[0];
                $fecha_fin = $fechas[1];
                
                // Convertir fechas de DD-MM-YYYY a YYYY-MM-DD
                if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $fecha_inicio, $matches_inicio)) {
                    $fecha_inicio_mysql = $matches_inicio[3] . '-' . $matches_inicio[2] . '-' . $matches_inicio[1];
                }
                
                if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $fecha_fin, $matches_fin)) {
                    $fecha_fin_mysql = $matches_fin[3] . '-' . $matches_fin[2] . '-' . $matches_fin[1];
                }
                
                $fecha_contrato_mysql = $fecha_inicio_mysql . '/' . $fecha_fin_mysql;
            }
        } elseif ($tipo_contrato === 'Indefinido') {
            // Para contratos indefinidos, convertir fecha única
            if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $fecha_contrato, $matches)) {
                $fecha_contrato_mysql = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
            }
        }
    }
    
    // Si fecha_contrato_mysql está vacío, usar NULL
    $fecha_contrato_final = empty($fecha_contrato_mysql) ? NULL : $fecha_contrato_mysql;
    
    // Definir cargo por defecto
    $cargo = '';
    
    $stmt_usuario->bind_param("ssssssssssssssssssssssssssssssssss", 
        $ci_pass, $primer_nombre, $primer_apellido, $segundo_nombre, $segundo_apellido,
        $num_contrato, $relacion_iess, $actividad, $actividad_sectorial, $tiempo_dedicacion,
        $fecha_nacimiento_mysql, $estado_civil, $nacionalidad, $provincia, $ciudad, $direccion, $telefono_fijo,
        $celular, $correo_electronico, $tercer_nivel, $tecnologado, $maestria, $doctorado, $discapacidad,
        $porcentaje_discapacidad, $tipo_discapacidad, $numero_conadis, $foto_perfil, $sueldo,
        $periodo_academico, $ubicacion_trabajo, $tipo_contrato, $fecha_contrato_final, $cargo);
    
    if (!$stmt_usuario->execute()) {
        echo json_encode(['error' => 'Error al insertar usuario: ' . $stmt_usuario->error]);
        exit;
    }
    
    // Obtener el ID del usuario insertado
    $id_usuario = $conexion->insert_id;
    $stmt_usuario->close();
    
    // Insertar en la tabla area_usuario
    $sql_area_usuario = "INSERT INTO area_usuario (id_area, id_usuario, numero) VALUES (?, ?, ?)";
    $stmt_area_usuario = $conexion->prepare($sql_area_usuario);
    
    if (!$stmt_area_usuario) {
        echo json_encode(['error' => 'Error en prepare area_usuario: ' . $conexion->error]);
        exit;
    }
    
    $stmt_area_usuario->bind_param("iii", $id_area, $id_usuario, $numero);
    
    if (!$stmt_area_usuario->execute()) {
        echo json_encode(['error' => 'Error al insertar area_usuario: ' . $stmt_area_usuario->error]);
        exit;
    }
    
    $stmt_area_usuario->close();
    
    // Procesar datos adicionales según el tipo de área
    switch($tipo_area) {
        case 'administración':
        case 'administracion':
            procesarAdministracion($conexion, $id_usuario, $id_area);
            break;
        case 'docentes':
            procesarDocentes($conexion, $id_usuario, $id_area);
            break;
        case 'facturación':
        case 'facturacion':
            procesarFacturacion($conexion, $id_usuario, $id_area);
            break;
        default:
            // Para cualquier otro tipo de área, usar el procesamiento genérico
            procesarGenerico($conexion, $id_usuario, $id_area, $nombre_area);
            break;
    }
    
    // Verificar estructura de tabla y construir consulta dinámicamente
    $result = $conexion->query("DESCRIBE $tabla");
    $columns = [];
    while($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    // Construir la consulta SQL dinámicamente según las columnas existentes
    $columnsStr = implode(', ', $columns);
    $placeholders = str_repeat('?, ', count($columns) - 1) . '?';
    $sql = "INSERT INTO $tabla ($columnsStr) VALUES ($placeholders)";
    
    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        echo json_encode(['error' => 'Error en prepare: ' . $conexion->error]);
        exit;
    }
    
    // Preparar valores según las columnas existentes
    $values = [];
    $types = '';
    
    foreach($columns as $column) {
        switch($column) {
            case 'id':
                // Skip auto-increment ID if exists
                continue 2;
            case 'id_registro':
                $values[] = $id_registro;
                $types .= 'i';
                break;
            case 'numero':
                $values[] = $numero;
                $types .= 'i';
                break;
            case 'matriz':
                $values[] = $matriz;
                $types .= 's';
                break;
            case 'id_local':
                $values[] = $id_local;
                $types .= 'i';
                break;
            case 'primer_nombre':
                $values[] = $primer_nombre;
                $types .= 's';
                break;
            case 'primer_apellido':
                $values[] = $primer_apellido;
                $types .= 's';
                break;
            case 'segundo_nombre':
                $values[] = $segundo_nombre;
                $types .= 's';
                break;
            case 'segundo_apellido':
                $values[] = $segundo_apellido;
                $types .= 's';
                break;
            case 'ci_pass':
                $values[] = $ci_pass;
                $types .= 's';
                break;
            case 'numero_contrato_trabajo':
                $values[] = $num_contrato;
                $types .= 's';
                break;
            case 'fecha_contrato':
                $values[] = $fecha_contrato;
                $types .= 's';
                break;
            case 'relacion_iess':
                $values[] = $relacion_iess;
                $types .= 's';
                break;
            case 'actividad':
                $values[] = $actividad;
                $types .= 's';
                break;
            case 'actividad_sectorial':
                $values[] = $actividad_sectorial;
                $types .= 's';
                break;
            case 'tiempo_dedicacion':
                $values[] = $tiempo_dedicacion;
                $types .= 's';
                break;
            case 'fecha_nacimiento':
                $values[] = $fecha_nacimiento_mysql;
                $types .= 's';
                break;
            case 'estado_civil':
                $values[] = $estado_civil;
                $types .= 's';
                break;
            case 'nacionalidad':
                $values[] = $nacionalidad;
                $types .= 's';
                break;
            case 'ciudad':
                $values[] = $ciudad;
                $types .= 's';
                break;
            case 'provincia':
                $values[] = $provincia;
                $types .= 's';
                break;
            case 'direccion':
                $values[] = $direccion;
                $types .= 's';
                break;
            case 'telefono_fijo':
                $values[] = $telefono_fijo;
                $types .= 's';
                break;
            case 'celular':
                $values[] = $celular;
                $types .= 's';
                break;
            case 'email':
                $values[] = $correo_electronico;
                $types .= 's';
                break;
            case 'tercer_nivel':
                $values[] = $tercer_nivel;
                $types .= 's';
                break;
            case 'tecnologiado':
                $values[] = $tecnologado;
                $types .= 's';
                break;
            case 'maestria':
                $values[] = $maestria;
                $types .= 's';
                break;
            case 'doctorado':
                $values[] = $doctorado;
                $types .= 's';
                break;
            case 'discapacidad':
                $values[] = $discapacidad;
                $types .= 's';
                break;
            case 'porcentaje_discapacidad':
                $values[] = $porcentaje_discapacidad;
                $types .= 's';
                break;
            case 'tipo_discapacidad':
                $values[] = $tipo_discapacidad;
                $types .= 's';
                break;
            case 'numero_conadis':
                $values[] = $numero_conadis;
                $types .= 's';
                break;
            case 'foto_perfil':
                $values[] = $foto_perfil;
                $types .= 's';
                break;
            case 'sueldo':
                $values[] = $sueldo;
                $types .= 's';
                break;
            case 'periodo_academico':
                $values[] = $periodo_academico;
                $types .= 's';
                break;
            case 'ubicacion_trabajo':
                $values[] = $ubicacion_trabajo;
                $types .= 's';
                break;
            default:
                // Para columnas no reconocidas, usar valor vacío
                $values[] = '';
                $types .= 's';
                break;
        }
    }
    
    // Bind parameters
    $stmt->bind_param($types, ...$values);
    
    // Ejecutar la consulta
    if ($stmt->execute()) {
        // Redirigir a la página de confirmación
        header('Location: confirmacion_usuario.php');
        exit;
    } else {
        echo json_encode(['error' => 'Error al guardar los datos: ' . $stmt->error]);
    }

// Cerrar la conexión
$conexion->close();
} else {
    // Si no es una petición POST, redirigir a la página principal
    header('Location: index.php');
    exit;
}
?>