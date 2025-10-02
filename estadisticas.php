<?php
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

require_once 'conn/conn.php';

// Obtener el mes seleccionado (por defecto el mes actual)
$mesSeleccionado = isset($_GET['mes']) ? $_GET['mes'] : date('Y-m');
$partesFecha = explode('-', $mesSeleccionado);
$year = $partesFecha[0];
$month = $partesFecha[1];

// Obtener todos los meses disponibles con ventas
$mesesDisponibles = [];
$sql = "SELECT DISTINCT DATE_FORMAT(fecha_venta, '%Y-%m') as mes_año,
        DATE_FORMAT(fecha_venta, '%M %Y') as mes_nombre_completo,
        MONTH(fecha_venta) as mes_num,
        YEAR(fecha_venta) as año
        FROM ventas 
        ORDER BY fecha_venta DESC";
$result = $mysqli->query($sql);
while ($row = $result->fetch_assoc()) {
    $mesesDisponibles[] = $row;
}

// Obtener ventas por semana del mes seleccionado
$ventasSemanales = [];
$sql = "SELECT 
        WEEK(fecha_venta, 1) - WEEK(DATE_SUB(fecha_venta, INTERVAL DAYOFMONTH(fecha_venta) - 1 DAY), 1) + 1 as semana,
        COUNT(*) as cantidad_ventas
        FROM ventas 
        WHERE MONTH(fecha_venta) = $month 
        AND YEAR(fecha_venta) = $year
        GROUP BY semana
        ORDER BY semana";
$result = $mysqli->query($sql);

for ($i = 1; $i <= 4; $i++) {
    $ventasSemanales[$i] = 0;
}

while ($row = $result->fetch_assoc()) {
    if ($row['semana'] >= 1 && $row['semana'] <= 4) {
        $ventasSemanales[$row['semana']] = $row['cantidad_ventas'];
    }
}

// Obtener porcentajes de tipos de pago del mes seleccionado
$tiposPago = [];
$sql = "SELECT forma_pago, COUNT(*) as cantidad, 
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM ventas WHERE MONTH(fecha_venta) = $month AND YEAR(fecha_venta) = $year), 2) as porcentaje 
        FROM ventas 
        WHERE MONTH(fecha_venta) = $month AND YEAR(fecha_venta) = $year
        GROUP BY forma_pago
        ORDER BY cantidad DESC";
$result = $mysqli->query($sql);
while ($row = $result->fetch_assoc()) {
    $tiposPago[] = $row;
}

// Obtener el ID de la categoría "Adicionales"
$idCategoriaAdicionales = null;
$sql = "SELECT id FROM categorias WHERE categoria = 'Adicionales' LIMIT 1";
$result = $mysqli->query($sql);
if ($row = $result->fetch_assoc()) {
    $idCategoriaAdicionales = $row['id'];
}

// Producto más vendido del mes seleccionado (excluyendo Adicionales)
$sql = "SELECT v.nombre, v.size, COUNT(*) as veces_vendido, SUM(v.precio - COALESCE(v.descuento, 0)) as total_vendido 
        FROM ventas v
        WHERE MONTH(v.fecha_venta) = $month AND YEAR(v.fecha_venta) = $year
        AND v.nombre NOT IN (SELECT nombre FROM productos WHERE categoria = '$idCategoriaAdicionales')
        GROUP BY v.nombre, v.size 
        ORDER BY veces_vendido DESC 
        LIMIT 1";
$result = $mysqli->query($sql);
$productoMasVendido = $result->fetch_assoc();

// Adicional más vendido del mes seleccionado
$sql = "SELECT v.nombre, v.size, COUNT(*) as veces_vendido, SUM(v.precio - COALESCE(v.descuento, 0)) as total_vendido 
        FROM ventas v
        WHERE MONTH(v.fecha_venta) = $month AND YEAR(v.fecha_venta) = $year
        AND v.nombre IN (SELECT nombre FROM productos WHERE categoria = '$idCategoriaAdicionales')
        GROUP BY v.nombre, v.size 
        ORDER BY veces_vendido DESC 
        LIMIT 1";
$result = $mysqli->query($sql);
$adicionalMasVendido = $result->fetch_assoc();

// Producto menos vendido del mes seleccionado
$sql = "SELECT nombre, size, COUNT(*) as veces_vendido, SUM(precio - COALESCE(descuento, 0)) as total_vendido 
        FROM ventas 
        WHERE MONTH(fecha_venta) = $month AND YEAR(fecha_venta) = $year
        GROUP BY nombre, size 
        ORDER BY veces_vendido ASC 
        LIMIT 1";
