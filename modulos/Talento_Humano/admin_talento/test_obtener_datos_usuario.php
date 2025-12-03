<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de obtener_datos_usuario.php</title>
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
        input {
            padding: 8px;
            width: 100px;
        }
    </style>
</head>
<body>
    <h1>Prueba de obtener_datos_usuario.php</h1>
    
    <div>
        <label for="id_usuario">ID de Usuario:</label>
        <input type="number" id="id_usuario" value="1" min="1">
        <button onclick="probarObtenerDatos()">Probar</button>
    </div>
    
    <h2>Resultado:</h2>
    <div id="resultado">
        <p>Haga clic en "Probar" para ver el resultado.</p>
    </div>
    
    <h2>Respuesta JSON:</h2>
    <pre id="json-response"></pre>
    
    <h2>Datos procesados:</h2>
    <pre id="processed-data"></pre>
    
    <script>
        async function probarObtenerDatos() {
            const idUsuario = document.getElementById('id_usuario').value;
            const resultadoDiv = document.getElementById('resultado');
            const jsonResponsePre = document.getElementById('json-response');
            const processedDataPre = document.getElementById('processed-data');
            
            resultadoDiv.innerHTML = '<p>Consultando...</p>';
            jsonResponsePre.textContent = '';
            processedDataPre.textContent = '';
            
            try {
                // Realizar la solicitud
                const response = await fetch(`obtener_datos_usuario.php?id_usuario=${idUsuario}`);
                const responseText = await response.text();
                
                // Mostrar el texto de respuesta sin procesar
                jsonResponsePre.textContent = responseText;
                
                try {
                    // Intentar analizar como JSON
                    const data = JSON.parse(responseText);
                    
                    if (data.success) {
                        resultadoDiv.innerHTML = `<p class="success">Éxito: Se obtuvieron los datos del usuario.</p>`;
                        
                        // Mostrar datos procesados
                        processedDataPre.textContent = JSON.stringify(data, null, 2);
                        
                        // Verificar campo periodo_academico
                        if (data.usuario && 'periodo_academico' in data.usuario) {
                            const periodoValue = data.usuario.periodo_academico;
                            resultadoDiv.innerHTML += `<p>Campo periodo_academico: <strong>${periodoValue === null ? 'NULL' : periodoValue}</strong></p>`;
                        } else {
                            resultadoDiv.innerHTML += `<p class="error">El campo periodo_academico no existe en la respuesta.</p>`;
                        }
                        
                        // Simular la creación de usuarioSeleccionadoData
                        const usuario = data.usuario;
                        const usuarioSeleccionadoData = {
                            id: usuario.id_usuario,
                            id_usuario: usuario.id_usuario,
                            nombre: usuario.nombre_completo,
                            nombre_completo: usuario.nombre_completo,
                            coordinacion_asignatura: usuario.coordinacion_asignatura || usuario.cargo || '',
                            cedula_identidad: usuario.cedula_identidad || '',
                            telefono_contacto: usuario.telefono_contacto || '',
                            periodo_academico: usuario.periodo_academico || 'No especificado'
                        };
                        
                        resultadoDiv.innerHTML += `<h3>Simulación de usuarioSeleccionadoData:</h3>`;
                        resultadoDiv.innerHTML += `<pre>${JSON.stringify(usuarioSeleccionadoData, null, 2)}</pre>`;
                        
                    } else {
                        resultadoDiv.innerHTML = `<p class="error">Error: ${data.message}</p>`;
                    }
                } catch (jsonError) {
                    resultadoDiv.innerHTML = `<p class="error">Error al analizar JSON: ${jsonError.message}</p>`;
                    resultadoDiv.innerHTML += `<p>La respuesta no es un JSON válido. Verifique el código PHP.</p>`;
                }
            } catch (fetchError) {
                resultadoDiv.innerHTML = `<p class="error">Error de red: ${fetchError.message}</p>`;
            }
        }
    </script>
</body>
</html>