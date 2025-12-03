<?php
$conex = mysqli_connect("localhost", "root", "", "sgi_inan");
if (!$conex) {
    die("Error de conexión: " . mysqli_connect_error());
}
mysqli_set_charset($conex, "utf8mb4");
mysqli_query($conex, "SET NAMES utf8mb4");
mysqli_query($conex, "SET CHARACTER SET utf8mb4");

// Enable error reporting for mysqli
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
?>