$result = $mysqli->query($sql);
$productoMenosVendido = $result->fetch_assoc();

// Productos sin ventas por categoría (solo productos activos)
$productosSinVentas = [];

// Obtener categorías
$categorias = [];
$sql = "SELECT id, categoria FROM categorias";
$result = $mysqli->query($sql);
while ($row = $result->fetch_assoc()) {
    $categorias[$row['id']] = $row['categoria'];
}

// Obtener todos los productos activos
$sql = "SELECT p.nombre, p.categoria 
        FROM productos p 
        WHERE p.activo = 1";
$result = $mysqli->query($sql);
$todosProductos = [];
while ($row = $result->fetch_assoc()) {
    $todosProductos[] = $row;
}

// Obtener productos vendidos en el mes seleccionado
$sql = "SELECT DISTINCT nombre FROM ventas WHERE MONTH(fecha_venta) = $month AND YEAR(fecha_venta) = $year";
$result = $mysqli->query($sql);
$productosVendidos = [];
while ($row = $result->fetch_assoc()) {
    $productosVendidos[] = $row['nombre'];
}

// Filtrar productos sin ventas
foreach ($todosProductos as $producto) {
    if (!in_array($producto['nombre'], $productosVendidos)) {
        $nombreCategoria = isset($categorias[$producto['categoria']]) ? $categorias[$producto['categoria']] : 'Sin categoría';
        $productosSinVentas[$nombreCategoria][] = $producto['nombre'];
    }
}

ksort($productosSinVentas);

// Estadísticas generales del mes seleccionado
$sql = "SELECT 
        COUNT(*) as total_ventas,
        SUM(precio - COALESCE(descuento, 0)) as total_ingresos,
        AVG(precio - COALESCE(descuento, 0)) as ticket_promedio
        FROM ventas 
        WHERE MONTH(fecha_venta) = $month AND YEAR(fecha_venta) = $year";
$result = $mysqli->query($sql);
$estadisticasGenerales = $result->fetch_assoc();

// Obtener ventas por día del mes seleccionado para gráfica adicional
$ventasDiarias = [];
$sql = "SELECT DAY(fecha_venta) as dia, COUNT(*) as cantidad_ventas
        FROM ventas 
        WHERE MONTH(fecha_venta) = $month AND YEAR(fecha_venta) = $year
        GROUP BY DAY(fecha_venta)
        ORDER BY dia";
$result = $mysqli->query($sql);
while ($row = $result->fetch_assoc()) {
    $ventasDiarias[$row['dia']] = $row['cantidad_ventas'];
}

// Obtener nombre del mes seleccionado en español
$mesesEspanol = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];
$nombreMesSeleccionado = $mesesEspanol[(int)$month] . ' ' . $year;

