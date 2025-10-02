<?php
header('Content-Type: application/json');

require_once 'conn/conn.php';

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Error de conexión: ' . $mysqli->connect_error]);
    exit;
}

$id_mesa = intval($_POST['id_mesa'] ?? 0);

if ($id_mesa <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'ID de mesa inválido']);
    exit;
}

// Verificar si ya hay cuenta abierta
$stmt = $mysqli->prepare("SELECT id FROM cuentas WHERE id_mesa = ? AND estado = 'abierta' LIMIT 1");
$stmt->bind_param("i", $id_mesa);
$stmt->execute();
$result = $stmt->get_result();

if ($cuenta = $result->fetch_assoc()) {
    echo json_encode(['status' => 'ok', 'cuenta_id' => $cuenta['id']]);
    exit;
}

// Crear nueva cuenta
$stmt = $mysqli->prepare("INSERT INTO cuentas (id_mesa) VALUES (?)");
$stmt->bind_param("i", $id_mesa);
$stmt->execute();

$cuenta_id = $mysqli->insert_id;

echo json_encode(['status' => 'ok', 'cuenta_id' => $cuenta_id]);
