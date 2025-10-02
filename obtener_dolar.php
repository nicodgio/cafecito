<?php
header('Content-Type: application/json');

require_once 'conn/conn.php';
$mysqli->set_charset("utf8");

if ($mysqli->connect_errno) {
    echo json_encode(['error' => 'Error de conexión']);
    exit;
}

$result = $mysqli->query("SELECT dolar_hoy FROM admin WHERE id = 1 LIMIT 1");
$row = $result->fetch_assoc();

echo json_encode(['dolar' => floatval($row['dolar_hoy'])]);
