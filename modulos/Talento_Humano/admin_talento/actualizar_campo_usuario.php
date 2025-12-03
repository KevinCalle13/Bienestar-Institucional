<?php
// Temporarily enable error reporting for debugging
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', 0);

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Configurar respuesta JSON
header('Content-Type: application/json');

// Inicializar respuesta
$response = [
    'success' => false,
    'message' => ''
];

// Función para convertir 'No especificado' a NULL
function convertirNoEspecificado($valor) {
    return (empty(trim($valor)) || trim($valor) === '') ? 'No especificado' : $valor;
}

// Verificar si es una solicitud POST
$request_method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';
if ($request_method === 'POST') {
    // Verificar si se recibieron los datos necesarios
    if (isset($_POST['accion']) && $_POST['accion'] === 'actualizar_campo' && isset($_POST['id_usuario']) && isset($_POST['campo'])) {
        $conexion = conectarDB();
        $id_usuario = (int)$_POST['id_usuario'];
        $campo = $_POST['campo'];
        
        // Manejar actualización de contraseña
        if ($campo === 'contrasena') {
            // Verificar que se recibieron los campos de contraseña
            if (isset($_POST['nueva_contrasena']) && isset($_POST['confirmar_contrasena'])) {
                $nueva_contrasena = limpiarDato($_POST['nueva_contrasena'], $conexion);
                $confirmar_contrasena = limpiarDato($_POST['confirmar_contrasena'], $conexion);
                
                // Verificar que las contraseñas coincidan
                if ($nueva_contrasena !== $confirmar_contrasena) {
                    $response['message'] = 'Las contraseñas no coinciden';
                    echo json_encode($response);
                    exit;
                }
                
                // Verificar longitud mínima de la contraseña
                if (strlen($nueva_contrasena) < 6) {
                    $response['message'] = 'La contraseña debe tener al menos 6 caracteres';
                    echo json_encode($response);
                    exit;
                }
                
                // Guardar la contraseña en texto plano (sin hashear)
                // Nota: Esto es para mostrar la contraseña real al usuario
                
                // Actualizar la contraseña en la base de datos
                $sql = "UPDATE usuario SET contrasena = ? WHERE id_usuario = ?";
                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("si", $nueva_contrasena, $id_usuario);
                
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Contraseña actualizada correctamente';
                } else {
                    $response['message'] = 'Error al actualizar la contraseña: ' . $conexion->error;
                }
                
                $stmt->close();
            } else {
                $response['message'] = 'Faltan campos requeridos para actualizar la contraseña';
            }
        } else {
            // Manejar otros campos
            switch ($campo) {
                case 'nombre':
                    $primer_nombre = isset($_POST['primer_nombre']) ? convertirNoEspecificado(limpiarDato($_POST['primer_nombre'], $conexion)) : '';
                    $segundo_nombre = isset($_POST['segundo_nombre']) ? convertirNoEspecificado(limpiarDato($_POST['segundo_nombre'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET primer_nombre = ?, segundo_nombre = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("ssi", $primer_nombre, $segundo_nombre, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Nombres actualizados correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'apellido':
                    $primer_apellido = isset($_POST['primer_apellido']) ? convertirNoEspecificado(limpiarDato($_POST['primer_apellido'], $conexion)) : '';
                    $segundo_apellido = isset($_POST['segundo_apellido']) ? convertirNoEspecificado(limpiarDato($_POST['segundo_apellido'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET primer_apellido = ?, segundo_apellido = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("ssi", $primer_apellido, $segundo_apellido, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Apellidos actualizados correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'ci_pass':
                    $ci_pass = isset($_POST['ci_pass']) ? convertirNoEspecificado(limpiarDato($_POST['ci_pass'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET ci_pass = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $ci_pass, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Cédula/Pasaporte actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'email':
                    $email = isset($_POST['email']) ? convertirNoEspecificado(limpiarDato($_POST['email'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET email = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $email, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Correo electrónico actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'estado':
                    $estado = isset($_POST['estado']) ? convertirNoEspecificado(limpiarDato($_POST['estado'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET estado = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $estado, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Estado actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'provincia':
                    $provincia = isset($_POST['provincia']) ? convertirNoEspecificado(limpiarDato($_POST['provincia'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET provincia = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $provincia, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Provincia actualizada correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'ciudad':
                    $ciudad = isset($_POST['ciudad']) ? convertirNoEspecificado(limpiarDato($_POST['ciudad'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET ciudad = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $ciudad, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Ciudad actualizada correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'nacionalidad':
                    $nacionalidad = isset($_POST['nacionalidad']) ? convertirNoEspecificado(limpiarDato($_POST['nacionalidad'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET nacionalidad = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $nacionalidad, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Nacionalidad actualizada correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'estado_civil':
                    $estado_civil = isset($_POST['estado_civil']) ? convertirNoEspecificado(limpiarDato($_POST['estado_civil'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET estado_civil = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $estado_civil, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Estado civil actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'fecha_nacimiento':
                    $fecha_nacimiento = isset($_POST['fecha_nacimiento']) ? convertirNoEspecificado(limpiarDato($_POST['fecha_nacimiento'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET fecha_nacimiento = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $fecha_nacimiento, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Fecha de nacimiento actualizada correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'direccion':
                    $direccion = isset($_POST['direccion']) ? convertirNoEspecificado(limpiarDato($_POST['direccion'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET direccion = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $direccion, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Dirección actualizada correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'telefono_fijo':
                    $telefono_fijo = isset($_POST['telefono_fijo']) ? convertirNoEspecificado(limpiarDato($_POST['telefono_fijo'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET telefono_fijo = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $telefono_fijo, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Teléfono fijo actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'celular':
                    $celular = isset($_POST['celular']) ? convertirNoEspecificado(limpiarDato($_POST['celular'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET celular = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $celular, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Celular actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'ubicacion_trabajo':
                    $ubicacion_trabajo = isset($_POST['ubicacion_trabajo']) ? convertirNoEspecificado(limpiarDato($_POST['ubicacion_trabajo'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET ubicacion_trabajo = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $ubicacion_trabajo, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Ubicación de trabajo actualizada correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'periodo_academico':
                    $periodo_academico = isset($_POST['periodo_academico']) ? convertirNoEspecificado(limpiarDato($_POST['periodo_academico'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET periodo_academico = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $periodo_academico, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Periodo académico actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'sueldo':
                    $sueldo = isset($_POST['sueldo']) ? convertirNoEspecificado(limpiarDato($_POST['sueldo'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET sueldo = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $sueldo, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Sueldo actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'sucursal':
                    $id_sucursal = isset($_POST['id_sucursal']) ? (int)$_POST['id_sucursal'] : 0;
                    
                    // Verificar que la sucursal existe
                    $sql_check = "SELECT id_sucursal FROM sucursal WHERE id_sucursal = ?";
                    $stmt_check = $conexion->prepare($sql_check);
                    $stmt_check->bind_param("i", $id_sucursal);
                    $stmt_check->execute();
                    $result_check = $stmt_check->get_result();
                    
                    if ($result_check->num_rows > 0) {
                        // Buscar un área disponible en la nueva sucursal
                        $sql_nueva_area = "SELECT id_area FROM area WHERE id_sucursal = ? LIMIT 1";
                        $stmt_nueva_area = $conexion->prepare($sql_nueva_area);
                        $stmt_nueva_area->bind_param("i", $id_sucursal);
                        $stmt_nueva_area->execute();
                        $resultado_nueva_area = $stmt_nueva_area->get_result();
                        
                        if ($resultado_nueva_area && $resultado_nueva_area->num_rows > 0) {
                            $fila_nueva_area = $resultado_nueva_area->fetch_assoc();
                            $id_nueva_area = $fila_nueva_area['id_area'];
                            
                            // Actualizar el área del usuario en la tabla area_usuario
                            $sql = "UPDATE area_usuario SET id_area = ? WHERE id_usuario = ?";
                            $stmt = $conexion->prepare($sql);
                            
                            if ($stmt === false) {
                                $response['message'] = "Error en la preparación de la consulta: " . $conexion->error;
                            } else {
                                $stmt->bind_param("ii", $id_nueva_area, $id_usuario);
                                
                                if ($stmt->execute()) {
                                    $response['success'] = true;
                                    $response['message'] = "Sucursal actualizada correctamente";
                                } else {
                                    $response['message'] = "Error al actualizar la información: " . $conexion->error;
                                }
                                
                                $stmt->close();
                            }
                        } else {
                            $response['message'] = "No se encontraron áreas disponibles en la sucursal seleccionada";
                        }
                        
                        $stmt_nueva_area->close();
                    } else {
                        $response['message'] = "La sucursal seleccionada no existe";
                    }
                    
                    $stmt_check->close();
                    break;
                    
                case 'cargo':
                case 'cargos':
                    // Manejar tanto 'cargo' como 'cargos' para compatibilidad
                    $cargos_seleccionados = isset($_POST['cargo']) ? $_POST['cargo'] : (isset($_POST['cargos']) ? $_POST['cargos'] : []);
                    
                    // Si no es un array, convertirlo
                    if (!is_array($cargos_seleccionados)) {
                        $cargos_seleccionados = [$cargos_seleccionados];
                    }
                    
                    // Eliminar registros existentes del usuario
                    $sql_delete = "DELETE FROM usuario_cargos WHERE id_usuario = ?";
                    $stmt_delete = $conexion->prepare($sql_delete);
                    
                    if ($stmt_delete === false) {
                        $response['message'] = "Error en la preparación de la consulta de eliminación: " . $conexion->error;
                        break;
                    }
                    
                    $stmt_delete->bind_param("i", $id_usuario);
                    
                    if (!$stmt_delete->execute()) {
                        $response['message'] = "Error al eliminar cargos existentes: " . $conexion->error;
                        $stmt_delete->close();
                        break;
                    }
                    
                    $stmt_delete->close();
                    
                    // Insertar nuevos cargos seleccionados
                    if (!empty($cargos_seleccionados)) {
                        $sql_insert = "INSERT INTO usuario_cargos (id_usuario, id_cargo) VALUES (?, ?)";
                        $stmt_insert = $conexion->prepare($sql_insert);
                        
                        if ($stmt_insert === false) {
                            $response['message'] = "Error en la preparación de la consulta de inserción: " . $conexion->error;
                            break;
                        }
                        
                        $cargos_insertados = 0;
                        
                        foreach ($cargos_seleccionados as $id_cargo) {
                            $id_cargo = (int)$id_cargo;
                            
                            // Verificar que el cargo existe
                            $sql_check = "SELECT id_cargos FROM cargos WHERE id_cargos = ?";
                            $stmt_check = $conexion->prepare($sql_check);
                            $stmt_check->bind_param("i", $id_cargo);
                            $stmt_check->execute();
                            $result_check = $stmt_check->get_result();
                            
                            if ($result_check->num_rows > 0) {
                                $stmt_insert->bind_param("ii", $id_usuario, $id_cargo);
                                
                                if ($stmt_insert->execute()) {
                                    $cargos_insertados++;
                                }
                            }
                            
                            $stmt_check->close();
                        }
                        
                        $stmt_insert->close();
                        
                        if ($cargos_insertados > 0) {
                            $response['success'] = true;
                            $response['message'] = "Cargos actualizados correctamente (" . $cargos_insertados . " cargo(s) asignado(s))";
                        } else {
                            $response['message'] = "No se pudieron insertar los cargos seleccionados";
                        }
                    } else {
                        $response['success'] = true;
                        $response['message'] = "Cargos eliminados correctamente";
                    }
                    break;
                    
                case 'area':
                    $id_area = isset($_POST['id_area']) ? (int)$_POST['id_area'] : 0;
                    
                    // Verificar que el área existe
                    $sql_check = "SELECT id_area FROM area WHERE id_area = ?";
                    $stmt_check = $conexion->prepare($sql_check);
                    $stmt_check->bind_param("i", $id_area);
                    $stmt_check->execute();
                    $result_check = $stmt_check->get_result();
                    
                    if ($result_check->num_rows > 0) {
                        // Actualizar el área del usuario en la tabla area_usuario
                        $sql = "UPDATE area_usuario SET id_area = ? WHERE id_usuario = ?";
                        $stmt = $conexion->prepare($sql);
                        
                        if ($stmt === false) {
                            $response['message'] = "Error en la preparación de la consulta: " . $conexion->error;
                        } else {
                            $stmt->bind_param("ii", $id_area, $id_usuario);
                            
                            if ($stmt->execute()) {
                                $response['success'] = true;
                                $response['message'] = "Área actualizada correctamente";
                            } else {
                                $response['message'] = "Error al actualizar la información: " . $conexion->error;
                            }
                            
                            $stmt->close();
                        }
                    } else {
                        $response['message'] = "El área seleccionada no existe";
                    }
                    
                    $stmt_check->close();
                    break;
                    
                case 'numero':
                    $numero = isset($_POST['numero']) ? convertirNoEspecificado(limpiarDato($_POST['numero'], $conexion)) : '';
                    
                    $sql = "UPDATE usuario SET numero = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("si", $numero, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = "Número actualizado correctamente";
                    } else {
                        $response['message'] = "Error al actualizar la información: " . $conexion->error;
                    }
                    
                    $stmt->close();
                    break;
                    
                case 'contrato':
                    $tipo_contrato = isset($_POST['tipo_contrato']) ? convertirNoEspecificado(limpiarDato($_POST['tipo_contrato'], $conexion)) : '';
                    $fecha_contrato = isset($_POST['fecha_contrato']) ? convertirNoEspecificado(limpiarDato($_POST['fecha_contrato'], $conexion)) : '';
                    
                    // Función para convertir fecha de DD-MM-YYYY a YYYY-MM-DD
                    if (!function_exists('convertirFechaParaMySQL')) {
                        function convertirFechaParaMySQL($fecha) {
                            if (empty($fecha) || $fecha === 'No especificado') {
                                return $fecha;
                            }
                            
                            // Si ya está en formato YYYY-MM-DD, devolverla tal como está
                            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                                return $fecha;
                            }
                            
                            // Convertir de DD-MM-YYYY a YYYY-MM-DD
                            if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $fecha, $matches)) {
                                return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
                            }
                            
                            return $fecha;
                        }
                    }
                    
                    // Inicializar variables para almacenamiento en MySQL
                    $fecha_contrato_mysql = '';
                    
                    // Si el tipo de contrato es 'No especificado', guardar directamente
                    if ($tipo_contrato === 'No especificado' || $fecha_contrato === 'No especificado') {
                        $fecha_contrato_mysql = $fecha_contrato;
                    }
                    // Procesar la fecha según el tipo de contrato
                    elseif ($tipo_contrato === 'Indefinido') {
                        // Para contratos indefinidos, asegurarse de que solo se guarde la fecha de inicio
                        if (strpos($fecha_contrato, '/') !== false) {
                            $fecha_contrato = explode('/', $fecha_contrato)[0];
                        }
                        
                        $fecha_contrato_mysql = convertirFechaParaMySQL(trim($fecha_contrato));
                    } 
                    elseif ($tipo_contrato === 'Ocasional') {
                        // Para contratos ocasionales, procesar la fecha
                        if (strpos($fecha_contrato, '/') !== false) {
                            // Ya tiene formato de rango
                            $fechas = explode('/', $fecha_contrato);
                            $fecha_inicio = trim($fechas[0]);
                            $fecha_fin = trim($fechas[1]);
                            
                            $fecha_inicio_mysql = convertirFechaParaMySQL($fecha_inicio);
                            $fecha_fin_mysql = convertirFechaParaMySQL($fecha_fin);
                            
                            $fecha_contrato_mysql = $fecha_inicio_mysql . '/' . $fecha_fin_mysql;
                        } else {
                            // Solo tiene fecha de inicio, calcular fecha fin (6 meses después)
                            $fecha_inicio = trim($fecha_contrato);
                            
                            // Convertir a formato de fecha PHP para calcular
                            if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $fecha_inicio, $matches)) {
                                $dia = $matches[1];
                                $mes = $matches[2];
                                $anio = $matches[3];
                                
                                // Crear objeto DateTime
                                $fecha = new DateTime("$anio-$mes-$dia");
                                
                                // Añadir 6 meses
                                $fecha->modify('+6 months');
                                
                                // Formatear fecha fin en formato DD-MM-YYYY
                                $fecha_fin = $fecha->format('d-m-Y');
                                
                                // Convertir ambas fechas a formato MySQL
                                $fecha_inicio_mysql = convertirFechaParaMySQL($fecha_inicio);
                                $fecha_fin_mysql = convertirFechaParaMySQL($fecha_fin);
                                
                                $fecha_contrato_mysql = $fecha_inicio_mysql . '/' . $fecha_fin_mysql;
                            } else {
                                $fecha_contrato_mysql = convertirFechaParaMySQL($fecha_contrato);
                            }
                        }
                    }
                    elseif ($tipo_contrato === 'Facturación') {
                        // Para contratos de facturación, asegurarse de que tenga formato de rango
                        if (strpos($fecha_contrato, '/') !== false) {
                            $fechas = explode('/', $fecha_contrato);
                            $fecha_inicio = trim($fechas[0]);
                            $fecha_fin = trim($fechas[1]);
                            
                            $fecha_inicio_mysql = convertirFechaParaMySQL($fecha_inicio);
                            $fecha_fin_mysql = convertirFechaParaMySQL($fecha_fin);
                            
                            $fecha_contrato_mysql = $fecha_inicio_mysql . '/' . $fecha_fin_mysql;
                        } else {
                            // Si no tiene formato de rango, usar la fecha como inicio
                            $fecha_contrato_mysql = convertirFechaParaMySQL(trim($fecha_contrato));
                        }
                    }
                    else {
                        // Para otros tipos de contrato
                        $fecha_contrato_mysql = convertirFechaParaMySQL(trim($fecha_contrato));
                    }
                    
                    // Procesar campos adicionales para contratos terminados
                    $mensaje_archivo = '';
                    
                    if ($tipo_contrato === 'Terminado (No labora)') {
                        $fecha_culminacion = isset($_POST['fecha_culminacion']) ? convertirNoEspecificado(limpiarDato($_POST['fecha_culminacion'], $conexion)) : '';
                        $motivos = isset($_POST['motivos']) ? convertirNoEspecificado(limpiarDato($_POST['motivos'], $conexion)) : '';
                        $observaciones = isset($_POST['observaciones']) ? convertirNoEspecificado(limpiarDato($_POST['observaciones'], $conexion)) : '';
                        
                        // Convertir fecha de culminación a formato MySQL
                        if (!empty($fecha_culminacion) && $fecha_culminacion !== 'No especificado') {
                            $fecha_culminacion = convertirFechaParaMySQL($fecha_culminacion);
                        }
                        
                        // Guardar información adicional en archivo de texto
                        $carpeta_contratos = __DIR__ . '/contratos_terminados/';
                        
                        // Crear carpeta si no existe
                        if (!file_exists($carpeta_contratos)) {
                            mkdir($carpeta_contratos, 0755, true);
                        }
                        
                        // Obtener información del usuario para el archivo
                        $sql_usuario = "SELECT primer_nombre, segundo_nombre, primer_apellido, segundo_apellido FROM usuario WHERE id_usuario = ?";
                        $stmt_usuario = $conexion->prepare($sql_usuario);
                        $stmt_usuario->bind_param("i", $id_usuario);
                        $stmt_usuario->execute();
                        $resultado_usuario = $stmt_usuario->get_result();
                        $datos_usuario = $resultado_usuario->fetch_assoc();
                        $stmt_usuario->close();
                        
                        $nombre_completo = trim(($datos_usuario['primer_nombre'] ?? '') . ' ' . 
                                              ($datos_usuario['segundo_nombre'] ?? '') . ' ' . 
                                              ($datos_usuario['primer_apellido'] ?? '') . ' ' . 
                                              ($datos_usuario['segundo_apellido'] ?? ''));
                        
                        // Crear contenido del archivo
                        $contenido_archivo = "=== INFORMACIÓN DE CONTRATO TERMINADO ===\n";
                        $contenido_archivo .= "ID Usuario: " . $id_usuario . "\n";
                        $contenido_archivo .= "Nombre Completo: " . $nombre_completo . "\n";
                        $contenido_archivo .= "Tipo Contrato: " . $tipo_contrato . "\n";
                        $contenido_archivo .= "Fecha Contrato: " . $fecha_contrato . "\n";
                        $contenido_archivo .= "Fecha Culminación: " . (!empty($fecha_culminacion) ? $fecha_culminacion : 'No especificado') . "\n";
                        $contenido_archivo .= "Motivos: " . (!empty($motivos) ? $motivos : 'No especificado') . "\n";
                        $contenido_archivo .= "Observaciones: " . (!empty($observaciones) ? $observaciones : 'No especificado') . "\n";
                        $contenido_archivo .= "Fecha Registro: " . date('Y-m-d H:i:s') . "\n";
                        $contenido_archivo .= "\n=== FIN DEL REGISTRO ===\n\n";
                        
                        // Nombre del archivo
                        $nombre_archivo = "contrato_terminado_" . $id_usuario . ".txt";
                        $ruta_archivo = $carpeta_contratos . $nombre_archivo;
                        
                        // Guardar en archivo (reemplazar contenido si ya existe)
                        if (file_put_contents($ruta_archivo, $contenido_archivo, LOCK_EX) !== false) {
                            $mensaje_archivo = " (Información adicional guardada en archivo)";
                        } else {
                            $mensaje_archivo = " (Error al guardar información adicional en archivo)";
                        }
                    }
                    
                    // Actualizar en la base de datos
                    $sql = "UPDATE usuario SET tipo_contrato = ?, fecha_contrato = ? WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    
                    if ($stmt === false) {
                        $response['message'] = "Error en la preparación de la consulta: " . $conexion->error;
                    } else {
                        $stmt->bind_param("ssi", $tipo_contrato, $fecha_contrato_mysql, $id_usuario);
                        
                        if ($stmt->execute()) {
                            $response['success'] = true;
                            $response['message'] = "Información de contrato actualizada correctamente" . $mensaje_archivo;
                        } else {
                            $response['message'] = "Error al actualizar la información: " . $conexion->error;
                        }
                        
                        $stmt->close();
                    }
                    break;
                    

                default:
                    // Para campos genéricos que no tienen un caso específico
                    if (isset($_POST[$campo])) {
                        // Verificar que el valor no sea un array
                        if (is_array($_POST[$campo])) {
                            $response['message'] = 'El campo ' . $campo . ' requiere un caso específico para manejar arrays';
                            break;
                        }
                        
                        $valor = convertirNoEspecificado(limpiarDato($_POST[$campo], $conexion));
                        
                        $sql = "UPDATE usuario SET $campo = ? WHERE id_usuario = ?";
                        $stmt = $conexion->prepare($sql);
                        $stmt->bind_param("si", $valor, $id_usuario);
                        
                        if ($stmt->execute()) {
                            $response['success'] = true;
                            $response['message'] = "Campo actualizado correctamente";
                        } else {
                            $response['message'] = "Error al actualizar la información: " . $conexion->error;
                        }
                        
                        $stmt->close();
                    } else {
                        $response['message'] = 'Campo no soportado en este endpoint: ' . $campo;
                    }
                }
            }
        
        $conexion->close();
    } else {
        $response['message'] = 'Faltan parámetros requeridos';
    }
} else {
    $response['message'] = 'Método no permitido';
}

// Enviar respuesta
echo json_encode($response);
?>