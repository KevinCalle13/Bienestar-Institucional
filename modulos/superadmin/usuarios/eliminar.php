<?php
require_once '../check_session.php';
require_once '../../../conexion.php';

if(isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conex, $_GET['id']);
    
    $query = "DELETE FROM usuarios WHERE id = '$id'";
    mysqli_query($conex, $query);
}

header("Location: index.php");
exit();
?>