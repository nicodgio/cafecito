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

$nombre       = trim($_POST['nombre'] ?? '');
$size         = trim($_POST['size'] ?? '')       ?: null;
$tipo         = trim($_POST['tipo'] ?? '')       ?: null;
$new_categoria = trim($_POST['new_categoria'] ?? '');
$categoria_id = $_POST['categoria'] ?? null;
$precio       = $_POST['precio'] ?? '';
$activo       = isset($_POST['activo']) ? 1 : 0;

// Si el tipo viene del campo nuevo tipo, usarlo
if (isset($_POST['new_tipo']) && !empty(trim($_POST['new_tipo']))) {
    $tipo = trim($_POST['new_tipo']);
}

// Validaciones
if (empty($nombre)) {
    echo json_encode(['success' => false, 'message' => 'El nombre es requerido']);
    exit;
}

if (empty($precio) || !is_numeric($precio)) {
    echo json_encode(['success' => false, 'message' => 'El precio es requerido y debe ser numérico']);
    exit;
}

// Si se ingresó una nueva categoría, primero la insertamos
if (!empty($new_categoria)) {
    $stmt = $mysqli->prepare("INSERT INTO categorias (categoria, fecha_creacion) VALUES (?, NOW())");
    $stmt->bind_param('s', $new_categoria);
    
    if ($stmt->execute()) {
        $categoria_id = $mysqli->insert_id;
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al crear la categoría']);
        exit;
    }
    $stmt->close();
}

// Validar que tengamos un ID de categoría
if (empty($categoria_id)) {
    echo json_encode(['success' => false, 'message' => 'Debe seleccionar o crear una categoría']);
    exit;
}

// Insertar el producto con el ID de categoría
$stmt = $mysqli->prepare("
    INSERT INTO `productos`
      (`nombre`,`size`,`tipo`,`categoria`,`precio`,`activo`)
    VALUES (?,?,?,?,?,?)
");

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Error en la preparación de la consulta']);
    exit;
}

// tipos: s=string, s=string, s=string, i=integer, d=double, i=integer
$stmt->bind_param(
    'sssidi',
    $nombre,
    $size,
    $tipo,
    $categoria_id,
    $precio,
    $activo
);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'message' => 'Producto agregado exitosamente',
        'producto_id' => $mysqli->insert_id
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al insertar el producto: ' . $stmt->error]);
}

$stmt->close();
$mysqli->close();