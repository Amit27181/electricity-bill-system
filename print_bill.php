<?php
// print_bill.php
require_once 'config.php';
require_once 'db_connect.php';
requireLogin();

// Function to convert number to words
function numberToWords($number) {
    $ones = array(
        0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen'
    );
    $tens = array(
        2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty', 6 => 'Sixty',
        7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'
    );
    $hundreds = array(
        100 => 'Hundred', 1000 => 'Thousand', 100000 => 'Lakh', 10000000 => 'Crore'
    );

    $number = (float)$number;
    $rupees = floor($number);
    $paise = round(($number - $rupees) * 100);

    $words = '';

    if ($rupees > 0) {
        $words .= convertToWords($rupees, $ones, $tens, $hundreds) . ' Rupees';
    }

    if ($paise > 0) {
        if ($words != '') $words .= ' and ';
        $words .= convertToWords($paise, $ones, $tens, $hundreds) . ' Paise';
    }

    if ($words == '') {
        $words = 'Zero Rupees';
    }

    return $words;
}

function convertToWords($num, $ones, $tens, $hundreds) {
    $words = '';
    if ($num >= 10000000) {
        $words .= convertToWords(floor($num / 10000000), $ones, $tens, $hundreds) . ' Crore ';
        $num %= 10000000;
    }
    if ($num >= 100000) {
        $words .= convertToWords(floor($num / 100000), $ones, $tens, $hundreds) . ' Lakh ';
        $num %= 100000;
    }
    if ($num >= 1000) {
        $words .= convertToWords(floor($num / 1000), $ones, $tens, $hundreds) . ' Thousand ';
        $num %= 1000;
    }
    if ($num >= 100) {
        $words .= $ones[floor($num / 100)] . ' Hundred ';
        $num %= 100;
    }
    if ($num >= 20) {
        $words .= $tens[floor($num / 10)] . ' ';
        $num %= 10;
    }
    if ($num > 0) {
        $words .= $ones[$num] . ' ';
    }
    return trim($words);
}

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

if (!$bill) { setFlash('error', 'Bill not found.'); header('Location: view_bills.php'); exit; }

