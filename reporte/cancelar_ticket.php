<?php
// reporte/cancelar_ticket.php
session_start();

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

header('Content-Type: application/json');

// Incluir conexión a base de datos
require_once '../conn/conn.php';
$mysqli->set_charset("utf8");

// Verificar conexión
if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
    exit;
}

// Obtener datos del request
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Validar que se recibió el número de venta
if (!isset($data['no_venta']) || empty($data['no_venta'])) {
    echo json_encode(['success' => false, 'message' => 'Número de venta no proporcionado']);
    exit;
}

$no_venta = intval($data['no_venta']);

// Iniciar transacción
$mysqli->begin_transaction();

try {
    // Primero verificar si existe el ticket
    $stmt_check = $mysqli->prepare("SELECT COUNT(*) as total FROM ventas WHERE no_venta = ?");
    $stmt_check->bind_param("i", $no_venta);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row = $result_check->fetch_assoc();
    $stmt_check->close();
    
    if ($row['total'] == 0) {
        throw new Exception("No se encontró el ticket #" . $no_venta);
    }
    
    // Obtener información del ticket antes de eliminarlo (opcional, para log)
    $stmt_info = $mysqli->prepare("
        SELECT 
            COUNT(*) as productos,
            SUM(precio) as total,
            MIN(fecha_venta) as fecha
        FROM ventas 
        WHERE no_venta = ?
    ");
    $stmt_info->bind_param("i", $no_venta);
    $stmt_info->execute();
    $info = $stmt_info->get_result()->fetch_assoc();
    $stmt_info->close();
    
    // Eliminar todos los productos del ticket
    $stmt_delete = $mysqli->prepare("DELETE FROM ventas WHERE no_venta = ?");
    $stmt_delete->bind_param("i", $no_venta);
    
    if (!$stmt_delete->execute()) {
        throw new Exception("Error al eliminar el ticket");
    }
    
    $productos_eliminados = $stmt_delete->affected_rows;
    $stmt_delete->close();
    
    // Opcional: Registrar la cancelación en una tabla de log
    $stmt_log = $mysqli->prepare("
        INSERT INTO log_cancelaciones (no_venta, productos_eliminados, total_cancelado, usuario_id, fecha_cancelacion)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    if ($stmt_log) {
        $stmt_log->bind_param("iidi", $no_venta, $productos_eliminados, $info['total'], $_SESSION['user_id']);
        $stmt_log->execute();
        $stmt_log->close();
    }
    
    // Confirmar transacción
    $mysqli->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Ticket cancelado exitosamente',
        'no_venta' => $no_venta,
        'productos_eliminados' => $productos_eliminados,
        'total_cancelado' => $info['total']
    ]);
    
} catch (Exception $e) {
    // Revertir transacción en caso de error
    $mysqli->rollback();
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$mysqli->close();
?>