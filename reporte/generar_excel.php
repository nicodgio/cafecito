<?php
require_once '../conn/conn.php';
require_once('../vendor/vendor/autoload.php');
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

$hoy = date('Y-m-d');
$start_date = isset($_GET['start_date']) && $_GET['start_date'] !== '' ? $_GET['start_date'] : $hoy;
$end_date   = isset($_GET['end_date'])   && $_GET['end_date']   !== '' ? $_GET['end_date']   : $hoy;

$sql = "SELECT `id`,`nombre`,`size`,`tipo`,`categoria`,`forma_pago`,`precio`,`no_venta`,`mesa`,`observaciones`,`descuento`,`pago_con`,`cambio`,`fecha_venta` FROM `ventas` WHERE DATE(`fecha_venta`) BETWEEN ? AND ? ORDER BY `fecha_venta` ASC";
$stmt = $mysqli->prepare($sql);
if (!$stmt) { die("Error: " . $mysqli->error); }
$stmt->bind_param('ss', $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();

$totales = ['EFECTIVO' => 0, 'TARJETA' => 0, 'DOLARES' => 0];

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$headers = ['Id','Nombre','Size','Tipo','Categoría','Forma Pago','Precio','No. Venta','Mesa','Observaciones','Descuento','Pago Con','Cambio','Fecha Venta'];
$col = 'A';
foreach ($headers as $header) {
    $sheet->setCellValue($col.'1', $header);
    $col++;
}

$rowNum = 2;
while ($row = $result->fetch_assoc()) {
    $col = 'A';
    foreach ($headers as $key => $header) {
        $field = array_keys($row)[$key];
        $sheet->setCellValue($col.$rowNum, $row[$field]);
        $col++;
    }
    $fp = strtoupper($row['forma_pago']);
    if (isset($totales[$fp])) {
        $totales[$fp] += floatval($row['precio']);
    }
    $rowNum++;
}

$rowNum += 2;
$sheet->setCellValue('A'.$rowNum, 'Método');
$sheet->setCellValue('B'.$rowNum, 'Total');
$rowNum++;
foreach ($totales as $metodo => $total) {
    $sheet->setCellValue('A'.$rowNum, $metodo);
    $sheet->setCellValue('B'.$rowNum, $total);
    $rowNum++;
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="reporte.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
