<?php
// Título de la página
$titulo = "Detalle de Usuario - Sistema de Gestión y Administración";

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Función para convertir 'No especificado' a NULL
function convertirNoEspecificado($valor) {
    return (empty(trim($valor)) || trim($valor) === '') ? 'No especificado' : $valor;
}

// Inicializar variables
$mensaje = '';
$tipo_mensaje = '';
$usuario = null;

// Procesar actualización de campos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar_campo') {
    if (isset($_POST['id_usuario']) && !empty($_POST['id_usuario'])) {
        $id_usuario = (int)$_POST['id_usuario'];
        $campo = $_POST['campo'] ?? '';
        $conexion = conectarDB();
        
        // Actualizar campo de contrato
        if ($campo === 'contrato') {
            $tipo_contrato = isset($_POST['tipo_contrato']) ? convertirNoEspecificado(limpiarDato($_POST['tipo_contrato'], $conexion)) : '';
            $fecha_contrato = isset($_POST['fecha_contrato']) ? convertirNoEspecificado(limpiarDato($_POST['fecha_contrato'], $conexion)) : '';
            $fecha_ingreso = isset($_POST['fecha_ingreso']) ? convertirNoEspecificado(limpiarDato($_POST['fecha_ingreso'], $conexion)) : '';
            
            // Función para convertir fecha de DD-MM-YYYY a YYYY-MM-DD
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
            
            // Función para convertir fecha de YYYY-MM-DD a DD-MM-YYYY
            function convertirFechaParaMostrar($fecha) {
                if (empty($fecha) || $fecha === 'No especificado') {
                    return $fecha;
                }
                
                // Si ya está en formato DD-MM-YYYY, devolverla tal como está
                if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $fecha)) {
                    return $fecha;
                }
                
                // Convertir de YYYY-MM-DD a DD-MM-YYYY
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $matches)) {
                    return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
                }
                
                return $fecha;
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
            $fecha_culminacion = '';
            $motivos = '';
            $observaciones = '';
            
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
                $contenido_archivo .= "Fecha Contrato: " . convertirFechaParaMostrar($fecha_contrato_mysql) . "\n";
                $contenido_archivo .= "Fecha Culminación: " . (!empty($fecha_culminacion) ? convertirFechaParaMostrar($fecha_culminacion) : 'No especificado') . "\n";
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
            } else {
                $mensaje_archivo = '';
            }
            
            // Actualizar en la base de datos
            $sql = "UPDATE usuario SET tipo_contrato = ?, fecha_contrato = ?, fecha_ingreso = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            
            if ($stmt === false) {
                $mensaje = "Error en la preparación de la consulta: " . $conexion->error;
                $tipo_mensaje = "error";
            } else {
                $stmt->bind_param("sssi", $tipo_contrato, $fecha_contrato_mysql, $fecha_ingreso, $id_usuario);
                
                if ($stmt->execute()) {
                    $mensaje = "Información de contrato actualizada correctamente" . $mensaje_archivo;
                    $tipo_mensaje = "success";
                } else {
                    $mensaje = "Error al actualizar la información: " . $conexion->error;
                    $tipo_mensaje = "error";
                }
                
                $stmt->close();
            }
        }
        // Actualizar campo de sucursal
        elseif ($campo === 'sucursal') {
            $id_sucursal = isset($_POST['id_sucursal']) ? (int)$_POST['id_sucursal'] : 0;
            
            // Verificar que la sucursal existe
            $sql_verificar_sucursal = "SELECT id_sucursal FROM sucursal WHERE id_sucursal = ?";
            $stmt_verificar_sucursal = $conexion->prepare($sql_verificar_sucursal);
            $stmt_verificar_sucursal->bind_param("i", $id_sucursal);
            $stmt_verificar_sucursal->execute();
            $resultado_verificar_sucursal = $stmt_verificar_sucursal->get_result();
            $stmt_verificar_sucursal->close();
            
            if ($resultado_verificar_sucursal && $resultado_verificar_sucursal->num_rows > 0) {
                // Buscar un área disponible en la nueva sucursal
                $sql_nueva_area = "SELECT id_area FROM area WHERE id_sucursal = ? LIMIT 1";
                $stmt_nueva_area = $conexion->prepare($sql_nueva_area);
                $stmt_nueva_area->bind_param("i", $id_sucursal);
                $stmt_nueva_area->execute();
                $resultado_nueva_area = $stmt_nueva_area->get_result();
                $stmt_nueva_area->close();
                
                if ($resultado_nueva_area && $resultado_nueva_area->num_rows > 0) {
                    $fila_nueva_area = $resultado_nueva_area->fetch_assoc();
                    $id_nueva_area = $fila_nueva_area['id_area'];
                    
                    // Actualizar el área del usuario a una de la nueva sucursal
                    $sql_update_area_usuario = "UPDATE area_usuario SET id_area = ? WHERE id_usuario = ?";
                    $stmt_update = $conexion->prepare($sql_update_area_usuario);
                    $stmt_update->bind_param("ii", $id_nueva_area, $id_usuario);
                    
                    if ($stmt_update->execute()) {
                        $mensaje = "Sucursal actualizada correctamente";
                        $tipo_mensaje = "success";
                    } else {
                        $mensaje = "Error al actualizar la sucursal: " . $conexion->error;
                        $tipo_mensaje = "error";
                    }
                    
                    $stmt_update->close();
                } else {
                    $mensaje = "No se encontraron áreas disponibles en la sucursal seleccionada";
                    $tipo_mensaje = "error";
                }
            } else {
                $mensaje = "La sucursal seleccionada no existe";
                $tipo_mensaje = "error";
            }
        }
        // Actualizar campo de área
        elseif ($campo === 'area') {
            $id_area = isset($_POST['id_area']) ? (int)$_POST['id_area'] : 0;
            
            // Verificar que el área existe
            $sql_verificar = "SELECT id_area FROM area WHERE id_area = ?";
            $stmt_verificar = $conexion->prepare($sql_verificar);
            $stmt_verificar->bind_param("i", $id_area);
            $stmt_verificar->execute();
            $resultado_verificar = $stmt_verificar->get_result();
            $stmt_verificar->close();
            
            if ($resultado_verificar && $resultado_verificar->num_rows > 0) {
                // El área existe, proceder con la actualización
                $sql = "UPDATE area_usuario SET id_area = ? WHERE id_usuario = ?";
                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("ii", $id_area, $id_usuario);
                
                if ($stmt->execute()) {
                    $mensaje = "Área actualizada correctamente";
                    $tipo_mensaje = "success";
                } else {
                    $mensaje = "Error al actualizar el área: " . $conexion->error;
                    $tipo_mensaje = "error";
                }
                
                $stmt->close();
            } else {
                $mensaje = "El área seleccionada no existe";
                $tipo_mensaje = "error";
            }
        }
        // Actualizar campos de información personal
        elseif ($campo === 'nombre') {
            $primer_nombre = isset($_POST['primer_nombre']) ? convertirNoEspecificado(limpiarDato($_POST['primer_nombre'], $conexion)) : '';
            $segundo_nombre = isset($_POST['segundo_nombre']) ? convertirNoEspecificado(limpiarDato($_POST['segundo_nombre'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET primer_nombre = ?, segundo_nombre = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("ssi", $primer_nombre, $segundo_nombre, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Nombres actualizados correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'apellido') {
            $primer_apellido = isset($_POST['primer_apellido']) ? convertirNoEspecificado(limpiarDato($_POST['primer_apellido'], $conexion)) : '';
            $segundo_apellido = isset($_POST['segundo_apellido']) ? convertirNoEspecificado(limpiarDato($_POST['segundo_apellido'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET primer_apellido = ?, segundo_apellido = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("ssi", $primer_apellido, $segundo_apellido, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Apellidos actualizados correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'ci_pass') {
            $ci_pass = isset($_POST['ci_pass']) ? convertirNoEspecificado(limpiarDato($_POST['ci_pass'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET ci_pass = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $ci_pass, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "CI/PASS actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'fecha_nacimiento') {
            $fecha_nacimiento = isset($_POST['fecha_nacimiento']) ? convertirNoEspecificado(limpiarDato($_POST['fecha_nacimiento'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET fecha_nacimiento = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $fecha_nacimiento, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Fecha de nacimiento actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'estado_civil') {
            $estado_civil = isset($_POST['estado_civil']) ? convertirNoEspecificado(limpiarDato($_POST['estado_civil'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET estado_civil = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $estado_civil, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Estado civil actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'nacionalidad') {
            $nacionalidad = isset($_POST['nacionalidad']) ? convertirNoEspecificado(limpiarDato($_POST['nacionalidad'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET nacionalidad = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $nacionalidad, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Nacionalidad actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'porcentaje_discapacidad') {
            $porcentaje_discapacidad = isset($_POST['porcentaje_discapacidad']) ? limpiarDato($_POST['porcentaje_discapacidad'], $conexion) : '';
            
            $sql = "UPDATE usuario SET porcentaje_discapacidad = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $porcentaje_discapacidad, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Porcentaje de discapacidad actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        // Actualizar campos de contacto
        elseif ($campo === 'email') {
            $email = isset($_POST['email']) ? convertirNoEspecificado(limpiarDato($_POST['email'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET email = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $email, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Email actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'celular') {
            $celular = isset($_POST['celular']) ? convertirNoEspecificado(limpiarDato($_POST['celular'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET celular = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $celular, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Celular actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'telefono_fijo') {
            $telefono_fijo = isset($_POST['telefono_fijo']) ? convertirNoEspecificado(limpiarDato($_POST['telefono_fijo'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET telefono_fijo = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $telefono_fijo, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Teléfono fijo actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'direccion') {
            $direccion = isset($_POST['direccion']) ? convertirNoEspecificado(limpiarDato($_POST['direccion'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET direccion = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $direccion, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Dirección actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'ciudad') {
            $ciudad = isset($_POST['ciudad']) ? convertirNoEspecificado(limpiarDato($_POST['ciudad'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET ciudad = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $ciudad, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Ciudad actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'provincia') {
            $provincia = isset($_POST['provincia']) ? convertirNoEspecificado(limpiarDato($_POST['provincia'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET provincia = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $provincia, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Provincia actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        // Actualizar campos laborales
        elseif ($campo === 'sueldo') {
            $sueldo = isset($_POST['sueldo']) ? convertirNoEspecificado(limpiarDato($_POST['sueldo'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET sueldo = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $sueldo, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Sueldo actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'periodo_academico') {
            $periodo_academico = isset($_POST['periodo_academico']) ? convertirNoEspecificado(limpiarDato($_POST['periodo_academico'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET periodo_academico = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $periodo_academico, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Periodo académico actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'ubicacion_trabajo') {
            $ubicacion_trabajo = isset($_POST['ubicacion_trabajo']) ? convertirNoEspecificado(limpiarDato($_POST['ubicacion_trabajo'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET ubicacion_trabajo = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $ubicacion_trabajo, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Ubicación de trabajo actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        // Actualizar campos de formación académica
        elseif ($campo === 'tercer_nivel') {
            $tercer_nivel = isset($_POST['tercer_nivel']) ? convertirNoEspecificado(limpiarDato($_POST['tercer_nivel'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET tercer_nivel = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $tercer_nivel, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Tercer nivel actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'tecnologado') {
            $tecnologado = isset($_POST['tecnologado']) ? convertirNoEspecificado(limpiarDato($_POST['tecnologado'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET tecnologado = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $tecnologado, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Tecnologiado actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'maestria') {
            $maestria = isset($_POST['maestria']) ? convertirNoEspecificado(limpiarDato($_POST['maestria'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET maestria = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $maestria, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Maestría actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'doctorado') {
            $doctorado = isset($_POST['doctorado']) ? convertirNoEspecificado(limpiarDato($_POST['doctorado'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET doctorado = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $doctorado, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Doctorado actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'sucursal') {
            $sucursal = isset($_POST['sucursal']) ? limpiarDato($_POST['sucursal'], $conexion) : '';
            
            // Primero obtenemos el id_sucursal correspondiente al nombre de la sucursal
            $sql_sucursal = "SELECT id_sucursal FROM sucursal WHERE nombre = ?";
            $stmt_sucursal = $conexion->prepare($sql_sucursal);
            $stmt_sucursal->bind_param("s", $sucursal);
            $stmt_sucursal->execute();
            $resultado_sucursal = $stmt_sucursal->get_result();
            
            if ($resultado_sucursal && $resultado_sucursal->num_rows > 0) {
                $fila_sucursal = $resultado_sucursal->fetch_assoc();
                $id_sucursal = $fila_sucursal['id_sucursal'];
                
                // Obtenemos el id_area actual del usuario
                $sql_area_usuario = "SELECT au.id_area FROM area_usuario au WHERE au.id_usuario = ?";
                $stmt_area_usuario = $conexion->prepare($sql_area_usuario);
                $stmt_area_usuario->bind_param("i", $id_usuario);
                $stmt_area_usuario->execute();
                $resultado_area_usuario = $stmt_area_usuario->get_result();
                
                if ($resultado_area_usuario && $resultado_area_usuario->num_rows > 0) {
                    $fila_area_usuario = $resultado_area_usuario->fetch_assoc();
                    $id_area_actual = $fila_area_usuario['id_area'];
                    
                    // Actualizamos el área del usuario con una que corresponda a la nueva sucursal
                    $sql_nueva_area = "SELECT id_area FROM area WHERE id_sucursal = ? LIMIT 1";
                    $stmt_nueva_area = $conexion->prepare($sql_nueva_area);
                    $stmt_nueva_area->bind_param("i", $id_sucursal);
                    $stmt_nueva_area->execute();
                    $resultado_nueva_area = $stmt_nueva_area->get_result();
                    
                    if ($resultado_nueva_area && $resultado_nueva_area->num_rows > 0) {
                        $fila_nueva_area = $resultado_nueva_area->fetch_assoc();
                        $id_nueva_area = $fila_nueva_area['id_area'];
                        
                        // Actualizamos la relación area_usuario
                        $sql_update_area_usuario = "UPDATE area_usuario SET id_area = ? WHERE id_usuario = ?";
                        $stmt_update_area_usuario = $conexion->prepare($sql_update_area_usuario);
                        $stmt_update_area_usuario->bind_param("ii", $id_nueva_area, $id_usuario);
                        
                        if ($stmt_update_area_usuario->execute()) {
                            $mensaje = "Sucursal actualizada correctamente";
                            $tipo_mensaje = "success";
                        } else {
                            $mensaje = "Error al actualizar la sucursal: " . $conexion->error;
                            $tipo_mensaje = "error";
                        }
                        
                        $stmt_update_area_usuario->close();
                    } else {
                        $mensaje = "No se encontró un área para la nueva sucursal";
                        $tipo_mensaje = "error";
                    }
                    
                    $stmt_nueva_area->close();
                } else {
                    $mensaje = "No se encontró información del área actual del usuario";
                    $tipo_mensaje = "error";
                }
                
                $stmt_area_usuario->close();
            } else {
                $mensaje = "No se encontró la sucursal especificada";
                $tipo_mensaje = "error";
            }
            
            $stmt_sucursal->close();
        }
        elseif ($campo === 'area') {
            $area = isset($_POST['area']) ? limpiarDato($_POST['area'], $conexion) : '';
            
            // Obtenemos el id_area correspondiente al nombre del área
            $sql_area = "SELECT id_area FROM area WHERE nombre = ?";
            $stmt_area = $conexion->prepare($sql_area);
            $stmt_area->bind_param("s", $area);
            $stmt_area->execute();
            $resultado_area = $stmt_area->get_result();
            
            if ($resultado_area && $resultado_area->num_rows > 0) {
                $fila_area = $resultado_area->fetch_assoc();
                $id_area = $fila_area['id_area'];
                
                // Actualizamos la relación area_usuario
                $sql_update_area_usuario = "UPDATE area_usuario SET id_area = ? WHERE id_usuario = ?";
                $stmt_update_area_usuario = $conexion->prepare($sql_update_area_usuario);
                $stmt_update_area_usuario->bind_param("ii", $id_area, $id_usuario);
                
                if ($stmt_update_area_usuario->execute()) {
                    $mensaje = "Área actualizada correctamente";
                    $tipo_mensaje = "success";
                } else {
                    $mensaje = "Error al actualizar el área: " . $conexion->error;
                    $tipo_mensaje = "error";
                }
                
                $stmt_update_area_usuario->close();
            } else {
                $mensaje = "No se encontró el área especificada";
                $tipo_mensaje = "error";
            }
            
            $stmt_area->close();
        }
        elseif ($campo === 'numero_contrato_trabajo') {
            $numero_contrato_trabajo = isset($_POST['numero_contrato_trabajo']) ? convertirNoEspecificado(limpiarDato($_POST['numero_contrato_trabajo'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET numero_contrato_trabajo = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $numero_contrato_trabajo, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Número de contrato de trabajo actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'relacion_iess') {
            $relacion_iess = isset($_POST['relacion_iess']) ? convertirNoEspecificado(limpiarDato($_POST['relacion_iess'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET relacion_iess = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $relacion_iess, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Relación IESS actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'actividad') {
            $actividad = isset($_POST['actividad']) ? convertirNoEspecificado(limpiarDato($_POST['actividad'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET actividad = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $actividad, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Actividad actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'actividad_sectorial') {
            $actividad_sectorial = isset($_POST['actividad_sectorial']) ? convertirNoEspecificado(limpiarDato($_POST['actividad_sectorial'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET actividad_sectorial = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $actividad_sectorial, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Actividad sectorial actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'tiempo_dedicacion') {
            $tiempo_dedicacion = isset($_POST['tiempo_dedicacion']) ? convertirNoEspecificado(limpiarDato($_POST['tiempo_dedicacion'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET tiempo_dedicacion = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $tiempo_dedicacion, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Tiempo de dedicación actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'cargos') {
            $cargos = isset($_POST['cargos']) ? $_POST['cargos'] : [];
            
            // Primero eliminar todos los cargos existentes del usuario
            $sql_delete = "DELETE FROM usuario_cargo WHERE id_usuario = ?";
            $stmt_delete = $conexion->prepare($sql_delete);
            $stmt_delete->bind_param("i", $id_usuario);
            $stmt_delete->execute();
            $stmt_delete->close();
            
            // Luego insertar los nuevos cargos seleccionados
            if (!empty($cargos) && is_array($cargos)) {
                $sql_insert = "INSERT INTO usuario_cargo (id_usuario, id_cargo) VALUES (?, ?)";
                $stmt_insert = $conexion->prepare($sql_insert);
                
                $success = true;
                foreach ($cargos as $id_cargo) {
                    $id_cargo = (int)$id_cargo;
                    if ($id_cargo > 0) {
                        $stmt_insert->bind_param("ii", $id_usuario, $id_cargo);
                        if (!$stmt_insert->execute()) {
                            $success = false;
                            break;
                        }
                    }
                }
                
                $stmt_insert->close();
                
                if ($success) {
                    $mensaje = "Cargos actualizados correctamente";
                    $tipo_mensaje = "success";
                } else {
                    $mensaje = "Error al actualizar los cargos: " . $conexion->error;
                    $tipo_mensaje = "error";
                }
            } else {
                $mensaje = "Cargos actualizados correctamente (ninguno seleccionado)";
                $tipo_mensaje = "success";
            }
        }
        elseif ($campo === 'discapacidad') {
            $discapacidad = isset($_POST['discapacidad']) ? convertirNoEspecificado(limpiarDato($_POST['discapacidad'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET discapacidad = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $discapacidad, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Discapacidad actualizada correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'tipo_discapacidad') {
            $tipo_discapacidad = isset($_POST['tipo_discapacidad']) ? convertirNoEspecificado(limpiarDato($_POST['tipo_discapacidad'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET tipo_discapacidad = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $tipo_discapacidad, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Tipo de discapacidad actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'numero_conadis') {
            $numero_conadis = isset($_POST['numero_conadis']) ? convertirNoEspecificado(limpiarDato($_POST['numero_conadis'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET numero_conadis = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $numero_conadis, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Número CONADIS actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        elseif ($campo === 'tecnologado') {
            $tecnologado = isset($_POST['tecnologado']) ? limpiarDato($_POST['tecnologado'], $conexion) : '';
            
            $sql = "UPDATE usuario SET tecnologado = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $tecnologado, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Tecnologado actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        // Campo 'numero' eliminado - solo lectura
        elseif ($campo === 'estado') {
            $estado = isset($_POST['estado']) ? convertirNoEspecificado(limpiarDato($_POST['estado'], $conexion)) : '';
            
            $sql = "UPDATE usuario SET estado = ? WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $estado, $id_usuario);
            
            if ($stmt->execute()) {
                $mensaje = "Estado actualizado correctamente";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar la información: " . $conexion->error;
                $tipo_mensaje = "error";
            }
            
            $stmt->close();
        }
        
        $conexion->close();
    }
}

// Verificar si se proporcionó un ID de usuario
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $mensaje = "No se ha especificado un usuario";
    $tipo_mensaje = "error";
} else {
    $id_usuario = (int)$_GET['id'];
    
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Consulta para obtener los datos del usuario
    $sql = "SELECT u.*, 
                   s.nombre as nombre_sucursal,
                   a.nombre as nombre_area,
                   a.id_area,
                   s.id_sucursal,
                   au.numero,
                   u.estado,
                   u.numero_contrato_trabajo,
                   u.relacion_iess,
                   u.actividad,
                   u.actividad_sectorial,
                   u.tiempo_dedicacion,
                   u.discapacidad,
                   u.tipo_discapacidad,
                   u.numero_conadis,
                   u.tecnologado,
                   CONCAT(COALESCE(u.primer_apellido, ''), ' ', COALESCE(u.segundo_apellido, ''), ', ', COALESCE(u.primer_nombre, ''), ' ', COALESCE(u.segundo_nombre, '')) as apellidos_nombres 
            FROM usuario u
            LEFT JOIN area_usuario au ON u.id_usuario = au.id_usuario
            LEFT JOIN area a ON au.id_area = a.id_area
            LEFT JOIN sucursal s ON a.id_sucursal = s.id_sucursal
            WHERE u.id_usuario = ?";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado && $resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();
        // Limpiar espacios extra en apellidos_nombres
        $usuario['apellidos_nombres'] = trim(preg_replace('/\s+/', ' ', $usuario['apellidos_nombres']));
        
        // Agregar campos para compatibilidad con el código existente
        $usuario['matriz'] = $usuario['nombre_sucursal'];
        $usuario['tipo_campo'] = $usuario['nombre_area'];
        
        // Obtener los cargos del usuario
        $sql_cargos = "SELECT uc.id_cargo, c.cargo_coordinacion as nombre 
                       FROM usuario_cargos uc 
                       INNER JOIN cargos c ON uc.id_cargo = c.id_cargos 
                       WHERE uc.id_usuario = ?";
        $stmt_cargos = $conexion->prepare($sql_cargos);
        if ($stmt_cargos) {
            $stmt_cargos->bind_param("i", $id_usuario);
            $stmt_cargos->execute();
            $resultado_cargos = $stmt_cargos->get_result();
            
            $usuario['cargos'] = [];
            $usuario['cargos_ids'] = [];
            $usuario['cargos_nombres'] = [];
            
            while ($cargo = $resultado_cargos->fetch_assoc()) {
                $usuario['cargos'][] = $cargo;
                $usuario['cargos_ids'][] = $cargo['id_cargo'];
                $usuario['cargos_nombres'][] = $cargo['nombre'];
            }
            
            $stmt_cargos->close();
        } else {
            // Si no se puede preparar la consulta, inicializar arrays vacíos
            $usuario['cargos'] = [];
            $usuario['cargos_ids'] = [];
            $usuario['cargos_nombres'] = [];
        }
    } else {
        $mensaje = "Usuario no encontrado";
        $tipo_mensaje = "error";
    }
    
    $stmt->close();
    $conexion->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: #333;
        }
        
        header {
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
        }
        
        .logo {
            height: 50px;
            margin-right: 15px;
        }
        
        h1 {
            font-size: 1.5rem;
            color: #333;
        }
        
        nav ul.menu {
            display: flex;
            list-style: none;
        }
        
        nav ul.menu li {
            margin-left: 20px;
        }
        
        nav ul.menu li a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            padding: 8px 12px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        nav ul.menu li a:hover {
            background-color: #f0f0f0;
        }
        
        nav ul.menu li a.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        main {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .usuario-detalle-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        
        .usuario-detalle-container h2 {
            color: #333;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .mensaje {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .usuario-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .foto-container {
            position: relative;
            margin-right: 30px;
        }
        
        .foto-perfil {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #f0f0f0;
        }
        
        .foto-perfil-default {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background-color: #e9ecef;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            font-weight: bold;
            border: 5px solid #f0f0f0;
        }
        
        .foto-actions {
            position: absolute;
            bottom: 5px;
            right: 5px;
            display: flex;
            gap: 5px;
        }
        
        .btn-foto-action {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: none;
            background-color: var(--primary-color);
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }
        
        .btn-foto-action:hover {
            background-color: #0056b3;
            transform: scale(1.1);
        }
        
        .btn-foto-action.btn-remove {
            background-color: var(--danger-color);
        }
        
        .btn-foto-action.btn-remove:hover {
            background-color: #c82333;
        }
        
        .usuario-info-principal {
            flex: 1;
        }
        
        .usuario-info-principal h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #333;
        }
        
        .cedula {
            font-size: 16px;
            color: #666;
            margin-bottom: 15px;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-right: 8px;
        }
        
        .badge-sucursal {
            background-color: #1976d2 !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            opacity: 1 !important;
            border: 1px solid #0d47a1;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .badge-area {
            background-color: #388e3c !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            opacity: 1 !important;
            border: 1px solid #1b5e20;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .usuario-detalles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .detalle-seccion {
            background-color: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .detalle-seccion h4 {
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .detalle-item {
            margin-bottom: 12px;
            display: flex;
            flex-wrap: wrap;
        }
        
        .detalle-label {
            font-weight: 500;
            color: #555;
            width: 140px;
            margin-right: 10px;
        }
        
        .detalle-valor {
            color: #333;
            flex: 1;
        }
        
        .btn-volver {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            margin-top: 30px;
            transition: background-color 0.3s ease;
        }
        
        .btn-volver:hover {
            background-color: #0056b3;
        }
        
        .btn-volver i {
            margin-right: 8px;
        }
        
        /* Estilos para la edición de campos */
        .btn-editar-campo {
            margin-left: 10px;
            color: #007bff;
            cursor: pointer;
            font-size: 14px;
            transition: color 0.3s ease;
        }
        
        .btn-editar-campo:hover {
            color: #0056b3;
        }
        
        /* Estilos para el modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 50%;
            max-width: 500px;
            position: relative;
        }
        
        .close-modal {
            position: absolute;
            right: 15px;
            top: 10px;
            font-size: 24px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
        }
        
        .close-modal:hover {
            color: #333;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .btn-guardar {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }
        
        .btn-guardar:hover {
            background-color: #0056b3;
        }
        
        .btn-eliminar {
            background-color: var(--danger-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
            margin-left: 10px;
        }
        
        .btn-eliminar:hover {
            background-color: #c82333;
        }
        
        /* Estilos para la sección de antecedentes formativos y laborales */
        .detalle-seccion h4 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
            font-size: 1.5rem; /* Título más grande */
            font-weight: 700; /* Más negrita */
            text-transform: uppercase;
            text-align: center; /* Centrado para destacar */
            background-color: #f0f8ff; /* Fondo suave para destacar */
            padding: 10px; /* Más espacio alrededor */
            border-radius: 5px; /* Bordes redondeados */
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); /* Sombra sutil */
        }
        
        .antecedentes-subseccion {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
            background-color: #f9f9f9; /* Fondo para diferenciar secciones */
            padding: 15px; /* Más espacio interno */
            border-radius: 8px; /* Bordes redondeados */
            box-shadow: 0 1px 3px rgba(0,0,0,0.05); /* Sombra muy sutil */
        }
        
        .antecedentes-subseccion h5 {
            color: #333; /* Color más oscuro para mejor contraste */
            margin-bottom: 15px;
            font-size: 1.25rem; /* Título más grande */
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #ddd; /* Línea inferior para destacar */
            padding-bottom: 8px; /* Espacio después del título */
        }
        
        .antecedentes-subseccion .btn-agregar {
            background-color: var(--success-color);
            color: white;
            border: none;
            padding: 6px 14px; /* Botón más grande */
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .antecedentes-subseccion .btn-agregar:hover {
            background-color: #218838;
            transform: translateY(-2px); /* Efecto de elevación al pasar el mouse */
            box-shadow: 0 2px 5px rgba(0,0,0,0.2); /* Sombra al pasar el mouse */
        }
        
        .lista-antecedentes {
            background-color: #fff;
            border-radius: 5px;
            padding: 15px; /* Más espacio interno */
            border: 1px solid #eee;
            margin-top: 10px; /* Espacio después del título */
        }
        
        .lista-antecedentes .item-antecedente {
            padding: 12px;
            margin-bottom: 12px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between; /* Para alinear contenido y botones */
            align-items: center;
            transition: background-color 0.2s ease;
        }
        
        .lista-antecedentes .item-antecedente:hover {
            background-color: #f8f9fa; /* Cambio de color al pasar el mouse */
        }
        
        .lista-antecedentes .item-antecedente:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .item-antecedente .item-contenido {
            flex: 1;
        }
        
        .item-antecedente .item-titulo {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .item-antecedente .item-subtitulo {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        
        .item-antecedente .item-fecha {
            color: #888;
            font-size: 0.85rem;
        }
        
        .item-antecedente .item-acciones {
            display: flex;
            gap: 8px;
            margin-left: 10px;
        }
        
        .item-antecedente .btn-editar {
            background-color: var(--warning-color);
            color: #333;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        
        .item-antecedente .btn-editar:hover {
            background-color: #e0a800;
            transform: translateY(-1px);
            box-shadow: 0 2px 3px rgba(0,0,0,0.1);
        }
        
        .item-antecedente .btn-eliminar {
            background-color: var(--danger-color);
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        
        .item-antecedente .btn-eliminar:hover {
            background-color: #c82333;
            transform: translateY(-1px);
            box-shadow: 0 2px 3px rgba(0,0,0,0.1);
        }
        
        
        .item-antecedente .btn-eliminar:hover {
            background-color: #c82333;
        }
        
        /* Estilos para la sección de hoja de vida */
        .hoja-vida-container {
            margin-top: 15px;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 5px;
            border: 1px solid #eee;
        }
        
        .hoja-vida-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .hoja-vida-nombre {
            font-weight: 500;
            color: #333;
        }
        
        .hoja-vida-acciones {
            display: flex;
            gap: 10px;
        }
        
        .btn-descargar-cv {
            background-color: var(--info-color);
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        
        .btn-descargar-cv:hover {
            background-color: #138496;
        }
        
        .btn-eliminar-cv {
            background-color: var(--danger-color);
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
        }
        
        /* Estilos para el botón de mostrar/ocultar contraseña */
        .btn-toggle-password {
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            padding: 2px 6px;
            margin-left: 8px;
            margin-right: 8px;
            border-radius: 3px;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .btn-toggle-password:hover {
            background-color: #f8f9fa;
            color: #495057;
            transform: scale(1.1);
        }
        
        .btn-toggle-password:focus {
            outline: none;
            box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
        }
        
        .btn-toggle-password i {
            transition: transform 0.3s ease;
        }
        
        .btn-toggle-password:hover i {
            transform: scale(1.2);
        }
        
        #password-actual {
            font-family: monospace;
            background-color: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
            border: 1px solid #dee2e6;
            color: #495057;
            font-size: 13px;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: inline-block;
            vertical-align: middle;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        
        .btn-eliminar-cv:hover {
            background-color: #c82333;
        }
        
        @media (max-width: 768px) {
            .usuario-header {
                flex-direction: column;
                text-align: center;
            }
            
            .foto-perfil,
            .foto-perfil-default {
                margin-right: 0;
                margin-bottom: 20px;
            }
            
            .usuario-detalles-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <!-- Bootstrap CSS y JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
                <li><a href="usuarios.php">USUARIOS</a></li>
                <li><a href="perfiles.php" class="active">PERFILES</a></li>
                <li><a href="sucursales.php">SUCURSALES</a></li>
                <li><a href="contratos_nuevo.php">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
                <li><a href="oferta_laboral.php">OFERTA LABORAL</a></li>
                <li><a href="evaluacion_docente.php">EVALUACIÓN DOCENTE</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="usuario-detalle-container">
            <h2><i class="fas fa-user"></i> Detalle de Usuario</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($usuario): ?>
                <div class="usuario-header">
                    <div class="foto-container">
                        <?php if (!empty($usuario['foto_perfil']) && file_exists($usuario['foto_perfil'])): ?>
                            <img src="<?php echo $usuario['foto_perfil']; ?>" alt="Foto de perfil" class="foto-perfil">
                            <div class="foto-actions">
                                <button type="button" id="changePhoto" class="btn-foto-action" title="Cambiar foto">
                                    <i class="fas fa-camera"></i>
                                </button>
                                <button type="button" id="removePhoto" class="btn-foto-action btn-remove" title="Eliminar foto">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="foto-perfil-default">
                                <?php echo strtoupper(substr($usuario['apellidos_nombres'], 0, 1)); ?>
                            </div>
                            <div class="foto-actions">
                                <button type="button" id="addPhoto" class="btn-foto-action" title="Agregar foto">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="fotoInput" accept="image/*" style="display: none;">
                    </div>
                    
                    <div class="usuario-info-principal">
                        <h3><?php echo htmlspecialchars($usuario['apellidos_nombres']); ?></h3>
                        <div class="cedula">CI: <?php echo htmlspecialchars($usuario['ci_pass']); ?></div>
                        <div>
                            <span class="badge badge-sucursal"><?php echo htmlspecialchars($usuario['matriz']); ?></span>
                            <span class="badge badge-area"><?php echo htmlspecialchars($usuario['tipo_campo']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="usuario-detalles-grid">
                    <!-- Información Personal -->
                    <div class="detalle-seccion">
                        <h4><i class="fas fa-id-card"></i> Información Personal</h4>
                        
                        <?php if (!empty($usuario['numero'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">N°:</span>
                                <span class="detalle-valor">
                                <?php echo htmlspecialchars($usuario['numero']); ?>
                            </span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Estado:</span>
                            <span class="detalle-valor" data-field="estado">
                                <?php echo !empty($usuario['estado']) ? htmlspecialchars($usuario['estado']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="estado" data-valor="<?php echo htmlspecialchars($usuario['estado'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Nombres:</span>
                            <span class="detalle-valor" data-field="nombre">
                                <?php echo htmlspecialchars($usuario['primer_nombre']); ?>
                                <?php if (!empty($usuario['segundo_nombre'])): ?>
                                    <?php echo htmlspecialchars($usuario['segundo_nombre']); ?>
                                <?php endif; ?>
                                <a href="#" class="btn-editar-campo" data-campo="nombre" data-primer="<?php echo htmlspecialchars($usuario['primer_nombre'] ?? ''); ?>" data-segundo="<?php echo htmlspecialchars($usuario['segundo_nombre'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Apellidos:</span>
                            <span class="detalle-valor" data-field="apellido">
                                <?php echo htmlspecialchars($usuario['primer_apellido']); ?>
                                <?php if (!empty($usuario['segundo_apellido'])): ?>
                                    <?php echo htmlspecialchars($usuario['segundo_apellido']); ?>
                                <?php endif; ?>
                                <a href="#" class="btn-editar-campo" data-campo="apellido" data-primer="<?php echo htmlspecialchars($usuario['primer_apellido'] ?? ''); ?>" data-segundo="<?php echo htmlspecialchars($usuario['segundo_apellido'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">CI/PASS:</span>
                            <span class="detalle-valor" data-field="ci_pass">
                                <?php echo htmlspecialchars($usuario['ci_pass']); ?>
                                <a href="#" class="btn-editar-campo" data-campo="ci_pass" data-valor="<?php echo htmlspecialchars($usuario['ci_pass'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Contraseña:</span>
                            <span class="detalle-valor" data-field="contrasena">
                                <span id="password-hidden">••••••••</span>
                                <span id="password-actual" style="display: none;"><?php echo htmlspecialchars($usuario['contrasena'] ?? ''); ?></span>
                                <button type="button" id="toggle-password" class="btn-toggle-password" title="Mostrar/Ocultar contraseña">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="#" class="btn-editar-campo" data-campo="contrasena" data-valor="<?php echo htmlspecialchars($usuario['contrasena'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <?php if (!empty($usuario['fecha_nacimiento'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Fecha Nacimiento:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['fecha_nacimiento']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="fecha_nacimiento" data-valor="<?php echo htmlspecialchars($usuario['fecha_nacimiento'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['estado_civil'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Estado Civil:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['estado_civil']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="estado_civil" data-valor="<?php echo htmlspecialchars($usuario['estado_civil'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['nacionalidad'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Nacionalidad:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['nacionalidad']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="nacionalidad" data-valor="<?php echo htmlspecialchars($usuario['nacionalidad'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['porcentaje_discapacidad'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">% Discapacidad:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['porcentaje_discapacidad']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="porcentaje_discapacidad" data-valor="<?php echo htmlspecialchars($usuario['porcentaje_discapacidad'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Contacto -->
                    <div class="detalle-seccion">
                        <h4><i class="fas fa-address-book"></i> Información de Contacto</h4>
                        
                        <?php if (!empty($usuario['email'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Email:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['email']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="email" data-valor="<?php echo htmlspecialchars($usuario['email'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['celular'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Celular:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['celular']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="celular" data-valor="<?php echo htmlspecialchars($usuario['celular'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['telefono_fijo'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Teléfono Fijo:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['telefono_fijo']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="telefono_fijo" data-valor="<?php echo htmlspecialchars($usuario['telefono_fijo'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['direccion'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Dirección:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['direccion']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="direccion" data-valor="<?php echo htmlspecialchars($usuario['direccion'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['ciudad'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Ciudad:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['ciudad']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="ciudad" data-valor="<?php echo htmlspecialchars($usuario['ciudad'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['provincia'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Provincia:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['provincia']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="provincia" data-valor="<?php echo htmlspecialchars($usuario['provincia'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Información Laboral -->
                    <div class="detalle-seccion">
                        <h4><i class="fas fa-briefcase"></i> Información Laboral</h4>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Sucursal:</span>
                            <span class="detalle-valor" data-field="sucursal">
                                <?php echo htmlspecialchars($usuario['matriz']); ?>
                                <a href="#" class="btn-editar-campo" data-campo="sucursal" data-valor="<?php echo htmlspecialchars($usuario['matriz'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Área:</span>
                            <span class="detalle-valor" data-field="area">
                                <?php echo htmlspecialchars($usuario['tipo_campo']); ?>
                                <a href="#" class="btn-editar-campo" data-campo="area" data-valor="<?php echo htmlspecialchars($usuario['tipo_campo'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <?php if (!empty($usuario['fecha_contrato']) || !empty($usuario['tipo_contrato'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Contrato:</span>
                                <span class="detalle-valor" data-field="contrato">
                                    <?php if (!empty($usuario['tipo_contrato'])): ?>
                                        <?php echo htmlspecialchars($usuario['tipo_contrato']); ?>
                                    <?php endif; ?>
                                    <?php if (!empty($usuario['tipo_contrato']) && !empty($usuario['fecha_contrato'])): ?> - <?php endif; ?>
                                    <?php if (!empty($usuario['fecha_contrato'])): ?>
                                        <?php 
                                        // Función para convertir fecha de YYYY-MM-DD a DD-MM-YYYY para mostrar
                                        function convertirFechaParaMostrarLocal($fecha) {
                                            if (empty($fecha) || $fecha === 'No especificado') {
                                                return $fecha;
                                            }
                                            
                                            // Si contiene '/', procesar cada fecha por separado
                                            if (strpos($fecha, '/') !== false) {
                                                $fechas = explode('/', $fecha);
                                                $fechas_convertidas = array();
                                                
                                                foreach ($fechas as $fecha_individual) {
                                                    $fecha_individual = trim($fecha_individual);
                                                    
                                                    // Si ya está en formato DD-MM-YYYY, devolverla tal como está
                                                    if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $fecha_individual)) {
                                                        $fechas_convertidas[] = $fecha_individual;
                                                    }
                                                    // Convertir de YYYY-MM-DD a DD-MM-YYYY
                                                    elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha_individual, $matches)) {
                                                        $fechas_convertidas[] = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
                                                    }
                                                    else {
                                                        $fechas_convertidas[] = $fecha_individual;
                                                    }
                                                }
                                                
                                                return implode('/', $fechas_convertidas);
                                            }
                                            
                                            // Si ya está en formato DD-MM-YYYY, devolverla tal como está
                                            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $fecha)) {
                                                return $fecha;
                                            }
                                            
                                            // Convertir de YYYY-MM-DD a DD-MM-YYYY
                                            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $matches)) {
                                                return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
                                            }
                                            
                                            return $fecha;
                                        }
                                        
                                        $fecha_mostrar = convertirFechaParaMostrarLocal($usuario['fecha_contrato']);
                                        echo htmlspecialchars($fecha_mostrar);
                                        ?>
                                    <?php endif; ?>
                                    <?php
                                    // Cargar datos adicionales de contrato terminado si existe
                                    $fecha_culminacion = '';
                                    $motivos = '';
                                    $observaciones = '';
                                    
                                    if ($usuario['tipo_contrato'] === 'Terminado (No labora)') {
                                        $archivo_contrato = __DIR__ . '/contratos_terminados/contrato_terminado_' . $usuario['id_usuario'] . '.txt';
                                        if (file_exists($archivo_contrato)) {
                                            $contenido = file_get_contents($archivo_contrato);
                                            
                                            // Extraer fecha de culminación
                                            if (preg_match('/Fecha Culminación: (.+)/', $contenido, $matches)) {
                                                $fecha_culminacion = trim($matches[1]);
                                                if ($fecha_culminacion === 'No especificado') $fecha_culminacion = '';
                                            }
                                            
                                            // Extraer motivos
                                            if (preg_match('/Motivos: (.+)/', $contenido, $matches)) {
                                                $motivos = trim($matches[1]);
                                                if ($motivos === 'No especificado') $motivos = '';
                                            }
                                            
                                            // Extraer observaciones
                                            if (preg_match('/Observaciones: (.+)/', $contenido, $matches)) {
                                                $observaciones = trim($matches[1]);
                                                if ($observaciones === 'No especificado') $observaciones = '';
                                            }
                                        }
                                    }
                                    ?>
                                    <a href="#" class="btn-editar-campo" 
                                       data-campo="contrato" 
                                       data-tipo="<?php echo htmlspecialchars($usuario['tipo_contrato'] ?? ''); ?>" 
                                       data-fecha="<?php echo htmlspecialchars(convertirFechaParaMostrarLocal($usuario['fecha_contrato'] ?? '')); ?>"
                                       data-fecha-culminacion="<?php echo htmlspecialchars($fecha_culminacion); ?>"
                                       data-motivos="<?php echo htmlspecialchars($motivos); ?>"
                                       data-observaciones="<?php echo htmlspecialchars($observaciones); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['sueldo'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Sueldo:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['sueldo']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="sueldo" data-valor="<?php echo htmlspecialchars($usuario['sueldo'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['periodo_academico'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Periodo Académico:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['periodo_academico']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="periodo_academico" data-valor="<?php echo htmlspecialchars($usuario['periodo_academico'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($usuario['ubicacion_trabajo'])): ?>
                            <div class="detalle-item">
                                <span class="detalle-label">Ubicación:</span>
                                <span class="detalle-valor">
                                    <?php echo htmlspecialchars($usuario['ubicacion_trabajo']); ?>
                                    <a href="#" class="btn-editar-campo" data-campo="ubicacion_trabajo" data-valor="<?php echo htmlspecialchars($usuario['ubicacion_trabajo'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Formación Académica -->
                    <div class="detalle-seccion">
                        <h4><i class="fas fa-graduation-cap"></i> Formación Académica</h4>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Tercer Nivel:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['tercer_nivel']) ? htmlspecialchars($usuario['tercer_nivel']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="tercer_nivel" data-valor="<?php echo htmlspecialchars($usuario['tercer_nivel'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Tecnologado:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['tecnologado']) ? htmlspecialchars($usuario['tecnologado']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="tecnologado" data-valor="<?php echo htmlspecialchars($usuario['tecnologado'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Maestría:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['maestria']) ? htmlspecialchars($usuario['maestria']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="maestria" data-valor="<?php echo htmlspecialchars($usuario['maestria'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Doctorado:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['doctorado']) ? htmlspecialchars($usuario['doctorado']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="doctorado" data-valor="<?php echo htmlspecialchars($usuario['doctorado'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Información Adicional -->
                    <div class="detalle-seccion">
                        <h4><i class="fas fa-info-circle"></i> Información Adicional</h4>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">N° Contrato Trabajo:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['numero_contrato_trabajo']) ? htmlspecialchars($usuario['numero_contrato_trabajo']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="numero_contrato_trabajo" data-valor="<?php echo htmlspecialchars($usuario['numero_contrato_trabajo'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Relación IESS:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['relacion_iess']) ? htmlspecialchars($usuario['relacion_iess']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="relacion_iess" data-valor="<?php echo htmlspecialchars($usuario['relacion_iess'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Actividad:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['actividad']) ? htmlspecialchars($usuario['actividad']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="actividad" data-valor="<?php echo htmlspecialchars($usuario['actividad'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Actividad Sectorial:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['actividad_sectorial']) ? htmlspecialchars($usuario['actividad_sectorial']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="actividad_sectorial" data-valor="<?php echo htmlspecialchars($usuario['actividad_sectorial'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Tiempo Dedicación:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['tiempo_dedicacion']) ? htmlspecialchars($usuario['tiempo_dedicacion']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="tiempo_dedicacion" data-valor="<?php echo htmlspecialchars($usuario['tiempo_dedicacion'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Cargos:</span>
                            <span class="detalle-valor">
                                <?php 
                                if (!empty($usuario['cargos_nombres'])) {
                                    echo htmlspecialchars(implode(', ', $usuario['cargos_nombres']));
                                } else {
                                    echo 'No especificado';
                                }
                                ?>
                                <a href="#" class="btn-editar-campo" data-campo="cargos" data-valor="<?php echo !empty($usuario['cargos_ids']) ? implode(',', $usuario['cargos_ids']) : ''; ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Discapacidad:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['discapacidad']) ? htmlspecialchars($usuario['discapacidad']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="discapacidad" data-valor="<?php echo htmlspecialchars($usuario['discapacidad'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">Tipo Discapacidad:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['tipo_discapacidad']) ? htmlspecialchars($usuario['tipo_discapacidad']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="tipo_discapacidad" data-valor="<?php echo htmlspecialchars($usuario['tipo_discapacidad'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                        
                        <div class="detalle-item">
                            <span class="detalle-label">N° CONADIS:</span>
                            <span class="detalle-valor">
                                <?php echo !empty($usuario['numero_conadis']) ? htmlspecialchars($usuario['numero_conadis']) : 'No especificado'; ?>
                                <a href="#" class="btn-editar-campo" data-campo="numero_conadis" data-valor="<?php echo htmlspecialchars($usuario['numero_conadis'] ?? ''); ?>"><i class="fas fa-edit"></i></a>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Antecedentes Formativos y Laborales -->
                    <div class="detalle-seccion">
                        <h4><i class="fas fa-history"></i> ANTECEDENTES FORMATIVOS Y LABORALES</h4>
                        
                        <!-- Hoja de Vida -->
                        <div class="antecedentes-subseccion">
                            <h5>Hoja de Vida</h5>
                            <div id="hojaVidaContainer" class="lista-antecedentes">
                                <!-- Aquí se cargará la información de la hoja de vida -->
                                <p>Cargando información de la hoja de vida...</p>
                            </div>
                        </div>
                        
                        <!-- Trayectoria Profesional -->
                        <div class="antecedentes-subseccion">
                            <h5>Trayectoria Profesional</h5>
                            <div id="trayectoriaProfesionalContainer" class="lista-antecedentes">
                                <!-- Aquí se cargará la información de trayectoria profesional -->
                                <p>Cargando información de trayectoria profesional...</p>
                            </div>
                        </div>
                        
                        <!-- Trayectoria Educativa -->
                        <div class="antecedentes-subseccion">
                            <h5>Trayectoria Educativa</h5>
                            <div id="trayectoriaEducativaContainer" class="lista-antecedentes">
                                <!-- Aquí se cargará la información de trayectoria educativa -->
                                <p>Cargando información de trayectoria educativa...</p>
                            </div>
                        </div>
                        
                        <!-- Idiomas -->
                        <div class="antecedentes-subseccion">
                            <h5>Idiomas</h5>
                            <div id="idiomasContainer" class="lista-antecedentes">
                                <!-- Aquí se cargará la información de idiomas -->
                                <p>Cargando información de idiomas...</p>
                            </div>
                        </div>
                        
                        <!-- Instrucción -->
                        <div class="antecedentes-subseccion">
                            <h5>Instrucción</h5>
                            <div id="instruccionContainer" class="lista-antecedentes">
                                <!-- Aquí se cargará la información de instrucción -->
                                <p>Cargando información de instrucción...</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <a href="perfiles.php" class="btn-volver">
                    <i class="fas fa-arrow-left"></i> Volver a Perfiles
                </a>
            <?php else: ?>
                <p>No se encontró información del usuario.</p>
                <a href="perfiles.php" class="btn-volver">
                    <i class="fas fa-arrow-left"></i> Volver a Perfiles
                </a>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Modal para editar campos -->
    <div id="modalEditarCampo" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3 id="modalTitulo">Editar Campo</h3>
            
            <form id="formEditarCampo" method="POST">
                <input type="hidden" name="accion" value="actualizar_campo">
                <input type="hidden" name="id_usuario" value="<?php echo $usuario ? $usuario['id_usuario'] : ''; ?>">
                <input type="hidden" name="campo" id="campoEditar" value="">
                
                <div id="contenidoFormulario">
                    <!-- El contenido del formulario se cargará dinámicamente -->
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-guardar">Guardar Cambios</button>
                    <button type="button" class="btn-eliminar" id="btnEliminarCampo">Eliminar</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para Trayectoria Profesional -->
    <div id="modalTrayectoriaProfesional" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Registrar trayectoria profesional</h2>
                <span class="close" onclick="cerrarModalTrayectoriaProfesional()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formTrayectoriaProfesional" onsubmit="guardarTrayectoriaProfesional(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="empresa" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Empresa *</label>
                    <input type="text" id="empresa" name="empresa" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="cargo" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Cargo *</label>
                    <input type="text" id="cargo" name="cargo" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                    <div class="form-group">
                        <label for="fecha_inicio" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de inicio *</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de finalización</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="descripcion" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Descripción de funciones</label>
                    <textarea id="descripcion" name="descripcion" rows="4" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;"></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalTrayectoriaProfesional()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Aceptar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para Trayectoria Educativa -->
    <div id="modalTrayectoriaEducativa" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Registrar trayectoria educativa</h2>
                <span class="close" onclick="cerrarModalTrayectoriaEducativa()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formTrayectoriaEducativa" onsubmit="guardarTrayectoriaEducativa(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="institucion_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Institución *</label>
                    <input type="text" id="institucion_edu" name="institucion" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="titulo_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Título *</label>
                    <input type="text" id="titulo_edu" name="titulo" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                    <div class="form-group">
                        <label for="fecha_inicio_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de inicio *</label>
                        <input type="date" id="fecha_inicio_edu" name="fecha_inicio" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de finalización</label>
                        <input type="date" id="fecha_fin_edu" name="fecha_fin" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="nivel_edu" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Nivel educativo</label>
                    <select id="nivel_edu" name="nivel" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        <option value="">Seleccione nivel</option>
                        <option value="Bachillerato">Bachillerato</option>
                        <option value="Técnico">Técnico</option>
                        <option value="Tecnológico">Tecnológico</option>
                        <option value="Universitario">Universitario</option>
                        <option value="Postgrado">Postgrado</option>
                        <option value="Maestría">Maestría</option>
                        <option value="Doctorado">Doctorado</option>
                    </select>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalTrayectoriaEducativa()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Aceptar</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para Idiomas Antecedentes -->
    <div id="modalIdiomasAntecedentes" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Registrar idioma</h2>
                <span class="close" onclick="cerrarModalIdiomasAntecedentes()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formIdiomasAntecedentes" onsubmit="guardarIdiomasAntecedentes(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="idioma_ant" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Idioma *</label>
                    <select id="idioma_ant" name="idioma" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        <option value="">Seleccione</option>
                        <option value="Español">Español</option>
                        <option value="Inglés">Inglés</option>
                        <option value="Francés">Francés</option>
                        <option value="Alemán">Alemán</option>
                        <option value="Portugués">Portugués</option>
                        <option value="Italiano">Italiano</option>
                        <option value="Chino">Chino</option>
                        <option value="Japonés">Japonés</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="habla_ant" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Habla *</label>
                    <select id="habla_ant" name="habla" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        <option value="">Seleccione</option>
                        <option value="Excelente">Excelente</option>
                        <option value="Muy Bueno">Muy Bueno</option>
                        <option value="Bueno">Bueno</option>
                        <option value="Regular">Regular</option>
                        <option value="Básico">Básico</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="lee_ant" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Lee *</label>
                    <select id="lee_ant" name="lee" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        <option value="">Seleccione</option>
                        <option value="Excelente">Excelente</option>
                        <option value="Muy Bueno">Muy Bueno</option>
                        <option value="Bueno">Bueno</option>
                        <option value="Regular">Regular</option>
                        <option value="Básico">Básico</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="escribe_ant" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Escribe *</label>
                    <select id="escribe_ant" name="escribe" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        <option value="">Seleccione</option>
                        <option value="Excelente">Excelente</option>
                        <option value="Muy Bueno">Muy Bueno</option>
                        <option value="Bueno">Bueno</option>
                        <option value="Regular">Regular</option>
                        <option value="Básico">Básico</option>
                    </select>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalIdiomasAntecedentes()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Aceptar</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para Instrucción -->
    <div id="modalInstruccion" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Registrar instrucción</h2>
                <span class="close" onclick="cerrarModalInstruccion()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formInstruccion" onsubmit="guardarInstruccion(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="nombre_curso" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Nombre del curso *</label>
                    <input type="text" id="nombre_curso" name="nombre_curso" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="institucion_curso" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Institución *</label>
                    <input type="text" id="institucion_curso" name="institucion" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                    <div class="form-group">
                        <label for="fecha_inicio_curso" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de inicio *</label>
                        <input type="date" id="fecha_inicio_curso" name="fecha_inicio" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin_curso" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Fecha de finalización</label>
                        <input type="date" id="fecha_fin_curso" name="fecha_fin" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="horas_curso" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Número de horas</label>
                    <input type="number" id="horas_curso" name="horas" min="1" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalInstruccion()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Aceptar</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para Subir Hoja de Vida -->
    <div id="modalSubirCV" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Subir Hoja de Vida</h2>
                <span class="close" onclick="cerrarModalSubirCV()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formSubirCV" onsubmit="subirCV(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="archivo_cv" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Seleccione su hoja de vida (PDF o Word) *</label>
                    <input type="file" id="archivo_cv" name="cv" required accept=".pdf,.doc,.docx" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">
                    <p>Formatos permitidos: PDF, DOC, DOCX</p>
                    <p>Tamaño máximo: 10MB</p>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalSubirCV()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Subir</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para subir Trayectoria Profesional -->
    <div id="modalSubirTrayectoriaProfesional" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Subir Trayectoria Profesional</h2>
                <span class="close" onclick="cerrarModalSubirTrayectoriaProfesional()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formSubirTrayectoriaProfesional" onsubmit="subirTrayectoriaProfesional(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="archivo_trayectoria_profesional" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Seleccione archivo de trayectoria profesional (PDF) *</label>
                    <input type="file" id="archivo_trayectoria_profesional" name="archivo" required accept=".pdf" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">
                    <p>Formato permitido: PDF</p>
                    <p>Tamaño máximo: 10MB</p>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalSubirTrayectoriaProfesional()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Subir</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para subir Trayectoria Educativa -->
    <div id="modalSubirTrayectoriaEducativa" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Subir Trayectoria Educativa</h2>
                <span class="close" onclick="cerrarModalSubirTrayectoriaEducativa()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formSubirTrayectoriaEducativa" onsubmit="subirTrayectoriaEducativa(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="archivo_trayectoria_educativa" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Seleccione archivo de trayectoria educativa (PDF) *</label>
                    <input type="file" id="archivo_trayectoria_educativa" name="archivo" required accept=".pdf" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">
                    <p>Formato permitido: PDF</p>
                    <p>Tamaño máximo: 10MB</p>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalSubirTrayectoriaEducativa()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Subir</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para subir Idiomas -->
    <div id="modalSubirIdiomas" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Subir Idiomas</h2>
                <span class="close" onclick="cerrarModalSubirIdiomas()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formSubirIdiomas" onsubmit="subirIdiomas(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="archivo_idiomas" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Seleccione archivo de idiomas (PDF) *</label>
                    <input type="file" id="archivo_idiomas" name="archivo" required accept=".pdf" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">
                    <p>Formato permitido: PDF</p>
                    <p>Tamaño máximo: 10MB</p>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalSubirIdiomas()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Subir</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para subir Instrucción -->
    <div id="modalSubirInstruccion" class="modal" style="display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: none; width: 90%; max-width: 500px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e0e0e0;">
                <h2 style="margin: 0; color: #333; font-size: 20px;">Subir Instrucción</h2>
                <span class="close" onclick="cerrarModalSubirInstruccion()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <form id="formSubirInstruccion" onsubmit="subirInstruccion(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="archivo_instruccion" style="display: block; margin-bottom: 5px; font-weight: bold; color: #555;">Seleccione archivo de instrucción (PDF) *</label>
                    <input type="file" id="archivo_instruccion" name="archivo" required accept=".pdf" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">
                    <p>Formato permitido: PDF</p>
                    <p>Tamaño máximo: 10MB</p>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalSubirInstruccion()" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Subir</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    // Variable global para almacenar el ID del usuario actual
    var currentUserId = null;
    
    // Función para establecer el ID del usuario actual
    function setCurrentUserId(id) {
        currentUserId = id;
    }
    
    // Funciones para Trayectoria Profesional
    function mostrarModalTrayectoriaProfesional() {
        document.getElementById('modalTrayectoriaProfesional').style.display = 'block';
    }
    
    function cerrarModalTrayectoriaProfesional() {
        document.getElementById('modalTrayectoriaProfesional').style.display = 'none';
        document.getElementById('formTrayectoriaProfesional').reset();
    }
    
    function guardarTrayectoriaProfesional(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formTrayectoriaProfesional'));
        
        // Si estamos editando, agregar el ID del registro
        if (registroEditando && tipoEditando === 'trayectoria_profesional') {
            formData.append('accion', 'editar_trayectoria_profesional');
            formData.append('registro_id', registroEditando);
        } else {
            formData.append('accion', 'guardar_trayectoria_profesional');
        }
        
        formData.append('usuario_id', currentUserId);
        
        fetch('procesar_antecedentes.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalTrayectoriaProfesional();
                cargarTrayectoriaProfesional();
                // Limpiar variables de edición
                registroEditando = null;
                tipoEditando = null;
            } else {
                alert('Error al guardar: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function cargarTrayectoriaProfesional() {
        fetch('procesar_antecedentes.php?accion=cargar_trayectoria_profesional&usuario_id=' + currentUserId)
        .then(response => response.json())
        .then(data => {
            const contenedor = document.getElementById('listaTrayectoriaProfesional');
            contenedor.innerHTML = '';
            
            if (data.length > 0) {
                data.forEach(item => {
                    const fechaInicio = new Date(item.fecha_inicio).toLocaleDateString('es-ES');
                    const fechaFin = item.fecha_fin ? new Date(item.fecha_fin).toLocaleDateString('es-ES') : 'Actual';
                    
                    const elemento = document.createElement('div');
                    elemento.className = 'antecedente-item';
                    elemento.innerHTML = `
                        <div class="antecedente-content">
                            <div class="antecedente-header">
                                <strong>${item.empresa}</strong> - ${item.cargo}
                            </div>
                            <div class="antecedente-fechas">
                                ${fechaInicio} - ${fechaFin}
                            </div>
                            <div class="antecedente-descripcion">
                                ${item.descripcion || 'Sin descripción'}
                            </div>
                        </div>
                        <div class="antecedente-acciones">
                            <button class="btn-editar-antecedente" onclick="editarTrayectoriaProfesional('${item.id}')" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-eliminar-antecedente" onclick="eliminarRegistro('trayectoria_profesional', '${item.id}')" title="Eliminar">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    `;
                    contenedor.appendChild(elemento);
                });
            } else {
                contenedor.innerHTML = '<p>No hay registros de trayectoria profesional.</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // Funciones para Trayectoria Educativa
    function mostrarModalTrayectoriaEducativa() {
        document.getElementById('modalTrayectoriaEducativa').style.display = 'block';
    }
    
    function cerrarModalTrayectoriaEducativa() {
        document.getElementById('modalTrayectoriaEducativa').style.display = 'none';
        document.getElementById('formTrayectoriaEducativa').reset();
    }
    
    function guardarTrayectoriaEducativa(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formTrayectoriaEducativa'));
        
        // Si estamos editando, agregar el ID del registro
        if (registroEditando && tipoEditando === 'trayectoria_educativa') {
            formData.append('accion', 'editar_trayectoria_educativa');
            formData.append('registro_id', registroEditando);
        } else {
            formData.append('accion', 'guardar_trayectoria_educativa');
        }
        
        formData.append('usuario_id', currentUserId);
        
        fetch('procesar_antecedentes.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalTrayectoriaEducativa();
                cargarTrayectoriaEducativa();
                // Limpiar variables de edición
                registroEditando = null;
                tipoEditando = null;
            } else {
                alert('Error al guardar: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function cargarTrayectoriaEducativa() {
        fetch('procesar_antecedentes.php?accion=cargar_trayectoria_educativa&usuario_id=' + currentUserId)
        .then(response => response.json())
        .then(data => {
            const contenedor = document.getElementById('listaTrayectoriaEducativa');
            contenedor.innerHTML = '';
            
            if (data.length > 0) {
                data.forEach(item => {
                    const fechaInicio = new Date(item.fecha_inicio).toLocaleDateString('es-ES');
                    const fechaFin = item.fecha_fin ? new Date(item.fecha_fin).toLocaleDateString('es-ES') : 'Actual';
                    
                    const elemento = document.createElement('div');
                    elemento.className = 'antecedente-item';
                    elemento.innerHTML = `
                        <div class="antecedente-content">
                            <div class="antecedente-header">
                                <strong>${item.institucion}</strong> - ${item.titulo}
                            </div>
                            <div class="antecedente-fechas">
                                ${fechaInicio} - ${fechaFin}
                            </div>
                            <div class="antecedente-nivel">
                                Nivel: ${item.nivel || 'No especificado'}
                            </div>
                        </div>
                        <div class="antecedente-acciones">
                            <button class="btn-editar-antecedente" onclick="editarTrayectoriaEducativa('${item.id}')" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-eliminar-antecedente" onclick="eliminarRegistro('trayectoria_educativa', '${item.id}')" title="Eliminar">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    `;
                    contenedor.appendChild(elemento);
                });
            } else {
                contenedor.innerHTML = '<p>No hay registros de trayectoria educativa.</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // Funciones para Idiomas Antecedentes
    function mostrarModalIdiomasAntecedentes() {
        document.getElementById('modalIdiomasAntecedentes').style.display = 'block';
    }
    
    function cerrarModalIdiomasAntecedentes() {
        document.getElementById('modalIdiomasAntecedentes').style.display = 'none';
        document.getElementById('formIdiomasAntecedentes').reset();
    }
    
    function guardarIdiomasAntecedentes(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formIdiomasAntecedentes'));
        
        // Si estamos editando, agregar el ID del registro
        if (registroEditando && tipoEditando === 'idiomas_antecedentes') {
            formData.append('accion', 'editar_idiomas_antecedentes');
            formData.append('registro_id', registroEditando);
        } else {
            formData.append('accion', 'guardar_idiomas_antecedentes');
        }
        
        formData.append('usuario_id', currentUserId);
        
        fetch('procesar_antecedentes.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalIdiomasAntecedentes();
                cargarIdiomasAntecedentes();
                // Limpiar variables de edición
                registroEditando = null;
                tipoEditando = null;
            } else {
                alert('Error al guardar: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function cargarIdiomasAntecedentes() {
        fetch('procesar_antecedentes.php?accion=cargar_idiomas_antecedentes&usuario_id=' + currentUserId)
        .then(response => response.json())
        .then(data => {
            const contenedor = document.getElementById('listaIdiomasAntecedentes');
            contenedor.innerHTML = '';
            
            if (data.length > 0) {
                data.forEach(item => {
                    const elemento = document.createElement('div');
                    elemento.className = 'antecedente-item';
                    elemento.innerHTML = `
                        <div class="antecedente-content">
                            <div class="antecedente-header">
                                <strong>${item.idioma}</strong>
                            </div>
                            <div class="antecedente-niveles">
                                <span>Habla: ${item.habla}</span> | 
                                <span>Lee: ${item.lee}</span> | 
                                <span>Escribe: ${item.escribe}</span>
                            </div>
                        </div>
                        <div class="antecedente-acciones">
                            <button class="btn-editar-antecedente" onclick="editarIdiomasAntecedentes('${item.id}')" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-eliminar-antecedente" onclick="eliminarRegistro('idiomas_antecedentes', '${item.id}')" title="Eliminar">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    `;
                    contenedor.appendChild(elemento);
                });
            } else {
                contenedor.innerHTML = '<p>No hay registros de idiomas.</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // Funciones para Instrucción
    function mostrarModalInstruccion() {
        document.getElementById('modalInstruccion').style.display = 'block';
    }
    
    function cerrarModalInstruccion() {
        document.getElementById('modalInstruccion').style.display = 'none';
        document.getElementById('formInstruccion').reset();
    }
    
    function guardarInstruccion(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formInstruccion'));
        
        // Si estamos editando, agregar el ID del registro
        if (registroEditando && tipoEditando === 'instruccion') {
            formData.append('accion', 'editar_instruccion');
            formData.append('registro_id', registroEditando);
        } else {
            formData.append('accion', 'guardar_instruccion');
        }
        
        formData.append('usuario_id', currentUserId);
        
        fetch('procesar_antecedentes.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalInstruccion();
                cargarInstruccion();
                // Limpiar variables de edición
                registroEditando = null;
                tipoEditando = null;
            } else {
                alert('Error al guardar: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function cargarInstruccion() {
        fetch('procesar_antecedentes.php?accion=cargar_instruccion&usuario_id=' + currentUserId)
        .then(response => response.json())
        .then(data => {
            const contenedor = document.getElementById('listaInstruccion');
            contenedor.innerHTML = '';
            
            if (data.length > 0) {
                data.forEach(item => {
                    const fechaInicio = item.fecha_inicio ? new Date(item.fecha_inicio).toLocaleDateString('es-ES') : 'No especificada';
                    const fechaFin = item.fecha_fin ? new Date(item.fecha_fin).toLocaleDateString('es-ES') : 'No especificada';
                    
                    const elemento = document.createElement('div');
                    elemento.className = 'antecedente-item';
                    elemento.innerHTML = `
                        <div class="antecedente-content">
                            <div class="antecedente-header">
                                <strong>${item.nombre || 'Sin nombre'}</strong> - ${item.institucion}
                            </div>
                            <div class="antecedente-fechas">
                                ${fechaInicio} - ${fechaFin}
                            </div>
                            <div class="antecedente-horas">
                                Horas: ${item.horas || 'No especificado'}
                            </div>
                        </div>
                        <div class="antecedente-acciones">
                            <button class="btn-editar-antecedente" onclick="editarInstruccion('${item.id}')" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-eliminar-antecedente" onclick="eliminarRegistro('instruccion', '${item.id}')" title="Eliminar">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    `;
                    contenedor.appendChild(elemento);
                });
            } else {
                contenedor.innerHTML = '<p>No hay registros de instrucción.</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // Funciones para Hoja de Vida
    function mostrarModalSubirCV() {
        document.getElementById('modalSubirCV').style.display = 'block';
    }
    
    function cerrarModalSubirCV() {
        document.getElementById('modalSubirCV').style.display = 'none';
        document.getElementById('formSubirCV').reset();
    }
    
    function subirCV(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formSubirCV'));
        formData.append('accion', 'subir_cv');
        formData.append('id_usuario', currentUserId);
        
        fetch('procesar_cv.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalSubirCV();
                alert('Hoja de vida subida correctamente');
                verificarHojaVida();
            } else {
                alert('Error al subir: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function eliminarCV() {
        if (confirm('¿Está seguro de eliminar su hoja de vida?')) {
            const formData = new FormData();
            formData.append('accion', 'eliminar_cv');
            formData.append('id_usuario', currentUserId);
            
            fetch('procesar_cv.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Hoja de vida eliminada correctamente');
                    verificarHojaVida();
                } else {
                    alert('Error al eliminar: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
            });
        }
    }
    
    function verificarHojaVida() {
        fetch('procesar_cv.php?accion=verificar_cv&id_usuario=' + currentUserId)
        .then(response => response.json())
        .then(data => {
            const contenedor = document.getElementById('hojaVidaContainer');
            if (contenedor) {
                if (data.tiene_cv) {
                    contenedor.innerHTML = `
                        <div class="cv-info">
                            <p><strong>Hoja de vida:</strong> <a href="${data.ruta_cv}" target="_blank">Ver hoja de vida</a></p>
                            <button onclick="eliminarCV()" class="btn-eliminar-cv">Eliminar</button>
                            <button onclick="mostrarModalSubirCV()" class="btn-actualizar-cv">Actualizar</button>
                        </div>
                    `;
                } else {
                    contenedor.innerHTML = `
                        <p>No hay hoja de vida registrada.</p>
                        <button onclick="mostrarModalSubirCV()" class="btn-subir-cv">Subir hoja de vida</button>
                    `;
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    // Funciones para Trayectoria Profesional
    function mostrarModalSubirTrayectoriaProfesional() {
        document.getElementById('modalSubirTrayectoriaProfesional').style.display = 'block';
    }
    
    function cerrarModalSubirTrayectoriaProfesional() {
        document.getElementById('modalSubirTrayectoriaProfesional').style.display = 'none';
        document.getElementById('formSubirTrayectoriaProfesional').reset();
    }
    
    function subirTrayectoriaProfesional(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formSubirTrayectoriaProfesional'));
        formData.append('accion', 'subir_archivo');
        formData.append('id_usuario', currentUserId);
        formData.append('tipo', 'trayectoria_profesional');
        
        fetch('procesar_archivos_multiples.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalSubirTrayectoriaProfesional();
                alert('Archivo de trayectoria profesional subido correctamente');
                cargarArchivos('trayectoria_profesional');
            } else {
                alert('Error al subir: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function eliminarTrayectoriaProfesional() {
        if (confirm('¿Está seguro de eliminar el archivo de trayectoria profesional?')) {
            const formData = new FormData();
            formData.append('accion', 'eliminar_archivo');
            formData.append('id_usuario', currentUserId);
            
            fetch('procesar_trayectoria_profesional.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Archivo eliminado correctamente');
                    verificarTrayectoriaProfesional();
                } else {
                    alert('Error al eliminar: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
            });
        }
    }
    
    function verificarTrayectoriaProfesional() {
        cargarArchivos('trayectoria_profesional');
    }

    // Funciones para Trayectoria Educativa
    function mostrarModalSubirTrayectoriaEducativa() {
        document.getElementById('modalSubirTrayectoriaEducativa').style.display = 'block';
    }
    
    function cerrarModalSubirTrayectoriaEducativa() {
        document.getElementById('modalSubirTrayectoriaEducativa').style.display = 'none';
        document.getElementById('formSubirTrayectoriaEducativa').reset();
    }
    
    function subirTrayectoriaEducativa(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formSubirTrayectoriaEducativa'));
        formData.append('accion', 'subir_archivo');
        formData.append('id_usuario', currentUserId);
        formData.append('tipo', 'trayectoria_educativa');
        
        fetch('procesar_archivos_multiples.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalSubirTrayectoriaEducativa();
                alert('Archivo de trayectoria educativa subido correctamente');
                cargarArchivos('trayectoria_educativa');
            } else {
                alert('Error al subir: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function eliminarTrayectoriaEducativa() {
        if (confirm('¿Está seguro de eliminar el archivo de trayectoria educativa?')) {
            const formData = new FormData();
            formData.append('accion', 'eliminar_archivo');
            formData.append('id_usuario', currentUserId);
            
            fetch('procesar_trayectoria_educativa.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Archivo eliminado correctamente');
                    verificarTrayectoriaEducativa();
                } else {
                    alert('Error al eliminar: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
            });
        }
    }
    
    function verificarTrayectoriaEducativa() {
        cargarArchivos('trayectoria_educativa');
    }

    // Funciones para Idiomas
    function mostrarModalSubirIdiomas() {
        document.getElementById('modalSubirIdiomas').style.display = 'block';
    }
    
    function cerrarModalSubirIdiomas() {
        document.getElementById('modalSubirIdiomas').style.display = 'none';
        document.getElementById('formSubirIdiomas').reset();
    }
    
    function subirIdiomas(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formSubirIdiomas'));
        formData.append('accion', 'subir_archivo');
        formData.append('id_usuario', currentUserId);
        formData.append('tipo', 'idiomas');
        
        fetch('procesar_archivos_multiples.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalSubirIdiomas();
                alert('Archivo de idiomas subido correctamente');
                cargarArchivos('idiomas');
            } else {
                alert('Error al subir: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function eliminarIdiomas() {
        if (confirm('¿Está seguro de eliminar el archivo de idiomas?')) {
            const formData = new FormData();
            formData.append('accion', 'eliminar_archivo');
            formData.append('id_usuario', currentUserId);
            
            fetch('procesar_idiomas.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Archivo eliminado correctamente');
                    verificarIdiomas();
                } else {
                    alert('Error al eliminar: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
            });
        }
    }
    
    function verificarIdiomas() {
        cargarArchivos('idiomas');
    }

    // Funciones para Instrucción
    function mostrarModalSubirInstruccion() {
        document.getElementById('modalSubirInstruccion').style.display = 'block';
    }
    
    function cerrarModalSubirInstruccion() {
        document.getElementById('modalSubirInstruccion').style.display = 'none';
        document.getElementById('formSubirInstruccion').reset();
    }
    
    function subirInstruccion(event) {
        event.preventDefault();
        const formData = new FormData(document.getElementById('formSubirInstruccion'));
        formData.append('accion', 'subir_archivo');
        formData.append('id_usuario', currentUserId);
        formData.append('tipo', 'instruccion');
        
        fetch('procesar_archivos_multiples.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cerrarModalSubirInstruccion();
                alert('Archivo de instrucción subido correctamente');
                cargarArchivos('instruccion');
            } else {
                alert('Error al subir: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
    
    function eliminarInstruccion() {
        if (confirm('¿Está seguro de eliminar el archivo de instrucción?')) {
            const formData = new FormData();
            formData.append('accion', 'eliminar_archivo');
            formData.append('id_usuario', currentUserId);
            
            fetch('procesar_instruccion.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Archivo eliminado correctamente');
                    verificarInstruccion();
                } else {
                    alert('Error al eliminar: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
            });
        }
    }
    
    function verificarInstruccion() {
        cargarArchivos('instruccion');
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        // Cargar los datos de antecedentes formativos y laborales
        var userId = new URLSearchParams(window.location.search).get('id');
        if (userId) {
            setCurrentUserId(userId);
            verificarTrayectoriaProfesional();
            verificarTrayectoriaEducativa();
            verificarIdiomas();
            verificarInstruccion();
            verificarHojaVida();
        }
        // Referencias a elementos del DOM
            const modal = document.getElementById('modalEditarCampo');
            const closeModal = document.querySelector('.close-modal');
            const formEditarCampo = document.getElementById('formEditarCampo');
            const contenidoFormulario = document.getElementById('contenidoFormulario');
            const modalTitulo = document.getElementById('modalTitulo');
            const campoEditar = document.getElementById('campoEditar');
            const btnEliminarCampo = document.getElementById('btnEliminarCampo');
            
            // Agregar validación al formulario de edición de campos
            formEditarCampo.addEventListener('submit', function(e) {
                e.preventDefault(); // Prevenir envío tradicional del formulario
                
                const campo = campoEditar.value;
                
                // Validación especial para contraseña
                if (campo === 'contrasena') {
                    const nuevaContrasena = document.getElementById('nueva_contrasena').value;
                    const confirmarContrasena = document.getElementById('confirmar_contrasena').value;
                    
                    if (nuevaContrasena !== confirmarContrasena) {
                        alert('Las contraseñas no coinciden. Por favor, verifique e intente nuevamente.');
                        return false;
                    }
                    
                    if (nuevaContrasena.length < 6) {
                        alert('La contraseña debe tener al menos 6 caracteres.');
                        return false;
                    }
                }
                
                // Si la validación pasa, proceder con el envío via fetch
                procesarFormulario();
            });
            
            // Función para procesar el formulario
             function procesarFormulario() {
                 // Enviar el formulario al nuevo endpoint
                 const formData = new FormData(formEditarCampo);
                 
                 fetch('actualizar_campo_usuario.php', {
                     method: 'POST',
                     body: formData
                 })
                 .then(response => response.json())
                 .then(data => {
                     if (data.success) {
                         // Cerrar el modal
                         const modalElement = document.getElementById('modalEditarCampo');
                         if (modalElement) {
                             modalElement.style.display = 'none';
                         }
                         
                         // Mostrar mensaje de éxito
                         setTimeout(() => {
                             alert('✓ ' + data.message);
                         }, 300);
                         
                         // Actualizar dinámicamente el campo en la página
                         const campo = formEditarCampo.querySelector('input[name="campo"]').value;
                         switch(campo) {
                             case 'nombre':
                                 const primerNombre = formEditarCampo.querySelector('input[name="primer_nombre"]').value;
                                 const segundoNombre = formEditarCampo.querySelector('input[name="segundo_nombre"]').value;
                                 const nombreCompleto = (primerNombre + ' ' + segundoNombre).trim();
                                 const elementoNombre = document.querySelector('[data-field="nombre"]');
                                 if (elementoNombre) {
                                     elementoNombre.textContent = nombreCompleto || 'No especificado';
                                 }
                                 break;
                             case 'apellido':
                                 const primerApellido = formEditarCampo.querySelector('input[name="primer_apellido"]').value;
                                 const segundoApellido = formEditarCampo.querySelector('input[name="segundo_apellido"]').value;
                                 const apellidoCompleto = (primerApellido + ' ' + segundoApellido).trim();
                                 const elementoApellido = document.querySelector('[data-field="apellido"]');
                                 if (elementoApellido) {
                                     elementoApellido.textContent = apellidoCompleto || 'No especificado';
                                 }
                                 break;
                             case 'contrasena':
                                 // Actualizar tanto el texto oculto como el visible
                                 const nuevaContrasena = formEditarCampo.querySelector('input[name="nueva_contrasena"]').value;
                                 const passwordHidden = document.getElementById('password-hidden');
                                 const passwordActual = document.getElementById('password-actual');
                                 
                                 if (passwordHidden) {
                                     passwordHidden.textContent = '••••••••';
                                 }
                                 if (passwordActual && nuevaContrasena) {
                                     passwordActual.textContent = nuevaContrasena;
                                 }
                                 break;
                             case 'contrato':
                                 const tipoContrato = formEditarCampo.querySelector('select[name="tipo_contrato"]').value;
                                 const elementoContrato = document.querySelector('[data-field="contrato"]');
                                 if (elementoContrato) {
                                     elementoContrato.textContent = tipoContrato || 'No especificado';
                                 }
                                 break;
                             case 'sucursal':
                                 const sucursalSelect = formEditarCampo.querySelector('select[name="sucursal"]');
                                 const elementoSucursal = document.querySelector('[data-field="sucursal"]');
                                 if (elementoSucursal && sucursalSelect) {
                                     const selectedOption = sucursalSelect.options[sucursalSelect.selectedIndex];
                                     const textoSucursal = selectedOption ? selectedOption.text : 'No especificado';
                                     // Actualizar solo el texto, manteniendo el botón de edición
                                     const textoElemento = elementoSucursal.childNodes[0];
                                     if (textoElemento && textoElemento.nodeType === Node.TEXT_NODE) {
                                         textoElemento.textContent = textoSucursal;
                                     } else {
                                         elementoSucursal.innerHTML = textoSucursal + elementoSucursal.innerHTML.substring(elementoSucursal.innerHTML.indexOf('<a'));
                                     }
                                 }
                                 break;
                             case 'area':
                                 const areaSelect = formEditarCampo.querySelector('select[name="area"]');
                                 const elementoArea = document.querySelector('[data-field="area"]');
                                 if (elementoArea && areaSelect) {
                                     const selectedOption = areaSelect.options[areaSelect.selectedIndex];
                                     const textoArea = selectedOption ? selectedOption.text : 'No especificado';
                                     // Actualizar solo el texto, manteniendo el botón de edición
                                     const textoElemento = elementoArea.childNodes[0];
                                     if (textoElemento && textoElemento.nodeType === Node.TEXT_NODE) {
                                         textoElemento.textContent = textoArea;
                                     } else {
                                         elementoArea.innerHTML = textoArea + elementoArea.innerHTML.substring(elementoArea.innerHTML.indexOf('<a'));
                                     }
                                 }
                                 break;
                             case 'cargos':
                                 const cargosSelect = formEditarCampo.querySelector('select[name="cargos[]"]');
                                 const elementoCargos = document.querySelector('[data-field="cargos"]');
                                 if (elementoCargos && cargosSelect) {
                                     const selectedOptions = Array.from(cargosSelect.selectedOptions);
                                     let textoCargos = 'No especificado';
                                     
                                     if (selectedOptions.length > 0) {
                                         textoCargos = selectedOptions.map(option => option.text).join(', ');
                                     }
                                     
                                     // Actualizar solo el texto, manteniendo el botón de edición
                                     const textoElemento = elementoCargos.childNodes[0];
                                     if (textoElemento && textoElemento.nodeType === Node.TEXT_NODE) {
                                         textoElemento.textContent = textoCargos;
                                     } else {
                                         elementoCargos.innerHTML = textoCargos + elementoCargos.innerHTML.substring(elementoCargos.innerHTML.indexOf('<a'));
                                     }
                                 }
                                 break;
                             default:
                                 // Para otros campos, buscar el elemento por data-field y actualizar su contenido
                                 const elementoCampo = document.querySelector(`[data-field="${campo}"]`);
                                 if (elementoCampo) {
                                     // Buscar el valor en el formulario según el tipo de elemento
                                     const campoInput = formEditarCampo.querySelector(`[name="${campo}"]`) || document.getElementById(campo);
                                     if (campoInput) {
                                         let nuevoValor;
                                         // Si es un select, obtener el texto de la opción seleccionada
                                         if (campoInput.tagName === 'SELECT') {
                                             const selectedOption = campoInput.options[campoInput.selectedIndex];
                                             nuevoValor = selectedOption ? selectedOption.text : 'No especificado';
                                         } else {
                                             nuevoValor = campoInput.value || 'No especificado';
                                         }
                                         
                                         // Actualizar solo el texto, manteniendo el botón de edición
                                         const textoElemento = elementoCampo.childNodes[0];
                                         if (textoElemento && textoElemento.nodeType === Node.TEXT_NODE) {
                                             textoElemento.textContent = nuevoValor;
                                         } else {
                                             // Si no hay nodo de texto, buscar el botón de edición y reconstruir
                                             const botonEditar = elementoCampo.querySelector('.btn-editar-campo');
                                             if (botonEditar) {
                                                 elementoCampo.innerHTML = nuevoValor + ' ' + botonEditar.outerHTML;
                                             } else {
                                                 elementoCampo.textContent = nuevoValor;
                                             }
                                         }
                                     }
                                 }
                                 break;
                         }
                     } else {
                         alert('Error al actualizar: ' + (data.message || 'Error desconocido'));
                     }
                 })
                 .catch(error => {
                     console.error('Error:', error);
                     alert('Error al procesar la solicitud');
                 });
             }
             
             // Agregar eventos a los botones de edición
            document.querySelectorAll('.btn-editar-campo').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const campo = this.dataset.campo;
                    
                    // Configurar el modal según el campo a editar
                    campoEditar.value = campo;
                    
                    // Configurar el contenido del modal según el campo
                    switch(campo) {
                        case 'contrato':
                            modalTitulo.textContent = 'Editar Información de Contrato';
                            const tipoContrato = this.dataset.tipo || '';
                            const fechaContrato = this.dataset.fecha || '';
                            const fechaIngreso = this.dataset.fechaIngreso || '';
                            const fechaCulminacion = this.dataset.fechaCulminacion || '';
                            const motivos = this.dataset.motivos || '';
                            const observaciones = this.dataset.observaciones || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="tipo_contrato">Tipo de Contrato:</label>
                                    <select id="tipo_contrato" name="tipo_contrato" class="form-control">
                                        <option value="">Seleccione un tipo</option>
                                        <option value="Indefinido" ${tipoContrato === 'Indefinido' ? 'selected' : ''}>Indefinido</option>
                                        <option value="Terminado (No labora)" ${tipoContrato === 'Terminado (No labora)' ? 'selected' : ''}>Terminado (No labora)</option>
                                        <option value="Ocasional" ${tipoContrato === 'Ocasional' ? 'selected' : ''}>Ocasional</option>
                                        <option value="Facturación" ${tipoContrato === 'Facturación' ? 'selected' : ''}>Facturación</option>
                                    </select>
                                </div>
                                <div class="form-group" id="fecha_contrato_container">
                                    <label for="fecha_contrato">Fecha de Contrato:</label>
                                    <input type="text" id="fecha_contrato" name="fecha_contrato" class="form-control" value="${fechaContrato}" placeholder="${tipoContrato === 'Facturación' ? 'DD-MM-YYYY/DD-MM-YYYY' : 'DD-MM-YYYY'}">
                                </div>
                                <div class="form-group" id="fecha_ingreso_container">
                                    <label for="fecha_ingreso">Fecha de Ingreso:</label>
                                    <input type="date" id="fecha_ingreso" name="fecha_ingreso" class="form-control" value="${this.dataset.fechaIngreso || ''}">
                                </div>
                                <div id="campos_terminado" style="display: ${tipoContrato === 'Terminado (No labora)' ? 'block' : 'none'}">
                                    <div class="form-group">
                                        <label for="fecha_culminacion">Fecha de Culminación:</label>
                                        <input type="text" id="fecha_culminacion" name="fecha_culminacion" class="form-control" value="${fechaCulminacion}" placeholder="DD-MM-YYYY">
                                    </div>
                                    <div class="form-group">
                                        <label for="motivos">Motivos:</label>
                                        <select id="motivos" name="motivos" class="form-control">
                                            <option value="">Seleccione un motivo</option>
                                            <option value="Falta de rendimiento" ${motivos === 'Falta de rendimiento' ? 'selected' : ''}>Falta de rendimiento</option>
                                            <option value="Incumplimiento de normas" ${motivos === 'Incumplimiento de normas' ? 'selected' : ''}>Incumplimiento de normas</option>
                                            <option value="Finalización de contrato temporal" ${motivos === 'Finalización de contrato temporal' ? 'selected' : ''}>Finalización de contrato temporal</option>
                                            <option value="Recorte de personal" ${motivos === 'Recorte de personal' ? 'selected' : ''}>Recorte de personal</option>
                                            <option value="Reestructuración de la empresa" ${motivos === 'Reestructuración de la empresa' ? 'selected' : ''}>Reestructuración de la empresa</option>
                                            <option value="Abandono de trabajo" ${motivos === 'Abandono de trabajo' ? 'selected' : ''}>Abandono de trabajo</option>
                                            <option value="Acuerdo mutuo" ${motivos === 'Acuerdo mutuo' ? 'selected' : ''}>Acuerdo mutuo</option>
                                            <option value="Jubilación" ${motivos === 'Jubilación' ? 'selected' : ''}>Jubilación</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="observaciones">Observaciones:</label>
                                        <textarea id="observaciones" name="observaciones" class="form-control" rows="3" placeholder="Observaciones adicionales">${observaciones}</textarea>
                                    </div>
                                </div>
                                <div class="form-text text-muted">
                                    <small>Para contratos Indefinidos: ingrese solo la fecha de inicio (DD-MM-YYYY).<br>
                                    Para contratos Ocasionales: se calculará automáticamente un periodo de 6 meses.<br>
                                    Para contratos de Facturación: ingrese el rango de fechas (DD-MM-YYYY/DD-MM-YYYY).</small>
                                </div>
                            `;
                            
                            // Agregar evento para actualizar el campo fecha según el tipo de contrato
                            setTimeout(() => {
                                const tipoContratoSelect = document.getElementById('tipo_contrato');
                                const fechaContratoInput = document.getElementById('fecha_contrato');
                                const camposTerminado = document.getElementById('campos_terminado');
                                
                                tipoContratoSelect.addEventListener('change', function() {
                                    const selectedTipo = this.value;
                                    
                                    // Mostrar/ocultar campos adicionales para contrato terminado
                                    if (selectedTipo === 'Terminado (No labora)') {
                                        camposTerminado.style.display = 'block';
                                    } else {
                                        camposTerminado.style.display = 'none';
                                    }
                                    
                                    // Actualizar placeholder según el tipo de contrato
                                    if (selectedTipo === 'Facturación') {
                                        fechaContratoInput.placeholder = 'DD-MM-YYYY/DD-MM-YYYY';
                                    } else {
                                        fechaContratoInput.placeholder = 'DD-MM-YYYY';
                                    }
                                    
                                    // Si es Indefinido, asegurarse de que solo tenga una fecha
                                    if (selectedTipo === 'Indefinido' && fechaContratoInput.value) {
                                        // Si tiene formato de rango, extraer solo la primera fecha
                                        if (fechaContratoInput.value.includes('/')) {
                                            fechaContratoInput.value = fechaContratoInput.value.split('/')[0];
                                        }
                                    }
                                    
                                    // Si es Ocasional, generar fechas automáticamente
                                    if (selectedTipo === 'Ocasional') {
                                        let fechaInicio;
                                        
                                        // Si ya hay una fecha, usarla como base
                                        if (fechaContratoInput.value && fechaContratoInput.value !== 'No especificado') {
                                            // Si tiene formato de rango, extraer solo la primera fecha
                                            fechaInicio = fechaContratoInput.value;
                                            if (fechaInicio.includes('/')) {
                                                fechaInicio = fechaInicio.split('/')[0];
                                            }
                                        } else {
                                            // Si no hay fecha, usar la fecha actual como inicio
                                            const hoy = new Date();
                                            const dia = String(hoy.getDate()).padStart(2, '0');
                                            const mes = String(hoy.getMonth() + 1).padStart(2, '0');
                                            const anio = hoy.getFullYear();
                                            fechaInicio = `${dia}-${mes}-${anio}`;
                                        }
                                        
                                        // Validar formato DD-MM-YYYY
                                        if (/^\d{2}-\d{2}-\d{4}$/.test(fechaInicio)) {
                                            const partesFecha = fechaInicio.split('-');
                                            const fecha = new Date(partesFecha[2], partesFecha[1] - 1, partesFecha[0]);
                                            
                                            // Calcular fecha fin (6 meses después)
                                            const fechaFin = new Date(fecha);
                                            fechaFin.setMonth(fechaFin.getMonth() + 6);
                                            
                                            // Formatear fechas
                                            const diaFin = String(fechaFin.getDate()).padStart(2, '0');
                                            const mesFin = String(fechaFin.getMonth() + 1).padStart(2, '0');
                                            const anioFin = fechaFin.getFullYear();
                                            
                                            fechaContratoInput.value = `${fechaInicio}/${diaFin}-${mesFin}-${anioFin}`;
                                        }
                                    }
                                });
                                
                                // También agregar evento al campo de fecha para actualizar automáticamente
                                fechaContratoInput.addEventListener('change', function() {
                                    const selectedTipo = tipoContratoSelect.value;
                                    
                                    // Si es Ocasional y hay una fecha, recalcular el periodo
                                    if (selectedTipo === 'Ocasional' && this.value) {
                                        // Si tiene formato de rango, extraer solo la primera fecha
                                        let fechaInicio = this.value;
                                        if (fechaInicio.includes('/')) {
                                            fechaInicio = fechaInicio.split('/')[0];
                                        }
                                        
                                        // Validar formato DD-MM-YYYY
                                        if (/^\d{2}-\d{2}-\d{4}$/.test(fechaInicio)) {
                                            const partesFecha = fechaInicio.split('-');
                                            const fecha = new Date(partesFecha[2], partesFecha[1] - 1, partesFecha[0]);
                                            
                                            // Calcular fecha fin (6 meses después)
                                            const fechaFin = new Date(fecha);
                                            fechaFin.setMonth(fechaFin.getMonth() + 6);
                                            
                                            // Formatear fechas
                                            const diaFin = String(fechaFin.getDate()).padStart(2, '0');
                                            const mesFin = String(fechaFin.getMonth() + 1).padStart(2, '0');
                                            const anioFin = fechaFin.getFullYear();
                                            
                                            this.value = `${fechaInicio}/${diaFin}-${mesFin}-${anioFin}`;
                                        }
                                    }
                                });
                            }, 100);

                            break;
                            
                        case 'nombre':
                            modalTitulo.textContent = 'Editar Nombres';
                            const primerNombre = this.dataset.primer || '';
                            const segundoNombre = this.dataset.segundo || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="primer_nombre">Primer Nombre:</label>
                                    <input type="text" id="primer_nombre" name="primer_nombre" class="form-control" value="${primerNombre}">
                                </div>
                                <div class="form-group">
                                    <label for="segundo_nombre">Segundo Nombre:</label>
                                    <input type="text" id="segundo_nombre" name="segundo_nombre" class="form-control" value="${segundoNombre}">
                                </div>
                            `;
                            break;
                            
                        case 'apellido':
                            modalTitulo.textContent = 'Editar Apellidos';
                            const primerApellido = this.dataset.primer || '';
                            const segundoApellido = this.dataset.segundo || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="primer_apellido">Primer Apellido:</label>
                                    <input type="text" id="primer_apellido" name="primer_apellido" class="form-control" value="${primerApellido}">
                                </div>
                                <div class="form-group">
                                    <label for="segundo_apellido">Segundo Apellido:</label>
                                    <input type="text" id="segundo_apellido" name="segundo_apellido" class="form-control" value="${segundoApellido}">
                                </div>
                            `;
                            break;
                            
                        case 'sucursal':
                            modalTitulo.textContent = 'Editar Sucursal';
                            const valorSucursal = this.dataset.valor || '';
                            
                            // Crear el contenido inicial con un select que se llenará dinámicamente
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="sucursal">Sucursal:</label>
                                    <select id="sucursal" name="id_sucursal" class="form-control">
                                        <option value="">Cargando sucursales...</option>
                                    </select>
                                </div>
                            `;
                            
                            // Cargar las sucursales disponibles
                            fetch('obtener_sucursales.php')
                                .then(response => response.json())
                                .then(data => {
                                    const sucursalSelect = document.getElementById('sucursal');
                                    sucursalSelect.innerHTML = '<option value="">Seleccione una sucursal</option>';
                                    
                                    data.forEach(sucursal => {
                                        const option = document.createElement('option');
                                        option.value = sucursal.id;
                                        option.textContent = sucursal.nombre;
                                        if (sucursal.nombre === valorSucursal) {
                                            option.selected = true;
                                        }
                                        sucursalSelect.appendChild(option);
                                    });
                                })
                                .catch(error => {
                                    console.error('Error al cargar sucursales:', error);
                                    document.getElementById('sucursal').innerHTML = '<option value="">Error al cargar sucursales</option>';
                                });
                            break;
                            
                        case 'area':
                            modalTitulo.textContent = 'Editar Área';
                            const valorArea = this.dataset.valor || '';
                            
                            // Crear el contenido inicial con un select que se llenará dinámicamente
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="area">Área:</label>
                                    <select id="area" name="id_area" class="form-control">
                                        <option value="">Cargando áreas...</option>
                                    </select>
                                </div>
                            `;
                            
                            // Primero necesitamos obtener la sucursal actual del usuario para filtrar las áreas
                            // Usamos el valor de la matriz (sucursal) que se muestra en la página
                            const sucursalActual = document.querySelector('.badge-sucursal').textContent;
                            
                            // Obtener el ID de la sucursal actual
                            fetch('obtener_sucursales.php')
                                .then(response => response.json())
                                .then(data => {
                                    const sucursalEncontrada = data.find(s => s.nombre === sucursalActual);
                                    if (sucursalEncontrada) {
                                        // Ahora cargar las áreas para esta sucursal
                                        return fetch(`obtener_areas.php?id_sucursal=${sucursalEncontrada.id}`);
                                    } else {
                                        throw new Error('No se encontró la sucursal actual');
                                    }
                                })
                                .then(response => response.json())
                                .then(data => {
                                    const areaSelect = document.getElementById('area');
                                    areaSelect.innerHTML = '<option value="">Seleccione un área</option>';
                                    
                                    data.forEach(area => {
                                        const option = document.createElement('option');
                                        option.value = area.id;
                                        option.textContent = area.nombre;
                                        if (area.nombre === valorArea) {
                                            option.selected = true;
                                        }
                                        areaSelect.appendChild(option);
                                    });
                                })
                                .catch(error => {
                                    console.error('Error al cargar áreas:', error);
                                    document.getElementById('area').innerHTML = '<option value="">Error al cargar áreas</option>';
                                });
                            break;
                            
                        case 'numero_contrato_trabajo':
                            modalTitulo.textContent = 'Editar Número de Contrato de Trabajo';
                            const numeroContrato = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="numero_contrato_trabajo">Número de Contrato de Trabajo:</label>
                                    <input type="text" id="numero_contrato_trabajo" name="numero_contrato_trabajo" class="form-control" value="${numeroContrato}">
                                </div>
                            `;
                            break;
                            
                        case 'relacion_iess':
                            modalTitulo.textContent = 'Editar Relación IESS';
                            const relacionIess = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="relacion_iess">Relación IESS:</label>
                                    <select id="relacion_iess" name="relacion_iess" class="form-control">
                                        <option value="">Seleccione una opción</option>
                                        <option value="Dependencia de terceros" ${relacionIess === 'Dependencia de terceros' ? 'selected' : ''}>Dependencia de terceros</option>
                                        <option value="Sin relación de dependencia" ${relacionIess === 'Sin relación de dependencia' ? 'selected' : ''}>Sin relación de dependencia</option>
                                    </select>
                                </div>
                            `;
                            break;
                            
                        case 'actividad':
                            modalTitulo.textContent = 'Editar Actividad';
                            const actividad = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="actividad">Actividad:</label>
                                    <input type="text" id="actividad" name="actividad" class="form-control" value="${actividad}">
                                </div>
                            `;
                            break;
                            
                        case 'actividad_sectorial':
                            modalTitulo.textContent = 'Editar Actividad Sectorial';
                            const actividadSectorial = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="actividad_sectorial">Actividad Sectorial:</label>
                                    <input type="text" id="actividad_sectorial" name="actividad_sectorial" class="form-control" value="${actividadSectorial}">
                                </div>
                            `;
                            break;
                            
                        case 'tiempo_dedicacion':
                            modalTitulo.textContent = 'Editar Tiempo de Dedicación';
                            const tiempoDedicacion = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="tiempo_dedicacion">Tiempo de Dedicación:</label>
                                    <select id="tiempo_dedicacion" name="tiempo_dedicacion" class="form-control">
                                        <option value="">Seleccione una opción</option>
                                        <option value="Tiempo Completo" ${tiempoDedicacion === 'Tiempo Completo' ? 'selected' : ''}>Tiempo Completo</option>
                                        <option value="Medio Tiempo" ${tiempoDedicacion === 'Medio Tiempo' ? 'selected' : ''}>Medio Tiempo</option>
                                        <option value="Tiempo Parcial" ${tiempoDedicacion === 'Tiempo Parcial' ? 'selected' : ''}>Tiempo Parcial</option>
                                    </select>
                                </div>
                            `;
                            break;
                            
                        case 'cargos':
                            modalTitulo.textContent = 'Editar Cargos';
                            const cargosSeleccionados = this.dataset.valor ? this.dataset.valor.split(',') : [];
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="cargos">Cargos:</label>
                                    <select id="cargos" name="cargos[]" class="form-control" multiple size="8" style="height: auto;">
                                        <option value="">Cargando opciones...</option>
                                    </select>
                                    <small class="form-text text-muted">Mantenga presionado Ctrl (Cmd en Mac) para seleccionar múltiples opciones.</small>
                                </div>
                            `;
                            
                            // Cargar opciones de cargos
                            fetch('obtener_cargos.php')
                                .then(response => response.json())
                                .then(data => {
                                    const selectCargos = document.getElementById('cargos');
                                    selectCargos.innerHTML = '';
                                    
                                    if (data.success && Array.isArray(data.cargos)) {
                                        data = data.cargos; // Usar el array de cargos del objeto respuesta
                                    }
                                    
                                    data.forEach(cargo => {
                                        const option = document.createElement('option');
                                        option.value = cargo.id_cargo;
                                        option.textContent = cargo.nombre;
                                        
                                        // Marcar como seleccionado si está en la lista de cargos del usuario
                                        if (cargosSeleccionados.includes(cargo.id_cargo.toString())) {
                                            option.selected = true;
                                        }
                                        
                                        selectCargos.appendChild(option);
                                    });
                                })
                                .catch(error => {
                                    console.error('Error al cargar cargos:', error);
                                    document.getElementById('cargos').innerHTML = '<option value="">Error al cargar opciones</option>';
                                });
                            break;
                            
                        case 'discapacidad':
                            modalTitulo.textContent = 'Editar Discapacidad';
                            const discapacidad = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="discapacidad">Discapacidad:</label>
                                    <select id="discapacidad" name="discapacidad" class="form-control">
                                        <option value="">Seleccione una opción</option>
                                        <option value="Si" ${discapacidad === 'Si' ? 'selected' : ''}>Sí</option>
                                        <option value="No" ${discapacidad === 'No' ? 'selected' : ''}>No</option>
                                    </select>
                                </div>
                            `;
                            break;
                            
                        case 'tipo_discapacidad':
                            modalTitulo.textContent = 'Editar Tipo de Discapacidad';
                            const tipoDiscapacidad = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="tipo_discapacidad">Tipo de Discapacidad:</label>
                                    <select id="tipo_discapacidad" name="tipo_discapacidad" class="form-control">
                                        <option value="">Seleccione una opción</option>
                                        <option value="No aplica" ${tipoDiscapacidad === 'No aplica' ? 'selected' : ''}>No aplica</option>
                                        <option value="Sordera Profunda" ${tipoDiscapacidad === 'Sordera Profunda' ? 'selected' : ''}>Sordera Profunda</option>
                                        <option value="Hipoacusia" ${tipoDiscapacidad === 'Hipoacusia' ? 'selected' : ''}>Hipoacusia</option>
                                        <option value="Ceguera" ${tipoDiscapacidad === 'Ceguera' ? 'selected' : ''}>Ceguera</option>
                                        <option value="Baja Visión" ${tipoDiscapacidad === 'Baja Visión' ? 'selected' : ''}>Baja Visión</option>
                                        <option value="Sordoceguera" ${tipoDiscapacidad === 'Sordoceguera' ? 'selected' : ''}>Sordoceguera</option>
                                        <option value="Discapacidad Intelectual" ${tipoDiscapacidad === 'Discapacidad Intelectual' ? 'selected' : ''}>Discapacidad Intelectual</option>
                                        <option value="Discapacidad Psicosocial" ${tipoDiscapacidad === 'Discapacidad Psicosocial' ? 'selected' : ''}>Discapacidad Psicosocial</option>
                                        <option value="Discapacidad Múltiple" ${tipoDiscapacidad === 'Discapacidad Múltiple' ? 'selected' : ''}>Discapacidad Múltiple</option>
                                        <option value="Discapacidad Física o Motora" ${tipoDiscapacidad === 'Discapacidad Física o Motora' ? 'selected' : ''}>Discapacidad Física o Motora</option>
                                        <option value="Parálisis Cerebral" ${tipoDiscapacidad === 'Parálisis Cerebral' ? 'selected' : ''}>Parálisis Cerebral</option>
                                        <option value="Lesión Neuromuscular" ${tipoDiscapacidad === 'Lesión Neuromuscular' ? 'selected' : ''}>Lesión Neuromuscular</option>
                                        <option value="Deficiencia Cognitiva" ${tipoDiscapacidad === 'Deficiencia Cognitiva' ? 'selected' : ''}>Deficiencia Cognitiva</option>
                                        <option value="Otro" ${tipoDiscapacidad === 'Otro' ? 'selected' : ''}>Otro</option>
                                    </select>
                                </div>
                            `;
                            break;
                            
                        case 'numero_conadis':
                            modalTitulo.textContent = 'Editar Número CONADIS';
                            const numeroConadis = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="numero_conadis">Número CONADIS:</label>
                                    <input type="text" id="numero_conadis" name="numero_conadis" class="form-control" value="${numeroConadis}">
                                </div>
                            `;
                            break;
                            
                        case 'tecnologado':
                            modalTitulo.textContent = 'Editar Tecnologado';
                            const tecnologado = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="tecnologado">Tecnologado:</label>
                                    <input type="text" id="tecnologado" name="tecnologado" class="form-control" value="${tecnologado}">
                                </div>
                            `;
                            break;
                            
                        case 'numero':
                            modalTitulo.textContent = 'Editar Número';
                            const numero = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="numero">N°:</label>
                                    <input type="text" id="numero" name="numero" class="form-control" value="${numero}" readonly>
                                    <small class="form-text text-muted">Este campo se llena automáticamente desde la base de datos.</small>
                                </div>
                            `;
                            break;
                            
                        case 'estado':
                            modalTitulo.textContent = 'Editar Estado';
                            const estado = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="estado">Estado:</label>
                                    <select id="estado" name="estado" class="form-control">
                                        <option value="">Seleccione un estado</option>
                                        <option value="Activo" ${estado === 'Activo' ? 'selected' : ''}>Activo</option>
                                        <option value="No activo" ${estado === 'No activo' ? 'selected' : ''}>No activo</option>
                                    </select>
                                </div>
                            `;
                            break;
                            
                        case 'contrasena':
                            modalTitulo.textContent = 'Editar Contraseña';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="nueva_contrasena">Nueva Contraseña:</label>
                                    <input type="password" id="nueva_contrasena" name="nueva_contrasena" class="form-control" placeholder="Ingrese nueva contraseña" maxlength="255">
                                </div>
                                <div class="form-group">
                                    <label for="confirmar_contrasena">Confirmar Contraseña:</label>
                                    <input type="password" id="confirmar_contrasena" name="confirmar_contrasena" class="form-control" placeholder="Confirme la nueva contraseña" maxlength="255">
                                </div>
                            `;
                            break;
                            
                        case 'fecha_nacimiento':
                            modalTitulo.textContent = 'Editar Fecha de Nacimiento';
                            const fechaNacimiento = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="fecha_nacimiento">Fecha de Nacimiento:</label>
                                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-control" value="${fechaNacimiento}">
                                </div>
                            `;
                            break;
                            
                        case 'estado_civil':
                            modalTitulo.textContent = 'Editar Estado Civil';
                            const estadoCivil = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="estado_civil">Estado Civil:</label>
                                    <select id="estado_civil" name="estado_civil" class="form-control">
                                        <option value="">Seleccione</option>
                                        <option value="Casado(a)" ${estadoCivil === 'Casado(a)' ? 'selected' : ''}>Casado(a)</option>
                                        <option value="Divorciado(a)" ${estadoCivil === 'Divorciado(a)' ? 'selected' : ''}>Divorciado(a)</option>
                                        <option value="Soltero(a)" ${estadoCivil === 'Soltero(a)' ? 'selected' : ''}>Soltero(a)</option>
                                        <option value="Viudo(a)" ${estadoCivil === 'Viudo(a)' ? 'selected' : ''}>Viudo(a)</option>
                                        <option value="Union Libre" ${estadoCivil === 'Union Libre' ? 'selected' : ''}>Unión Libre</option>
                                        <option value="Union de hecho" ${estadoCivil === 'Union de hecho' ? 'selected' : ''}>Unión de hecho</option>
                                    </select>
                                </div>
                            `;
                            break;
                            
                        default:
                            // Para todos los demás campos que tienen un solo valor
                            const fieldName = campo.replace(/_/g, ' ');
                            const fieldNameCapitalized = fieldName.charAt(0).toUpperCase() + fieldName.slice(1);
                            modalTitulo.textContent = `Editar ${fieldNameCapitalized}`;
                            const valor = this.dataset.valor || '';
                            
                            contenidoFormulario.innerHTML = `
                                <div class="form-group">
                                    <label for="${campo}">${fieldNameCapitalized}:</label>
                                    <input type="text" id="${campo}" name="${campo}" class="form-control" value="${valor}">
                                </div>
                            `;
                            break;
                    }
                    
                    // Mostrar u ocultar el botón eliminar según el campo
                    const camposNoEliminables = ['contrasena', 'sucursal', 'area', 'estado'];
                    if (camposNoEliminables.includes(campo)) {
                        btnEliminarCampo.style.display = 'none';
                    } else {
                        btnEliminarCampo.style.display = 'inline-block';
                    }
                    
                    // Mostrar el modal
                    modal.style.display = 'block';
                });
            });
            
            // Cerrar el modal
            closeModal.addEventListener('click', function() {
                modal.style.display = 'none';
            });
            
            // Cerrar el modal al hacer clic fuera de él
            window.addEventListener('click', function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
            
            // Manejar el botón de eliminar campo
            btnEliminarCampo.addEventListener('click', function(e) {
                e.preventDefault();
                const campo = campoEditar.value;
                
                // Establecer valores como "No especificado" según el tipo
                switch(campo) {
                    case 'contrato':
                        document.getElementById('tipo_contrato').value = 'No especificado';
                        document.getElementById('fecha_contrato').value = 'No especificado';
                        // Limpiar campos adicionales si están visibles
                        const fechaCulminacionField = document.getElementById('fecha_culminacion');
                        const motivosField = document.getElementById('motivos');
                        const observacionesField = document.getElementById('observaciones');
                        if (fechaCulminacionField) fechaCulminacionField.value = 'No especificado';
                        if (motivosField) motivosField.value = 'No especificado';
                        if (observacionesField) observacionesField.value = 'No especificado';
                        break;
                    case 'nombre':
                        document.getElementById('primer_nombre').value = 'No especificado';
                        document.getElementById('segundo_nombre').value = 'No especificado';
                        break;
                    case 'apellido':
                        document.getElementById('primer_apellido').value = 'No especificado';
                        document.getElementById('segundo_apellido').value = 'No especificado';
                        break;
                    case 'provincia':
                        document.getElementById('provincia').value = 'No especificado';
                        break;
                    case 'ciudad':
                        document.getElementById('ciudad').value = 'No especificado';
                        break;
                    case 'nacionalidad':
                        document.getElementById('nacionalidad').value = 'No especificado';
                        break;
                    case 'estado_civil':
                        document.getElementById('estado_civil').value = 'No especificado';
                        break;
                    case 'fecha_nacimiento':
                        document.getElementById('fecha_nacimiento').value = 'No especificado';
                        break;
                    case 'direccion':
                        document.getElementById('direccion').value = 'No especificado';
                        break;
                    case 'telefono_fijo':
                        document.getElementById('telefono_fijo').value = 'No especificado';
                        break;
                    case 'celular':
                        document.getElementById('celular').value = 'No especificado';
                        break;
                    case 'email':
                        document.getElementById('email').value = 'No especificado';
                        break;
                    case 'ubicacion_trabajo':
                        document.getElementById('ubicacion_trabajo').value = 'No especificado';
                        break;
                    case 'periodo_academico':
                        document.getElementById('periodo_academico').value = 'No especificado';
                        break;
                    case 'sueldo':
                        document.getElementById('sueldo').value = 'No especificado';
                        break;
                    case 'sucursal':
                        // Para el campo sucursal, crear una opción "No especificado" si no existe
                        const sucursalSelect = document.getElementById('sucursal');
                        if (sucursalSelect) {
                            let noEspecificadoOption = sucursalSelect.querySelector('option[value="No especificado"]');
                            if (!noEspecificadoOption) {
                                noEspecificadoOption = document.createElement('option');
                                noEspecificadoOption.value = 'No especificado';
                                noEspecificadoOption.textContent = 'No especificado';
                                sucursalSelect.appendChild(noEspecificadoOption);
                            }
                            sucursalSelect.value = 'No especificado';
                        }
                        break;
                    case 'area':
                        // Para el campo área, crear una opción "No especificado" si no existe
                        const areaSelect = document.getElementById('area');
                        if (areaSelect) {
                            let noEspecificadoOption = areaSelect.querySelector('option[value="No especificado"]');
                            if (!noEspecificadoOption) {
                                noEspecificadoOption = document.createElement('option');
                                noEspecificadoOption.value = 'No especificado';
                                noEspecificadoOption.textContent = 'No especificado';
                                areaSelect.appendChild(noEspecificadoOption);
                            }
                            areaSelect.value = 'No especificado';
                        }
                        break;
                    case 'numero':
                        document.getElementById('numero').value = 'No especificado';
                        break;
                    case 'estado':
                        const estadoSelect = document.getElementById('estado');
                        if (estadoSelect) {
                            let noEspecificadoOption = estadoSelect.querySelector('option[value="No especificado"]');
                            if (!noEspecificadoOption) {
                                noEspecificadoOption = document.createElement('option');
                                noEspecificadoOption.value = 'No especificado';
                                noEspecificadoOption.textContent = 'No especificado';
                                estadoSelect.appendChild(noEspecificadoOption);
                            }
                            estadoSelect.value = 'No especificado';
                        }
                        break;
                    default:
                        // Para campos con un solo valor
                        const campoElement = document.getElementById(campo);
                        if (campoElement) {
                            if (campoElement.tagName === 'SELECT') {
                                // Para selects, agregar opción "No especificado" si no existe
                                let noEspecificadoOption = campoElement.querySelector('option[value="No especificado"]');
                                if (!noEspecificadoOption) {
                                    noEspecificadoOption = document.createElement('option');
                                    noEspecificadoOption.value = 'No especificado';
                                    noEspecificadoOption.textContent = 'No especificado';
                                    campoElement.appendChild(noEspecificadoOption);
                                }
                                campoElement.value = 'No especificado';
                            } else {
                                // Para inputs de texto
                                campoElement.value = 'No especificado';
                            }
                        }
                        break;
                }
                
                // Enviar el formulario para guardar los cambios
                const formData = new FormData(formEditarCampo);
                
                fetch('actualizar_campo_usuario.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Cerrar el modal
                        const modalElement = document.getElementById('modalEditarCampo');
                        if (modalElement) {
                            modalElement.style.display = 'none';
                        }
                        
                        // Mostrar mensaje de éxito
                        setTimeout(() => {
                            alert('✓ ' + data.message);
                        }, 300);
                        
                        // Actualizar dinámicamente el campo en la página
                        const campoActualizar = formEditarCampo.querySelector('input[name="campo"]').value;
                        const elementoCampo = document.querySelector(`[data-field="${campoActualizar}"]`);
                        if (elementoCampo) {
                            const nuevoValor = 'No especificado';
                            
                            // Actualizar solo el texto, manteniendo el botón de edición
                            const textoElemento = elementoCampo.childNodes[0];
                            if (textoElemento && textoElemento.nodeType === Node.TEXT_NODE) {
                                textoElemento.textContent = nuevoValor;
                            } else {
                                // Si no hay nodo de texto, buscar el botón de edición y reconstruir
                                const botonEditar = elementoCampo.querySelector('.btn-editar-campo');
                                if (botonEditar) {
                                    elementoCampo.innerHTML = nuevoValor + ' ' + botonEditar.outerHTML;
                                } else {
                                    elementoCampo.textContent = nuevoValor;
                                }
                            }
                        }
                    } else {
                        alert('Error al actualizar: ' + (data.message || 'Error desconocido'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al procesar la solicitud');
                });
            });
            
            // Funcionalidad para edición de foto de perfil
            const fotoInput = document.getElementById('fotoInput');
            const changePhotoBtn = document.getElementById('changePhoto');
            const removePhotoBtn = document.getElementById('removePhoto');
            const addPhotoBtn = document.getElementById('addPhoto');
            
            // Cambiar foto
            if (changePhotoBtn) {
                changePhotoBtn.addEventListener('click', function() {
                    fotoInput.click();
                });
            }
            
            // Agregar foto
            if (addPhotoBtn) {
                addPhotoBtn.addEventListener('click', function() {
                    fotoInput.click();
                });
            }
            
            // Manejar selección de archivo
            if (fotoInput) {
                fotoInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        // Validar tipo de archivo
                        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                        if (!allowedTypes.includes(file.type)) {
                            alert('Por favor seleccione un archivo de imagen válido (JPG, PNG, GIF)');
                            return;
                        }
                        
                        // Validar tamaño (máximo 5MB)
                        if (file.size > 5 * 1024 * 1024) {
                            alert('El archivo es demasiado grande. El tamaño máximo es 5MB.');
                            return;
                        }
                        
                        // Crear FormData para enviar el archivo
                        const formData = new FormData();
                        formData.append('foto', file);
                        formData.append('id_usuario', <?php echo $id_usuario; ?>);
                        formData.append('accion', 'subir_foto');
                        
                        // Enviar archivo al servidor
                        fetch('procesar_foto.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Actualizar la imagen dinámicamente
                                const fotoPerfil = document.querySelector('.foto-perfil');
                                if (fotoPerfil) {
                                    // Añadir un parámetro de tiempo para evitar caché
                                    fotoPerfil.src = data.foto_url + '?t=' + new Date().getTime();
                                }
                                // Mostrar mensaje de éxito
                                setTimeout(() => {
                                    alert('✓ ' + data.message);
                                }, 300);
                            } else {
                                alert('Error al subir la foto: ' + (data.message || 'Error desconocido'));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error al subir la foto');
                        });
                    }
                });
            }
            
            // Eliminar foto
            if (removePhotoBtn) {
                removePhotoBtn.addEventListener('click', function() {
                    if (confirm('¿Está seguro de que desea eliminar la foto de perfil?')) {
                        // Enviar solicitud para eliminar foto
                        const formData = new FormData();
                        formData.append('id_usuario', <?php echo $id_usuario; ?>);
                        formData.append('accion', 'eliminar_foto');
                        
                        fetch('procesar_foto.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Actualizar la imagen dinámicamente
                                const fotoPerfil = document.querySelector('.foto-perfil');
                                if (fotoPerfil) {
                                    // Establecer la imagen por defecto o la proporcionada por el servidor
                                    fotoPerfil.src = data.foto_url || 'images/default-profile.png';
                                }
                                // Mostrar mensaje de éxito
                                setTimeout(() => {
                                    alert('✓ ' + data.message);
                                }, 300);
                            } else {
                                alert('Error al eliminar la foto: ' + (data.message || 'Error desconocido'));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error al eliminar la foto');
                        });
                    }
                });
            }
        });
        
        // Funciones para eliminar registros
        function eliminarRegistro(tipo, registroId) {
            if (confirm('¿Está seguro de que desea eliminar este registro?')) {
                const formData = new FormData();
                formData.append('accion', 'eliminar_registro');
                formData.append('tipo', tipo);
                formData.append('registro_id', registroId);
                formData.append('usuario_id', currentUserId);
                
                fetch('procesar_antecedentes.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Recargar la lista correspondiente
                        switch(tipo) {
                            case 'trayectoria_profesional':
                                cargarTrayectoriaProfesional();
                                break;
                            case 'trayectoria_educativa':
                                cargarTrayectoriaEducativa();
                                break;
                            case 'idiomas_antecedentes':
                                cargarIdiomasAntecedentes();
                                break;
                            case 'instruccion':
                                cargarInstruccion();
                                break;
                        }
                        alert('Registro eliminado correctamente');
                    } else {
                        alert('Error al eliminar: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al procesar la solicitud');
                });
            }
        }
        
        // Variables globales para edición
        let registroEditando = null;
        let tipoEditando = null;
        
        // Funciones para editar registros
        function editarTrayectoriaProfesional(registroId) {
            registroEditando = registroId;
            tipoEditando = 'trayectoria_profesional';
            
            // Obtener datos del registro
            const formData = new FormData();
            formData.append('accion', 'obtener_registro');
            formData.append('tipo', 'trayectoria_profesional');
            formData.append('registro_id', registroId);
            formData.append('usuario_id', currentUserId);
            
            fetch('procesar_antecedentes.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const registro = data.data;
                    // Llenar el formulario con los datos
                    document.getElementById('empresa').value = registro.empresa || '';
                    document.getElementById('cargo').value = registro.cargo || '';
                    document.getElementById('fecha_inicio').value = registro.fecha_inicio || '';
                    document.getElementById('fecha_fin').value = registro.fecha_fin || '';
                    document.getElementById('descripcion').value = registro.descripcion || '';
                    
                    // Mostrar el modal
                    mostrarModalTrayectoriaProfesional();
                } else {
                    alert('Error al cargar el registro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar el registro');
            });
        }
        
        function editarTrayectoriaEducativa(registroId) {
            registroEditando = registroId;
            tipoEditando = 'trayectoria_educativa';
            
            // Obtener datos del registro
            const formData = new FormData();
            formData.append('accion', 'obtener_registro');
            formData.append('tipo', 'trayectoria_educativa');
            formData.append('registro_id', registroId);
            formData.append('usuario_id', currentUserId);
            
            fetch('procesar_antecedentes.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const registro = data.data;
                    // Llenar el formulario con los datos
                    document.getElementById('institucion_edu').value = registro.institucion || '';
                    document.getElementById('titulo_edu').value = registro.titulo || '';
                    document.getElementById('fecha_inicio_edu').value = registro.fecha_inicio || '';
                    document.getElementById('fecha_fin_edu').value = registro.fecha_fin || '';
                    document.getElementById('nivel_edu').value = registro.nivel || '';
                    
                    // Mostrar el modal
                    mostrarModalTrayectoriaEducativa();
                } else {
                    alert('Error al cargar el registro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar el registro');
            });
        }
        
        function editarIdiomasAntecedentes(registroId) {
            registroEditando = registroId;
            tipoEditando = 'idiomas_antecedentes';
            
            // Obtener datos del registro
            const formData = new FormData();
            formData.append('accion', 'obtener_registro');
            formData.append('tipo', 'idiomas_antecedentes');
            formData.append('registro_id', registroId);
            formData.append('usuario_id', currentUserId);
            
            fetch('procesar_antecedentes.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const registro = data.data;
                    // Llenar el formulario con los datos
                    document.getElementById('idioma_ant').value = registro.idioma || '';
                    document.getElementById('habla_ant').value = registro.habla || '';
                    document.getElementById('lee_ant').value = registro.lee || '';
                    document.getElementById('escribe_ant').value = registro.escribe || '';
                    
                    // Mostrar el modal
                    mostrarModalIdiomasAntecedentes();
                } else {
                    alert('Error al cargar el registro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar el registro');
            });
        }
        
        function editarInstruccion(registroId) {
            registroEditando = registroId;
            tipoEditando = 'instruccion';
            
            // Obtener datos del registro
            const formData = new FormData();
            formData.append('accion', 'obtener_registro');
            formData.append('tipo', 'instruccion');
            formData.append('registro_id', registroId);
            formData.append('usuario_id', currentUserId);
            
            fetch('procesar_antecedentes.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const registro = data.data;
                    // Llenar el formulario con los datos
                    document.getElementById('institucion_curso').value = registro.institucion || '';
        document.getElementById('nombre_curso').value = registro.nombre || '';
        document.getElementById('fecha_inicio_curso').value = registro.fecha_inicio || '';
        document.getElementById('fecha_fin_curso').value = registro.fecha_fin || '';
        document.getElementById('horas_curso').value = registro.horas || '';
                    
                    // Mostrar el modal
                    mostrarModalInstruccion();
                } else {
                    alert('Error al cargar el registro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar el registro');
            });
        }
        
        // Funcionalidad para mostrar/ocultar contraseña
        function togglePassword() {
            const passwordHidden = document.getElementById('password-hidden');
            const passwordActual = document.getElementById('password-actual');
            const toggleBtn = document.getElementById('toggle-password');
            const toggleIcon = toggleBtn.querySelector('i');
            
            if (passwordHidden && passwordActual && toggleBtn && toggleIcon) {
                if (passwordHidden.style.display === 'none') {
                    // Ocultar contraseña
                    passwordHidden.style.display = 'inline';
                    passwordActual.style.display = 'none';
                    toggleIcon.className = 'fas fa-eye';
                    toggleBtn.title = 'Mostrar contraseña';
                } else {
                    // Mostrar contraseña
                    passwordHidden.style.display = 'none';
                    passwordActual.style.display = 'inline';
                    toggleIcon.className = 'fas fa-eye-slash';
                    toggleBtn.title = 'Ocultar contraseña';
                }
            } else {
                console.error('No se pudieron encontrar todos los elementos necesarios para el toggle de contraseña');
            }
        }
        
        // Inicializar el botón de toggle cuando se carga la página
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('toggle-password');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', togglePassword);
            }
        });
        
        // Funciones para manejo de múltiples archivos
        function cargarArchivos(tipo) {
            fetch(`procesar_archivos_multiples.php?accion=listar_archivos&tipo=${tipo}&usuario_id=${currentUserId}`)
            .then(response => response.json())
            .then(data => {
                mostrarArchivos(tipo, data);
            })
            .catch(error => {
                console.error('Error al cargar archivos:', error);
            });
        }
        
        function mostrarArchivos(tipo, archivos) {
            let contenedorId = '';
            let tituloSeccion = '';
            
            switch(tipo) {
                case 'trayectoria_profesional':
                    contenedorId = 'trayectoriaProfesionalContainer';
                    tituloSeccion = 'Trayectoria Profesional';
                    break;
                case 'trayectoria_educativa':
                    contenedorId = 'trayectoriaEducativaContainer';
                    tituloSeccion = 'Trayectoria Educativa';
                    break;
                case 'idiomas':
                    contenedorId = 'idiomasContainer';
                    tituloSeccion = 'Idiomas';
                    break;
                case 'instruccion':
                    contenedorId = 'instruccionContainer';
                    tituloSeccion = 'Instrucción';
                    break;
            }
            
            const contenedor = document.getElementById(contenedorId);
            if (!contenedor) return;
            
            let html = '';
            
            if (archivos && archivos.length > 0) {
                html += `<div class="archivos-lista">`;
                archivos.forEach((archivo, index) => {
                    html += `
                        <div class="archivo-item" style="margin-bottom: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            <p><strong>${tituloSeccion} ${index + 1}:</strong> 
                                <a href="${archivo.ruta}" target="_blank" style="color: #007bff; text-decoration: none;">${archivo.nombre}</a>
                            </p>
                            <button onclick="eliminarArchivo('${tipo}', '${archivo.nombre}')" class="btn-eliminar-cv" style="background-color: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; margin-right: 5px;">Eliminar</button>
                        </div>
                    `;
                });
                html += `</div>`;
                html += `<button onclick="mostrarModalSubir${tipo.charAt(0).toUpperCase() + tipo.slice(1).replace('_', '')}()" class="btn-actualizar-cv" style="background-color: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin-top: 10px;">Agregar archivo</button>`;
            } else {
                html = `
                    <p>No hay archivos de ${tituloSeccion.toLowerCase()} registrados.</p>
                    <button onclick="mostrarModalSubir${tipo.charAt(0).toUpperCase() + tipo.slice(1).replace('_', '')}()" class="btn-subir-cv" style="background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Subir archivo</button>
                `;
            }
            
            contenedor.innerHTML = html;
        }
        
        function eliminarArchivo(tipo, nombreArchivo) {
            if (confirm(`¿Está seguro de eliminar el archivo ${nombreArchivo}?`)) {
                const formData = new FormData();
                formData.append('accion', 'eliminar_archivo');
                formData.append('tipo', tipo);
                formData.append('id_usuario', currentUserId);
                formData.append('nombre_archivo', nombreArchivo);
                
                fetch('procesar_archivos_multiples.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Archivo eliminado correctamente');
                        cargarArchivos(tipo);
                    } else {
                        alert('Error al eliminar: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al procesar la solicitud');
                });
            }
        }
        
        // Funciones para mostrar modales con nombres corregidos
        function mostrarModalSubirTrayectoriaprofesional() {
            mostrarModalSubirTrayectoriaProfesional();
        }
        
        function mostrarModalSubirTrayectoriaeducativa() {
            mostrarModalSubirTrayectoriaEducativa();
        }
        
        function mostrarModalSubirIdiomas() {
            document.getElementById('modalSubirIdiomas').style.display = 'block';
        }
        
        function mostrarModalSubirInstruccion() {
            document.getElementById('modalSubirInstruccion').style.display = 'block';
        }
    </script>
</body>
</html>