<?php
header('Content-Type: application/json');
require_once 'conn/conn.php';
$mysqli->set_charset("utf8");

// Entradas
$id_mesa = isset($_GET['id_mesa']) ? intval($_GET['id_mesa']) : 0;
$nueva_mesa = isset($_GET['nueva_mesa']) ? intval($_GET['nueva_mesa']) : 0;

if ($id_mesa <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'ID de mesa inválido']);
    exit;
}

// Buscar cuenta abierta en mesa actual
$stmt = $mysqli->prepare("SELECT id FROM cuentas WHERE id_mesa = ? AND estado = 'abierta' LIMIT 1");
$stmt->bind_param("i", $id_mesa);
$stmt->execute();
$result = $stmt->get_result();
$cuenta = $result->fetch_assoc();

if (!$cuenta) {
    echo json_encode(['status' => 'ok', 'cuenta_id' => null, 'productos' => []]);
    exit;
}

$id_cuenta = $cuenta['id'];

// Si se solicitó cambio de mesa
if ($nueva_mesa > 0 && $nueva_mesa !== $id_mesa) {
    $check = $mysqli->prepare("SELECT id FROM cuentas WHERE id_mesa = ? AND estado = 'abierta' LIMIT 1");
    $check->bind_param("i", $nueva_mesa);
    $check->execute();
    $res = $check->get_result();
    if ($res->fetch_assoc()) {
        echo json_encode(['status' => 'error', 'msg' => 'La nueva mesa ya está ocupada']);
        exit;
    }

    $upd = $mysqli->prepare("UPDATE cuentas SET id_mesa = ? WHERE id = ?");
    $upd->bind_param("ii", $nueva_mesa, $id_cuenta);
    if (!$upd->execute()) {
        echo json_encode(['status' => 'error', 'msg' => 'No se pudo actualizar la mesa']);
        exit;
    }

    $id_mesa = $nueva_mesa;
}

// Obtener productos con ID de línea
$stmt = $mysqli->prepare("
    SELECT cp.id AS id_linea, cp.id_producto, cp.cantidad, cp.precio_unitario, cp.descuento,
           p.nombre, p.size, p.tipo, p.categoria
    FROM cuentas_productos cp
    JOIN productos p ON p.id = cp.id_producto
    WHERE cp.id_cuenta = ?
");
$stmt->bind_param("i", $id_cuenta);
$stmt->execute();
$result = $stmt->get_result();

$productos = [];
while ($row = $result->fetch_assoc()) {
    $productos[] = [
        'id_linea'  => intval($row['id_linea']),
        'id_producto' => intval($row['id_producto']),
        'nombre'    => $row['nombre'],
        'size'      => $row['size'],
        'tipo'      => $row['tipo'],
        'categoria' => $row['categoria'],
        'precio'    => floatval($row['precio_unitario']),
        'cantidad'  => intval($row['cantidad']),
        'descuento' => floatval($row['descuento']),
        'cortesia'  => $row['descuento'] == 100
    ];
}

echo json_encode([
    'status' => 'ok',
    'cuenta_id' => $id_cuenta,
    'productos' => $productos
]);
