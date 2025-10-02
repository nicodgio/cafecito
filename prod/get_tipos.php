<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

require_once __DIR__ . '/../conn/conn.php';

$categoria_id = intval($_GET['categoria_id'] ?? 0);

if ($categoria_id <= 0) {
    echo json_encode([]);
    exit;
}

// Obtener tipos únicos de productos en esta categoría
$stmt = $mysqli->prepare("
    SELECT DISTINCT tipo 
    FROM productos 
    WHERE categoria = ? 
      AND tipo IS NOT NULL 
      AND tipo != ''
    ORDER BY tipo
");

$stmt->bind_param('i', $categoria_id);
$stmt->execute();
$result = $stmt->get_result();

$tipos = [];
while ($row = $result->fetch_assoc()) {
    $tipos[] = $row['tipo'];
}

$stmt->close();
$mysqli->close();

echo json_encode($tipos);