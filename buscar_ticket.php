<?php
header('Content-Type: application/json');
require_once 'conn/conn.php';

$no_venta = isset($_GET['no_venta']) ? trim($_GET['no_venta']) : '';

if (empty($no_venta)) {
    echo json_encode(['status' => 'error', 'msg' => 'Número de venta requerido']);
    exit;
}

$stmt = $mysqli->prepare("
    SELECT 
        v.no_venta,
        v.fecha,
        v.total,
        v.forma_pago,
        m.mesa
    FROM ventas v
    LEFT JOIN mesas m ON v.mesa_id = m.id
    WHERE v.no_venta = ?
    LIMIT 1
");

$stmt->bind_param("s", $no_venta);
$stmt->execute();
$result = $stmt->get_result();

if ($ticket = $result->fetch_assoc()) {
    echo json_encode([
        'status' => 'ok',
        'ticket' => [
            'no_venta' => $ticket['no_venta'],
            'fecha' => date('d/m/Y H:i', strtotime($ticket['fecha'])),
            'mesa' => $ticket['mesa'] ?: 'Sin mesa',
            'total' => number_format($ticket['total'], 2),
            'forma_pago' => $ticket['forma_pago']
        ]
    ]);
} else {
    echo json_encode(['status' => 'error', 'msg' => 'Ticket no encontrado']);
}
?>