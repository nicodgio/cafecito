<?php
require_once '../conn/conn.php';
$hoy = date('Y-m-d');
$start_date = isset($_GET['start_date']) && $_GET['start_date'] !== '' ? $_GET['start_date'] : $hoy;
$end_date = isset($_GET['end_date']) && $_GET['end_date'] !== '' ? $_GET['end_date'] : $hoy;
$sql = "SELECT `id`,`nombre`,`size`,`tipo`,`categoria`,`forma_pago`,`precio`,`no_venta`,`mesa`,`observaciones`,`descuento`,`pago_con`,`cambio`,`fecha_venta` FROM `ventas` WHERE DATE(`fecha_venta`) BETWEEN ? AND ? ORDER BY `fecha_venta` ASC";
$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    die("Error: " . $mysqli->error);
}
$stmt->bind_param('ss', $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reporte de Ventas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-4">
        <h2 class="mb-4">Reporte de Ventas</h2>
        <form method="get" action="reporte.php" class="row g-3 mb-4">
            <div class="col-auto">
                <label for="start_date" class="form-label">Fecha inicio:</label>
                <input type="date" id="start_date" name="start_date" class="form-control"
                    value="<?php echo htmlspecialchars($start_date, ENT_QUOTES); ?>">
            </div>
            <div class="col-auto">
                <label for="end_date" class="form-label">Fecha fin:</label>
                <input type="date" id="end_date" name="end_date" class="form-control"
                    value="<?php echo htmlspecialchars($end_date, ENT_QUOTES); ?>">
            </div>
            <div class="col-auto align-self-end">
                <button type="submit" class="btn btn-primary">Filtrar</button>
            </div>
            <div class="col-auto align-self-end">
                <a href="generar_excel.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>"
                    class="btn btn-success">Exportar a Excel</a>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Id</th>
                        <th>Nombre</th>
                        <th>Size</th>
                        <th>Tipo</th>
                        <th>Categoría</th>
                        <th>Forma Pago</th>
                        <th>Precio</th>
                        <th>No. Venta</th>
                        <th>Mesa</th>
                        <th>Observaciones</th>
                        <th>Descuento</th>
                        <th>Pago Con</th>
                        <th>Cambio</th>
                        <th>Fecha Venta</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['id'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['size'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['tipo'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['categoria'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['forma_pago'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['precio'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['no_venta'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['mesa'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['observaciones'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['descuento'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['pago_con'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['cambio'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['fecha_venta'], ENT_QUOTES); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($result->num_rows === 0): ?>
                        <tr>
                            <td colspan="14" class="text-center">No se encontraron registros para el rango seleccionado.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php
$stmt->close();
$mysqli->close();
?>