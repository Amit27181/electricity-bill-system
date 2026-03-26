<?php
// meter_reading.php
require_once 'config.php';
require_once 'db_connect.php';
requireLogin();

$pageTitle = 'Meter Reading';
$errors = [];
$selectedCustomer = null;
$lastReading = null;

// Pre-select customer if coming from customer list
$preselect = (int)($_GET['customer_id'] ?? 0);

// Fetch all customers for dropdown
$customers = $pdo->query('SELECT id, name, meter_number FROM customers ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id      = (int)($_POST['customer_id'] ?? 0);
    $previous_reading = (int)($_POST['previous_reading'] ?? 0);
    $current_reading  = (int)($_POST['current_reading'] ?? 0);
    $reading_date     = trim($_POST['reading_date'] ?? '');

    if (!$customer_id)         $errors[] = 'Please select a customer.';
    if ($current_reading <= 0) $errors[] = 'Current reading must be greater than zero.';
    if ($current_reading <= $previous_reading) $errors[] = 'Current reading must be greater than previous reading.';
    if (empty($reading_date))  $errors[] = 'Reading date is required.';

    if (empty($errors)) {
        $units = $current_reading - $previous_reading;
        $stmt = $pdo->prepare('INSERT INTO meter_readings (customer_id, previous_reading, current_reading, units, reading_date) VALUES (?,?,?,?,?)');
        $stmt->execute([$customer_id, $previous_reading, $current_reading, $units, $reading_date]);
        $readingId = $pdo->lastInsertId();
        setFlash('success', "Meter reading saved! Units consumed: $units kWh. You can now generate the bill.");
        header("Location: generate_bill.php?reading_id=$readingId");
        exit;
    }
    $preselect = $customer_id;
}

