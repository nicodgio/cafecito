<?php
require_once 'conn/conn.php';
$mysqli->set_charset("utf8");

$no_venta = intval($_GET['no_venta'] ?? 0);
if ($no_venta <= 0) {
    die("Ticket inválido");
}

// Obtener productos de la venta
$stmt = $mysqli->prepare("SELECT * FROM ventas WHERE no_venta = ?");
$stmt->bind_param("i", $no_venta);
$stmt->execute();
$result = $stmt->get_result();

$productos = [];
$total = 0;
$datosVenta = null;
while ($row = $result->fetch_assoc()) {
    $productos[] = $row;
    $total += $row['precio'];
    $datosVenta = $row;
}

if (!$datosVenta) {
    die("Venta no encontrada.");
}

$fecha    = date('d/m/Y', strtotime($datosVenta['fecha_venta']));
$hora     = date('h:i a',   strtotime($datosVenta['fecha_venta']));
$mesa     = htmlspecialchars($datosVenta['mesa'], ENT_QUOTES, 'UTF-8');
$pago_con = $datosVenta['pago_con'];
$cambio   = $datosVenta['cambio'];
$obs      = $datosVenta['observaciones'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Ticket</title>
  <style>
    /* Papel térmico de 58mm sin márgenes */
    @page {
      size: 58mm auto;
      margin: 0;
    }
    html, body {
      width: 58mm;
      margin: 0;
      padding: 0;
      font-family: monospace;
      font-size: 12px;
      line-height: 1;
    }
    .center { text-align: center; }
    .producto { display: flex; justify-content: space-between; }
    .totales { margin-top: 5px; }
    p, div, span, strong { margin: 0; padding: 0; }

    /* Forzar corte justo después del pie */
    @media print {
      .end { page-break-after: always; }
    }
  </style>
</head>
<body onload="window.print();">
  <div class="center">
    <div>===========================</div>
    <strong>TICKET</strong><br>
    <div>===========================</div>
    <p>
      CAFECITTO<br>
      Blvd. Fco. Medina Ascencio<br>
      Plaza Marina, Local E-28<br>
      Puerto Vallarta, Jalisco<br>
      RFC: CEMM9403196C1<br>
      Tel: 322-221-3266<br>
      WhatsApp: 322-137-2902
    </p>
  </div>

  <div>===========================</div>
  <div>
    Fecha: <?= $fecha ?><br>
    Hora:  <?= $hora ?><br>
    No. Mesa: <?= $mesa ?><br>
    No. Ticket: <?= $no_venta ?>
  </div>

  <div>===========================</div>
  <?php foreach ($productos as $p): ?>
    <div class="producto">
      <span>1 <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
      <span>$<?= number_format($p['precio'], 2) ?></span>
    </div>
  <?php endforeach; ?>

  <div>===========================</div>
  <div class="totales">
    <div class="producto"><span>Total:</span><span>$<?= number_format($total, 2) ?></span></div>
    <div class="producto"><span>Pago con:</span><span>$<?= number_format($pago_con, 2) ?></span></div>
    <div class="producto"><span>Cambio:</span><span>$<?= number_format($cambio, 2) ?></span></div>
  </div>

  <?php if (!empty($obs)): ?>
    <div>===========================</div>
    <p><strong>Nota:</strong> <?= htmlspecialchars($obs, ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>

  <div>===========================</div>
  <div class="center end">
    <p>Propinas no incluidas<br>The tips are not included</p>
    <strong>¡GRACIAS!</strong>
  </div>
</body>
</html>
