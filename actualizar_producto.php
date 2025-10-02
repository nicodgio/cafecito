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
$cantidad    = intval($data['cantidad'] ?? 1);
$precio      = floatval($data['precio'] ?? 0);
$descuento   = floatval($data['descuento'] ?? 0);

if ($cuenta_id <= 0 || $id_producto <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'Datos incompletos']);
    exit;
}

// Verifica si ya existe el producto en la cuenta
$sql = "SELECT id FROM cuentas_productos WHERE id_cuenta = ? AND id_producto = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ii", $cuenta_id, $id_producto);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    // Actualiza
    $stmt = $mysqli->prepare("UPDATE cuentas_productos SET cantidad = ?, precio_unitario = ?, descuento = ? WHERE id_cuenta = ? AND id_producto = ?");
    $stmt->bind_param("iddii", $cantidad, $precio, $descuento, $cuenta_id, $id_producto);
} else {
    // Inserta
    $stmt = $mysqli->prepare("INSERT INTO cuentas_productos (id_cuenta, id_producto, cantidad, precio_unitario, descuento) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiidd", $cuenta_id, $id_producto, $cantidad, $precio, $descuento);
}

$stmt->execute();

echo json_encode(['status' => 'ok']);
