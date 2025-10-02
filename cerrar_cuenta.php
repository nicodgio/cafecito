<?php
header('Content-Type: application/json');
require_once 'conn/conn.php';

$cuenta_id = isset($_POST['cuenta_id']) ? intval($_POST['cuenta_id']) : 0;
$mesa_id = isset($_POST['mesa_id']) ? intval($_POST['mesa_id']) : 0;

if ($cuenta_id <= 0 || $mesa_id <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'Datos inválidos']);
    exit;
}

// Eliminar productos no pagados de la cuenta
$stmt = $mysqli->prepare("DELETE FROM cuentas_productos WHERE id_cuenta = ?");
$stmt->bind_param("i", $cuenta_id);
$stmt->execute();

// Cerrar la cuenta
$stmt = $mysqli->prepare("UPDATE cuentas SET estado = 'cerrada', fecha_cierre = NOW() WHERE id = ?");
$stmt->bind_param("i", $cuenta_id);

if ($stmt->execute()) {
    echo json_encode(['status' => 'ok', 'msg' => 'Cuenta cerrada exitosamente']);
} else {
    echo json_encode(['status' => 'error', 'msg' => 'Error al cerrar la cuenta']);
}
?>