<?php
// Función para verificar si el estudiante tiene ficha socioeconómica completada
function verificarFichaSocioeconomica($estudiante_id, $conex) {
    $query = "SELECT id FROM fichas_estudiantes WHERE estudiante_id = ? AND estado = 'activo' LIMIT 1";
    $stmt = mysqli_prepare($conex, $query);
    mysqli_stmt_bind_param($stmt, "i", $estudiante_id);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    
    return mysqli_num_rows($resultado) > 0;
}

// Función para redirigir si no tiene ficha completada
function requiereFichaSocioeconomica($estudiante_id, $conex, $excluir_ficha = false) {
    // Si estamos en la página de ficha, no verificar
    if ($excluir_ficha) {
        return;
    }
    
    if (!verificarFichaSocioeconomica($estudiante_id, $conex)) {
        // Redirigir a la página de completar ficha con mensaje
        header("Location: ../fichas/completar_obligatorio.php?mensaje=debes_completar_ficha");
        exit();
    }
}
?>