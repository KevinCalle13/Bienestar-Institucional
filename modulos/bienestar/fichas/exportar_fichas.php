<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

// Configurar encabezados para descarga de Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="fichas_estudiantiles.xls"');

// Obtener todas las fichas con información del estudiante
$sql = "SELECT 
            u.nombre_usuario,
            u.cedula,
            f.fecha_nacimiento,
            f.lugar_nacimiento,
            f.direccion_residencia,
            f.telefono,
            f.email_personal,
            f.estado_civil,
            f.programa_academico,
            f.semestre,
            f.promedio_actual,
            f.estrato,
            f.ocupacion,
            f.personas_dependientes,
            f.ingreso_mensual,
            f.eps,
            f.grupo_sanguineo,
            f.alergias,
            f.medicamentos_actuales,
            f.enfermedades_cronicas,
            f.nombre_contacto_emergencia,
            f.parentesco_contacto,
            f.telefono_contacto,
            f.actividades_extracurriculares,
            f.intereses_personales,
            f.observaciones,
            f.fecha_creacion,
            f.ultima_actualizacion
        FROM fichas_estudiantes f
        INNER JOIN usuarios u ON f.estudiante_id = u.id
        WHERE f.estado = 'activo'
        ORDER BY f.fecha_creacion DESC";

$result = $conex->query($sql);

// Crear tabla HTML para Excel
echo "<table border='1'>";

// Encabezados de columnas
echo "<tr>
        <th>Nombre</th>
        <th>Cédula</th>
        <th>Fecha Nacimiento</th>
        <th>Lugar Nacimiento</th>
        <th>Dirección</th>
        <th>Teléfono</th>
        <th>Email Personal</th>
        <th>Estado Civil</th>
        <th>Programa Académico</th>
        <th>Semestre</th>
        <th>Promedio Actual</th>
        <th>Estrato</th>
        <th>Ocupación</th>
        <th>Personas Dependientes</th>
        <th>Ingreso Mensual</th>
        <th>EPS</th>
        <th>Grupo Sanguíneo</th>
        <th>Alergias</th>
        <th>Medicamentos Actuales</th>
        <th>Enfermedades Crónicas</th>
        <th>Contacto Emergencia</th>
        <th>Parentesco Contacto</th>
        <th>Teléfono Contacto</th>
        <th>Actividades Extracurriculares</th>
        <th>Intereses Personales</th>
        <th>Observaciones</th>
        <th>Fecha Creación</th>
        <th>Última Actualización</th>
    </tr>";

// Datos de las fichas
while ($ficha = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($ficha['nombre_usuario']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['cedula']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['fecha_nacimiento']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['lugar_nacimiento']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['direccion_residencia']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['telefono']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['email_personal']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['estado_civil']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['programa_academico']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['semestre']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['promedio_actual']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['estrato']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['ocupacion']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['personas_dependientes']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['ingreso_mensual']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['eps']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['grupo_sanguineo']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['alergias']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['medicamentos_actuales']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['enfermedades_cronicas']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['nombre_contacto_emergencia']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['parentesco_contacto']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['telefono_contacto']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['actividades_extracurriculares']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['intereses_personales']) . "</td>";
    echo "<td>" . htmlspecialchars($ficha['observaciones']) . "</td>";
    echo "<td>" . date('d/m/Y H:i', strtotime($ficha['fecha_creacion'])) . "</td>";
    echo "<td>" . date('d/m/Y H:i', strtotime($ficha['ultima_actualizacion'])) . "</td>";
    echo "</tr>";
}

echo "</table>";
?>