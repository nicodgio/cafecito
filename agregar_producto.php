<?php
header('Content-Type: application/json');

// Conexión directa (localhost)
require_once 'conn/conn.php';

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Error de conexión: ' . $mysqli->connect_error]);
    exit;
}

// Recibir datos en JSON
$data = json_decode(file_get_contents("php://input"), true);

$cuenta_id    = intval($data['cuenta_id'] ?? 0);
$id_producto  = intval($data['id_producto'] ?? 0);
$cantidad     = intval($data['cantidad'] ?? 1);
$precio       = floatval($data['precio'] ?? 0);
$descuento    = floatval($data['descuento'] ?? 0);

if ($cuenta_id <= 0 || $id_producto <= 0 || $precio <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'Datos inválidos']);
    exit;
}

$stmt = $mysqli->prepare("
    INSERT INTO cuentas_productos (id_cuenta, id_producto, cantidad, precio_unitario, descuento)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->bind_param("iiidd", $cuenta_id, $id_producto, $cantidad, $precio, $descuento);
$stmt->execute();

echo json_encode(['status' => 'ok', 'producto_id' => $mysqli->insert_id]);
