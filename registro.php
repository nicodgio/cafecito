<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
date_default_timezone_set('America/Mexico_City');
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
  header('Location: index.php');
  exit();
}

require_once 'conn/conn.php';

// Obtener el valor actual del dólar
$valorDolar = 0;
$sqlDolar = "SELECT dolar_hoy FROM admin ORDER BY id DESC LIMIT 1";
if ($resDolar = $mysqli->query($sqlDolar)) {
  if ($rowDolar = $resDolar->fetch_assoc()) {
    $valorDolar = floatval($rowDolar['dolar_hoy']);
  }
  $resDolar->free();
}

// Procesar actualización del dólar (siempre sobre id = 1)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_dolar'])) {
  $nuevoDolar = floatval($_POST['nuevo_dolar']);
  $stmt = $mysqli->prepare("
        UPDATE admin
           SET dolar_hoy = ?, fecha = NOW()
         WHERE id = 1
    ");
  if (!$stmt) {
    die("Error en prepare(): " . $mysqli->error);
  }
  $stmt->bind_param("d", $nuevoDolar);
  $stmt->execute();
  $stmt->close();

  header('Location: registro.php');
  exit;
}

// Verificar si la caja está abierta hoy
$cajaAbiertaHoy = false;
$sqlCheck = "SELECT id FROM registro WHERE detalle = 'inicio de caja' AND DATE(fecha) = CURDATE() LIMIT 1";
if ($resCheck = $mysqli->query($sqlCheck)) {
  if ($resCheck->num_rows > 0) {
    $cajaAbiertaHoy = true;
  }
  $resCheck->free();
}

// Procesar apertura de caja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['abrir_monto'])) {
  $monto = floatval($_POST['abrir_monto']);
  $detalle = 'inicio de caja';
  $stmt = $mysqli->prepare("INSERT INTO registro (detalle, efectivo, tarjeta, dolares, mercado_pago, fecha) VALUES (?, ?, NULL, NULL, NULL, NOW())");
  $stmt->bind_param("sd", $detalle, $monto);
  $stmt->execute();
  $stmt->close();
  header('Location: registro.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['trans_monto'], $_POST['trans_detalle'], $_POST['trans_tipo'])) {
  $monto = floatval($_POST['trans_monto']);
  $detalle = trim($_POST['trans_detalle']);
  $tipo = $_POST['trans_tipo'];
  $ef = null;
  $tar = null;
  $dol = null;
  $mp = null;

  if ($tipo === 'EFECTIVO') {
    $ef = $monto;
  } elseif ($tipo === 'TARJETA') {
    $tar = $monto;
  } elseif ($tipo === 'DOLARES') {
    $dol = $monto;
  } elseif ($tipo === 'MERCADO_PAGO') {
    $mp = $monto;
  }

  // Primero necesitas agregar la columna mercado_pago a la tabla registro si no existe
  $stmt = $mysqli->prepare("INSERT INTO registro (detalle, efectivo, tarjeta, dolares, mercado_pago, fecha) VALUES (?, ?, ?, ?, ?, NOW())");
  $stmt->bind_param("sdddd", $detalle, $ef, $tar, $dol, $mp);
  $stmt->execute();
  $stmt->close();
  header('Location: registro.php');
  exit;
}

