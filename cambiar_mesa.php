<?php
header('Content-Type: application/json');
require_once 'conn/conn.php';

$cuenta_id = isset($_POST['cuenta_id']) ? intval($_POST['cuenta_id']) : 0;
$nueva_mesa = isset($_POST['nueva_mesa']) ? intval($_POST['nueva_mesa']) : 0;

if ($cuenta_id <= 0 || $nueva_mesa <= 0) {
    echo json_encode(['success' => false, 'msg' => 'Datos inválidos']);
    exit;
}

// Validar que la mesa destino esté libre
$stmt = $mysqli->prepare("SELECT id FROM cuentas WHERE id_mesa = ? AND estado = 'abierta'");
$stmt->bind_param("i", $nueva_mesa);
$stmt->execute();
$res = $stmt->get_result();

if ($res->fetch_assoc()) {
    echo json_encode(['success' => false, 'msg' => 'La mesa ya está ocupada']);
    exit;
}

// Hacer el cambio de mesa
$upd = $mysqli->prepare("UPDATE cuentas SET id_mesa = ? WHERE id = ?");
$upd->bind_param("ii", $nueva_mesa, $cuenta_id);

if ($upd->execute()) {
    echo json_encode(['success' => true, 'msg' => 'Cambio de mesa exitoso']);
} else {
    echo json_encode(['success' => false, 'msg' => 'Error al cambiar mesa']);
}
