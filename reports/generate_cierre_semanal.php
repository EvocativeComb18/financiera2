<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../fpdf/fpdf.php');

function fixUTF($txt) {
    return mb_convert_encoding($txt, 'ISO-8859-1', 'UTF-8');
}

// =======================
// VALIDAR PARÁMETROS
// =======================
if (!isset($_GET['usuario']) || !isset($_GET['semana']) || !isset($_GET['year'])) {
    die("Faltan parámetros: usuario, semana, year");
}

$usuario = $_GET['usuario'];
$semana  = intval($_GET['semana']);
$year    = intval($_GET['year']);

// =======================
// OBTENER ID DEL USUARIO
// =======================
$sql_user = "SELECT id FROM usuarios WHERE usuario = :u LIMIT 1";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->execute([':u' => $usuario]);
$row = $stmt_user->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    die("❌ El usuario '$usuario' no existe.");
}

$cobrador = intval($row['id']);  // 👈 AHORA SÍ TENEMOS EL ID REAL


// =======================
// OBTENER PAGOS
// =======================
$sql = "SELECT p.monto, p.tipo_pago, p.fecha_pago, c.nombre_completo
        FROM pagos p
        INNER JOIN clientes c ON p.pagare_id = c.id
        WHERE p.registrado_por = :c
        AND p.semana = :s
        AND p.year = :y";

$stmt = $conn->prepare($sql);
$stmt->execute([
    ':c' => $cobrador,
    ':s' => $semana,
    ':y' => $year
]);

$pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$pagos) {
    die("⚠️ No hay pagos registrados en esa semana.");
}


// =======================
// CALCULAR TOTAL Y COMISIÓN
// =======================
$total = array_sum(array_column($pagos, 'monto'));

if ($total >= 5000)      $porcentaje = 0.30;
else if ($total >= 3000) $porcentaje = 0.20;
else if ($total >= 1000) $porcentaje = 0.10;
else                     $porcentaje = 0.0;

$comision = $total * $porcentaje;


// =======================
// GUARDAR EN DB
// =======================
$sql2 = "INSERT INTO cierre_semanal
(cobrador_id, semana, year, total_cobrado, comision)
VALUES (:c, :s, :y, :t, :com)";

$stmt2 = $conn->prepare($sql2);
$stmt2->execute([
    ':c' => $cobrador,
    ':s' => $semana,
    ':y' => $year,
    ':t' => $total,
    ':com' => $comision
]);


// =======================
// GENERAR PDF (DESCARGA DIRECTA)
// =======================
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);

$pdf->Cell(0, 10, fixUTF("Cierre Semanal - Usuario: $usuario"), 0, 1, "C");
$pdf->Ln(5);

$pdf->SetFont('Arial', '', 12);
$pdf->Cell(0, 8, "Semana: $semana - $year", 0, 1);
$pdf->Cell(0, 8, "Total cobrado: $" . number_format($total, 2), 0, 1);
$pdf->Cell(
    0,
    8,
    "Comisión (" . ($porcentaje * 100) . "%): $" . number_format($comision, 2),
    0,
    1
);

$pdf->Ln(10);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(60, 8, "Cliente", 1);
$pdf->Cell(40, 8, "Fecha pago", 1);
$pdf->Cell(40, 8, "Tipo pago", 1);
$pdf->Cell(40, 8, "Monto", 1);
$pdf->Ln();

$pdf->SetFont('Arial', '', 10);
foreach ($pagos as $p) {
    $pdf->Cell(60, 8, fixUTF($p['nombre_completo']), 1);
    $pdf->Cell(40, 8, $p['fecha_pago'], 1);
    $pdf->Cell(40, 8, ucfirst($p['tipo_pago']), 1);
    $pdf->Cell(40, 8, "$" . number_format($p['monto'], 2), 1);
    $pdf->Ln();
}

// 👉 Descarga directa sin guardar en disco
$pdf->Output("D", "cierre_{$usuario}_{$semana}_{$year}.pdf");
exit;


