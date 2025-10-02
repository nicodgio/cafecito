<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

require_once 'conn/conn.php';
$mysqli->set_charset("utf8");

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Error de conexión: ' . $mysqli->connect_error]);
    exit;
}

// Obtener y decodificar los datos
$input = file_get_contents("php://input");
$data = json_decode($input, true);

// Verificar que la decodificación fue exitosa
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['status' => 'error', 'msg' => 'Error al decodificar JSON: ' . json_last_error_msg()]);
    exit;
}

$cuenta_id     = intval($data['cuenta_id'] ?? 0);
$productos     = $data['productos'] ?? [];
$forma_pago    = $data['forma_pago'] ?? '';
$observaciones = $data['observaciones'] ?? '';
$pago_con      = floatval($data['pago_con'] ?? 0);
$cambio        = floatval($data['cambio'] ?? 0);
$propina       = floatval($data['propina'] ?? 0);
$pago_efectivo = floatval($data['pago_efectivo'] ?? 0);
$pago_tarjeta  = floatval($data['pago_tarjeta'] ?? 0);

if ($cuenta_id <= 0 || empty($productos)) {
    echo json_encode(['status' => 'error', 'msg' => 'Datos incompletos - cuenta_id: ' . $cuenta_id . ', productos: ' . count($productos)]);
    exit;
}

// Obtener id_mesa
$resultMesa = $mysqli->query("SELECT id_mesa FROM cuentas WHERE id = $cuenta_id LIMIT 1");
if (!$resultMesa) {
    echo json_encode(['status' => 'error', 'msg' => 'Error al obtener mesa: ' . $mysqli->error]);
    exit;
}

$id_mesa = null;
if ($row = $resultMesa->fetch_assoc()) {
    $id_mesa = $row['id_mesa'];
}

// Generar número de venta único
do {
    $no_venta = rand(10000, 99999);
    $checkStmt = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM ventas WHERE no_venta = ?");
    if (!$checkStmt) {
        echo json_encode(['status' => 'error', 'msg' => 'Error en prepare check: ' . $mysqli->error]);
        exit;
    }
    $checkStmt->bind_param("i", $no_venta);
    $checkStmt->execute();
    $resCheck = $checkStmt->get_result();
    $rowCheck = $resCheck->fetch_assoc();
    $checkStmt->close();
} while ($rowCheck['cnt'] > 0);

// Preparar el INSERT
$sql = "INSERT INTO ventas (
    nombre, size, tipo, categoria, forma_pago,
    precio, no_venta, mesa, fecha_venta,
    observaciones, descuento, pago_con, pago_efectivo, 
    pago_tarjeta, propina, cambio
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)";

$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    echo json_encode(['status' => 'error', 'msg' => 'Error en prepare INSERT: ' . $mysqli->error]);
    exit;
}

$success = true;
$errorMsg = '';

foreach ($productos as $prod) {
    $nombre     = $prod['nombre'] ?? '';
    $size       = $prod['size'] ?? null;
    $tipo       = $prod['tipo'] ?? null;
    $categoria  = $prod['categoria'] ?? '';
    $precio     = floatval($prod['precio'] ?? 0);
    $descuento  = floatval($prod['descuento'] ?? 0);
    $cantidad   = intval($prod['cantidad'] ?? 1);

    // Si size o tipo están vacíos, convertirlos a null
    if (empty($size)) $size = null;
    if (empty($tipo)) $tipo = null;

    for ($i = 0; $i < $cantidad; $i++) {
        // Bind parameters - 16 parámetros total
        $bind_result = $stmt->bind_param(
            'sssssdiisdddddd',
            $nombre,        // s - string
            $size,          // s - string (puede ser null)
            $tipo,          // s - string (puede ser null)
            $categoria,     // s - string
            $forma_pago,    // s - string
            $precio,        // d - double
            $no_venta,      // i - integer
            $id_mesa,       // i - integer (puede ser null)
            $observaciones, // s - string
            $descuento,     // d - double
            $pago_con,      // d - double
            $pago_efectivo, // d - double
            $pago_tarjeta,  // d - double
            $propina,       // d - double
            $cambio         // d - double
        );
        
        if (!$bind_result) {
            $success = false;
            $errorMsg = 'Error en bind_param: ' . $stmt->error;
            break 2;
        }
        
        if (!$stmt->execute()) {
            $success = false;
            $errorMsg = 'Error al ejecutar INSERT: ' . $stmt->error;
            break 2;
        }
    }
}

$stmt->close();

if (!$success) {
    echo json_encode(['status' => 'error', 'msg' => $errorMsg]);
    exit;
}

// Eliminar productos pagados de la cuenta
$idsPagados = array_map(function ($p) {
    return intval($p['id_linea'] ?? 0);
}, $productos);

$idsPagados = array_filter($idsPagados);
if (!empty($idsPagados)) {
    $idsString = implode(',', $idsPagados);
    $deleteResult = $mysqli->query("DELETE FROM cuentas_productos WHERE id IN ($idsString)");
    if (!$deleteResult) {
        echo json_encode(['status' => 'error', 'msg' => 'Error al eliminar productos de cuenta: ' . $mysqli->error]);
        exit;
    }
}

// Verificar si quedan productos en la cuenta
$check = $mysqli->prepare("SELECT COUNT(*) AS total FROM cuentas_productos WHERE id_cuenta = ?");
if (!$check) {
    echo json_encode(['status' => 'error', 'msg' => 'Error en prepare COUNT: ' . $mysqli->error]);
    exit;
}

$check->bind_param("i", $cuenta_id);
$check->execute();
$res = $check->get_result();
$row = $res->fetch_assoc();
$check->close();

if ($row['total'] == 0) {
    // Cerrar la cuenta
    $updateCuenta = $mysqli->query("UPDATE cuentas SET estado = 'pagada', fecha_cierre = NOW() WHERE id = $cuenta_id");
    if (!$updateCuenta) {
        echo json_encode(['status' => 'error', 'msg' => 'Error al cerrar cuenta: ' . $mysqli->error]);
        exit;
    }
    
    // Liberar la mesa
    if ($id_mesa !== null) {
        $updateMesa = $mysqli->query("UPDATE mesas SET estado = 1 WHERE id = $id_mesa");
        if (!$updateMesa) {
            echo json_encode(['status' => 'error', 'msg' => 'Error al liberar mesa: ' . $mysqli->error]);
            exit;
        }
    }
}

echo json_encode(['status' => 'ok', 'no_venta' => $no_venta]);