$words = numberToWords((float)$bill['total_amount']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Receipt — <?= htmlspecialchars($bill['bill_number']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;600;700&family=IBM+Plex+Mono:wght@400;600&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background: #e8edf3; font-family: 'IBM Plex Sans', sans-serif; }
        .bill-wrap { max-width: 820px; margin: 20px auto; }
        .action-bar { background: white; border: 1px solid #d0dae5; border-radius: 4px; padding: 12px 16px; margin-bottom: 16px; display: flex; gap: 10px; align-items: center; }

        /* BILL RECEIPT */
        .bill-doc {
            background: white;
            border: 2px solid #0a2342;
            font-family: 'IBM Plex Sans', sans-serif;
            font-size: 13px;
            color: #000;
        }
        .bill-top-band { background: #0a2342; color: white; padding: 20px 24px 14px; }
        .bill-org-name { font-family: 'Rajdhani', sans-serif; font-size: 26px; font-weight: 700; letter-spacing: 3px; color: #e8a900; }
        .bill-org-sub { font-size: 11px; letter-spacing: 2px; color: #aabbd0; margin-top: 2px; }
        .bill-doc-title { font-family: 'Rajdhani', sans-serif; font-size: 18px; font-weight: 700; letter-spacing: 2px; color: white; margin-top: 6px; }
        .deco-bar { height: 8px; background: repeating-linear-gradient(90deg, #e8a900 0,#e8a900 20px,#0a2342 20px,#0a2342 40px); }
        .bill-meta { display: flex; justify-content: space-between; align-items: flex-start; padding: 14px 24px; background: #f0f4f8; border-bottom: 1px solid #c8d4e0; }
        .bill-meta-col { min-width: 180px; }
        .meta-label { font-size: 9px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #5a6a7a; }
        .meta-value { font-size: 13px; font-weight: 600; color: #0a2342; font-family: 'IBM Plex Mono', monospace; }
        .bill-body { padding: 0; }
        .section-header { background: #1a4480; color: white; padding: 5px 24px; font-size: 10px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0; }
        .info-cell { padding: 10px 24px; border-bottom: 1px dashed #d8e2ec; }
        .info-cell:nth-child(odd) { border-right: 1px dashed #d8e2ec; }
        .info-label { font-size: 9px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #5a6a7a; }
        .info-value { font-size: 13px; font-weight: 600; color: #000; margin-top: 1px; }
        .charge-section { padding: 14px 24px; }
        .charge-table { width: 100%; border-collapse: collapse; }
        .charge-table th { background: #f0f4f8; padding: 8px 12px; text-align: left; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; color: #5a6a7a; border-bottom: 2px solid #c8d4e0; }
        .charge-table td { padding: 7px 12px; border-bottom: 1px dashed #d8e2ec; font-size: 13px; }
        .charge-table .amt { text-align: right; font-family: 'IBM Plex Mono', monospace; }
        .total-band { background: #0a2342; color: white; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .total-label { font-family: 'Rajdhani', sans-serif; font-size: 18px; font-weight: 700; letter-spacing: 2px; color: #e8a900; }
        .total-amount { font-family: 'IBM Plex Mono', monospace; font-size: 24px; font-weight: 600; color: white; }
        .words-row { padding: 8px 24px; background: #fffbe6; border-top: 1px solid #e8d800; border-bottom: 1px solid #e8d800; font-size: 11px; font-weight: 600; font-style: italic; color: #555; }
        .slab-table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .slab-table td { padding: 4px 8px; border: 1px solid #d0dae5; }
        .slab-table th { padding: 4px 8px; background: #e8edf3; border: 1px solid #d0dae5; font-size: 10px; }
        .bill-footer { padding: 10px 24px; background: #f8f9fa; border-top: 1px solid #c8d4e0; font-size: 10px; color: #888; text-align: center; font-style: italic; }
        .bill-stamp { border: 3px solid #0a2342; border-radius: 50%; width: 80px; height: 80px; display: flex; align-items: center; justify-content: center; text-align: center; font-size: 9px; font-weight: 700; color: #0a2342; letter-spacing: 0.5px; opacity: 0.5; transform: rotate(-15deg); }

        @media print {
            body { background: white; }
            .action-bar { display: none; }
            .bill-wrap { margin: 0; max-width: 100%; }
            .bill-doc { border: 2px solid #000; }
        }
    </style>
</head>
<body>

<div class="bill-wrap no-print-header">
    <!-- Action Bar (no-print) -->
    <div class="action-bar no-print">
        <a href="view_bills.php" style="color:#1a4480;text-decoration:none;font-size:13px;">
            <i class="bi bi-arrow-left"></i> Back to Bills
        </a>
        <div class="ms-auto d-flex gap-2">
            <button onclick="window.print()" class="btn-seb-primary">
                <i class="bi bi-printer-fill"></i> Print Bill
            </button>
            <a href="download_bill.php?id=<?= $bill['id'] ?>" class="btn-seb-outline">
                <i class="bi bi-file-earmark-pdf-fill"></i> Download PDF
            </a>
            <a href="resend_email.php?id=<?= $bill['id'] ?>" class="btn-seb-outline" onclick="return confirm('Resend email?')">
                <i class="bi bi-envelope-arrow-up-fill"></i> Resend Email
            </a>
        </div>
    </div>

    <!-- BILL DOCUMENT -->
    <div class="bill-doc">

        <!-- Header -->
        <div class="bill-top-band">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div class="bill-org-name">⚡ STATE ELECTRICITY BOARD</div>
                    <div class="bill-org-sub">GOVERNMENT ELECTRICITY DEPARTMENT — OFFICIAL RECEIPT</div>
                    <div class="bill-doc-title">ELECTRICITY BILL / PAYMENT RECEIPT</div>
                </div>
                <div class="bill-stamp">
                    GOVERNMENT<br>OF<br>INDIA<br>⚡<br>OFFICIAL
                </div>
            </div>
        </div>
        <div class="deco-bar"></div>

        <!-- Bill Meta Info -->
        <div class="bill-meta">
            <div class="bill-meta-col">
                <div class="meta-label">Bill Number</div>
                <div class="meta-value"><?= htmlspecialchars($bill['bill_number']) ?></div>
            </div>
            <div class="bill-meta-col">
                <div class="meta-label">Bill Date</div>
                <div class="meta-value"><?= date('d-M-Y', strtotime($bill['bill_date'])) ?></div>
            </div>
            <div class="bill-meta-col">
                <div class="meta-label">Reading Date</div>
                <div class="meta-value"><?= date('d-M-Y', strtotime($bill['reading_date'])) ?></div>
            </div>
            <div class="bill-meta-col">
                <div class="meta-label">Due Date</div>
                <div class="meta-value" style="color:#c62828;"><?= date('d-M-Y', strtotime($bill['bill_date'] . ' +15 days')) ?></div>
            </div>
        </div>

        <!-- Consumer Information -->
        <div class="bill-body">
            <div class="section-header">Consumer Information</div>
            <div class="info-grid">
                <div class="info-cell">
                    <div class="info-label">Consumer Name</div>
                    <div class="info-value"><?= htmlspecialchars($bill['name']) ?></div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Meter / Consumer Number</div>
                    <div class="info-value" style="font-family:'IBM Plex Mono',monospace;"><?= htmlspecialchars($bill['meter_number']) ?></div>
                </div>
                <div class="info-cell" style="grid-column:span 1;">
                    <div class="info-label">Address</div>
                    <div class="info-value"><?= nl2br(htmlspecialchars($bill['address'])) ?></div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Mobile Number</div>
                    <div class="info-value"><?= htmlspecialchars($bill['mobile']) ?></div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Connection Type</div>
                    <div class="info-value"><?= htmlspecialchars($bill['connection_type']) ?></div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Email ID</div>
                    <div class="info-value" style="font-size:12px;"><?= htmlspecialchars($bill['email']) ?></div>
                </div>
            </div>

            <!-- Meter Reading Details -->
            <div class="section-header">Meter Reading Details</div>
            <div style="padding:14px 24px;">
                <div style="display:flex;gap:24px;flex-wrap:wrap;">
                    <div style="background:#f0f4f8;border:1px solid #c8d4e0;border-radius:4px;padding:12px 20px;text-align:center;min-width:140px;">
                        <div class="meta-label">Previous Reading</div>
                        <div style="font-family:'IBM Plex Mono',monospace;font-size:22px;font-weight:600;color:#0a2342;"><?= number_format($bill['previous_reading']) ?></div>
                        <div style="font-size:10px;color:#888;">kWh</div>
                    </div>
                    <div style="display:flex;align-items:center;font-size:24px;color:#5a6a7a;">→</div>
                    <div style="background:#f0f4f8;border:1px solid #c8d4e0;border-radius:4px;padding:12px 20px;text-align:center;min-width:140px;">
                        <div class="meta-label">Current Reading</div>
                        <div style="font-family:'IBM Plex Mono',monospace;font-size:22px;font-weight:600;color:#0a2342;"><?= number_format($bill['current_reading']) ?></div>
                        <div style="font-size:10px;color:#888;">kWh</div>
                    </div>
                    <div style="display:flex;align-items:center;font-size:24px;color:#5a6a7a;">=</div>
                    <div style="background:#0a2342;border-radius:4px;padding:12px 20px;text-align:center;min-width:140px;">
                        <div style="font-size:9px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#e8a900;">Units Consumed</div>
                        <div style="font-family:'IBM Plex Mono',monospace;font-size:26px;font-weight:600;color:#00ff88;"><?= number_format($bill['units']) ?></div>
                        <div style="font-size:10px;color:#aabbd0;">kWh</div>
                    </div>
                </div>

                <!-- Slab breakdown -->
                <div style="margin-top:12px;">
                    <div style="font-size:10px;font-weight:700;letter-spacing:1px;color:#5a6a7a;margin-bottom:6px;">TARIFF SLAB BREAKDOWN</div>
                    <table class="slab-table">
                        <thead>
                            <tr>
                                <th>Slab</th><th>Units</th><th>Rate</th><th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $u = (int)$bill['units'];
                            $s1 = min($u, 100);
                            $s2 = max(0, min($u - 100, 200));
                            $s3 = max(0, $u - 300);
                            if ($s1 > 0): ?>
                            <tr>
                                <td>0 – 100 Units</td>
                                <td><?= $s1 ?> kWh</td>
                                <td>₹3.00/unit</td>
                                <td class="amt">₹<?= number_format($s1 * 3, 2) ?></td>
                            </tr>
                            <?php endif; if ($s2 > 0): ?>
                            <tr>
                                <td>101 – 300 Units</td>
                                <td><?= $s2 ?> kWh</td>
                                <td>₹5.00/unit</td>
                                <td class="amt">₹<?= number_format($s2 * 5, 2) ?></td>
                            </tr>
                            <?php endif; if ($s3 > 0): ?>
                            <tr>
                                <td>Above 300 Units</td>
                                <td><?= $s3 ?> kWh</td>
                                <td>₹7.00/unit</td>
                                <td class="amt">₹<?= number_format($s3 * 7, 2) ?></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Bill Summary -->
            <div class="section-header">Bill Summary</div>
            <div class="charge-section">
                <table class="charge-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Particulars</th>
                            <th class="amt">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Energy Charges</td>
                            <td><?= $bill['units'] ?> units @ slab rates</td>
                            <td class="amt">₹<?= number_format($bill['energy_charge'], 2) ?></td>
                        </tr>
                        <tr>
                            <td>Fixed / Meter Charge</td>
                            <td>Monthly fixed charges</td>
                            <td class="amt">₹<?= number_format($bill['fixed_charge'], 2) ?></td>
                        </tr>
                        <tr>
                            <td>GST</td>
                            <td>5% on (Energy + Fixed)</td>
                            <td class="amt">₹<?= number_format($bill['gst'], 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Total -->
        <div class="total-band">
            <div class="total-label">TOTAL AMOUNT PAYABLE</div>
            <div class="total-amount">₹ <?= number_format($bill['total_amount'], 2) ?></div>
        </div>

        <!-- Amount in Words -->
        <div class="words-row">
            <i class="bi bi-info-circle"></i>
            Amount in Words: <strong><?= htmlspecialchars($words) ?></strong>
        </div>

        <!-- Payment Info -->
        <div style="padding:12px 24px;border-top:1px dashed #c8d4e0;display:flex;justify-content:space-between;align-items:center;">
            <div>
                <div style="font-size:10px;font-weight:700;letter-spacing:1px;color:#5a6a7a;">PAYMENT DUE DATE</div>
                <div style="font-size:16px;font-weight:700;color:#c62828;"><?= date('d M Y', strtotime($bill['bill_date'] . ' +15 days')) ?></div>
                <div style="font-size:10px;color:#888;">Late payment surcharge of 2% applicable after due date.</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:10px;font-weight:700;letter-spacing:1px;color:#5a6a7a;">AUTHORISED SIGNATORY</div>
                <div style="height:40px;"></div>
                <div style="border-top:1px solid #000;padding-top:4px;font-size:11px;text-align:center;">State Electricity Board</div>
            </div>
        </div>

        <!-- Footer -->
        <div class="bill-footer">
            This is a computer generated bill and does not require a signature. | For queries call: 1912 (Toll Free) | <?= APP_NAME ?>
        </div>
        <div class="deco-bar"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
