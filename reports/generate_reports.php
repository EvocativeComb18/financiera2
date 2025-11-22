<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../fpdf/fpdf.php');

// Parámetros desde CLI
$options = getopt("", ["start:", "end:"]);
$startDate = $options['start'] ?? date('Y-m-01');
$endDate = $options['end'] ?? date('Y-m-t');

try {
    // Consulta ajustada al esquema real
    $sql = "
        SELECT 
            p.id AS id_prestamo,
            c.nombre_completo AS cliente,
            p.monto AS monto_solicitado,
            p.monto_autorizado,
            p.estado AS estado_prestamo,
            p.fecha_solicitud
        FROM prestamos p
        JOIN clientes c ON p.cliente_id = c.id
        WHERE DATE(p.fecha_solicitud) BETWEEN :start AND :end
        ORDER BY p.fecha_solicitud DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':start' => $startDate,
        ':end' => $endDate
    ]);

    $prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$prestamos) {
        echo "⚠️ No hay préstamos registrados entre $startDate y $endDate.\n";
        exit;
    }

    // Generar PDF con FPDF
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, utf8_decode("Reporte de Préstamos ($startDate a $endDate)"), 0, 1, 'C');
    $pdf->Ln(10);

    // Encabezados
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(20, 10, 'ID', 1);
    $pdf->Cell(60, 10, 'Cliente', 1);
    $pdf->Cell(30, 10, 'Monto', 1);
    $pdf->Cell(40, 10, 'Autorizado', 1);
    $pdf->Cell(40, 10, 'Estado', 1);
    $pdf->Ln();

    // Datos
    $pdf->SetFont('Arial', '', 11);
    foreach ($prestamos as $p) {
        $pdf->Cell(20, 10, $p['id_prestamo'], 1);
        $pdf->Cell(60, 10, utf8_decode($p['cliente']), 1);
        $pdf->Cell(30, 10, '$' . number_format($p['monto_solicitado'], 2), 1);
        $pdf->Cell(40, 10, '$' . number_format($p['monto_autorizado'] ?? 0, 2), 1);
        $pdf->Cell(40, 10, utf8_decode($p['estado_prestamo']), 1);
        $pdf->Ln();
    }

    // Guardar en /reports/output/
    $outputDir = __DIR__ . '/output';
    if (!is_dir($outputDir)) {
        mkdir($outputDir, 0777, true);
    }

    $filePath = $outputDir . '/reporte_prestamos_' . date('Ymd_His') . '.pdf';
    $pdf->Output('F', $filePath);

    echo "✅ Reporte generado correctamente: $filePath\n";

} catch (PDOException $e) {
    echo "❌ Error SQL: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Error general: " . $e->getMessage() . "\n";
}
?>
