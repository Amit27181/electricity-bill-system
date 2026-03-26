<?php
// view_bills.php
require_once 'config.php';
require_once 'db_connect.php';
requireLogin();

$pageTitle = 'All Bills';

$search = trim($_GET['search'] ?? '');
$month  = trim($_GET['month'] ?? '');
$params = [];
$where  = 'WHERE 1=1';

if ($search) {
    $where   .= ' AND (b.bill_number LIKE ? OR c.name LIKE ? OR c.meter_number LIKE ?)';
    $params   = array_merge($params, ["%$search%","%$search%","%$search%"]);
}
if ($month) {
    $where  .= ' AND DATE_FORMAT(b.bill_date, "%Y-%m") = ?';
    $params[] = $month;
}

$stmt = $pdo->prepare("
    SELECT b.*, c.name, c.meter_number, c.connection_type, mr.units
    FROM bills b
    JOIN customers c ON c.id = b.customer_id
    JOIN meter_readings mr ON mr.id = b.reading_id
    $where
    ORDER BY b.created_at DESC
");
$stmt->execute($params);
$bills = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h4><i class="bi bi-collection-fill"></i> Bill Management</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                <li class="breadcrumb-item active">All Bills</li>
            </ol>
        </nav>
    </div>
    <a href="generate_bill.php" class="btn-seb-primary">
        <i class="bi bi-plus-circle"></i> Generate New Bill
    </a>
</div>

<!-- Filters -->
<div class="seb-card mb-3">
    <div class="seb-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="seb-form-label">Search</label>
                <input type="text" name="search" class="seb-form-control"
                       placeholder="Bill number, customer name, meter..."
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="seb-form-label">Month</label>
                <input type="month" name="month" class="seb-form-control" value="<?= htmlspecialchars($month) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-seb-primary w-100"><i class="bi bi-search"></i> Search</button>
            </div>
            <div class="col-md-2">
                <a href="view_bills.php" class="btn-seb-outline w-100"><i class="bi bi-x"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="seb-card">
    <div class="seb-card-header">
        <i class="bi bi-file-earmark-text-fill"></i> Bill Records
        <span class="ms-auto" style="font-size:12px;font-weight:400;"><?= count($bills) ?> bills</span>
    </div>
    <div class="seb-card-body p-0">
        <?php if (empty($bills)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox" style="font-size:48px;"></i>
            <div class="mt-2 fs-5">No bills found</div>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="seb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Bill Number</th>
                        <th>Customer</th>
                        <th>Meter No.</th>
                        <th>Units</th>
                        <th>Energy</th>
                        <th>Fixed</th>
                        <th>GST</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bills as $i => $b): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td>
                            <code style="font-size:11px;background:#e8f0fe;padding:2px 6px;border-radius:3px;color:#1a4480;">
                                <?= htmlspecialchars($b['bill_number']) ?>
                            </code>
                        </td>
                        <td><?= htmlspecialchars($b['name']) ?></td>
                        <td style="font-family:'IBM Plex Mono',monospace;font-size:12px;"><?= htmlspecialchars($b['meter_number']) ?></td>
                        <td><?= number_format($b['units']) ?> kWh</td>
                        <td>₹<?= number_format($b['energy_charge'],2) ?></td>
                        <td>₹<?= number_format($b['fixed_charge'],2) ?></td>
                        <td>₹<?= number_format($b['gst'],2) ?></td>
                        <td><strong style="color:#1a4480;">₹<?= number_format($b['total_amount'],2) ?></strong></td>
                        <td><?= date('d/m/Y', strtotime($b['bill_date'])) ?></td>
                        <td>
                            <?php if ($b['email_sent']): ?>
                            <span style="color:#2e7d32;font-size:12px;"><i class="bi bi-check-circle-fill"></i> Sent</span>
                            <?php else: ?>
                            <span style="color:#b8570a;font-size:12px;"><i class="bi bi-x-circle"></i> Failed</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="print_bill.php?id=<?= $b['id'] ?>" target="_blank" class="btn-sm-act btn-print" title="Print">
                                    <i class="bi bi-printer"></i>
                                </a>
                                <a href="download_bill.php?id=<?= $b['id'] ?>" class="btn-sm-act btn-view" title="Download PDF">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                </a>
                                <a href="resend_email.php?id=<?= $b['id'] ?>" class="btn-sm-act btn-email" title="Resend Email" onclick="return confirm('Resend email for this bill?')">
                                    <i class="bi bi-envelope-arrow-up"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <!-- Summary bar -->
        <div style="padding:12px 16px;background:#f5f8fc;border-top:1px solid #e0e8f0;font-size:13px;display:flex;gap:24px;">
            <span><strong>Total Bills:</strong> <?= count($bills) ?></span>
            <span><strong>Total Revenue:</strong> ₹<?= number_format(array_sum(array_column($bills,'total_amount')),2) ?></span>
            <span><strong>Total Units:</strong> <?= number_format(array_sum(array_column($bills,'units'))) ?> kWh</span>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
