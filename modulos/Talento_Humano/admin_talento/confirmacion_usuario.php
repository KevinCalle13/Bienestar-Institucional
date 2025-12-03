<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuario Registrado - Sistema de Gestión y Administración</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/matrices.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .confirmacion-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 40px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .titulo-confirmacion {
            color: #2c3e50;
            font-size: 2.2em;
            margin-bottom: 30px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .icono-exito {
            font-size: 4em;
            color: #27ae60;
            margin-bottom: 20px;
        }
        
        .pregunta {
            font-size: 1.3em;
            color: #34495e;
            margin-bottom: 40px;
            font-weight: 500;
        }
        
        .opciones-container {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-opcion {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 15px 30px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            min-width: 200px;
        }
        
        .btn-opcion:hover {
            background: linear-gradient(135deg, #2980b9, #1f5f8b);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn-opcion.secundario {
            background: linear-gradient(135deg, #27ae60, #229954);
        }
        
        .btn-opcion.secundario:hover {
            background: linear-gradient(135deg, #229954, #1e8449);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }
        
        @media (max-width: 768px) {
            .opciones-container {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-opcion {
                width: 100%;
                max-width: 300px;
            }
        }
    </style>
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
                <li><a href="perfiles.php">PERFILES</a></li>
                <li><a href="contratos.php">CONTRATOS</a></li>
                <li><a href="permisos.php">PERMISOS</a></li>
                <li><a href="manual.php">MANUAL DE PROCESOS</a></li>
            </ul>
        </nav>
    </header>
    
    <main>
        <div class="confirmacion-container fade-in">
            <div class="icono-exito">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h1 class="titulo-confirmacion">
                Usuario Registrado en la Sección de Perfiles
            </h1>
            
            <p class="pregunta">
                ¿Qué desea hacer a continuación?
            </p>
            
            <div class="opciones-container">
                <a href="usuarios.php" class="btn-opcion">
                    <i class="fas fa-arrow-left"></i>
                    Regresar a la sección USUARIOS
                </a>
                
                <a href="perfiles.php" class="btn-opcion secundario">
                    <i class="fas fa-user-check"></i>
                    Verificar Usuario Ingresado
                </a>
            </div>
        </div>
    </main>
    
    <script src="js/script.js"></script>
</body>
</html>