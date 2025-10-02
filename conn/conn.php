<?php
$host = 'localhost';
$db   = 'u624785608_cafecitopv';
$user = 'u624785608_cafecito';
$pass = 'Coxs000223!';

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    die("Error de conexión ({$mysqli->connect_errno}): {$mysqli->connect_error}");
}

// Establecer zona horaria de México
$mysqli->query("SET time_zone = '-06:00'");

// Establecer charset
$mysqli->set_charset('utf8mb4');
?>