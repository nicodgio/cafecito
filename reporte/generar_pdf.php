<?php
// Suprimir warnings de funciones deprecadas durante la generación del PDF
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', 0);

try {
    session_start();
    
    // Verificar archivos
    if (!file_exists('../vendor/vendor/autoload.php')) {
        throw new Exception('No existe vendor/vendor/autoload.php');
    }
    if (!file_exists('../conn/conn.php')) {
        throw new Exception('No existe conn/conn.php');
    }
    
    require_once('../vendor/vendor/autoload.php');
    require_once('../conn/conn.php');
    
    if (!class_exists('FPDF')) {
        throw new Exception('Clase FPDF no encontrada después de cargar autoload');
    }
    
    if (!isset($mysqli)) {
        throw new Exception('Variable $mysqli no definida después de cargar conn.php');
    }
    
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        throw new Exception('Usuario no autenticado');
    }
    
    // Clase extendida de FPDF para mejorar el diseño
    class PDF extends FPDF {
        function Header() {
            // Logo o título principal con mejor diseño
            $this->SetFillColor(47, 79, 79); // color-primary
            $this->Rect(0, 0, 216, 30, 'F');
            
            $this->SetY(5);
            $this->SetFont('Arial', 'B', 20);
            $this->SetTextColor(255, 255, 255);
            $this->Cell(0, 10, 'CAFECITO PV', 0, 1, 'C');
            
            $this->SetFont('Arial', '', 14);
            $this->Cell(0, 8, 'REPORTE DE VENTAS', 0, 1, 'C');
            
            $this->SetY(35);
        }
        
        function Footer() {
            $this->SetY(-15);
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(128, 128, 128);
            $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
        }
        
        function SectionTitle($title) {
            $this->SetFillColor(168, 213, 186); // color-secondary
            $this->SetTextColor(43, 43, 43); // color-text-dark
            $this->SetFont('Arial', 'B', 13);
            $this->Cell(0, 10, mb_convert_encoding($title, 'ISO-8859-1', 'UTF-8'), 0, 1, 'L', true);
            $this->Ln(2);
        }
        
        function TableHeader($headers, $widths) {
            $this->SetFillColor(47, 79, 79); // color-primary
            $this->SetTextColor(255, 255, 255); // color-text-light
            $this->SetFont('Arial', 'B', 10);
            
            for($i = 0; $i < count($headers); $i++) {
                $this->Cell($widths[$i], 8, mb_convert_encoding($headers[$i], 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
            }
            $this->Ln();
        }
        
        function ColoredTable($header, $data, $widths, $aligns, $totals = null) {
            $this->TableHeader($header, $widths);
            
            $this->SetFillColor(243, 247, 245); // color-bg alternado
            $this->SetTextColor(43, 43, 43);
            $this->SetFont('Arial', '', 9);
            
            $fill = false;
            foreach($data as $row) {
                for($i = 0; $i < count($row); $i++) {
                    $this->Cell($widths[$i], 6, $row[$i], 'LR', 0, $aligns[$i], $fill);
                }
                $this->Ln();
                $fill = !$fill;
            }
            
            // Línea de cierre
            $this->Cell(array_sum($widths), 0, '', 'T');
            
            // Si hay totales
            if($totals) {
                $this->Ln();
                $this->SetFont('Arial', 'B', 10);
                $this->SetFillColor(196, 158, 108); // color-accent
                $this->SetTextColor(255, 255, 255);
                
                for($i = 0; $i < count($totals); $i++) {
                    $this->Cell($widths[$i], 7, $totals[$i], 1, 0, $aligns[$i], true);
                }
                $this->Ln();
            }
        }
    }
    
    $fecha_inicio = $_POST['fecha_inicio'] ?? date('Y-m-d');
    $fecha_fin = $_POST['fecha_fin'] ?? date('Y-m-d');
    $es_un_dia = ($fecha_inicio == $fecha_fin);
    
    // Calcular ventas agrupadas para evitar duplicados
    $sqlVentasAgrupadas = "SELECT 
        no_venta,
        forma_pago,
        SUM(precio - COALESCE(descuento, 0)) as total_ticket,
        MAX(pago_efectivo) as pago_efectivo,
        MAX(pago_tarjeta) as pago_tarjeta,
        MAX(cambio) as cambio,
        MIN(fecha_venta) as fecha_venta
    FROM ventas 
    WHERE DATE(fecha_venta) BETWEEN ? AND ?
    GROUP BY no_venta, forma_pago
    ORDER BY fecha_venta ASC, no_venta ASC";

    $stmt = $mysqli->prepare($sqlVentasAgrupadas);
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $stmt->execute();
    $result = $stmt->get_result();

    $tickets = [];
    $total_efectivo = 0;
    $total_tarjeta = 0;
    $total_mercado_pago = 0;
    $total_dolares = 0;

    while ($venta = $result->fetch_assoc()) {
        $no_venta = $venta['no_venta'];
        
        if (!isset($tickets[$no_venta])) {
            $tickets[$no_venta] = [
                'productos' => [],
                'forma_pago' => $venta['forma_pago'],
                'fecha_venta' => $venta['fecha_venta'],
                'total' => 0
            ];
        }
        
        switch($venta['forma_pago']) {
            case 'EFECTIVO':
                $total_efectivo += floatval($venta['total_ticket']);
                break;
            case 'TARJETA':
                $total_tarjeta += floatval($venta['total_ticket']);
                break;
            case 'MERCADO_PAGO':
                $total_mercado_pago += floatval($venta['total_ticket']);
                break;
            case 'DOLARES':
                $total_dolares += floatval($venta['total_ticket']);
                $total_efectivo -= floatval($venta['cambio']);
                break;
            case 'DIVIDIDO':
                $total_efectivo += floatval($venta['pago_efectivo']);
                $total_tarjeta += floatval($venta['pago_tarjeta']);
                break;
        }
        
        $tickets[$no_venta]['total'] = floatval($venta['total_ticket']);
    }
    $stmt->close();
    
    // Ahora obtener todos los productos para el detalle
    $sql = "SELECT 
        no_venta,
        nombre,
        size,
        precio,
        descuento
    FROM ventas
    WHERE DATE(fecha_venta) BETWEEN ? AND ?
    ORDER BY fecha_venta ASC, no_venta ASC";
    
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $no_venta = $row['no_venta'];
        $precio_producto = $row['precio'] - ($row['descuento'] ?? 0);
        
        if (isset($tickets[$no_venta])) {
            $tickets[$no_venta]['productos'][] = [
                'nombre' => $row['nombre'],
                'size' => $row['size'],
                'precio' => $precio_producto
            ];
        }
    }
    $stmt->close();
    
    // Si es un solo día, obtener registros y salidas
    $registros = [];
    $salidas = [];
    $total_reg_ef = 0;
    $total_reg_tar = 0;
    $total_reg_mp = 0;
    $total_reg_dol = 0;
    $total_sal_ef = 0;
    $total_sal_tar = 0;
    $total_sal_mp = 0;
    $total_sal_dol = 0;
    
    if ($es_un_dia) {
        // Obtener registros del día (excluyendo cierre de caja para no duplicar)
        $sql_registros = "SELECT detalle, efectivo, tarjeta, mercado_pago, dolares 
                          FROM registro 
                          WHERE DATE(fecha) = ?
                          AND detalle != 'cierre de caja'
                          ORDER BY id ASC";
        $stmt = $mysqli->prepare($sql_registros);
        $stmt->bind_param("s", $fecha_inicio);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $registros[] = $row;
            $total_reg_ef += floatval($row['efectivo'] ?? 0);
            $total_reg_tar += floatval($row['tarjeta'] ?? 0);
            $total_reg_mp += floatval($row['mercado_pago'] ?? 0);
            $total_reg_dol += floatval($row['dolares'] ?? 0);
        }
        $stmt->close();
        
        // Obtener salidas del día
        $sql_salidas = "SELECT detalle, efectivo, tarjeta, mercado_pago, dolares 
                        FROM salidas 
                        WHERE DATE(fecha) = ?
                        ORDER BY id ASC";
        $stmt = $mysqli->prepare($sql_salidas);
        $stmt->bind_param("s", $fecha_inicio);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $salidas[] = $row;
            $total_sal_ef += floatval($row['efectivo'] ?? 0);
            $total_sal_tar += floatval($row['tarjeta'] ?? 0);
            $total_sal_mp += floatval($row['mercado_pago'] ?? 0);
            $total_sal_dol += floatval($row['dolares'] ?? 0);
        }
        $stmt->close();
    }
    
    $mysqli->close();
    
    // Crear PDF
    $pdf = new PDF('P', 'mm', 'Letter');
    $pdf->AliasNbPages();
    $pdf->SetAutoPageBreak(true, 20);
    
    // Primera página - Solo para reportes de un día con entradas/salidas
    if ($es_un_dia && (count($registros) > 0 || count($salidas) > 0)) {
        $pdf->AddPage();
        
        // Fecha centrada con estilo
        $pdf->SetFont('Arial', '', 12);
        $pdf->SetTextColor(47, 79, 79);
        $fecha_texto = date('d/m/Y', strtotime($fecha_inicio));
        $pdf->Cell(0, 10, $fecha_texto, 0, 1, 'C');
        $pdf->Ln(5);
        
        // Sección de Entradas (sin incluir ventas)
        if (count($registros) > 0) {
            $pdf->SectionTitle('ENTRADAS');
            
            $data = [];
            foreach ($registros as $reg) {
                $data[] = [
                    mb_convert_encoding($reg['detalle'], 'ISO-8859-1', 'UTF-8'),
                    $reg['efectivo'] ? '$' . number_format($reg['efectivo'], 2) : '-',
                    $reg['tarjeta'] ? '$' . number_format($reg['tarjeta'], 2) : '-',
                    $reg['mercado_pago'] ? '$' . number_format($reg['mercado_pago'], 2) : '-',
                    $reg['dolares'] ? '$' . number_format($reg['dolares'], 2) : '-'
                ];
            }
            
            // Agregar fila de ventas
            $data[] = [
                'Ventas del dia',
                '$' . number_format($total_efectivo, 2),
                '$' . number_format($total_tarjeta, 2),
                '$' . number_format($total_mercado_pago, 2),
                '$' . number_format($total_dolares, 2)
            ];
            
            $total_entradas_ef = $total_reg_ef + $total_efectivo;
            $total_entradas_tar = $total_reg_tar + $total_tarjeta;
            $total_entradas_mp = $total_reg_mp + $total_mercado_pago;
            $total_entradas_dol = $total_reg_dol + $total_dolares;
            
            $totals = [
                'TOTAL ENTRADAS',
                '$' . number_format($total_entradas_ef, 2),
                '$' . number_format($total_entradas_tar, 2),
                '$' . number_format($total_entradas_mp, 2),
                '$' . number_format($total_entradas_dol, 2)
            ];
            
            $pdf->ColoredTable(
                ['Detalle', 'Efectivo', 'Tarjeta', 'Mercado Pago', 'Dolares'],
                $data,
                [70, 28, 28, 28, 28],
                ['L', 'R', 'R', 'R', 'R'],
                $totals
            );
            
            $pdf->Ln(10);
        }
        
        // Sección de Salidas
        if (count($salidas) > 0) {
            $pdf->SectionTitle('SALIDAS');
            
            $data = [];
            foreach ($salidas as $sal) {
                $data[] = [
                    mb_convert_encoding($sal['detalle'], 'ISO-8859-1', 'UTF-8'),
                    $sal['efectivo'] ? '$' . number_format($sal['efectivo'], 2) : '-',
                    $sal['tarjeta'] ? '$' . number_format($sal['tarjeta'], 2) : '-',
                    $sal['mercado_pago'] ? '$' . number_format($sal['mercado_pago'], 2) : '-',
                    $sal['dolares'] ? '$' . number_format($sal['dolares'], 2) : '-'
                ];
            }
            
            $totals = [
                'TOTAL SALIDAS',
                '$' . number_format($total_sal_ef, 2),
                '$' . number_format($total_sal_tar, 2),
                '$' . number_format($total_sal_mp, 2),
                '$' . number_format($total_sal_dol, 2)
            ];
            
            $pdf->ColoredTable(
                ['Detalle', 'Efectivo', 'Tarjeta', 'Mercado Pago', 'Dolares'],
                $data,
                [70, 28, 28, 28, 28],
                ['L', 'R', 'R', 'R', 'R'],
                $totals
            );
            
            $pdf->Ln(10);
        }
        
        // Balance General del Día
        $pdf->SectionTitle('BALANCE GENERAL DEL DIA');
        
        $balance_ef = $total_entradas_ef - $total_sal_ef;
        $balance_tar = $total_entradas_tar - $total_sal_tar;
        $balance_mp = $total_entradas_mp - $total_sal_mp;
        $balance_dol = $total_entradas_dol - $total_sal_dol;
        
        // Tabla de resumen del balance
        $balance_data = [
            ['Total Entradas', '$' . number_format($total_entradas_ef, 2), '$' . number_format($total_entradas_tar, 2), '$' . number_format($total_entradas_mp, 2), '$' . number_format($total_entradas_dol, 2)],
            ['(-) Total Salidas', '$' . number_format($total_sal_ef, 2), '$' . number_format($total_sal_tar, 2), '$' . number_format($total_sal_mp, 2), '$' . number_format($total_sal_dol, 2)]
        ];
        
        $pdf->ColoredTable(
            ['Concepto', 'Efectivo', 'Tarjeta', 'Mercado Pago', 'Dolares'],
            $balance_data,
            [70, 28, 28, 28, 28],
            ['L', 'R', 'R', 'R', 'R']
        );
        
        // Balance final con estilo destacado
        $pdf->Ln(5);
        $pdf->SetFillColor(47, 79, 79);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(70, 10, 'BALANCE EN CAJA', 1, 0, 'C', true);
        $pdf->Cell(28, 10, '$' . number_format($balance_ef, 2), 1, 0, 'C', true);
        $pdf->Cell(28, 10, '$' . number_format($balance_tar, 2), 1, 0, 'C', true);
        $pdf->Cell(28, 10, '$' . number_format($balance_mp, 2), 1, 0, 'C', true);
        $pdf->Cell(28, 10, '$' . number_format($balance_dol, 2), 1, 1, 'C', true);
    }
    
    // Nueva página para ventas
    $pdf->AddPage();
    
    // Fecha (para cuando no es un solo día o no hay página anterior)
    if (!$es_un_dia || (count($registros) == 0 && count($salidas) == 0)) {
        $pdf->SetFont('Arial', '', 12);
        $pdf->SetTextColor(47, 79, 79);
        $fecha_texto = ($fecha_inicio == $fecha_fin) 
            ? date('d/m/Y', strtotime($fecha_inicio))
            : date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin));
        $pdf->Cell(0, 10, $fecha_texto, 0, 1, 'C');
        $pdf->Ln(5);
    }
    
    // Detalle de Ventas
    $pdf->SectionTitle('DETALLE DE VENTAS');
    
    // Preparar datos para la tabla de ventas
    $ventas_data = [];
    $contador = 1;
    
    foreach ($tickets as $no_venta => $ticket) {
        if (empty($ticket['productos'])) continue;
        
        $num_productos = count($ticket['productos']);
        $hora = date('H:i', strtotime($ticket['fecha_venta']));
        
        // Primera fila del ticket
        $primer_producto = $ticket['productos'][0];
        $nombre_producto = mb_convert_encoding($primer_producto['nombre'], 'ISO-8859-1', 'UTF-8');
        if ($primer_producto['size']) {
            $nombre_producto .= ' ' . $primer_producto['size'];
        }
        
        if ($num_productos == 1) {
            // Un solo producto
            $ventas_data[] = [
                $contador,
                $nombre_producto,
                '$' . number_format($primer_producto['precio'], 2),
                '$' . number_format($ticket['total'], 2),
                $ticket['forma_pago'],
                $hora
            ];
        } else {
            // Múltiples productos - primera línea
            $ventas_data[] = [
                $contador,
                $nombre_producto,
                '$' . number_format($primer_producto['precio'], 2),
                '',
                '',
                ''
            ];
            
            // Productos intermedios
            for ($i = 1; $i < $num_productos - 1; $i++) {
                $producto = $ticket['productos'][$i];
                $nombre_producto = mb_convert_encoding($producto['nombre'], 'ISO-8859-1', 'UTF-8');
                if ($producto['size']) {
                    $nombre_producto .= ' ' . $producto['size'];
                }
                
                $ventas_data[] = [
                    '',
                    '  ' . $nombre_producto,
                    '$' . number_format($producto['precio'], 2),
                    '',
                    '',
                    ''
                ];
            }
            
            // Último producto con totales
            $ultimo = $ticket['productos'][$num_productos - 1];
            $nombre_producto = mb_convert_encoding($ultimo['nombre'], 'ISO-8859-1', 'UTF-8');
            if ($ultimo['size']) {
                $nombre_producto .= ' ' . $ultimo['size'];
            }
            
            $ventas_data[] = [
                '',
                '  ' . $nombre_producto,
                '$' . number_format($ultimo['precio'], 2),
                '$' . number_format($ticket['total'], 2),
                $ticket['forma_pago'],
                $hora
            ];
        }
        
        $contador++;
    }
    
    // Mostrar tabla de ventas
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(47, 79, 79);
    $pdf->SetTextColor(255, 255, 255);
    
    $headers = ['No.', 'PRODUCTO', 'PRECIO', 'TOTAL', 'PAGO', 'HORA'];
    $widths = [15, 80, 25, 25, 25, 25];
    
    for($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($widths[$i], 8, $headers[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Contenido de la tabla
    $pdf->SetTextColor(43, 43, 43);
    $pdf->SetFont('Arial', '', 9);
    $fill = false;
    $pdf->SetFillColor(243, 247, 245);
    
    foreach($ventas_data as $row) {
        $pdf->Cell(15, 6, $row[0], 'LR', 0, 'C', $fill);
        $pdf->Cell(80, 6, $row[1], 'LR', 0, 'L', $fill);
        $pdf->Cell(25, 6, $row[2], 'LR', 0, 'R', $fill);
        $pdf->Cell(25, 6, $row[3], 'LR', 0, 'R', $fill);
        $pdf->Cell(25, 6, $row[4], 'LR', 0, 'C', $fill);
        $pdf->Cell(25, 6, $row[5], 'LR', 0, 'C', $fill);
        $pdf->Ln();
        
        // Alternar color solo cuando hay número de ticket
        if ($row[0] != '') {
            $fill = !$fill;
        }
    }
    
    // Línea de cierre
    $pdf->Cell(195, 0, '', 'T');
    
    // Resumen de Ventas
    $pdf->Ln(15);
    $pdf->SectionTitle('RESUMEN DE VENTAS');
    
    // Cuadro de resumen con mejor diseño
    $pdf->SetFillColor(168, 213, 186);
    $pdf->SetTextColor(43, 43, 43);
    $pdf->SetFont('Arial', 'B', 11);
    
    $y_start = $pdf->GetY();
    
    // Marco decorativo
    $pdf->SetDrawColor(47, 79, 79);
    $pdf->SetLineWidth(0.5);
    $pdf->Rect(45, $y_start, 120, 45, 'D');
    $pdf->SetLineWidth(0.2);
    
    $pdf->SetXY(50, $y_start + 5);
    $pdf->Cell(60, 8, 'EFECTIVO:', 0, 0, 'L');
    $pdf->Cell(45, 8, '$' . number_format($total_efectivo, 2), 0, 1, 'R');
    
    $pdf->SetX(50);
    $pdf->Cell(60, 8, 'TARJETA:', 0, 0, 'L');
    $pdf->Cell(45, 8, '$' . number_format($total_tarjeta, 2), 0, 1, 'R');
    
    $pdf->SetX(50);
    $pdf->Cell(60, 8, 'MERCADO PAGO:', 0, 0, 'L');
    $pdf->Cell(45, 8, '$' . number_format($total_mercado_pago, 2), 0, 1, 'R');
    
    $pdf->SetX(50);
    $pdf->Cell(60, 8, 'DOLARES:', 0, 0, 'L');
    $pdf->Cell(45, 8, '$' . number_format($total_dolares, 2), 0, 1, 'R');
    
    // Total general
    $pdf->SetDrawColor(196, 158, 108);
    $pdf->SetFillColor(196, 158, 108);
    $pdf->Rect(45, $y_start + 45, 120, 10, 'DF');
    
    $pdf->SetXY(50, $y_start + 47);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 12);
    $total_general = $total_efectivo + $total_tarjeta + $total_mercado_pago + $total_dolares;
    $pdf->Cell(60, 6, 'TOTAL GENERAL:', 0, 0, 'L');
    $pdf->Cell(45, 6, '$' . number_format($total_general, 2), 0, 0, 'R');
    
    // Salida
    $pdf->Output('D', 'reporte_ventas_' . date('Y-m-d') . '.pdf');
    
} catch (Exception $e) {
    echo "<pre>";
    echo "ERROR DETECTADO:\n";
    echo $e->getMessage() . "\n\n";
    echo "Archivo: " . $e->getFile() . "\n";
    echo "Línea: " . $e->getLine() . "\n\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString();
    echo "</pre>";
}