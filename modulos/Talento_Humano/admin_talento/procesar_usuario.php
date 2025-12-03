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
    $resultado_fecha = procesarFechaContrato($conexion, $fecha_contrato_tipo);
    $fecha_contrato = $resultado_fecha['fecha_contrato'];
    $tipo_contrato = $resultado_fecha['tipo_contrato'];
    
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
 * @return array Array con dos elementos: fecha_contrato y tipo_contrato
 */
function procesarFechaContrato($conexion, $fecha_contrato_tipo) {
    // Inicializar el array de retorno
    $resultado = [
        'fecha_contrato' => '',
        'tipo_contrato' => $fecha_contrato_tipo
    ];
    
    if ($fecha_contrato_tipo === 'Facturación') {
        $fecha_inicio = limpiarDato($_POST['fecha_inicio_especifica'] ?? '', $conexion);
        $fecha_fin = limpiarDato($_POST['fecha_fin_especifica'] ?? '', $conexion);
        
        // Para Facturación, usar tanto la fecha de inicio como la de fin
        if (!empty($fecha_inicio) && !empty($fecha_fin)) {
            // Formatear las fechas para el campo fecha_contrato en formato DD-MM-YYYY/DD-MM-YYYY
            $fecha_inicio_formateada = date('d-m-Y', strtotime($fecha_inicio));
            $fecha_fin_formateada = date('d-m-Y', strtotime($fecha_fin));
            $resultado['fecha_contrato'] = $fecha_inicio_formateada . '/' . $fecha_fin_formateada;
        } elseif (!empty($fecha_inicio)) {
            // Si solo hay fecha de inicio, formatearla
            $fecha_inicio_formateada = date('d-m-Y', strtotime($fecha_inicio));
            // Pero asegurarse de que se guarde en el formato requerido DD-MM-YYYY/DD-MM-YYYY
            $resultado['fecha_contrato'] = $fecha_inicio_formateada . '/' . $fecha_inicio_formateada;
        }
        
        // Asegurarse de que el tipo de contrato esté correctamente asignado
        $resultado['tipo_contrato'] = 'Facturación';
    } elseif ($fecha_contrato_tipo === 'Ocasional') {
        // Para contratos ocasionales, extraer solo las fechas sin el tipo
        $fecha_contrato_completo = limpiarDato($_POST['fecha_contrato'] ?? '', $conexion);
        if (empty($fecha_contrato_completo)) {
            $fecha_contrato_completo = limpiarDato($_POST['fecha_contrato_hidden'] ?? '', $conexion);
        }
        // Extraer solo la parte de fechas (quitar '/Ocasional' del final)
        if (strpos($fecha_contrato_completo, '/Ocasional') !== false) {
            $partes = explode('/Ocasional', $fecha_contrato_completo);
            $resultado['fecha_contrato'] = $partes[0];
        } else {
            // Si no tiene el formato esperado, intentar extraer las fechas
            $resultado['fecha_contrato'] = $fecha_contrato_completo;
            // Eliminar cualquier texto después de las fechas
            if (preg_match('/(\d{2}-\d{2}-\d{4}\/\d{2}-\d{2}-\d{4})/', $resultado['fecha_contrato'], $matches)) {
                $resultado['fecha_contrato'] = $matches[1];
            }
        }
        
        // Asegurarse de que la fecha esté en el formato correcto
        if (empty($resultado['fecha_contrato'])) {
            $resultado['fecha_contrato'] = '';
        }
        
        // Asegurarse de que el tipo de contrato esté correctamente asignado sin incluir la fecha
        $resultado['tipo_contrato'] = 'Ocasional';
        
    } elseif ($fecha_contrato_tipo === 'Indefinido') {
        // Para contratos indefinidos, guardar solo la fecha de inicio
        $fecha_inicio = limpiarDato($_POST['fecha_inicio_contrato'] ?? '', $conexion);
        
        // Verificar si fecha_inicio_contrato contiene '/Indefinido'
        if (strpos($fecha_inicio, '/Indefinido') !== false) {
            // Extraer solo la fecha sin '/Indefinido'
            $partes = explode('/Indefinido', $fecha_inicio);
            $fecha_inicio = $partes[0];
        }
        
        // Formatear la fecha para el campo fecha_contrato
        if (!empty($fecha_inicio)) {
            // Verificar si la fecha ya está en formato dd-mm-yyyy
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $fecha_inicio)) {
                $resultado['fecha_contrato'] = $fecha_inicio;
            } else {
                $resultado['fecha_contrato'] = date('d-m-Y', strtotime($fecha_inicio));
            }
        }
        
        // Asegurarse de que la fecha esté en el formato correcto
        if (empty($resultado['fecha_contrato'])) {
            $resultado['fecha_contrato'] = '';
        }
        
        // Asegurarse de que el tipo de contrato esté correctamente asignado sin incluir la fecha
        $resultado['tipo_contrato'] = 'Indefinido';
        
    } elseif ($fecha_contrato_tipo === 'Terminado (No labora)') {
        // Para contratos terminados, no se requiere fecha
        $resultado['fecha_contrato'] = '';
        // Asegurarse de que el tipo de contrato esté correctamente asignado
        $resultado['tipo_contrato'] = 'Terminado (No labora)';
    } else {
        $fecha_inicio = limpiarDato($_POST['fecha_inicio'] ?? '', $conexion);
        $fecha_fin = limpiarDato($_POST['fecha_fin'] ?? '', $conexion);
        if (!empty($fecha_inicio) && !empty($fecha_fin)) {
            $fecha_inicio_formateada = date('d-m-Y', strtotime($fecha_inicio));
            $fecha_fin_formateada = date('d-m-Y', strtotime($fecha_fin));
            $resultado['fecha_contrato'] = $fecha_inicio_formateada . '/' . $fecha_fin_formateada;
        }
    }
    
    return $resultado;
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
    
    // Manejar fechas de contrato y tipo de contrato
    $fecha_contrato_tipo = limpiarDato($_POST['fecha_contrato_tipo'] ?? '', $conexion);
    
    // Depuración: verificar qué valores llegan del formulario
    error_log("DEBUG - fecha_contrato_tipo recibido: " . $fecha_contrato_tipo);
    error_log("DEBUG - fecha_contrato recibido: " . ($_POST['fecha_contrato'] ?? 'no definida'));
    error_log("DEBUG - fecha_contrato_hidden recibido: " . ($_POST['fecha_contrato_hidden'] ?? 'no definida'));
    error_log("DEBUG - fecha_inicio_contrato recibido: " . ($_POST['fecha_inicio_contrato'] ?? 'no definida'));
    
    // Asignar el tipo de contrato a una variable separada según el tipo seleccionado
    if ($fecha_contrato_tipo === 'Facturación') {
        $tipo_contrato = 'Facturación';
        $fecha_inicio = limpiarDato($_POST['fecha_inicio_especifica'] ?? '', $conexion);
        $fecha_fin = limpiarDato($_POST['fecha_fin_especifica'] ?? '', $conexion);
        
        // Formatear las fechas para el campo fecha_contrato
        if (!empty($fecha_inicio) && !empty($fecha_fin)) {
            $fecha_inicio_formateada = date('d-m-Y', strtotime($fecha_inicio));
            $fecha_fin_formateada = date('d-m-Y', strtotime($fecha_fin));
            $fecha_contrato = $fecha_inicio_formateada . '/' . $fecha_fin_formateada;
        } else {
            $fecha_contrato = '';
        }
    } elseif ($fecha_contrato_tipo === 'Ocasional') {
        $tipo_contrato = 'Ocasional';
        // Para contratos ocasionales, usar directamente el valor del campo oculto
        $fecha_contrato = limpiarDato($_POST['fecha_contrato'] ?? '', $conexion);
        
        // Si no hay valor en fecha_contrato, intentar con fecha_contrato_hidden
        if (empty($fecha_contrato)) {
            $fecha_contrato = limpiarDato($_POST['fecha_contrato_hidden'] ?? '', $conexion);
        }
        
        // Asegurarse de que la fecha esté en el formato correcto
        if (empty($fecha_contrato)) {
            $fecha_contrato = '';
        }
    } elseif ($fecha_contrato_tipo === 'Indefinido') {
        $tipo_contrato = 'Indefinido';
        // Para contratos indefinidos, guardar solo la fecha de inicio
        $fecha_inicio = limpiarDato($_POST['fecha_inicio_contrato'] ?? '', $conexion);
        
        if (!empty($fecha_inicio)) {
            // Si la fecha viene en formato dd/mm/yyyy, convertir a dd-mm-yyyy
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $fecha_inicio)) {
                $fecha_contrato = str_replace('/', '-', $fecha_inicio);
            }
            // Si la fecha ya está en formato dd-mm-yyyy
            elseif (preg_match('/^\d{2}-\d{2}-\d{4}$/', $fecha_inicio)) {
                $fecha_contrato = $fecha_inicio;
            }
            // Para otros formatos, intentar convertir manteniendo el orden correcto
            else {
                // Intentar parsear la fecha asumiendo formato dd/mm/yyyy o dd-mm-yyyy
                $partes = preg_split('/[\/\-]/', $fecha_inicio);
                if (count($partes) == 3) {
                    $fecha_contrato = $partes[0] . '-' . $partes[1] . '-' . $partes[2];
                } else {
                    $fecha_contrato = date('d-m-Y', strtotime($fecha_inicio));
                }
            }
        } else {
            $fecha_contrato = '';
        }
        
        // Asegurarse de que la fecha esté en el formato correcto
        if (empty($fecha_contrato)) {
            $fecha_contrato = '';
        }
    } elseif ($fecha_contrato_tipo === 'Terminado (No labora)') {
        $tipo_contrato = 'Terminado (No labora)';
        // Para contratos terminados, no se requiere fecha
        $fecha_contrato = '';
    } else {
        // Para otros tipos de contrato, usar el valor original como tipo
        $tipo_contrato = $fecha_contrato_tipo;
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
    
    // Obtener contraseña del formulario
    $contrasena = '';
    if (isset($_POST['contrasena'])) {
        $contrasena = limpiarDato($_POST['contrasena'], $conexion);
    }
    
    // Función para convertir 'No especificado' a NULL
    function convertirNoEspecificado($valor) {
    return (empty(trim($valor)) || trim($valor) === '') ? 'No especificado' : $valor;
}
    
    // Aplicar conversión a campos que pueden tener 'No especificado'
    $estado_civil = convertirNoEspecificado($estado_civil);
    $nacionalidad = convertirNoEspecificado($nacionalidad);
    $provincia = convertirNoEspecificado($provincia);
    $ciudad = convertirNoEspecificado($ciudad);
    $direccion = convertirNoEspecificado($direccion);
    $telefono_fijo = convertirNoEspecificado($telefono_fijo);
    $celular = convertirNoEspecificado($celular);
    $correo_electronico = convertirNoEspecificado($correo_electronico);
    $tercer_nivel = convertirNoEspecificado($tercer_nivel);
    $tecnologado = convertirNoEspecificado($tecnologado);
    $maestria = convertirNoEspecificado($maestria);
    $doctorado = convertirNoEspecificado($doctorado);
    $num_contrato = convertirNoEspecificado($num_contrato);
    $relacion_iess = convertirNoEspecificado($relacion_iess);
    $actividad = convertirNoEspecificado($actividad);
    $actividad_sectorial = convertirNoEspecificado($actividad_sectorial);
    $tiempo_dedicacion = convertirNoEspecificado($tiempo_dedicacion);
    // $cargo eliminado - ahora se maneja con relación muchos a muchos
    $sueldo = convertirNoEspecificado($sueldo);
    $periodo_academico = convertirNoEspecificado($periodo_academico);
    $ubicacion_trabajo = convertirNoEspecificado($ubicacion_trabajo);
    $tipo_contrato = convertirNoEspecificado($tipo_contrato);
    $discapacidad = limpiarDato($_POST['discapacidad'] ?? '', $conexion);
    $porcentaje_discapacidad = ($discapacidad == 'SI') ? limpiarDato($_POST['porcentaje_discapacidad'] ?? '', $conexion) : '';
    $tipo_discapacidad = ($discapacidad == 'SI') ? limpiarDato($_POST['tipo_discapacidad'] ?? '', $conexion) : '';
    $numero_conadis = ($discapacidad == 'SI') ? limpiarDato($_POST['numero_conadis'] ?? '', $conexion) : '';
    
    // Nuevos campos agregados
    $sueldo_raw = limpiarDato($_POST['sueldo'] ?? '', $conexion);
    $sueldo = !empty($sueldo_raw) ? $sueldo_raw . '$' : ''; // Agregar signo de dólar
    $periodo_academico = limpiarDato($_POST['periodo_academico'] ?? '', $conexion);
    $ubicacion_trabajo = limpiarDato($_POST['ubicacion_trabajo'] ?? '', $conexion);
    
    // Campos adicionales que podrían estar faltando
    // Ya no necesitamos asignar tipo_contrato aquí, ya que se asigna en la sección de manejo de fechas de contrato
    // $cargo eliminado - ahora se maneja con relación muchos a muchos
    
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
    
    // Formatear fecha_contrato para MySQL
    $fecha_contrato_mysql = null;
    
    // Procesar según el tipo de contrato
    if ($tipo_contrato === 'Facturación') {
        // Para Facturación, procesar el rango de fechas
        if ($fecha_contrato_tipo === 'Facturación') {
            // Obtener directamente las fechas de inicio y fin específicas
            $fecha_inicio = limpiarDato($_POST['fecha_inicio_especifica'] ?? '', $conexion);
            $fecha_fin = limpiarDato($_POST['fecha_fin_especifica'] ?? '', $conexion);
            
            if (!empty($fecha_inicio)) {
                // Convertir directamente al formato MySQL (YYYY-MM-DD)
                try {
                    // Intentar convertir la fecha al formato MySQL
                    $fecha_inicio_mysql = date('Y-m-d', strtotime($fecha_inicio));
                } catch (Exception $e) {
                    // Si hay error, intentar con el método alternativo
                    $fecha_inicio_formateada = str_replace('-', '/', $fecha_inicio);
                    $fecha_inicio_mysql = formatearFechaParaMySQL($fecha_inicio_formateada);
                    
                    if (!$fecha_inicio_mysql) {
                        $fecha_inicio_mysql = date('Y-m-d', strtotime(str_replace('-', '/', $fecha_inicio)));
                    }
                }
                
                // Si hay fecha de fin, procesarla también
                if (!empty($fecha_fin)) {
                    try {
                        // Intentar convertir la fecha al formato MySQL
                        $fecha_fin_mysql = date('Y-m-d', strtotime($fecha_fin));
                    } catch (Exception $e) {
                        // Si hay error, intentar con el método alternativo
                        $fecha_fin_formateada = str_replace('-', '/', $fecha_fin);
                        $fecha_fin_mysql = formatearFechaParaMySQL($fecha_fin_formateada);
                        
                        if (!$fecha_fin_mysql) {
                            $fecha_fin_mysql = date('Y-m-d', strtotime(str_replace('-', '/', $fecha_fin)));
                        }
                    }
                    
                    // Para tipo Facturación, guardar ambas fechas separadas por /
                    $fecha_contrato_mysql = $fecha_inicio_mysql . '/' . $fecha_fin_mysql;
                } else {
                    // Si solo hay fecha de inicio, usar la misma fecha para inicio y fin
                    $fecha_contrato_mysql = $fecha_inicio_mysql . '/' . $fecha_inicio_mysql;
                }
            }
        } else if (!empty($fecha_contrato) && strpos($fecha_contrato, '/') !== false) {
            // Procesar desde el formato guardado en fecha_contrato
            $partes_fecha = explode('/', $fecha_contrato);
            if (count($partes_fecha) == 2) {
                // Convertir ambas fechas al formato MySQL y guardarlas separadas por /
                $fecha_inicio_parte = str_replace('-', '/', $partes_fecha[0]); // Convertir dd-mm-yyyy a dd/mm/yyyy
                $fecha_fin_parte = str_replace('-', '/', $partes_fecha[1]); // Convertir dd-mm-yyyy a dd/mm/yyyy
                
                $fecha_inicio_mysql_parte = formatearFechaParaMySQL($fecha_inicio_parte);
                $fecha_fin_mysql_parte = formatearFechaParaMySQL($fecha_fin_parte);
                
                if ($fecha_inicio_mysql_parte && $fecha_fin_mysql_parte) {
                    $fecha_contrato_mysql = $fecha_inicio_mysql_parte . '/' . $fecha_fin_mysql_parte;
                } else {
                    // Si alguna de las fechas no se pudo formatear, intentar con otro método
                    $fecha_inicio_formateada = date('Y-m-d', strtotime(str_replace('-', '/', $partes_fecha[0])));
                    $fecha_fin_formateada = date('Y-m-d', strtotime(str_replace('-', '/', $partes_fecha[1])));
                    $fecha_contrato_mysql = $fecha_inicio_formateada . '/' . $fecha_fin_formateada;
                }
            }
        }
    } elseif ($tipo_contrato === 'Ocasional') {
        // Para Ocasional, procesar el rango de fechas
        $fecha_contrato_ocasional = $fecha_contrato;
        
        // Si $fecha_contrato está vacío, intentar obtener directamente del POST
        if (empty($fecha_contrato_ocasional)) {
            $fecha_contrato_ocasional = limpiarDato($_POST['fecha_contrato'] ?? '', $conexion);
            if (empty($fecha_contrato_ocasional)) {
                $fecha_contrato_ocasional = limpiarDato($_POST['fecha_contrato_hidden'] ?? '', $conexion);
            }
        }
        
        if (!empty($fecha_contrato_ocasional) && strpos($fecha_contrato_ocasional, '/') !== false) {
            $partes_fecha = explode('/', $fecha_contrato_ocasional);
            if (count($partes_fecha) == 2) {
                // Convertir ambas fechas al formato MySQL y guardarlas separadas por /
                $fecha_inicio_parte = str_replace('-', '/', $partes_fecha[0]); // Convertir dd-mm-yyyy a dd/mm/yyyy
                $fecha_fin_parte = str_replace('-', '/', $partes_fecha[1]); // Convertir dd-mm-yyyy a dd/mm/yyyy
                
                $fecha_inicio_mysql_parte = formatearFechaParaMySQL($fecha_inicio_parte);
                $fecha_fin_mysql_parte = formatearFechaParaMySQL($fecha_fin_parte);
                
                if ($fecha_inicio_mysql_parte && $fecha_fin_mysql_parte) {
                    $fecha_contrato_mysql = $fecha_inicio_mysql_parte . '/' . $fecha_fin_mysql_parte;
                } else {
                    // Si alguna de las fechas no se pudo formatear, intentar con otro método
                    $fecha_inicio_formateada = date('Y-m-d', strtotime(str_replace('-', '/', $partes_fecha[0])));
                    $fecha_fin_formateada = date('Y-m-d', strtotime(str_replace('-', '/', $partes_fecha[1])));
                    $fecha_contrato_mysql = $fecha_inicio_formateada . '/' . $fecha_fin_formateada;
                }
            }
        }
    } elseif ($tipo_contrato === 'Indefinido') {
        // Para Indefinido, procesar una sola fecha
        $fecha_contrato_indefinido = $fecha_contrato;
        
        // Si $fecha_contrato está vacío, intentar obtener directamente del POST
        if (empty($fecha_contrato_indefinido)) {
            $fecha_contrato_indefinido = limpiarDato($_POST['fecha_inicio_contrato'] ?? '', $conexion);
            
            // Formatear la fecha si viene directamente del POST
            if (!empty($fecha_contrato_indefinido)) {
                // Verificar si la fecha ya está en formato dd-mm-yyyy
                if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $fecha_contrato_indefinido)) {
                    // Ya está en formato correcto
                } else {
                    $fecha_contrato_indefinido = date('d-m-Y', strtotime($fecha_contrato_indefinido));
                }
            }
        }
        
        if (!empty($fecha_contrato_indefinido)) {
            // Si solo tiene una fecha en formato dd-mm-yyyy
            $fecha_simple = str_replace('-', '/', $fecha_contrato_indefinido); // Convertir dd-mm-yyyy a dd/mm/yyyy
            $fecha_contrato_mysql = formatearFechaParaMySQL($fecha_simple);
            
            // Si no se pudo formatear, intentar con otro método
            if (!$fecha_contrato_mysql) {
                $fecha_contrato_mysql = date('Y-m-d', strtotime($fecha_simple));
            }
        }
    }
    // Para 'Terminado (No labora)' y otros tipos, $fecha_contrato_mysql queda como null
    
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
    
    // Insertar en la tabla usuario con todos los campos necesarios (sin campo cargo)
    $sql_usuario = "INSERT INTO usuario (ci_pass, primer_nombre, primer_apellido, segundo_nombre, segundo_apellido, 
                   numero_contrato_trabajo, fecha_contrato, relacion_iess, actividad,
                   actividad_sectorial, tiempo_dedicacion, fecha_nacimiento, estado_civil, nacionalidad,
                   ciudad, provincia, direccion, telefono_fijo, celular, email, tercer_nivel, tecnologado,
                   maestria, doctorado, discapacidad, porcentaje_discapacidad, tipo_discapacidad, 
                   numero_conadis, foto_perfil, sueldo, periodo_academico, ubicacion_trabajo, tipo_contrato, contrasena) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_usuario = $conexion->prepare($sql_usuario);
    
    if (!$stmt_usuario) {
        echo json_encode(['error' => 'Error en prepare usuario: ' . $conexion->error]);
        exit;
    }
    
    // Asegurarse de que fecha_contrato_mysql tenga un valor válido para MySQL
    if (empty($fecha_contrato_mysql)) {
        $fecha_contrato_mysql = NULL;
    }
    
    // Depuración para verificar los valores antes de la inserción
    error_log("Tipo de contrato: " . $tipo_contrato);
    error_log("Fecha de contrato: " . $fecha_contrato);
    error_log("Fecha de contrato MySQL: " . $fecha_contrato_mysql);
    
    // Depuración adicional para contratos Ocasional e Indefinido
    if ($tipo_contrato === 'Ocasional') {
        error_log("POST fecha_contrato: " . ($_POST['fecha_contrato'] ?? 'no definida'));
        error_log("POST fecha_contrato_hidden: " . ($_POST['fecha_contrato_hidden'] ?? 'no definida'));
    }
    if ($tipo_contrato === 'Indefinido') {
        error_log("POST fecha_inicio_contrato: " . ($_POST['fecha_inicio_contrato'] ?? 'no definida'));
    }
    
    // Para Facturación, mostrar también las fechas específicas
    if ($tipo_contrato === 'Facturación') {
        error_log("Fecha inicio específica: " . ($_POST['fecha_inicio_especifica'] ?? 'no definida'));
        error_log("Fecha fin específica: " . ($_POST['fecha_fin_especifica'] ?? 'no definida'));
        
        // Para Facturación, mantener el formato de rango de fechas
        // No se elimina el formato de rango para Facturación
    }
    
    // Asegurarse de que el tipo de contrato y la fecha se guarden correctamente
    // NO sobrescribir $fecha_contrato_mysql, ya que contiene el formato correcto para MySQL
    // $fecha_contrato_mysql ya está formateado correctamente en las secciones anteriores
    
    // Depuración adicional del orden de parámetros
    error_log("Orden correcto: fecha_contrato_mysql=" . $fecha_contrato_mysql . ", tipo_contrato=" . $tipo_contrato);
    
    $stmt_usuario->bind_param("ssssssssssssssssssssssssssssssssss", 
        $ci_pass, $primer_nombre, $primer_apellido, $segundo_nombre, $segundo_apellido,
        $num_contrato, $fecha_contrato_mysql, $relacion_iess, $actividad,
        $actividad_sectorial, $tiempo_dedicacion, $fecha_nacimiento_mysql, $estado_civil, $nacionalidad, 
        $ciudad, $provincia, $direccion, $telefono_fijo, $celular, $correo_electronico,
        $tercer_nivel, $tecnologado, $maestria, $doctorado, $discapacidad,
        $porcentaje_discapacidad, $tipo_discapacidad, $numero_conadis, $foto_perfil,
        $sueldo, $periodo_academico, $ubicacion_trabajo, $tipo_contrato, $contrasena);
    
    if (!$stmt_usuario->execute()) {
        echo json_encode(['error' => 'Error al insertar usuario: ' . $stmt_usuario->error]);
        exit;
    }
    
    // Obtener el ID del usuario insertado
    $id_usuario = $conexion->insert_id;
    $stmt_usuario->close();
    
    // Procesar cargos múltiples
    if (isset($_POST['cargos']) && is_array($_POST['cargos']) && !empty($_POST['cargos'])) {
        $sql_cargo = "INSERT INTO usuario_cargos (id_usuario, id_cargo) VALUES (?, ?)";
        $stmt_cargo = $conexion->prepare($sql_cargo);
        
        if ($stmt_cargo) {
            foreach ($_POST['cargos'] as $id_cargo) {
                $id_cargo = intval($id_cargo); // Asegurar que sea un entero
                if ($id_cargo > 0) {
                    $stmt_cargo->bind_param("ii", $id_usuario, $id_cargo);
                    $stmt_cargo->execute();
                }
            }
            $stmt_cargo->close();
        }
    }
    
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
    // Código de construcción dinámica de consulta eliminado por causar errores
    // La inserción ahora se realiza directamente en la tabla usuario
    
    // Las siguientes líneas ya no son necesarias porque la inserción se realiza directamente en la tabla usuario
    // y se maneja en las funciones de procesamiento específicas
    /*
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
    */

// Cerrar la conexión
$conexion->close();
} else {
    // Si no es una petición POST, redirigir a la página principal
    header('Location: index.php');
    exit;
}
?>