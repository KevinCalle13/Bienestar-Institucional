<?php
require_once('../../config/conexion.php');

$campos = array(
    'tenencia_vivienda',
    'tipo_vivienda',
    'material_vivienda',
    'estructura_fisica',
    'servicios_basicos',
    'descripcion_vivienda',
    'numero_banios',
    'numero_dormitorios'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valores = array();
    foreach ($campos as $campo) {
        if ($campo === 'servicios_basicos' && isset($_POST[$campo])) {
            $valores[$campo] = implode(',', $_POST[$campo]);
        } else {
            $valores[$campo] = $_POST[$campo] ?? '';
        }
    }

    $sql = "INSERT INTO fichas_estudiantes (" . implode(',', $campos) . ") VALUES (" . implode(',', array_fill(0, count($campos), '?')) . ")";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array_values($valores));

    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Ficha Socioeconómica</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Crear Ficha Socioeconómica</h2>
        <form method="POST" class="mt-4">
            <div class="row">
                <div class="col-md-12">
                    <h3>Datos del Domicilio</h3>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Tenencia de la vivienda *</label>
                            <select class="form-control" name="tenencia_vivienda" required>
                                <option value="">Seleccionar...</option>
                                <option value="alquilada">Alquilada</option>
                                <option value="propia">Propia</option>
                                <option value="de_un_familiar">De un familiar</option>
                                <option value="prestada">Prestada</option>
                                <option value="compartida">Compartida</option>
                                <option value="otra">Otra</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tipo de vivienda *</label>
                            <select class="form-control" name="tipo_vivienda" required>
                                <option value="">Seleccionar...</option>
                                <option value="casa">Casa</option>
                                <option value="villa">Villa</option>
                                <option value="departamento">Departamento</option>
                                <option value="finca">Finca</option>
                                <option value="cuarto_arriendo">Cuarto de arriendo</option>
                                <option value="residencia_estudiantil">Residencia estudiantil</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Material de la vivienda *</label>
                            <select class="form-control" name="material_vivienda" required>
                                <option value="">Seleccionar...</option>
                                <option value="ladrillo">Ladrillo</option>
                                <option value="bloque">Bloque</option>
                                <option value="madera">Madera</option>
                                <option value="adobe">Adobe</option>
                                <option value="otra">Otra</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estructura física *</label>
                            <select class="form-control" name="estructura_fisica" required>
                                <option value="">Seleccionar...</option>
                                <option value="terminada">Terminada</option>
                                <option value="en_obra">En obra</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Servicios básicos con los que cuenta la vivienda *</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="agua_potable">
                                <label class="form-check-label">Agua potable</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="electricidad">
                                <label class="form-check-label">Electricidad</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="alcantarillado">
                                <label class="form-check-label">Alcantarillado</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="recoleccion_basura">
                                <label class="form-check-label">Recolección de basura</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="servicios_basicos[]" value="internet">
                                <label class="form-check-label">Internet</label>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Describa brevemente la parte interna y externa de la vivienda *</label>
                            <textarea class="form-control" name="descripcion_vivienda" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Número de baños *</label>
                            <input type="number" class="form-control" name="numero_banios" required min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Número de dormitorios *</label>
                            <input type="number" class="form-control" name="numero_dormitorios" required min="0">
                        </div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Guardar</button>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>