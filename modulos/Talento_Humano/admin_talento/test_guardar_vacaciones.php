<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de guardar_solicitud_vacaciones.php</title>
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
    <h1>Prueba de guardar_solicitud_vacaciones.php</h1>
    
    <div>
        <h2>Datos de prueba:</h2>
        <textarea id="test-data">{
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
        <button onclick="probarGuardarVacaciones()">Probar</button>
    </div>
    
    <h2>Resultado:</h2>
    <div id="resultado">
        <p>Haga clic en "Probar" para ver el resultado.</p>
    </div>
    
    <h2>Respuesta del servidor:</h2>
    <pre id="server-response"></pre>
    
    <script>
        async function probarGuardarVacaciones() {
            const testData = document.getElementById('test-data').value;
            const resultadoDiv = document.getElementById('resultado');
            const serverResponsePre = document.getElementById('server-response');
            
            resultadoDiv.innerHTML = '<p>Enviando datos...</p>';
            serverResponsePre.textContent = '';
            
            try {
                // Validar que los datos sean JSON válido
                let jsonData;
                try {
                    jsonData = JSON.parse(testData);
                } catch (jsonError) {
                    resultadoDiv.innerHTML = `<p class="error">Error en los datos JSON: ${jsonError.message}</p>`;
                    return;
                }
                
                // Realizar la solicitud
                const response = await fetch('guardar_solicitud_vacaciones.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: testData
                });
                
                // Obtener la respuesta como texto
                const responseText = await response.text();
                serverResponsePre.textContent = responseText;
                
                // Intentar analizar la respuesta como JSON
                try {
                    const data = JSON.parse(responseText);
                    
                    if (data.success) {
                        resultadoDiv.innerHTML = `<p class="success">Éxito: ${data.message}</p>`;
                        resultadoDiv.innerHTML += `<p>ID de solicitud: ${data.solicitud_id}</p>`;
                    } else {
                        resultadoDiv.innerHTML = `<p class="error">Error: ${data.message}</p>`;
                    }
                } catch (jsonError) {
                    resultadoDiv.innerHTML = `<p class="error">Error al analizar la respuesta JSON: ${jsonError.message}</p>`;
                    resultadoDiv.innerHTML += `<p>La respuesta no es un JSON válido. Verifique el código PHP.</p>`;
                }
            } catch (fetchError) {
                resultadoDiv.innerHTML = `<p class="error">Error de red: ${fetchError.message}</p>`;
            }
        }
    </script>
</body>
</html>