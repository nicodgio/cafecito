<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

require_once __DIR__ . '/../conn/conn.php';

$id           = intval($_POST['id'] ?? 0);
$nombre       = trim($_POST['nombre'] ?? '');
$size         = trim($_POST['size'] ?? '') ?: null;
$tipo         = trim($_POST['tipo'] ?? '') ?: null;
$categoria_id = $_POST['categoria'] ?? null;
$precio       = $_POST['precio'] ?? '';
$activo       = isset($_POST['activo']) ? 1 : 0;

// Si el tipo viene del campo nuevo tipo, usarlo
if (isset($_POST['new_tipo']) && !empty(trim($_POST['new_tipo']))) {
    $tipo = trim($_POST['new_tipo']);
}

// Validaciones
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de producto inválido']);
    exit;
}

if (empty($nombre)) {
    echo json_encode(['success' => false, 'message' => 'El nombre es requerido']);
    exit;
}

if (empty($precio) || !is_numeric($precio)) {
    echo json_encode(['success' => false, 'message' => 'El precio es requerido y debe ser numérico']);
    exit;
}

if (empty($categoria_id)) {
    echo json_encode(['success' => false, 'message' => 'Debe seleccionar una categoría']);
    exit;
}

// Actualizar el producto
$stmt = $mysqli->prepare("
    UPDATE `productos`
    SET `nombre` = ?, 
        `size` = ?, 
        `tipo` = ?, 
        `categoria` = ?, 
        `precio` = ?, 
        `activo` = ?
    WHERE `id` = ?
");

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Error en la preparación de la consulta']);
    exit;
}

$stmt->bind_param(
    'sssidii',
    $nombre,
    $size,
    $tipo,
    $categoria_id,
    $precio,
    $activo,
    $id
);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'message' => 'Producto actualizado exitosamente'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar el producto: ' . $stmt->error]);
}

$stmt->close();
$mysqli->close();