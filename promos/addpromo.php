<?php
// promos/addpromo.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../conn/conn.php';

// Recoger datos del formulario
$promoNombre  = trim($_POST['nombre'] ?? '');
$productoIds  = $_POST['producto']       ?? [];
$precio       = isset($_POST['precio'])  ? (float) $_POST['precio'] : null;
$raw_inicio   = $_POST['hora_inicio']    ?? '';
$raw_fin      = $_POST['hora_fin']       ?? '';
$categoria    = 'PROMOS';

// Validar campos obligatorios
if (
    $promoNombre === '' ||
    empty($productoIds) ||
    $precio === null ||
    $raw_inicio === '' ||
    $raw_fin === ''
) {
    die('Error: faltan datos obligatorios.');
}

// Convertir y validar horas (debe venir en HH:MM 24h)
$dtInicio = DateTime::createFromFormat('H:i', $raw_inicio);
$dtFin    = DateTime::createFromFormat('H:i', $raw_fin);
if (!$dtInicio || !$dtFin) {
    die('Error: formato de hora inválido. Usa HH:MM (24h).');
}
$hora_inicio = $dtInicio->format('H:i');
$hora_fin    = $dtFin->format('H:i');

foreach ($productoIds as $prodId) {
    // 1) Obtener el nombre del producto
    $stmtProd = $mysqli->prepare("SELECT nombre FROM productos WHERE id = ?");
    $stmtProd->bind_param('i', $prodId);
    $stmtProd->execute();
    $stmtProd->bind_result($prodNombre);
    if (!$stmtProd->fetch()) {
        $stmtProd->close();
        continue;
    }
    $stmtProd->close();

    // 2) Insertar la promo
    $stmtIns = $mysqli->prepare("
        INSERT INTO promos
            (nombre, producto, categoria, precio, hora_inicio, hora_fin)
        VALUES
            (?,      ?,        ?,         ?,      ?,           ?)
    ");
    // ------------ AQUÍ CAMBIAMOS A 'sssdss' ------------
    $stmtIns->bind_param(
        'sssdss',
        $promoNombre,   // s
        $prodNombre,    // s
        $categoria,     // s  <-- YA NO 'i'
        $precio,        // d
        $hora_inicio,   // s
        $hora_fin       // s
    );
    $stmtIns->execute();
    if ($stmtIns->error) {
        error_log("Error al insertar promo para producto ID {$prodId}: " . $stmtIns->error);
    }
    $stmtIns->close();
}

// Volver al listado
header('Location: ../promos.php');
exit;
