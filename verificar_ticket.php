<?php
header('Content-Type: application/json');
require_once 'conn/conn.php';
$mysqli->set_charset("utf8");

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Error de conexión']);
    exit;
}
$no_venta = isset($_GET['no_venta']) ? intval($_GET['no_venta']) : 0;

$stmt = $mysqli->prepare("SELECT COUNT(*) FROM ventas WHERE no_venta = ?");
$stmt->bind_param("i", $no_venta);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();

echo json_encode(['existe' => $count > 0]);
