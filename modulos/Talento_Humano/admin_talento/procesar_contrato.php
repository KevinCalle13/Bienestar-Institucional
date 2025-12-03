<?php
// Procesar generación de contratos
require_once 'config/db.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Settings;

// Función para convertir Word a PDF usando DomPDF
function convertirWordAPDF($archivoWord, $archivoPDF) {
    try {
        // Configurar PhpWord para usar DomPDF
        Settings::setPdfRendererName(Settings::PDF_RENDERER_DOMPDF);
        Settings::setPdfRendererPath(dirname(__FILE__) . '/vendor/dompdf/dompdf/src/');
        
        // Cargar el documento Word
        $phpWord = IOFactory::load($archivoWord);
        
        // Crear el escritor PDF
        $pdfWriter = IOFactory::createWriter($phpWord, 'PDF');
        
        // Guardar como PDF
        $pdfWriter->save($archivoPDF);
        
        return true;
    } catch (Exception $e) {
        error_log("Error al convertir a PDF: " . $e->getMessage());
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Conectar a la base de datos
        $conexion = conectarDB();
        
        // Obtener datos del formulario
        $id_usuario = $_POST['id_usuario'];
        $tipo_contrato = $_POST['tipo_contrato'];
        
        // Obtener datos del usuario
        $sql_usuario = "SELECT u.*, 
                               s.nombre as nombre_sucursal,
                               a.nombre as nombre_area
                        FROM usuario u
                        LEFT JOIN area_usuario au ON u.id_usuario = au.id_usuario
                        LEFT JOIN area a ON au.id_area = a.id_area
                        LEFT JOIN sucursal s ON a.id_sucursal = s.id_sucursal
                        WHERE u.id_usuario = ?";
        $stmt = $conexion->prepare($sql_usuario);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Usuario no encontrado");
        }
        
        $usuario_datos = $result->fetch_assoc();
        $stmt->close();
        
        // Obtener los cargos del usuario
        $sql_cargos = "SELECT c.cargo_coordinacion as nombre 
                       FROM usuario_cargos uc 
                       INNER JOIN cargos c ON uc.id_cargo = c.id_cargos 
                       WHERE uc.id_usuario = ?";
        $stmt_cargos = $conexion->prepare($sql_cargos);
        $stmt_cargos->bind_param("i", $id_usuario);
        $stmt_cargos->execute();
        $resultado_cargos = $stmt_cargos->get_result();
        
        $cargos_nombres = [];
        while ($cargo = $resultado_cargos->fetch_assoc()) {
            $cargos_nombres[] = $cargo['nombre'];
        }
        $usuario_datos['cargos_nombres'] = implode(', ', $cargos_nombres);
        $stmt_cargos->close();
        
        // Preparar datos para reemplazar en el contrato
        $datos_reemplazo = [
            // Campos automáticos
            'sucursal' => $usuario_datos['nombre_sucursal'] ?? 'No especificado',
            'apellidos' => trim(($usuario_datos['primer_apellido'] ?? '') . ' ' . ($usuario_datos['segundo_apellido'] ?? '')),
            'nombres' => trim(($usuario_datos['primer_nombre'] ?? '') . ' ' . ($usuario_datos['segundo_nombre'] ?? '')),
            'nacionalidad' => $usuario_datos['nacionalidad'] ?? 'No especificado',
            'ci_pass' => $usuario_datos['ci_pass'] ?? 'No especificado',
            'estado_civil' => $usuario_datos['estado_civil'] ?? 'No especificado',
            'direccion' => $usuario_datos['direccion'] ?? 'No especificado',
            'email' => $usuario_datos['email'] ?? 'No especificado',
            'cargo' => $usuario_datos['cargos_nombres'] ?? 'No especificado',
            'periodo_academico' => $usuario_datos['periodo_academico'] ?? 'No especificado',
            'sueldo' => $usuario_datos['sueldo'] ?? 'No especificado',
            
            // Campos manuales
            'fecha_contrato' => $_POST['fecha_contrato'] ?? '',
            'gerente' => $_POST['gerente'] ?? '',
            'cedula_gerente' => $_POST['cedula_gerente'] ?? '',
            'direccion_gerente' => $_POST['direccion_gerente'] ?? '',
            'ciudad_gerente' => $_POST['ciudad_gerente'] ?? '',
            'correo_gerente' => $_POST['correo_gerente'] ?? '',
            'canton' => $_POST['canton'] ?? '',
            'profesional_contratado' => $_POST['profesional_contratado'] ?? '',
            'plazo_contrato' => $_POST['plazo_contrato'] ?? '',
            'mes_plazo_inicio' => $_POST['mes_plazo_inicio'] ?? '',
            'mes_plazo_final' => $_POST['mes_plazo_final'] ?? '',
            'gerente_firma' => $_POST['gerente_firma'] ?? '',
            'contratado_firma' => $_POST['contratado_firma'] ?? ''
        ];
        
        // Ruta del template
        $rutaTemplate = __DIR__ . '/contratos/CONTRATO_TEMPLATE.docx';
        
        if (!file_exists($rutaTemplate)) {
            throw new Exception("Template de contrato no encontrado: " . $rutaTemplate);
        }
        
        // Crear el procesador de template
        $templateProcessor = new TemplateProcessor($rutaTemplate);
        
        // Reemplazar todas las variables en el template
        foreach ($datos_reemplazo as $clave => $valor) {
            $templateProcessor->setValue($clave, $valor);
        }
        
        // Generar nombre único para el archivo
        $timestamp = date('Y-m-d_H-i-s');
        $nombreArchivo = "contrato_" . $usuario_datos['ci_pass'] . "_" . $timestamp;
        
        // Crear directorio de salida si no existe
        $directorioSalida = __DIR__ . '/contratos/generados/';
        if (!is_dir($directorioSalida)) {
            mkdir($directorioSalida, 0755, true);
        }
        
        // Determinar el tipo de archivo a generar
        $generarPDF = isset($_POST['generar_contrato_pdf']);
        
        if ($generarPDF) {
            // Generar PDF
            $archivoWord = $directorioSalida . $nombreArchivo . '.docx';
            $archivoPDF = $directorioSalida . $nombreArchivo . '.pdf';
            
            // Guardar primero como Word
            $templateProcessor->saveAs($archivoWord);
            
            // Intentar convertir a PDF
            if (convertirWordAPDF($archivoWord, $archivoPDF)) {
                // Eliminar el archivo Word temporal
                unlink($archivoWord);
                
                // Descargar PDF
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $nombreArchivo . '.pdf"');
                header('Content-Length: ' . filesize($archivoPDF));
                readfile($archivoPDF);
                
                // Limpiar archivo temporal después de la descarga
                unlink($archivoPDF);
            } else {
                // Si falla la conversión, descargar como Word
                header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
                header('Content-Disposition: attachment; filename="' . $nombreArchivo . '.docx"');
                header('Content-Length: ' . filesize($archivoWord));
                readfile($archivoWord);
                
                // Limpiar archivo temporal
                unlink($archivoWord);
            }
        } else {
            // Generar Word
            $archivoWord = $directorioSalida . $nombreArchivo . '.docx';
            $templateProcessor->saveAs($archivoWord);
            
            // Descargar Word
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $nombreArchivo . '.docx"');
            header('Content-Length: ' . filesize($archivoWord));
            readfile($archivoWord);
            
            // Limpiar archivo temporal
            unlink($archivoWord);
        }
        
        // Marcar contratos generados anteriores como inactivos (no afectar los guardados)
        $sql_desactivar = "UPDATE contratos SET estado = 'inactivo' WHERE id_usuario = ? AND estado = 'generado'";
        $stmt_desactivar = $conexion->prepare($sql_desactivar);
        $stmt_desactivar->bind_param("i", $id_usuario);
        $stmt_desactivar->execute();
        $stmt_desactivar->close();
        
        // Guardar registro del contrato en la base de datos
        $sql_contrato = "INSERT INTO contratos (id_usuario, tipo_contrato, fecha_generacion, datos_contrato, archivo_generado, estado) 
                         VALUES (?, ?, NOW(), ?, ?, 'generado')";
        $stmt_contrato = $conexion->prepare($sql_contrato);
        $datos_json = json_encode($datos_reemplazo);
        $archivo_nombre = $nombreArchivo . ($generarPDF ? '.pdf' : '.docx');
        $stmt_contrato->bind_param("issss", $id_usuario, $tipo_contrato, $datos_json, $archivo_nombre);
        $stmt_contrato->execute();
        $stmt_contrato->close();
        
        $conexion->close();
        exit();
        
    } catch (Exception $e) {
        // Manejar errores
        $error = "Error al generar el contrato: " . $e->getMessage();
        
        // Redirigir de vuelta con mensaje de error
        $url_redirect = "contratos_nuevo.php?error=" . urlencode($error);
        if (isset($_POST['usuario'])) {
            $url_redirect .= "&usuario=" . urlencode($_POST['usuario']);
        }
        
        header("Location: " . $url_redirect);
        exit();
    }
} else {
    // Redirigir si no es POST
    header("Location: contratos_nuevo.php");
    exit();
}
?>