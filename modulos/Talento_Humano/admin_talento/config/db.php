<?php
/**
 * Configuración de la conexión a la base de datos
 */

// Parámetros de conexión
define('DB_HOST', 'localhost'); // Host de la base de datos
define('DB_USER', 'root');      // Usuario de la base de datos
define('DB_PASS', '');          // Contraseña de la base de datos
define('DB_NAME', 'sgi_inan');  // Nombre de la base de datos

/**
 * Función para conectar a la base de datos
 * @return mysqli|false Objeto de conexión o false en caso de error
 */
function conectarDB() {
    $conexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Verificar conexión
    if ($conexion->connect_error) {
        die("Error de conexión: " . $conexion->connect_error);
    }
    
    // Establecer charset
    $conexion->set_charset("utf8");
    
    return $conexion;
}

// Crear la conexión global
$conn = conectarDB();

/**
 * Función para limpiar y validar datos de entrada
 * @param string $dato Dato a limpiar
 * @param mysqli $conexion Conexión a la base de datos
 * @return string Dato limpio
 */
function limpiarDato($dato, $conexion) {
    $dato = trim($dato);
    $dato = stripslashes($dato);
    $dato = htmlspecialchars($dato);
    $dato = $conexion->real_escape_string($dato);
    return $dato;
}

/**
 * Función para validar fecha en formato dd/mm/yyyy
 * @param string $fecha Fecha a validar
 * @return bool True si es válida, false en caso contrario
 */
function validarFecha($fecha) {
    if (empty($fecha)) return false;
    
    $partes = explode('/', $fecha);
    if (count($partes) != 3) return false;
    
    $dia = (int)$partes[0];
    $mes = (int)$partes[1];
    $anio = (int)$partes[2];
    
    return checkdate($mes, $dia, $anio);
}

/**
 * Función para convertir fecha de formato dd/mm/yyyy a yyyy-mm-dd para MySQL
 * @param string $fecha Fecha en formato dd/mm/yyyy
 * @return string Fecha en formato yyyy-mm-dd
 */
function formatearFechaParaMySQL($fecha) {
    if (empty($fecha)) return null;
    
    $partes = explode('/', $fecha);
    if (count($partes) != 3) return null;
    
    return $partes[2] . '-' . $partes[1] . '-' . $partes[0];
}

/**
 * Función para convertir fecha de formato yyyy-mm-dd a dd/mm/yyyy para mostrar
 * @param string $fecha Fecha en formato yyyy-mm-dd
 * @return string Fecha en formato dd/mm/yyyy
 */
function formatearFechaParaMostrar($fecha) {
    if (empty($fecha)) return '';
    
    $fecha_obj = new DateTime($fecha);
    return $fecha_obj->format('d/m/Y');
}

/**
 * Función para validar cédula ecuatoriana
 * @param string $cedula Número de cédula
 * @return bool True si es válida, false en caso contrario
 */
function validarCedula($cedula) {
    // Verificar longitud
    if (strlen($cedula) != 10) {
        return false;
    }
    
    // Verificar que todos sean dígitos
    if (!ctype_digit($cedula)) {
        return false;
    }
    
    // Extraer dígitos
    $digitos = str_split($cedula);
    $codigo_provincia = (int)($digitos[0] . $digitos[1]);
    
    // Verificar código de provincia
    if ($codigo_provincia < 1 || $codigo_provincia > 24) {
        return false;
    }
    
    // Verificar tercer dígito
    $tercer_digito = (int)$digitos[2];
    if ($tercer_digito < 0 || $tercer_digito > 6) {
        return false;
    }
    
    // Algoritmo de validación según los pasos requeridos:
    // 1. Identificar los dígitos de la cédula (ya hecho arriba)
    // 2. Aplicar los coeficientes: 2,1,2,1,2,1,2,1,2 a los primeros 9 dígitos
    $coeficientes = [2, 1, 2, 1, 2, 1, 2, 1, 2];
    $suma = 0;
    
    // 3. Multiplicar cada dígito por su coeficiente y sumar los resultados
    for ($i = 0; $i < 9; $i++) {
        $producto = (int)$digitos[$i] * $coeficientes[$i];
        
        // Si el producto es mayor a 9, restar 9
        if ($producto > 9) {
            $producto -= 9;
        }
        
        $suma += $producto;
    }
    
    // 4. Dividir por 11 y obtener el residuo
    $residuo = $suma % 10;
    
    // 5. Calcular el dígito verificador
    $digitoVerificador = 0;
    if ($residuo != 0) {
        $digitoVerificador = 10 - $residuo;
    }
    
    // 6. Comparar el dígito verificador calculado con el dígito verificador de la cédula
    return $digitoVerificador == (int)$digitos[9];
}

/**
 * Función para validar pasaporte
 * @param string $pasaporte Número de pasaporte
 * @return bool True si es válido, false en caso contrario
 */
function validarPasaporte($pasaporte) {
    // Validación simple: alfanumérico de 6-12 caracteres
    return preg_match('/^[A-Za-z0-9]{6,12}$/', $pasaporte);
}

/**
 * Función para validar CI/PASS
 * @param string $valor Valor a validar
 * @return bool True si es válido, false en caso contrario
 */
function validarCIoPasaporte($valor) {
    return validarCedula($valor) || validarPasaporte($valor);
}
?>