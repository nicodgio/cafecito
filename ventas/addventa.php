<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('America/Mexico_City');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../ventas.php');
    exit;
}

require_once __DIR__ . '/../conn/conn.php';

/**
 * Redondea hacia arriba al siguiente .0 o .5
 */
function ceilHalf($x) {
    return ceil($x * 2) / 2;
}

/**
 * Redondea al .0 o .5 más cercano
 */
function roundHalf($x) {
    $ip = floor($x);
    $f  = $x - $ip;
    if ($f < 0.25) {
        return $ip;
    } elseif ($f < 0.75) {
        return $ip + 0.5;
    } else {
        return $ip + 1;
    }
}

// Recoger datos
$ids          = explode(',', $_POST['ids']);
$nombres      = explode(',', $_POST['nombres']);
$sizes        = explode(',', $_POST['sizes']);
$tipos        = explode(',', $_POST['tipos']);
$categorias   = explode(',', $_POST['categorias']);
$precios      = explode(',', $_POST['precios']);
$forma_pago   = $_POST['forma_pago'];
$pago_cliente = $_POST['pago_cliente'] ?: null;

// Obtener tipo de cambio
$rowDolar   = $mysqli->query("SELECT dolar_hoy FROM admin LIMIT 1")->fetch_assoc();
$dolarHoy   = floatval($rowDolar['dolar_hoy']);

// Generar no_venta
$rowMax     = $mysqli->query("SELECT MAX(no_venta) AS maxv FROM ventas")->fetch_assoc();
$no_venta   = ($rowMax['maxv'] ?? 0) + 1;
$fecha      = date('Y-m-d H:i:s');

// Preparar INSERT
$sql = "
  INSERT INTO ventas
    (nombre, size, tipo, categoria, forma_pago, precio, no_venta, mesa, fecha_venta)
  VALUES (?, ?, ?, ?, ?, ?, ?, NULL, ?)
";
$stmt = $mysqli->prepare($sql);
if (! $stmt) {
    die('Error en prepare: ' . $mysqli->error);
}

$totalPesos   = 0.0;
$totalDolares = 0.0;

// Insertar cada producto
foreach ($ids as $i => $_) {
    $n  = $nombres[$i];
    $s  = $sizes[$i]      ?: null;
    $t  = $tipos[$i]      ?: null;
    $c  = $categorias[$i];
    $p  = floatval($precios[$i]);

    if ($forma_pago === 'DOLARES') {
        // convertir cada precio a USD con ceilHalf
        $usd           = ceilHalf($p / $dolarHoy);
        $precioInsert  = $usd;
        $totalDolares += $usd;
    } else {
        $precioInsert = $p;
        $totalPesos  += $p;
    }

    // s x5, d=double, i=int, s=string
    $stmt->bind_param(
        'sssssdis',
        $n,
        $s,
        $t,
        $c,
        $forma_pago,
        $precioInsert,
        $no_venta,
        $fecha
    );
    if (! $stmt->execute()) {
        die('Error en execute: ' . $stmt->error);
    }
}

// Calcular cambio
if (($forma_pago === 'EFECTIVO' || $forma_pago === 'DOLARES') && $pago_cliente !== null) {
    if ($forma_pago === 'EFECTIVO') {
        $total  = $totalPesos;
        $cambio = roundHalf(floatval($pago_cliente) - $total);
        $moneda = 'MXN';
    } else { // DÓLARES
        $totalUSD   = $totalDolares;
        $diffUSD    = floatval($pago_cliente) - $totalUSD;
        // convertir a MXN y redondear al .0/.5 más cercano
        $cambio     = roundHalf($diffUSD * $dolarHoy);
        $moneda     = 'MXN';
    }

    // Mostrar modal con cambio
    echo <<<HTML
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <title>Cambio</title>
</head>
<body>
  <div class="modal fade show d-block" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Venta Registrada</h5>
      </div>
      <div class="modal-body">
        <p>Método: <strong>{$forma_pago}</strong></p>
HTML;
    if ($forma_pago === 'EFECTIVO') {
        echo "<p>Pago recibido: \$<strong>{$pago_cliente}</strong></p>";
        echo "<p>Total: \$<strong>{$totalPesos}</strong></p>";
    } else {
        echo "<p>Pago recibido (USD): \$<strong>{$pago_cliente}</strong></p>";
        echo "<p>Total (USD): \$<strong>{$totalUSD}</strong></p>";
        echo "<p>Tipo de cambio: <strong>{$dolarHoy}</strong></p>";
    }
    echo <<<HTML
        <p>Cambio ({$moneda}): \$<strong>{$cambio}</strong></p>
      </div>
      <div class="modal-footer">
        <a href="../ventas.php" class="btn btn-primary">Cerrar</a>
      </div>
    </div></div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
HTML;
    exit;
}

header('Location: ../ventas.php');
exit;
