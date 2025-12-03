<?php
// Archivo de prueba para verificar que los cambios están funcionando
echo "<h1>Prueba de Antecedentes - " . date('Y-m-d H:i:s') . "</h1>";
echo "<p>Si puedes ver este archivo, el servidor está funcionando correctamente.</p>";

// Verificar si el archivo perfiles.php contiene la sección de antecedentes
$contenido = file_get_contents('perfiles.php');
if (strpos($contenido, 'ANTECEDENTES FORMATIVOS Y LABORALES') !== false) {
    echo "<p style='color: green;'>✓ La sección de antecedentes está presente en perfiles.php</p>";
} else {
    echo "<p style='color: red;'>✗ La sección de antecedentes NO está presente en perfiles.php</p>";
}

if (strpos($contenido, 'mostrarModalTrayectoriaProfesional') !== false) {
    echo "<p style='color: green;'>✓ Las funciones JavaScript están presentes en perfiles.php</p>";
} else {
    echo "<p style='color: red;'>✗ Las funciones JavaScript NO están presentes en perfiles.php</p>";
}

// Verificar si el archivo usuario_detalle.php contiene la sección de antecedentes
$contenido_detalle = file_get_contents('usuario_detalle.php');
if (strpos($contenido_detalle, 'ANTECEDENTES FORMATIVOS Y LABORALES') !== false) {
    echo "<p style='color: green;'>✓ La sección de antecedentes está presente en usuario_detalle.php</p>";
} else {
    echo "<p style='color: red;'>✗ La sección de antecedentes NO está presente en usuario_detalle.php</p>";
}

// Verificar si los IDs de los contenedores son correctos
if (strpos($contenido_detalle, 'listaTrayectoriaProfesional') !== false && 
    strpos($contenido_detalle, 'listaTrayectoriaEducativa') !== false && 
    strpos($contenido_detalle, 'listaIdiomasAntecedentes') !== false && 
    strpos($contenido_detalle, 'listaInstruccion') !== false) {
    echo "<p style='color: green;'>✓ Los IDs de los contenedores están correctamente definidos</p>";
} else {
    echo "<p style='color: red;'>✗ Hay problemas con los IDs de los contenedores</p>";
}

// Verificar si las funciones de carga usan los IDs correctos
if (strpos($contenido_detalle, "getElementById('listaTrayectoriaProfesional')") !== false && 
    strpos($contenido_detalle, "getElementById('listaTrayectoriaEducativa')") !== false && 
    strpos($contenido_detalle, "getElementById('listaIdiomasAntecedentes')") !== false && 
    strpos($contenido_detalle, "getElementById('listaInstruccion')") !== false) {
    echo "<p style='color: green;'>✓ Las funciones de carga usan los IDs correctos</p>";
} else {
    echo "<p style='color: red;'>✗ Las funciones de carga NO usan los IDs correctos</p>";
}

// Verificar si las funciones de guardar usan los nombres de acción correctos
if (strpos($contenido_detalle, "accion', 'guardar_trayectoria_profesional'") !== false && 
    strpos($contenido_detalle, "accion', 'guardar_trayectoria_educativa'") !== false && 
    strpos($contenido_detalle, "accion', 'guardar_idiomas_antecedentes'") !== false && 
    strpos($contenido_detalle, "accion', 'guardar_instruccion'") !== false) {
    echo "<p style='color: green;'>✓ Las funciones de guardar usan los nombres de acción correctos</p>";
} else {
    echo "<p style='color: red;'>✗ Las funciones de guardar NO usan los nombres de acción correctos</p>";
}

// Verificar si las funciones de carga usan los nombres de acción correctos
if (strpos($contenido_detalle, "accion=cargar_trayectoria_profesional") !== false && 
    strpos($contenido_detalle, "accion=cargar_trayectoria_educativa") !== false && 
    strpos($contenido_detalle, "accion=cargar_idiomas_antecedentes") !== false && 
    strpos($contenido_detalle, "accion=cargar_instruccion") !== false) {
    echo "<p style='color: green;'>✓ Las funciones de carga usan los nombres de acción correctos</p>";
} else {
    echo "<p style='color: red;'>✗ Las funciones de carga NO usan los nombres de acción correctos</p>";
}