// Procesar cierre de caja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cerrar_caja'])) {
  // Usar la misma lógica de cálculo agrupado
  $sqlVentasAgrupadas = "SELECT 
        no_venta,
        forma_pago,
        SUM(precio - COALESCE(descuento, 0)) as total_ticket,
        MAX(pago_efectivo) as pago_efectivo,
        MAX(pago_tarjeta) as pago_tarjeta,
        MAX(cambio) as cambio
    FROM ventas 
    WHERE DATE(fecha_venta) = CURDATE() 
    GROUP BY no_venta, forma_pago";

  $efectivo_ventas = 0;
  $tarjeta_ventas = 0;
  $mercado_pago_ventas = 0;
  $dolares_ventas = 0;

  if ($resVentas = $mysqli->query($sqlVentasAgrupadas)) {
    while ($venta = $resVentas->fetch_assoc()) {
      switch ($venta['forma_pago']) {
        case 'EFECTIVO':
          $efectivo_ventas += floatval($venta['total_ticket']);
          break;
        case 'TARJETA':
          $tarjeta_ventas += floatval($venta['total_ticket']);
          break;
        case 'MERCADO_PAGO':
          $mercado_pago_ventas += floatval($venta['total_ticket']);
          break;
        case 'DOLARES':
          $dolares_ventas += floatval($venta['total_ticket']);
          $efectivo_ventas -= floatval($venta['cambio']);
          break;
        case 'DIVIDIDO':
          $efectivo_ventas += floatval($venta['pago_efectivo']);
          $tarjeta_ventas += floatval($venta['pago_tarjeta']);
          break;
      }
    }
    $resVentas->free();
  }

  $sqlCheckCierre = "SELECT id FROM registro WHERE detalle = 'cierre de caja' AND DATE(fecha) = CURDATE() LIMIT 1";
  $resCheckCierre = $mysqli->query($sqlCheckCierre);
  if ($resCheckCierre->num_rows > 0) {
    $row = $resCheckCierre->fetch_assoc();
    $id = intval($row['id']);
    $stmt = $mysqli->prepare("UPDATE registro SET efectivo = ?, tarjeta = ?, dolares = ?, mercado_pago = ?, fecha = NOW() WHERE id = ?");
    $stmt->bind_param("ddddi", $efectivo_ventas, $tarjeta_ventas, $dolares_ventas, $mercado_pago_ventas, $id);
    $stmt->execute();
    $stmt->close();
  } else {
    $detalle = 'cierre de caja';
    $stmt = $mysqli->prepare("INSERT INTO registro (detalle, efectivo, tarjeta, dolares, mercado_pago, fecha) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("sdddd", $detalle, $efectivo_ventas, $tarjeta_ventas, $dolares_ventas, $mercado_pago_ventas);
    $stmt->execute();
    $stmt->close();
  }
  $resCheckCierre->free();
  header('Location: registro.php');
  exit;
}

// Procesar gasto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gasto_monto'], $_POST['gasto_detalle'], $_POST['gasto_tipo'])) {
  $monto = floatval($_POST['gasto_monto']);
  $detalle = trim($_POST['gasto_detalle']);
  $tipo = $_POST['gasto_tipo'];
  $ef = null;
  $tar = null;
  $dol = null;
  $mp = null;

  if ($tipo === 'EFECTIVO') {
    $ef = $monto;
  } elseif ($tipo === 'TARJETA') {
    $tar = $monto;
  } elseif ($tipo === 'DOLARES') {
    $dol = $monto;
  } elseif ($tipo === 'MERCADO_PAGO') {
    $mp = $monto;
  }

  // Primero necesitas agregar la columna mercado_pago a la tabla salidas si no existe
  $stmt = $mysqli->prepare("INSERT INTO salidas (detalle, efectivo, tarjeta, dolares, mercado_pago, fecha) VALUES (?, ?, ?, ?, ?, NOW())");
  $stmt->bind_param("sdddd", $detalle, $ef, $tar, $dol, $mp);
  $stmt->execute();
  $stmt->close();
  header('Location: registro.php');
  exit;
}

// Obtener registros del día actual
$registros = [];
$sqlR = "SELECT detalle, efectivo, tarjeta, mercado_pago, dolares 
         FROM registro 
         WHERE detalle != 'cierre de caja' 
           AND DATE(fecha) = CURDATE() 
         ORDER BY id ASC";
if ($resR = $mysqli->query($sqlR)) {
  while ($rowR = $resR->fetch_assoc()) {
    $registros[] = $rowR;
  }
  $resR->free();
}

// Calcular sumas de registros
$sum_reg_ef = 0;
$sum_reg_tar = 0;
$sum_reg_mp = 0;
$sum_reg_dol = 0;
foreach ($registros as $r) {
  $sum_reg_ef += floatval($r['efectivo']);
  $sum_reg_tar += floatval($r['tarjeta']);
  $sum_reg_mp += floatval($r['mercado_pago']);
  $sum_reg_dol += floatval($r['dolares']);
}

// Calcular ventas agrupadas por no_venta para evitar duplicados
$sqlVentasAgrupadas = "SELECT 
    no_venta,
    forma_pago,
    SUM(precio - COALESCE(descuento, 0)) as total_ticket,
    MAX(pago_efectivo) as pago_efectivo,
    MAX(pago_tarjeta) as pago_tarjeta,
    MAX(cambio) as cambio