$mysqli->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Estadísticas - Cafecito PV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --color-bg: #f8fffe;
            --color-card-bg: #ffffff;
            --color-primary: #1e3932;
            --color-secondary: #a8d5ba;
            --color-accent: #c49e6c;
            --color-success: #00754a;
            --color-text-dark: #2b2b2b;
            --color-text-light: #ffffff;
            --border-radius: 16px;
            --shadow-color: rgba(0, 0, 0, 0.08);
            --shadow-hover: rgba(0, 0, 0, 0.15);
        }

        body {
            background: linear-gradient(135deg, var(--color-bg) 0%, #e8f5f0 100%);
            color: var(--color-text-dark);
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, var(--color-primary) 0%, #2d5a4f 100%) !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 1.2rem 0;
            backdrop-filter: blur(10px);
        }

        .navbar-brand {
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .main-container {
            padding: 3rem 0;
        }

        .page-header {
            margin-bottom: 3rem;
            text-align: center;
        }

        .page-header h2 {
            color: var(--color-primary);
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            letter-spacing: -1px;
        }

        .filter-container {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: 0 6px 20px var(--shadow-color);
            margin-bottom: 3rem;
            border: 1px solid rgba(168, 213, 186, 0.2);
        }

        .filter-container h5 {
            color: var(--color-primary);
            font-weight: 600;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-select {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 0.75rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            background-color: #fafafa;
        }

        .form-select:focus {
            border-color: var(--color-secondary);
            box-shadow: 0 0 0 0.2rem rgba(168, 213, 186, 0.25);
            background-color: white;
        }

        .btn-filter {
            background: linear-gradient(135deg, var(--color-secondary) 0%, #92c5a7 100%);
            border: none;
            color: var(--color-text-dark);
            font-weight: 600;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(168, 213, 186, 0.3);
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(168, 213, 186, 0.4);
            background: linear-gradient(135deg, #92c5a7 0%, var(--color-secondary) 100%);
        }

        .stat-card {
            background: var(--color-card-bg);
            border: none;
            border-radius: var(--border-radius);
            box-shadow: 0 6px 20px var(--shadow-color);
            padding: 2.5rem;
            height: 100%;
            transition: all 0.4s ease;
            border: 1px solid rgba(168, 213, 186, 0.1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color-accent) 0%, var(--color-secondary) 100%);
        }

        .stat-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 30px var(--shadow-hover);
        }

        .stat-card h5 {
            color: var(--color-primary);
            font-weight: 600;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .stat-number {
            font-size: 2.8rem;
            font-weight: 800;
            color: var(--color-accent);
            line-height: 1;
            margin-bottom: 0.5rem;
            letter-spacing: -1px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .chart-container {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            padding: 3rem;
            box-shadow: 0 6px 20px var(--shadow-color);
            margin-bottom: 3rem;
            border: 1px solid rgba(168, 213, 186, 0.1);
        }

        .chart-container h5 {
            color: var(--color-primary);
            font-weight: 600;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.2rem;
        }

        .payment-badge {
            display: inline-block;
            padding: 0.6rem 1.2rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .payment-efectivo {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .payment-tarjeta {
            background: linear-gradient(135deg, #007bff 0%, #6610f2 100%);
            color: white;
        }

        .payment-dolares {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            color: #212529;
        }

        .payment-dividido {
            background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%);
            color: white;
        }

        .payment-mercado_pago {
            background: linear-gradient(135deg, #00b1ea 0%, #0056b3 100%);
            color: white;
        }

        .product-card {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            padding: 2.5rem;
            box-shadow: 0 6px 20px var(--shadow-color);
            text-align: center;
            height: 100%;
            transition: all 0.4s ease;
            border: 1px solid rgba(168, 213, 186, 0.1);
            position: relative;
            overflow: hidden;
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .product-card.success::before {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
        }

        .product-card.info::before {
            background: linear-gradient(90deg, #17a2b8 0%, #6f42c1 100%);
        }

        .product-card.warning::before {
            background: linear-gradient(90deg, #ffc107 0%, #fd7e14 100%);
        }

        .product-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 30px var(--shadow-hover);
        }

        .sin-ventas-card {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            padding: 2.5rem;
            box-shadow: 0 6px 20px var(--shadow-color);
            max-height: 500px;
            overflow-y: auto;
            border: 1px solid rgba(168, 213, 186, 0.1);
        }

        .progress {
            height: 14px;
            border-radius: 8px;
            background-color: #f8f9fa;
            margin-top: 0.5rem;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .progress-bar {
            border-radius: 8px;
            transition: width 0.8s ease;
            background: linear-gradient(90deg, var(--color-accent) 0%, var(--color-secondary) 100%);
        }

        .btn-secondary {
            background: linear-gradient(135deg, var(--color-secondary) 0%, #92c5a7 100%);
            border: none;
            color: var(--color-text-dark);
            font-weight: 600;
            padding: 1rem 2.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(168, 213, 186, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(168, 213, 186, 0.4);
            background: linear-gradient(135deg, #92c5a7 0%, var(--color-secondary) 100%);
        }

        .section-divider {
            margin: 4rem 0 3rem 0;
        }

        .month-indicator {
            background: linear-gradient(135deg, var(--color-primary) 0%, #2d5a4f 100%);
            color: white;
            padding: 1rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            text-align: center;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(30, 57, 50, 0.3);
        }

        @media (max-width: 768px) {
            .stat-number {
                font-size: 2.2rem;
            }
            
            .main-container {
                padding: 2rem 0;
            }
            
            .page-header h2 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-cup-hot"></i> Cafecito PV
            </a>
            <div class="ms-auto">
                <span class="text-light me-3">Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container main-container">
        <div class="page-header">
            <h2><i class="bi bi-graph-up"></i> Estadísticas de Ventas</h2>
            <p class="text-muted">Análisis detallado del desempeño del negocio</p>
        </div>

        <div class="filter-container">
            <h5><i class="bi bi-funnel"></i> Filtrar por Mes</h5>
            <form method="GET" action="" class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label for="mes" class="form-label">Seleccionar Mes</label>
                    <select name="mes" id="mes" class="form-select">
                        <?php foreach ($mesesDisponibles as $mes): ?>
                            <option value="<?php echo $mes['mes_año']; ?>" 
                                    <?php echo ($mes['mes_año'] == $mesSeleccionado) ? 'selected' : ''; ?>>
                                <?php 
                                $mesNum = $mes['mes_num'];
                                echo $mesesEspanol[$mesNum] . ' ' . $mes['año']; 
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-filter w-100">
                        <i class="bi bi-search"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>

        <div class="month-indicator">
            <i class="bi bi-calendar-month"></i> Estadísticas de <?php echo $nombreMesSeleccionado; ?>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="stat-card">
                    <h5><i class="bi bi-cart-check"></i> Total de Ventas</h5>
                    <div class="stat-number"><?php echo number_format($estadisticasGenerales['total_ventas'] ?? 0); ?></div>
                    <div class="stat-label">Transacciones realizadas</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <h5><i class="bi bi-currency-dollar"></i> Ingresos Totales</h5>
                    <div class="stat-number">$<?php echo number_format($estadisticasGenerales['total_ingresos'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total acumulado</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <h5><i class="bi bi-receipt"></i> Ticket Promedio</h5>
                    <div class="stat-number">$<?php echo number_format($estadisticasGenerales['ticket_promedio'] ?? 0, 2); ?></div>
                    <div class="stat-label">Por transacción</div>
                </div>
            </div>
        </div>

        <div class="chart-container">
            <h5><i class="bi bi-bar-chart"></i> Ventas por Semana - <?php echo $nombreMesSeleccionado; ?></h5>
            <div style="height: 350px;">
                <canvas id="ventasSemanalesChart"></canvas>
            </div>
        </div>

        <div class="section-divider"></div>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="product-card success">
                    <h5 class="text-success"><i class="bi bi-trophy"></i> Producto Más Vendido</h5>
                    <?php if ($productoMasVendido): ?>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($productoMasVendido['nombre']); ?></h4>
                        <?php if ($productoMasVendido['size']): ?>
                            <span class="badge bg-secondary mb-3"><?php echo htmlspecialchars($productoMasVendido['size']); ?></span>
                        <?php endif; ?>
                        <div class="mt-3">
                            <div class="stat-label">Vendido <?php echo $productoMasVendido['veces_vendido']; ?> veces</div>
                            <div class="stat-label">Total: $<?php echo number_format($productoMasVendido['total_vendido'], 2); ?></div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Sin datos disponibles</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="product-card info">
                    <h5 class="text-info"><i class="bi bi-star"></i> Adicional Más Vendido</h5>
                    <?php if ($adicionalMasVendido): ?>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($adicionalMasVendido['nombre']); ?></h4>
                        <?php if ($adicionalMasVendido['size']): ?>
                            <span class="badge bg-secondary mb-3"><?php echo htmlspecialchars($adicionalMasVendido['size']); ?></span>
                        <?php endif; ?>
                        <div class="mt-3">
                            <div class="stat-label">Vendido <?php echo $adicionalMasVendido['veces_vendido']; ?> veces</div>
                            <div class="stat-label">Total: $<?php echo number_format($adicionalMasVendido['total_vendido'], 2); ?></div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Sin adicionales vendidos</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="product-card warning">
                    <h5 class="text-warning"><i class="bi bi-graph-down"></i> Producto Menos Vendido</h5>
                    <?php if ($productoMenosVendido): ?>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($productoMenosVendido['nombre']); ?></h4>
                        <?php if ($productoMenosVendido['size']): ?>
                            <span class="badge bg-secondary mb-3"><?php echo htmlspecialchars($productoMenosVendido['size']); ?></span>
                        <?php endif; ?>
                        <div class="mt-3">
                            <div class="stat-label">Vendido <?php echo $productoMenosVendido['veces_vendido']; ?> veces</div>
                            <div class="stat-label">Total: $<?php echo number_format($productoMenosVendido['total_vendido'], 2); ?></div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Sin datos disponibles</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="section-divider"></div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="stat-card">
                    <h5><i class="bi bi-credit-card"></i> Formas de Pago Más Usadas</h5>
                    <?php 
                    $coloresPago = [
                        'EFECTIVO' => 'efectivo',
                        'TARJETA' => 'tarjeta',
                        'DOLARES' => 'dolares',
                        'DIVIDIDO' => 'dividido',
                        'MERCADO_PAGO' => 'mercado_pago'
                    ];
                    
                    if (!empty($tiposPago)):
                        foreach ($tiposPago as $tipo): 
                            $clasePago = $coloresPago[$tipo['forma_pago']] ?? 'secondary';
                        ?>
                            <div class="payment-stats">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="payment-badge payment-<?php echo $clasePago; ?>">
                                        <?php echo str_replace('_', ' ', $tipo['forma_pago']); ?>
                                    </span>
                                    <span>
                                        <strong><?php echo $tipo['porcentaje']; ?>%</strong>
                                        <small class="text-muted">(<?php echo $tipo['cantidad']; ?> ventas)</small>
                                    </span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?php echo $tipo['porcentaje']; ?>%;"
                                         aria-valuenow="<?php echo $tipo['porcentaje']; ?>" 
                                         aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        <?php endforeach;
                    else: ?>
                        <div class="alert alert-info" role="alert">
                            <i class="bi bi-info-circle"></i> No hay datos de ventas para este mes.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="sin-ventas-card">
                    <h5><i class="bi bi-exclamation-triangle"></i> Productos Sin Ventas</h5>
                    <?php if (empty($productosSinVentas)): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="bi bi-check-circle"></i> ¡Excelente! Todos los productos han tenido al menos una venta este mes.
                        </div>
                    <?php else: ?>
                        <?php foreach ($productosSinVentas as $categoria => $productos): ?>
                            <div class="categoria-group">
                                <h6><i class="bi bi-tag"></i> <?php echo htmlspecialchars($categoria); ?></h6>
                                <?php foreach ($productos as $producto): ?>
                                    <div class="producto-item">
                                        <i class="bi bi-dot"></i> <?php echo htmlspecialchars($producto); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Regresar al Dashboard
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const semanas = ['Semana 1', 'Semana 2', 'Semana 3', 'Semana 4'];
        const cantidadVentas = <?php echo json_encode(array_values($ventasSemanales)); ?>;

        const ctx = document.getElementById('ventasSemanalesChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: semanas,
                datasets: [{
                    label: 'Cantidad de Ventas',
                    data: cantidadVentas,
                    backgroundColor: 'rgba(30, 57, 50, 0.8)',
                    borderColor: '#1e3932',
                    borderWidth: 2,
                    borderRadius: 12,
                    borderSkipped: false,
                    barThickness: 60,
                    maxBarThickness: 80
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 15,
                        borderRadius: 12,
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                return 'Ventas: ' + context.parsed.y;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 12,
                                weight: '500'
                            },
                            callback: function(value) {
                                if (Math.floor(value) === value) {
                                    return value;
                                }
                            }
                        },
                        grid: {
                            borderDash: [5, 5],
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 13,
                                weight: '600'
                            }
                        }
                    }
                }
            }
        });

        // Auto-submit form when month changes
        document.getElementById('mes').addEventListener('change', function() {
            this.closest('form').submit();
        });
    </script>

    <style>
        .payment-stats {
            margin-bottom: 2rem;
        }

        .payment-stats:last-child {
            margin-bottom: 0;
        }

        .categoria-group {
            margin-bottom: 1.5rem;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 12px;
            border-left: 4px solid var(--color-accent);
        }

        .categoria-group h6 {
            color: var(--color-primary);
            font-weight: 600;
            margin-bottom: 0.8rem;
            font-size: 1rem;
        }

        .producto-item {
            padding: 0.6rem 1rem;
            background-color: white;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            border: 1px solid #e9ecef;
            transition: all 0.2s ease;
        }

        .producto-item:hover {
            background-color: #f0f8f0;
            border-color: var(--color-secondary);
        }

        .sin-ventas-card::-webkit-scrollbar {
            width: 8px;
        }

        .sin-ventas-card::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .sin-ventas-card::-webkit-scrollbar-thumb {
            background: var(--color-secondary);
            border-radius: 4px;
        }

        .sin-ventas-card::-webkit-scrollbar-thumb:hover {
            background: #92c5a7;
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1.2rem;
            font-weight: 500;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-info {
            background-color: rgba(23, 162, 184, 0.1);
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }
    </style>
</body>
</html>