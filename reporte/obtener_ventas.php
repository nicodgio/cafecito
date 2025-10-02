<?php
// reporte/obtener_ventas.php
session_start();

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

header('Content-Type: application/json');

require_once '../conn/conn.php';
$mysqli->set_charset("utf8");

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$fecha_inicio = $data['fecha_inicio'] ?? date('Y-m-d');
$fecha_fin = $data['fecha_fin'] ?? date('Y-m-d');

// Agregar no_venta a la consulta
$query = "
    SELECT 
        id,
        no_venta,
        nombre,
        size,
        tipo,
        categoria,
        forma_pago,
        precio,
        mesa,
        observaciones,
        descuento,
        fecha_venta
    FROM ventas
    WHERE DATE(fecha_venta) BETWEEN ? AND ?
    ORDER BY fecha_venta DESC, no_venta DESC
";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$result = $stmt->get_result();

$ventas = [];
$total = 0;

while ($row = $result->fetch_assoc()) {
    $ventas[] = $row;
    $precio_final = $row['precio'] - ($row['descuento'] ?? 0);
    $total += $precio_final;
}

$stmt->close();
$mysqli->close();

echo json_encode([
    'success' => true,
    'ventas' => $ventas,
    'total' => $total
]);
?>