FROM ventas 
WHERE DATE(fecha_venta) = CURDATE() 
GROUP BY no_venta, forma_pago";

$efectivo_ventas = 0;
$tarjeta_ventas = 0;
$mercado_pago_ventas = 0;
$dolares_ventas = 0;

if ($resVentas = $mysqli->query($sqlVentasAgrupadas)) {
  while ($venta = $resVentas->fetch_assoc()) {
    switch ($venta['forma_pago']) {
      case 'EFECTIVO':
        $efectivo_ventas += floatval($venta['total_ticket']);
        break;
      case 'TARJETA':
        $tarjeta_ventas += floatval($venta['total_ticket']);
        break;
      case 'MERCADO_PAGO':
        $mercado_pago_ventas += floatval($venta['total_ticket']);
        break;
      case 'DOLARES':
        $dolares_ventas += floatval($venta['total_ticket']);
        // Restar el cambio del efectivo
        $efectivo_ventas -= floatval($venta['cambio']);
        break;
      case 'DIVIDIDO':
        $efectivo_ventas += floatval($venta['pago_efectivo']);
        $tarjeta_ventas += floatval($venta['pago_tarjeta']);
        break;
    }
  }
  $resVentas->free();
}

// Calcular totales
$total_ef = $sum_reg_ef + $efectivo_ventas;
$total_tar = $sum_reg_tar + $tarjeta_ventas;
$total_mp = $sum_reg_mp + $mercado_pago_ventas;
$total_dol = $sum_reg_dol + $dolares_ventas;

// Obtener salidas del día actual
$salidas = [];
$sqlS = "SELECT detalle, efectivo, tarjeta, mercado_pago, dolares 
         FROM salidas 
         WHERE DATE(fecha) = CURDATE() 
         ORDER BY id ASC";
if ($resS = $mysqli->query($sqlS)) {
  while ($rowS = $resS->fetch_assoc()) {
    $salidas[] = $rowS;
  }
  $resS->free();
}

// Calcular sumas de salidas
$sum_sal_ef = 0;
$sum_sal_tar = 0;
$sum_sal_mp = 0;
$sum_sal_dol = 0;
foreach ($salidas as $s) {
  $sum_sal_ef += floatval($s['efectivo']);
  $sum_sal_tar += floatval($s['tarjeta']);
  $sum_sal_mp += floatval($s['mercado_pago']);
  $sum_sal_dol += floatval($s['dolares']);
}

// Obtener propinas separadas por método de pago (solo tarjeta y mercado pago)
$propinas_tarjeta = 0;
$propinas_mercado_pago = 0;

$sqlPropTar = "SELECT no_venta, MAX(propina) AS propina FROM ventas WHERE forma_pago IN ('TARJETA', 'DIVIDIDO') AND DATE(fecha_venta) = CURDATE() GROUP BY no_venta";
if ($resPropTar = $mysqli->query($sqlPropTar)) {
  while ($rowPropTar = $resPropTar->fetch_assoc()) {
    $propinas_tarjeta += floatval($rowPropTar['propina'] ?? 0);
  }
  $resPropTar->free();
}

$sqlPropMP = "SELECT no_venta, MAX(propina) AS propina FROM ventas WHERE forma_pago = 'MERCADO_PAGO' AND DATE(fecha_venta) = CURDATE() GROUP BY no_venta";
if ($resPropMP = $mysqli->query($sqlPropMP)) {
  while ($rowPropMP = $resPropMP->fetch_assoc()) {
    $propinas_mercado_pago += floatval($rowPropMP['propina'] ?? 0);
  }
  $resPropMP->free();
}

$total_propinas = $propinas_tarjeta + $propinas_mercado_pago;

