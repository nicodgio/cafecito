<?php
header('Content-Type: application/json');

require_once 'conn/conn.php';
$mysqli->set_charset("utf8");

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Conexión fallida']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$cuenta_id   = intval($data['cuenta_id'] ?? 0);
$id_producto = intval($data['id_producto'] ?? 0);

if ($cuenta_id <= 0 || $id_producto <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'Datos inválidos']);
    exit;
}

$stmt = $mysqli->prepare("DELETE FROM cuentas_productos WHERE id_cuenta = ? AND id_producto = ?");
$stmt->bind_param("ii", $cuenta_id, $id_producto);
$stmt->execute();

echo json_encode(['status' => 'ok']);
