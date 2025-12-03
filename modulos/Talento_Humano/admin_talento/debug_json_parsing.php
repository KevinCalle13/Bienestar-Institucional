<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Depuración de JSON Parsing</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        pre {
            background-color: #f5f5f5;
            padding: 10px;
            border-radius: 5px;
            overflow-x: auto;
        }
        .success {
            color: green;
        }
        .error {
            color: red;
        }
        button {
            padding: 10px;
            margin: 10px 0;
            cursor: pointer;
        }
        textarea {
            width: 100%;
            height: 200px;
            font-family: monospace;
            padding: 10px;
        }
    </style>
</head>
<body>
    <h1>Depuración de JSON Parsing</h1>
    
    <div>
        <h2>Datos JSON:</h2>
        <textarea id="json-data">{
    "id_usuario": 1,
    "nombre_completo": "Usuario de Prueba",
    "coordinacion_asignatura": "Coordinación de Prueba",
    "cedula_identidad": "1234567890",
    "telefono_contacto": "0987654321",
    "periodo_academico": "2025-2026",
    "direccion_solicitud": "Dirección de Prueba",
    "correo_electronico": "prueba@ejemplo.com",
    "fecha_solicitud": "2025-07-25",
    "puesto": "Puesto de Prueba",
    "tipo_sucursal": "Sucursal de Prueba",
    "fecha_inicio_vacaciones": "2025-08-01",
    "fecha_final_vacaciones": "2025-08-15",
    "total_dias_vacaciones": 15,
    "fecha_regreso_vacaciones": "2025-08-16"
}</textarea>
        <button onclick="validarJSON()">Validar JSON</button>
    </div>
    
    <h2>Resultado:</h2>
    <div id="resultado">
        <p>Haga clic en "Validar JSON" para verificar si el JSON es válido.</p>
    </div>
    
    <h2>Objeto JSON parseado:</h2>
    <pre id="parsed-json"></pre>
    
    <h2>Prueba de envío:</h2>
    <div>
        <button onclick="probarEnvio()">Probar envío a guardar_solicitud_vacaciones.php</button>
    </div>
    
    <h2>Respuesta del servidor:</h2>
    <pre id="server-response"></pre>
    
    <script>
        function validarJSON() {
            const jsonData = document.getElementById('json-data').value;
            const resultadoDiv = document.getElementById('resultado');
            const parsedJsonPre = document.getElementById('parsed-json');
            
            try {
                // Intentar parsear el JSON
                const parsedData = JSON.parse(jsonData);
                
                // Verificar campos requeridos
                const camposRequeridos = [
                    'id_usuario', 'nombre_completo', 'coordinacion_asignatura', 'cedula_identidad',
                    'telefono_contacto', 'periodo_academico', 'direccion_solicitud', 'correo_electronico',
                    'fecha_solicitud', 'puesto', 'tipo_sucursal', 'fecha_inicio_vacaciones',
                    'fecha_final_vacaciones', 'total_dias_vacaciones', 'fecha_regreso_vacaciones'
                ];
                
                const camposFaltantes = [];
                
                for (const campo of camposRequeridos) {
                    if (!parsedData[campo]) {
                        camposFaltantes.push(campo);
                    }
                }
                
                if (camposFaltantes.length > 0) {
                    resultadoDiv.innerHTML = `<p class="error">JSON válido pero faltan campos requeridos: ${camposFaltantes.join(', ')}</p>`;
                } else {
                    resultadoDiv.innerHTML = `<p class="success">JSON válido y contiene todos los campos requeridos.</p>`;
                }
                
                // Mostrar el objeto parseado
                parsedJsonPre.textContent = JSON.stringify(parsedData, null, 2);
                
            } catch (error) {
                resultadoDiv.innerHTML = `<p class="error">Error al parsear JSON: ${error.message}</p>`;
                parsedJsonPre.textContent = '';
            }
        }
        
        async function probarEnvio() {
            const jsonData = document.getElementById('json-data').value;
            const resultadoDiv = document.getElementById('resultado');
            const serverResponsePre = document.getElementById('server-response');
            
            try {
                // Validar JSON antes de enviar
                try {
                    JSON.parse(jsonData);
                } catch (error) {
                    resultadoDiv.innerHTML = `<p class="error">Error al parsear JSON: ${error.message}. Corrija el JSON antes de enviar.</p>`;
                    return;
                }
                
                resultadoDiv.innerHTML = `<p>Enviando datos al servidor...</p>`;
                
                // Realizar la solicitud
                const response = await fetch('guardar_solicitud_vacaciones.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: jsonData
                });
                
                // Obtener la respuesta como texto
                const responseText = await response.text();
                serverResponsePre.textContent = responseText;
                
                // Intentar parsear la respuesta como JSON
                try {
                    const data = JSON.parse(responseText);
                    
                    if (data.success) {
                        resultadoDiv.innerHTML = `<p class="success">Éxito: ${data.message}</p>`;
                        resultadoDiv.innerHTML += `<p>ID de solicitud: ${data.solicitud_id}</p>`;
                    } else {
                        resultadoDiv.innerHTML = `<p class="error">Error: ${data.message}</p>`;
                    }
                } catch (jsonError) {
                    resultadoDiv.innerHTML = `<p class="error">Error al parsear la respuesta JSON: ${jsonError.message}</p>`;
                    resultadoDiv.innerHTML += `<p>La respuesta no es un JSON válido. Verifique el código PHP.</p>`;
                }
                
            } catch (fetchError) {
                resultadoDiv.innerHTML = `<p class="error">Error de red: ${fetchError.message}</p>`;
            }
        }
    </script>
</body>
</html>