// Verificar si el archivo procesar_antecedentes.php existe
if (file_exists('procesar_antecedentes.php')) {
    echo "<p style='color: green;'>✓ El archivo procesar_antecedentes.php existe</p>";
    
    // Verificar si procesar_antecedentes.php contiene las funciones necesarias
    $contenido_procesar = file_get_contents('procesar_antecedentes.php');
    if (strpos($contenido_procesar, 'guardar_trayectoria_profesional') !== false && 
        strpos($contenido_procesar, 'guardar_trayectoria_educativa') !== false && 
        strpos($contenido_procesar, 'guardar_idiomas_antecedentes') !== false && 
        strpos($contenido_procesar, 'guardar_instruccion') !== false) {
        echo "<p style='color: green;'>✓ Las funciones de guardar están definidas en procesar_antecedentes.php</p>";
    } else {
        echo "<p style='color: red;'>✗ Faltan funciones de guardar en procesar_antecedentes.php</p>";
    }
    
    if (strpos($contenido_procesar, 'cargar_trayectoria_profesional') !== false && 
        strpos($contenido_procesar, 'cargar_trayectoria_educativa') !== false && 
        strpos($contenido_procesar, 'cargar_idiomas_antecedentes') !== false && 
        strpos($contenido_procesar, 'cargar_instruccion') !== false) {
        echo "<p style='color: green;'>✓ Las funciones de cargar están definidas en procesar_antecedentes.php</p>";
    } else {
        echo "<p style='color: red;'>✗ Faltan funciones de cargar en procesar_antecedentes.php</p>";
    }
} else {
    echo "<p style='color: red;'>✗ El archivo procesar_antecedentes.php NO existe</p>";
}

// Verificar si existe el directorio de antecedentes
if (file_exists('antecedentes') && is_dir('antecedentes')) {
    echo "<p style='color: green;'>✓ El directorio antecedentes existe</p>";
} else {
    echo "<p style='color: red;'>✗ El directorio antecedentes NO existe</p>";
    // Intentar crear el directorio
    if (mkdir('antecedentes', 0777, true)) {
        echo "<p style='color: green;'>✓ Se ha creado el directorio antecedentes</p>";
    } else {
        echo "<p style='color: red;'>✗ No se pudo crear el directorio antecedentes</p>";
    }
}
?>

<style>
.test-section {
    margin: 20px 0;
    padding: 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background-color: #f9f9f9;
}
.test-button {
    padding: 8px 15px;
    margin: 5px;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}
.test-button:hover {
    background-color: #0056b3;
}
</style>

<div class="test-section">
    <h2>Pruebas de JavaScript</h2>
    <button class="test-button" onclick="testModal()">Probar JavaScript</button>
</div>

<div class="test-section">
    <h2>Pruebas de Modales</h2>
    <p>Estas pruebas requieren que estés en la página de detalle de usuario:</p>
    <button class="test-button" onclick="window.open('usuario_detalle.php?id=1', '_blank')">Abrir Detalle de Usuario (ID=1)</button>
</div>

<div class="test-section">
    <h2>Pruebas de API</h2>
    <p>Prueba de guardar y cargar datos:</p>
    <button class="test-button" onclick="testAPI()">Probar API</button>
    <div id="apiResult"></div>
</div>

<div class="test-section">
    <h2>Enlaces</h2>
    <a href="perfiles.php" class="test-button">Ir a Perfiles</a>
    <a href="usuario_detalle.php" class="test-button">Ir a Detalle de Usuario</a>
</div>

<script>
function testModal() {
    alert('JavaScript está funcionando correctamente');
}

function testAPI() {
    const resultDiv = document.getElementById('apiResult');
    resultDiv.innerHTML = 'Probando API...';
    
    // Probar si la API responde correctamente
    fetch('procesar_antecedentes.php?accion=cargar_trayectoria_profesional&usuario_id=1')
        .then(response => response.json())
        .then(data => {
            resultDiv.innerHTML = '<p style="color: green;">✓ API responde correctamente</p><pre>' + JSON.stringify(data, null, 2) + '</pre>';
        })
        .catch(error => {
            resultDiv.innerHTML = '<p style="color: red;">✗ Error al probar la API: ' + error.message + '</p>';
        });
}
</script>