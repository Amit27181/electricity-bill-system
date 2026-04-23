<?php
// generate_bill.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_connect.php';

requireLogin();


$pageTitle = 'Generate Bill';

// Fetch unbilled readings
$readings = $pdo->query('
    SELECT mr.*, c.name, c.meter_number, c.email, c.connection_type
    FROM meter_readings mr
    JOIN customers c ON c.id = mr.customer_id
    WHERE mr.id NOT IN (SELECT reading_id FROM bills)
    ORDER BY mr.reading_date DESC
')->fetchAll();

$preselect = (int)($_GET['reading_id'] ?? 0);

// Handle bill generation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reading_id = (int)($_POST['reading_id'] ?? 0);

    if (!$reading_id) {
        setFlash('error', 'Please select a reading to generate bill.');
        header('Location: generate_bill.php');
        exit;
    }

    // Check not already billed
    $chk = $pdo->prepare('SELECT id FROM bills WHERE reading_id = ?');
    $chk->execute([$reading_id]);
    if ($chk->fetch()) {
        setFlash('error', 'A bill has already been generated for this reading.');
        header('Location: generate_bill.php');
        exit;
    }

    // Fetch reading
    $reading = $pdo->prepare('SELECT mr.*, c.* FROM meter_readings mr JOIN customers c ON c.id = mr.customer_id WHERE mr.id = ?');
    $reading->execute([$reading_id]);
    $reading = $reading->fetch();

    if (!$reading) {
        setFlash('error', 'Reading not found.');
        header('Location: generate_bill.php');
        exit;
    }

    $units         = (int)$reading['units'];
    $energy_charge = calculateEnergyCharge($units);
    $fixed_charge  = FIXED_CHARGE;
    $gst           = round(($energy_charge + $fixed_charge) * GST_RATE / 100, 2);
    $total_amount  = round($energy_charge + $fixed_charge + $gst, 2);
    $bill_number   = generateBillNumber();
    $bill_date     = date('Y-m-d');

    $pdo->prepare('INSERT INTO bills (bill_number, customer_id, reading_id, energy_charge, fixed_charge, gst, total_amount, bill_date) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$bill_number, $reading['customer_id'], $reading_id, $energy_charge, $fixed_charge, $gst, $total_amount, $bill_date]);

    $bill_id = $pdo->lastInsertId();

    // Auto-send email
    $emailStatus = '';
    require_once 'send_email.php';
    $emailResult = sendBillEmail($pdo, $bill_id);
    $emailStatus = $emailResult ? ' Email sent successfully!' : ' (Email delivery failed — check SMTP config.)';

    setFlash('success', "Bill $bill_number generated successfully!$emailStatus");
    header("Location: print_bill.php?id=$bill_id");
    exit;
}

// Fetch selected reading details for preview
$selectedReading = null;
if ($preselect) {
    $r = $pdo->prepare('SELECT mr.*, c.name, c.meter_number, c.address, c.connection_type, c.email FROM meter_readings mr JOIN customers c ON c.id = mr.customer_id WHERE mr.id = ?');
    $r->execute([$preselect]);
    $selectedReading = $r->fetch();
}

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h4><i class="bi bi-receipt-cutoff"></i> Generate Bill</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                <li class="breadcrumb-item active">Generate Bill</li>
            </ol>
        </nav>
    </div>
    <a href="meter_reading.php" class="btn-seb-primary">
        <i class="bi bi-plus-circle"></i> New Meter Reading
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="seb-card">
            <div class="seb-card-header"><i class="bi bi-file-earmark-check-fill"></i> Select Reading to Bill</div>
            <div class="seb-card-body">
                <?php if (empty($readings)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-check-circle" style="font-size:36px;color:#2e7d32;"></i>
                    <div class="mt-2 fs-5">All readings have been billed!</div>
                    <div class="mt-1 small">Enter a new meter reading to generate the next bill.</div>
                    <a href="meter_reading.php" class="btn-seb-primary mt-3 d-inline-block">
                        <i class="bi bi-speedometer"></i> Enter Meter Reading
                    </a>
                </div>
                <?php else: ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="seb-form-label">Select Pending Reading <span class="text-danger">*</span></label>
                        <select name="reading_id" id="reading_select" class="seb-form-select" onchange="updatePreview(this)" required>
                            <option value="">-- Select a Reading --</option>
                            <?php foreach ($readings as $r): ?>
                            <option value="<?= $r['id'] ?>"
                                <?= $preselect == $r['id'] ? 'selected' : '' ?>
                                data-units="<?= $r['units'] ?>"
                                data-name="<?= htmlspecialchars($r['name']) ?>"
                                data-meter="<?= htmlspecialchars($r['meter_number']) ?>"
                                data-date="<?= date('d/m/Y', strtotime($r['reading_date'])) ?>"
                                data-prev="<?= $r['previous_reading'] ?>"
                                data-curr="<?= $r['current_reading'] ?>">
                                <?= htmlspecialchars($r['name']) ?> — <?= htmlspecialchars($r['meter_number']) ?>
                                (<?= $r['units'] ?> units | <?= date('d/m/Y', strtotime($r['reading_date'])) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Calculation Preview -->
                    <div id="bill_preview" style="<?= !$preselect ? 'display:none;' : '' ?>">
                        <div class="calc-panel mb-3">
                            <div style="font-size:11px;font-weight:700;letter-spacing:1px;color:#5a6a7a;margin-bottom:10px;">
                                BILL CALCULATION PREVIEW
                            </div>
                            <div class="calc-row">
                                <span>Customer</span>
                                <span id="prev_name" style="font-weight:600;"><?= $selectedReading ? htmlspecialchars($selectedReading['name']) : '' ?></span>
                            </div>
                            <div class="calc-row">
                                <span>Units Consumed</span>
                                <span id="prev_units" style="font-weight:600;"><?= $selectedReading ? $selectedReading['units'] . ' kWh' : '' ?></span>
                            </div>
                            <div class="calc-row">
                                <span>Energy Charges</span>
                                <span id="prev_energy"><?= $selectedReading ? '₹' . number_format(calculateEnergyCharge($selectedReading['units']),2) : '' ?></span>
                            </div>
                            <div class="calc-row">
                                <span>Fixed Charges</span>
                                <span>₹150.00</span>
                            </div>
                            <div class="calc-row">
                                <span>GST (5%)</span>
                                <span id="prev_gst"><?php if ($selectedReading) { $e = calculateEnergyCharge($selectedReading['units']); echo '₹' . number_format(($e+150)*0.05, 2); } ?></span>
                            </div>
                            <div class="calc-total">
                                <span>TOTAL PAYABLE</span>
                                <span id="prev_total"><?php if ($selectedReading) { $e = calculateEnergyCharge($selectedReading['units']); echo '₹' . number_format($e+150+($e+150)*0.05, 2); } ?></span>
                            </div>
                        </div>

                        <div style="background:#e8f5e9;border:1px solid #a5d6a7;border-radius:4px;padding:10px 14px;font-size:12px;margin-bottom:16px;">
                            <i class="bi bi-envelope-check-fill" style="color:#2e7d32;"></i>
                            Bill PDF will be automatically emailed to customer's registered email address.
                        </div>

                        <button type="submit" class="btn-seb-success" onclick="return confirm('Generate and email this bill?')">
                            <i class="bi bi-receipt-cutoff"></i> Generate Bill & Send Email
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <!-- Pending readings list -->
        <div class="seb-card">
            <div class="seb-card-header">
                <i class="bi bi-hourglass-split"></i> Pending Readings (<?= count($readings) ?>)
            </div>
            <div class="seb-card-body p-0">
                <?php if (empty($readings)): ?>
                <div class="text-center py-3 text-muted small">No pending readings</div>
                <?php else: ?>
                <?php foreach ($readings as $r): ?>
                <div style="padding:10px 16px;border-bottom:1px solid #eef0f4;cursor:pointer;transition:background 0.15s;"
                     onclick="selectReading(<?= $r['id'] ?>)"
                     onmouseover="this.style.background='#f5f8fc'" onmouseout="this.style.background=''">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($r['name']) ?></div>
                            <div style="font-size:11px;color:#888;font-family:'IBM Plex Mono',monospace;"><?= htmlspecialchars($r['meter_number']) ?></div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-weight:700;color:#1a4480;"><?= $r['units'] ?> kWh</div>
                            <div style="font-size:11px;color:#888;"><?= date('d/m/Y', strtotime($r['reading_date'])) ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function selectReading(id) {
    const sel = document.getElementById('reading_select');
    sel.value = id;
    updatePreview(sel);
}

function updatePreview(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) {
        document.getElementById('bill_preview').style.display = 'none';
        return;
    }
    const units = parseInt(opt.dataset.units) || 0;
    let energy = 0;
    if (units <= 100) energy = units * 3;
    else if (units <= 300) energy = 300 + (units - 100) * 5;
    else energy = 300 + 1000 + (units - 300) * 7;
    const fixed = 150;
    const gst = (energy + fixed) * 0.05;
    const total = energy + fixed + gst;

    document.getElementById('prev_name').textContent   = opt.dataset.name;
    document.getElementById('prev_units').textContent  = units + ' kWh';
    document.getElementById('prev_energy').textContent = '₹' + energy.toFixed(2);
    document.getElementById('prev_gst').textContent    = '₹' + gst.toFixed(2);
    document.getElementById('prev_total').textContent  = '₹' + total.toFixed(2);
    document.getElementById('bill_preview').style.display = 'block';
}

// Run on load if preselected
window.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('reading_select');
    if (sel && sel.value) updatePreview(sel);
});
</script>

<?php include 'includes/footer.php'; ?>
