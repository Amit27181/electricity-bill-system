<?php
// download_bill.php — Generate and download PDF
require_once 'config.php';
require_once 'db_connect.php';
require_once 'send_email.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: view_bills.php'); exit; }

$stmt = $pdo->prepare('
    SELECT b.*, c.name, c.meter_number, c.address, c.mobile, c.email, c.connection_type,
           mr.previous_reading, mr.current_reading, mr.units, mr.reading_date
    FROM bills b
    JOIN customers c ON c.id = b.customer_id
    JOIN meter_readings mr ON mr.id = b.reading_id
    WHERE b.id = ?
');
$stmt->execute([$id]);
$bill = $stmt->fetch();

if (!$bill) {
    die('Bill not found.');
}

// Check if Dompdf is available
$dompdf_autoload = __DIR__ . '/vendor/dompdf/autoload.inc.php';

if (file_exists($dompdf_autoload)) {
    require_once $dompdf_autoload;

    $dompdf = new Dompdf\Dompdf();
    $options = $dompdf->getOptions();
    $options->setDefaultFont('DejaVu Sans');
    $dompdf->setOptions($options);

    $html = getBillHTML($bill);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $filename = 'Electricity_Bill_' . $bill['bill_number'] . '.pdf';
    $dompdf->stream($filename, ['Attachment' => true]);

} else {
    // Dompdf not installed — redirect to print page
    setFlash('error', 'PDF library (Dompdf) not installed. Please install via Composer. Redirecting to print view.');
    header('Location: print_bill.php?id=' . $id);
    exit;
}
