<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json; charset=UTF-8');

require_once 'conn/conn.php';
$mysqli->set_charset("utf8");

// Obtener productos
$sqlProductos = "
  SELECT 
    p.id,
    c.categoria AS nombre_categoria, 
    p.nombre, 
    p.precio, 
    p.tipo,
    p.size
  FROM productos p
  INNER JOIN categorias c ON c.id = p.categoria
  WHERE p.activo = 1
  ORDER BY c.categoria, p.nombre
";

$resultProductos = $mysqli->query($sqlProductos);
$data = [];

while ($row = $resultProductos->fetch_assoc()) {
  $categoria = strtoupper($row['nombre_categoria']);
  if (!isset($data['productos'][$categoria])) {
    $data['productos'][$categoria] = [];
  }

  $data['productos'][$categoria][] = [
    'id'        => intval($row['id']),
    'nombre'    => $row['nombre'],
    'precio'    => floatval($row['precio']),
    'size'      => $row['size'],
    'tipo'      => $row['tipo'],
    'categoria' => $categoria // aquí enviamos la categoría correctamente
  ];
}

// Obtener adicionales
$sqlAdicionales = "
  SELECT 
    id, nombre, tipo, precio 
  FROM adicionales
  ORDER BY tipo, nombre
";

$resultAdicionales = $mysqli->query($sqlAdicionales);
$data['adicionales'] = [];

while ($row = $resultAdicionales->fetch_assoc()) {
  $tipo = strtoupper($row['tipo']);
  if (!isset($data['adicionales'][$tipo])) {
    $data['adicionales'][$tipo] = [];
  }
  $data['adicionales'][$tipo][] = [
    'id'     => intval($row['id']),
    'nombre' => $row['nombre'],
    'precio' => floatval($row['precio'])
  ];
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);
?>