// Calcular balance incluyendo propinas
$bal_ef = $total_ef - $sum_sal_ef;
$bal_tar = $total_tar - $sum_sal_tar + $propinas_tarjeta;
$bal_mp = $total_mp + $propinas_mercado_pago;
$bal_dol = $total_dol - $sum_sal_dol;
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registro - Cafecito PV</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      --color-bg: #f3f7f5;
      --color-card-bg: #ffffff;
      --color-primary: #2f4f4f;
      --color-secondary: #a8d5ba;
      --color-accent: #c49e6c;
      --color-text-dark: #2b2b2b;
      --color-text-light: #ffffff;
      --border-radius: 8px;
      --shadow-color: rgba(0, 0, 0, 0.05);
    }

    body {
      background: var(--color-bg);
      color: var(--color-text-dark);
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .navbar {
      background-color: var(--color-primary) !important;
      box-shadow: 0 2px 4px var(--shadow-color);
    }

    .navbar-brand {
      font-size: 1.5rem;
      font-weight: 600;
    }

    .main-container {
      background: var(--color-card-bg);
      border-radius: var(--border-radius);
      box-shadow: 0 2px 8px var(--shadow-color);
      padding: 2rem;
      margin: 2rem auto;
    }

    .btn-primary {
      background-color: var(--color-primary);
      border-color: var(--color-primary);
      font-weight: 600;
      border-radius: var(--border-radius);
    }

    .btn-primary:hover {
      background-color: #253d3d;
      border-color: #253d3d;
    }

    .btn-secondary {
      background-color: #6c757d;
      border-color: #6c757d;
      border-radius: var(--border-radius);
    }

    .btn-secondary-custom {
      background-color: var(--color-secondary);
      color: var(--color-text-dark);
      border: none;
      font-weight: 600;
      border-radius: var(--border-radius);
    }

    .btn-secondary-custom:hover {
      background-color: #8fc9a3;
      color: var(--color-text-dark);
    }

    .btn-regresar {
      background-color: var(--color-accent);
      color: var(--color-text-light);
      border: none;
      font-weight: 600;
      border-radius: var(--border-radius);
    }

    .btn-regresar:hover {
      background-color: #b08d5f;
      color: var(--color-text-light);
    }

    .table {
      border-radius: var(--border-radius);
      overflow: hidden;
      box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.05);
    }

    .table thead {
      background-color: var(--color-primary);
      color: var(--color-text-light);
    }

    .table-striped tbody tr:nth-of-type(odd) {
      background-color: rgba(168, 213, 186, 0.1);
    }

    .modal-content {
      border-radius: var(--border-radius);
      border: none;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }

    .modal-header {
      background-color: var(--color-primary);
      color: var(--color-text-light);
      border-bottom: none;
      border-radius: var(--border-radius) var(--border-radius) 0 0;
    }

    .modal-header .btn-close {
      filter: brightness(0) invert(1);
    }

    .form-label {
      font-weight: 600;
      color: var(--color-primary);
    }

    .form-control,
    .form-select {
      border-radius: var(--border-radius);
      border: 1px solid #dee2e6;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: var(--color-secondary);
      box-shadow: 0 0 0 0.2rem rgba(168, 213, 186, 0.25);
    }

    h2,
    h5 {
      color: var(--color-primary);
      font-weight: 600;
    }

    .header-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .card {
      background: var(--color-card-bg);
      border-radius: var(--border-radius);
      box-shadow: 0 2px 8px var(--shadow-color);
      border: none;
      margin-bottom: 2rem;
    }

    .card-title {
      color: var(--color-primary);
      font-weight: 600;
      margin-bottom: 1rem;
    }

    .balance-table {
      background-color: rgba(168, 213, 186, 0.1);
    }

    .balance-table thead {
      background-color: var(--color-secondary);
      color: var(--color-text-dark);
    }

    .dolar-info {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      background-color: rgba(168, 213, 186, 0.2);
      padding: 0.5rem 1rem;
      border-radius: var(--border-radius);
      font-weight: 600;
    }

    .dolar-info .btn {
      padding: 0.25rem 0.5rem;
      font-size: 0.875rem;
    }

    .propinas-info {
      background-color: rgba(196, 158, 108, 0.2);
      padding: 0.75rem 1rem;
      border-radius: var(--border-radius);
      font-weight: 600;
      color: var(--color-primary);
      margin-top: 1rem;
      text-align: center;
    }
  </style>
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="#">☕ Cafecito PV</a>
      <div class="ms-auto">
        <span class="text-light me-3">Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
        <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
      </div>
    </div>
  </nav>

  <div class="container">
    <div class="main-container">
      <div class="header-actions">
        <h2 class="mb-0">Registro de Caja - <?php echo date('d/m/Y'); ?></h2>
        <div class="dolar-info">
          <span>Dólar: $<?php echo number_format($valorDolar, 2); ?></span>
          <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalDolar">
            Actualizar
          </button>
        </div>
        <div>
          <a href="dashboard.php" class="btn btn-regresar me-2">
            ← Regresar al menú
          </a>
          <?php if (!$cajaAbiertaHoy): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAbrirCaja">
              Abrir caja
            </button>
          <?php else: ?>
            <button type="button" class="btn btn-secondary-custom me-2" data-bs-toggle="modal"
              data-bs-target="#modalTransIngreso">
              Transacción de ingresos
            </button>
            <button type="button" class="btn btn-secondary-custom me-2" data-bs-toggle="modal"
              data-bs-target="#modalGasto">
              Transacción de gastos
            </button>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCerrarCaja">
              Cerrar caja
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Tabla de Ingresos -->
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Detalle de Ingresos</h5>
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Detalle</th>
                  <th class="text-end">Efectivo</th>
                  <th class="text-end">Tarjeta</th>
                  <th class="text-end">Mercado Pago</th>
                  <th class="text-end">Dólares</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($registros as $reg): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($reg['detalle']); ?></td>
                    <td class="text-end">
                      <?php echo is_null($reg['efectivo']) ? '-' : '$' . number_format(floatval($reg['efectivo']), 2); ?>
                    </td>
                    <td class="text-end">
                      <?php echo is_null($reg['tarjeta']) ? '-' : '$' . number_format(floatval($reg['tarjeta']), 2); ?>
                    </td>
                    <td class="text-end">
                      <?php echo is_null($reg['mercado_pago']) ? '-' : '$' . number_format(floatval($reg['mercado_pago']), 2); ?>
                    </td>
                    <td class="text-end">
                      <?php echo is_null($reg['dolares']) ? '-' : '$' . number_format(floatval($reg['dolares']), 2); ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <tr>
                  <td><strong>Ventas del día</strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($efectivo_ventas, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($tarjeta_ventas, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($mercado_pago_ventas, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($dolares_ventas, 2); ?></strong></td>
                </tr>
                <tr class="table-primary">
                  <td><strong>Total Ingresos</strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($total_ef, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($total_tar, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($total_mp, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($total_dol, 2); ?></strong></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Tabla de Gastos -->
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Detalle de Gastos</h5>
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Detalle</th>
                  <th class="text-end">Efectivo</th>
                  <th class="text-end">Tarjeta</th>
                  <th class="text-end">Mercado Pago</th>
                  <th class="text-end">Dólares</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($salidas)): ?>
                  <tr>
                    <td colspan="5" class="text-center text-muted">No hay gastos registrados hoy</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($salidas as $sal): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($sal['detalle']); ?></td>
                      <td class="text-end">
                        <?php echo is_null($sal['efectivo']) ? '-' : '$' . number_format(floatval($sal['efectivo']), 2); ?>
                      </td>
                      <td class="text-end">
                        <?php echo is_null($sal['tarjeta']) ? '-' : '$' . number_format(floatval($sal['tarjeta']), 2); ?>
                      </td>
                      <td class="text-end">
                        <?php echo is_null($sal['mercado_pago']) ? '-' : '$' . number_format(floatval($sal['mercado_pago']), 2); ?>
                      </td>
                      <td class="text-end">
                        <?php echo is_null($sal['dolares']) ? '-' : '$' . number_format(floatval($sal['dolares']), 2); ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
                <tr class="table-danger">
                  <td><strong>Total Gastos</strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($sum_sal_ef, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($sum_sal_tar, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($sum_sal_mp, 2); ?></strong></td>
                  <td class="text-end"><strong>$<?php echo number_format($sum_sal_dol, 2); ?></strong></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Balance en Caja -->
      <div class="card">
        <div class="card-body">
          <h5 class="card-title text-center">Balance en Caja</h5>
          <div class="table-responsive">
            <table class="table balance-table">
              <thead>
                <tr>
                  <th class="text-center">Efectivo</th>
                  <th class="text-center">Tarjeta</th>
                  <th class="text-center">Mercado Pago</th>
                  <th class="text-center">Dólares</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td class="text-center fs-5"><strong>$<?php echo number_format($bal_ef, 2); ?></strong></td>
                  <td class="text-center fs-5"><strong>$<?php echo number_format($bal_tar, 2); ?></strong></td>
                  <td class="text-center fs-5"><strong>$<?php echo number_format($bal_mp, 2); ?></strong></td>
                  <td class="text-center fs-5"><strong>$<?php echo number_format($bal_dol, 2); ?></strong></td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="propinas-info">
            <div class="mb-2"><strong>Propinas del día:</strong></div>
            <div class="d-flex justify-content-around">
              <div>Tarjeta: $<?php echo number_format($propinas_tarjeta, 2); ?></div>
              <div>Mercado Pago: $<?php echo number_format($propinas_mercado_pago, 2); ?></div>
            </div>
            <div class="mt-2"><strong>Total: $<?php echo number_format($total_propinas, 2); ?></strong></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Actualizar Dólar -->
  <div class="modal fade" id="modalDolar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="POST" action="">
          <div class="modal-header">
            <h5 class="modal-title">Actualizar Valor del Dólar</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label for="nuevo_dolar" class="form-label">Nuevo valor del dólar ($):</label>
              <input type="number" step="0.01" min="0" class="form-control" id="nuevo_dolar" name="nuevo_dolar"
                value="<?php echo $valorDolar; ?>" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Actualizar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Abrir Caja -->
  <div class="modal fade" id="modalAbrirCaja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="POST" action="">
          <div class="modal-header">
            <h5 class="modal-title">Apertura de Caja</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label for="abrir_monto" class="form-label">Monto de Apertura ($):</label>
              <input type="number" step="0.01" min="0" class="form-control" id="abrir_monto" name="abrir_monto"
                required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Confirmar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Cerrar Caja -->
  <div class="modal fade" id="modalCerrarCaja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="POST" action="">
          <div class="modal-header">
            <h5 class="modal-title">Confirmar Cierre de Caja</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <p>¿Estás seguro que deseas cerrar la caja?</p>
            <p class="text-muted">Se registrarán los totales de ventas del día.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" name="cerrar_caja" class="btn btn-primary">Confirmar Cierre</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalTransIngreso" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="POST" action="">
          <div class="modal-header">
            <h5 class="modal-title">Registrar Ingreso Extra</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label for="trans_detalle" class="form-label">Detalle:</label>
              <input type="text" class="form-control" id="trans_detalle" name="trans_detalle" required>
            </div>
            <div class="mb-3">
              <label for="trans_monto" class="form-label">Monto ($):</label>
              <input type="number" step="0.01" min="0" class="form-control" id="trans_monto" name="trans_monto"
                required>
            </div>
            <div class="mb-3">
              <label for="trans_tipo" class="form-label">Tipo de pago:</label>
              <select class="form-select" id="trans_tipo" name="trans_tipo" required>
                <option value="EFECTIVO">EFECTIVO</option>
                <option value="TARJETA">TARJETA</option>
                <option value="MERCADO_PAGO">MERCADO PAGO</option>
                <option value="DOLARES">DÓLARES</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Registrar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Gasto -->
  <div class="modal fade" id="modalGasto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="POST" action="">
          <div class="modal-header">
            <h5 class="modal-title">Registrar Gasto</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label for="gasto_detalle" class="form-label">Detalle:</label>
              <input type="text" class="form-control" id="gasto_detalle" name="gasto_detalle" required>
            </div>
            <div class="mb-3">
              <label for="gasto_monto" class="form-label">Monto ($):</label>
              <input type="number" step="0.01" min="0" class="form-control" id="gasto_monto" name="gasto_monto"
                required>
            </div>
            <div class="mb-3">
              <label for="gasto_tipo" class="form-label">Tipo de pago:</label>
              <select class="form-select" id="gasto_tipo" name="gasto_tipo" required>
                <option value="EFECTIVO">EFECTIVO</option>
                <option value="TARJETA">TARJETA</option>
                <option value="MERCADO_PAGO">MERCADO PAGO</option>
                <option value="DOLARES">DÓLARES</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Registrar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>