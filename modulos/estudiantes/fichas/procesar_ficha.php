<?php
require_once '../check_session.php';
require_once '../verificar_ficha.php';
require_once '../../../conexion.php';

// Verificar ficha socioeconómica obligatoria (excluir esta página)
requiereFichaSocioeconomica($_SESSION['id'], $conex, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $estudiante_id = $_SESSION['id'];
    $direccion_residencia = $_POST['direccion_residencia'];
    $telefono = $_POST['telefono'];
    $email_personal = $_POST['email_personal'];
    $estrato = $_POST['estrato'];
    $ingreso_mensual = $_POST['ingreso_mensual'];
    $personas_dependientes = $_POST['personas_dependientes'];
    $programa_academico = $_POST['programa_academico'];
    $semestre = $_POST['semestre'];
    $eps = $_POST['eps'];
    $alergias = $_POST['alergias'];
    $enfermedades_cronicas = $_POST['enfermedades_cronicas'];
    
    // Preparar la consulta SQL
    $query = "INSERT INTO fichas_estudiantes (
        estudiante_id,
        direccion_residencia,
        telefono,
        email_personal,
        estrato,
        ingreso_mensual,
        personas_dependientes,
        programa_academico,
        semestre,
        eps,
        alergias,
        enfermedades_cronicas,
        estado,
        created_by,
        updated_by
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo', ?, ?)";
    
    $stmt = mysqli_prepare($conex, $query);
    mysqli_stmt_bind_param($stmt, "isssidisissiii",
        $estudiante_id,
        $direccion_residencia,
        $telefono,
        $email_personal,
        $estrato,
        $ingreso_mensual,
        $personas_dependientes,
        $programa_academico,
        $semestre,
        $eps,
        $alergias,
        $enfermedades_cronicas,
        $estudiante_id, // created_by
        $estudiante_id  // updated_by
    );
    
    // Intentar ejecutar la consulta
    if (mysqli_stmt_execute($stmt)) {
        // Actualizar el estado de las fichas anteriores a 'inactivo'
        $update_query = "UPDATE fichas_estudiantes 
                         SET estado = 'inactivo' 
                         WHERE estudiante_id = ? 
                         AND fecha_creacion < NOW() 
                         AND estado = 'activo'";
        $update_stmt = mysqli_prepare($conex, $update_query);
        mysqli_stmt_bind_param($update_stmt, "i", $estudiante_id);
        mysqli_stmt_execute($update_stmt);
        
        // Redirigir con mensaje de éxito
        header("Location: actualizar.php?success=1");
        exit();
    } else {
        // Redirigir con mensaje de error
        header("Location: actualizar.php?error=1");
        exit();
    }
} else {
    // Si no es una solicitud POST, redirigir al formulario
    header("Location: actualizar.php");
    exit();
}