// Fetch last reading for selected customer
if ($preselect) {
    $selectedCustomer = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $selectedCustomer->execute([$preselect]);
    $selectedCustomer = $selectedCustomer->fetch();

    if ($selectedCustomer) {
        $lastReading = $pdo->prepare('SELECT * FROM meter_readings WHERE customer_id = ? ORDER BY reading_date DESC, id DESC LIMIT 1');
        $lastReading->execute([$preselect]);
        $lastReading = $lastReading->fetch();
    }
}

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h4><i class="bi bi-speedometer"></i> Meter Reading Entry</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                <li class="breadcrumb-item active">Meter Reading</li>
            </ol>
        </nav>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger seb-alert">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <ul class="mb-0 mt-1"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Form -->
    <div class="col-lg-7">
        <div class="seb-card">
            <div class="seb-card-header"><i class="bi bi-input-cursor-text"></i> Enter Reading</div>
            <div class="seb-card-body">
                <form method="POST" id="meterForm">
                    <div class="mb-3">
                        <label class="seb-form-label">Select Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="customer_id" class="seb-form-select" required onchange="loadCustomer(this.value)">
                            <option value="">-- Select Customer --</option>
                            <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"
                                <?= $preselect == $c['id'] ? 'selected' : '' ?>
                                data-meter="<?= htmlspecialchars($c['meter_number']) ?>">
                                <?= htmlspecialchars($c['name']) ?> — <?= htmlspecialchars($c['meter_number']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($selectedCustomer): ?>
                    <!-- Customer Info Banner -->
                    <div style="background:#e8f0fe;border:1px solid #b3c8f0;border-radius:4px;padding:12px 16px;margin-bottom:16px;">
                        <div style="font-size:13px;font-weight:600;color:#1a4480;margin-bottom:4px;">
                            <i class="bi bi-person-fill"></i> <?= htmlspecialchars($selectedCustomer['name']) ?>
                        </div>
                        <div style="font-size:12px;color:#5a6a7a;">
                            Meter: <strong><?= htmlspecialchars($selectedCustomer['meter_number']) ?></strong> |
                            Type: <?= $selectedCustomer['connection_type'] ?> |
                            <?= htmlspecialchars($selectedCustomer['address']) ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="seb-form-label">Previous Reading (kWh) <span class="text-danger">*</span></label>
                            <input type="number" name="previous_reading" id="previous_reading" class="seb-form-control"
                                   value="<?= $lastReading ? $lastReading['current_reading'] : ($_POST['previous_reading'] ?? 0) ?>"
                                   min="0" placeholder="e.g. 1200" required>
                            <?php if ($lastReading): ?>
                            <small class="text-success"><i class="bi bi-info-circle"></i> Auto-filled from last reading (<?= date('d/m/Y', strtotime($lastReading['reading_date'])) ?>)</small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Current Reading (kWh) <span class="text-danger">*</span></label>
                            <input type="number" name="current_reading" id="current_reading" class="seb-form-control"
                                   value="<?= $_POST['current_reading'] ?? '' ?>"
                                   min="1" placeholder="e.g. 1350" required>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Reading Date <span class="text-danger">*</span></label>
                            <input type="date" name="reading_date" class="seb-form-control"
                                   value="<?= $_POST['reading_date'] ?? date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Units Consumed (Auto)</label>
                            <div class="meter-display" id="units_display">--- Units</div>
                        </div>
                        <div class="col-12">
                            <hr>
                            <button type="submit" class="btn-seb-primary">
                                <i class="bi bi-save-fill"></i> Save Reading & Proceed to Bill
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right panel -->
    <div class="col-lg-5">
        <!-- Slab Info -->
        <div class="seb-card mb-3">
            <div class="seb-card-header"><i class="bi bi-bar-chart-steps"></i> Tariff Rate Card</div>
            <div class="seb-card-body">
                <div class="slab-info">
                    <table style="width:100%;font-size:13px;">
                        <tr><th style="padding:6px 0;color:#1a4480;border-bottom:2px solid #c8d4e0;" colspan="2">Energy Charges</th></tr>
                        <tr style="border-bottom:1px dashed #d0dae5;">
                            <td style="padding:6px 0;">0 – 100 Units</td>
                            <td style="text-align:right;font-weight:700;color:#2e7d32;">₹ 3.00 / unit</td>
                        </tr>
                        <tr style="border-bottom:1px dashed #d0dae5;">
                            <td style="padding:6px 0;">101 – 300 Units</td>
                            <td style="text-align:right;font-weight:700;color:#b8570a;">₹ 5.00 / unit</td>
                        </tr>
                        <tr style="border-bottom:1px dashed #d0dae5;">
                            <td style="padding:6px 0;">Above 300 Units</td>
                            <td style="text-align:right;font-weight:700;color:#c62828;">₹ 7.00 / unit</td>
                        </tr>
                        <tr style="border-bottom:1px dashed #d0dae5;">
                            <td style="padding:6px 0;">Fixed Charge</td>
                            <td style="text-align:right;font-weight:700;">₹ 150.00</td>
                        </tr>
                        <tr>
                            <td style="padding:6px 0;">GST</td>
                            <td style="text-align:right;font-weight:700;">5 %</td>
                        </tr>
                    </table>
                </div>

                <!-- Live calculation panel -->
                <div class="calc-panel mt-3">
                    <div style="font-size:11px;font-weight:700;letter-spacing:1px;color:#5a6a7a;margin-bottom:8px;">LIVE ESTIMATE</div>
                    <div class="calc-row"><span>Energy Charges</span><span id="calc_energy">₹ 0.00</span></div>
                    <div class="calc-row"><span>Fixed Charges</span><span id="calc_fixed">₹ 150.00</span></div>
                    <div class="calc-row"><span>GST (5%)</span><span id="calc_gst">₹ 0.00</span></div>
                    <div class="calc-total"><span>TOTAL PAYABLE</span><span id="calc_total">₹ 0.00</span></div>
                </div>
            </div>
        </div>

        <!-- Recent readings -->
        <?php if ($selectedCustomer): ?>
        <?php
        $recent = $pdo->prepare('SELECT mr.*, b.bill_number FROM meter_readings mr LEFT JOIN bills b ON b.reading_id = mr.id WHERE mr.customer_id = ? ORDER BY mr.reading_date DESC LIMIT 5');
        $recent->execute([$selectedCustomer['id']]);
        $recentReadings = $recent->fetchAll();
        ?>
        <?php if ($recentReadings): ?>
        <div class="seb-card">
            <div class="seb-card-header"><i class="bi bi-clock-history"></i> Reading History</div>
            <div class="seb-card-body p-0">
                <table class="seb-table">
                    <thead><tr><th>Date</th><th>Prev</th><th>Curr</th><th>Units</th><th>Bill</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentReadings as $r): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($r['reading_date'])) ?></td>
                            <td><?= $r['previous_reading'] ?></td>
                            <td><?= $r['current_reading'] ?></td>
                            <td><strong><?= $r['units'] ?></strong></td>
                            <td><?= $r['bill_number'] ? '<span style="font-size:10px;color:#2e7d32;">✓ Billed</span>' : '<span style="font-size:10px;color:#888;">Pending</span>' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Update live calc when readings change
document.getElementById('previous_reading').addEventListener('input', livecalc);
document.getElementById('current_reading').addEventListener('input', livecalc);

function livecalc() {
    const prev = parseInt(document.getElementById('previous_reading').value) || 0;
    const curr = parseInt(document.getElementById('current_reading').value) || 0;
    const units = curr - prev;
    const disp = document.getElementById('units_display');
    if (units > 0) {
        disp.textContent = units + ' Units';
        disp.style.color = '#00ff88';
    } else if (curr > 0) {
        disp.textContent = 'Invalid!';
        disp.style.color = '#ff4444';
    } else {
        disp.textContent = '--- Units';
        disp.style.color = '#5a9a7a';
    }
    // Live calc
    let energy = 0;
    if (units > 0) {
        if (units <= 100) energy = units * 3;
        else if (units <= 300) energy = 300 + (units - 100) * 5;
        else energy = 300 + 1000 + (units - 300) * 7;
    }
    const fixed = 150;
    const gst = (energy + fixed) * 0.05;
    const total = energy + fixed + gst;
    document.getElementById('calc_energy').textContent = '₹' + energy.toFixed(2);
    document.getElementById('calc_fixed').textContent  = '₹' + fixed.toFixed(2);
    document.getElementById('calc_gst').textContent    = '₹' + gst.toFixed(2);
    document.getElementById('calc_total').textContent  = '₹' + total.toFixed(2);
}

function loadCustomer(id) {
    if (id) window.location.href = 'meter_reading.php?customer_id=' + id;
}

// Trigger on page load
livecalc();
</script>

<?php include 'includes/footer.php'; ?>
