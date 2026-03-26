<?php
// dashboard.php
require_once 'config.php';
require_once 'db_connect.php';
requireLogin();

$pageTitle = 'Dashboard';

// Stats
$totalCustomers = $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$totalBills     = $pdo->query('SELECT COUNT(*) FROM bills')->fetchColumn();
$totalRevenue   = $pdo->query('SELECT COALESCE(SUM(total_amount),0) FROM bills')->fetchColumn();
$totalUnits     = $pdo->query('SELECT COALESCE(SUM(units),0) FROM meter_readings')->fetchColumn();

// Recent bills
$recentBills = $pdo->query('
    SELECT b.*, c.name, c.meter_number, c.connection_type, mr.units
    FROM bills b
    JOIN customers c ON c.id = b.customer_id
    JOIN meter_readings mr ON mr.id = b.reading_id
    ORDER BY b.created_at DESC
    LIMIT 10
')->fetchAll();

// Recent customers
$recentCustomers = $pdo->query('
    SELECT * FROM customers ORDER BY created_at DESC LIMIT 5
')->fetchAll();

// Monthly revenue chart data (last 6 months)
$monthlyData = $pdo->query('
    SELECT DATE_FORMAT(bill_date, "%b %Y") as month,
           SUM(total_amount) as revenue,
           COUNT(*) as count
    FROM bills
    WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(bill_date, "%Y-%m")
    ORDER BY bill_date ASC
')->fetchAll();

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h4><i class="bi bi-speedometer2"></i> Admin Dashboard</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item active">Home</li>
            </ol>
        </nav>
    </div>
    <div class="text-muted" style="font-size:12px;">
        <i class="bi bi-clock"></i> Last updated: <?= date('d M Y, h:i A') ?>
    </div>
</div>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-card-inner">
                <div class="stat-icon-box" style="background:#1a4480;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="stat-body">
                    <div class="stat-label">Total Customers</div>
                    <div class="stat-value"><?= number_format($totalCustomers) ?></div>
                    <div class="stat-sub"><a href="view_customers.php" style="color:#1a4480;">View all →</a></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-card-inner">
                <div class="stat-icon-box" style="background:#2e7d32;">
                    <i class="bi bi-receipt-cutoff"></i>
                </div>
                <div class="stat-body">
                    <div class="stat-label">Bills Generated</div>
                    <div class="stat-value"><?= number_format($totalBills) ?></div>
                    <div class="stat-sub"><a href="view_bills.php" style="color:#2e7d32;">View all →</a></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-card-inner">
                <div class="stat-icon-box" style="background:#b8570a;">
                    <i class="bi bi-currency-rupee"></i>
                </div>
                <div class="stat-body">
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value">₹<?= number_format($totalRevenue, 0) ?></div>
                    <div class="stat-sub">Lifetime earnings</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-card-inner">
                <div class="stat-icon-box" style="background:#6a1b9a;">
                    <i class="bi bi-lightning-fill"></i>
                </div>
                <div class="stat-body">
                    <div class="stat-label">Total Units</div>
                    <div class="stat-value"><?= number_format($totalUnits) ?></div>
                    <div class="stat-sub">kWh consumed</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QUICK ACTIONS -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="seb-card">
            <div class="seb-card-header">
                <i class="bi bi-lightning-charge-fill"></i> Quick Actions
            </div>
            <div class="seb-card-body">
                <div class="d-flex flex-wrap gap-2">
                    <a href="add_customer.php" class="btn btn-primary btn-sm">
                        <i class="bi bi-person-plus-fill"></i> Add New Customer
                    </a>
                    <a href="meter_reading.php" class="btn btn-success btn-sm">
                        <i class="bi bi-speedometer"></i> Enter Meter Reading
                    </a>
                    <a href="generate_bill.php" class="btn btn-warning btn-sm text-dark">
                        <i class="bi bi-receipt-cutoff"></i> Generate Bill
                    </a>
                    <a href="view_bills.php" class="btn btn-info btn-sm text-white">
                        <i class="bi bi-collection-fill"></i> View All Bills
                    </a>
                    <a href="view_customers.php" class="btn btn-secondary btn-sm">
                        <i class="bi bi-people-fill"></i> Manage Customers
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RECENT BILLS & RECENT CUSTOMERS -->
<div class="row g-3">
    <div class="col-lg-8">
        <div class="seb-card">
            <div class="seb-card-header">
                <i class="bi bi-clock-history"></i> Recent Bills
                <a href="view_bills.php" class="ms-auto" style="font-size:12px;color:#aac;font-weight:400;">View All</a>
            </div>
            <div class="seb-card-body p-0">
                <?php if (empty($recentBills)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox" style="font-size:32px;"></i>
                    <div class="mt-2">No bills generated yet.</div>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="seb-table">
                        <thead>
                            <tr>
                                <th>Bill No.</th>
                                <th>Customer</th>
                                <th>Meter No.</th>
                                <th>Units</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBills as $bill): ?>
                            <tr>
                                <td><code style="font-size:11px;"><?= htmlspecialchars($bill['bill_number']) ?></code></td>
                                <td><?= htmlspecialchars($bill['name']) ?></td>
                                <td><span class="seb-badge badge-domestic"><?= htmlspecialchars($bill['meter_number']) ?></span></td>
                                <td><?= number_format($bill['units']) ?> kWh</td>
                                <td><strong>₹<?= number_format($bill['total_amount'], 2) ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($bill['bill_date'])) ?></td>
                                <td>
                                    <a href="print_bill.php?id=<?= $bill['id'] ?>" target="_blank" class="btn-sm-act btn-print" title="Print">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <a href="download_bill.php?id=<?= $bill['id'] ?>" class="btn-sm-act btn-view" title="PDF">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="seb-card">
            <div class="seb-card-header">
                <i class="bi bi-person-lines-fill"></i> Recent Customers
            </div>
            <div class="seb-card-body p-0">
                <?php if (empty($recentCustomers)): ?>
                <div class="text-center py-4 text-muted">No customers yet.</div>
                <?php else: ?>
                <?php foreach ($recentCustomers as $c): ?>
                <div style="padding:12px 16px;border-bottom:1px solid #eef0f4;display:flex;align-items:center;gap:12px;">
                    <div style="width:38px;height:38px;border-radius:50%;background:#1a4480;color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;flex-shrink:0;">
                        <?= strtoupper(substr($c['name'],0,1)) ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($c['name']) ?></div>
                        <div style="font-size:11px;color:#5a6a7a;font-family:'IBM Plex Mono',monospace;"><?= htmlspecialchars($c['meter_number']) ?></div>
                    </div>
                    <span class="seb-badge badge-<?= strtolower($c['connection_type']) ?>"><?= $c['connection_type'] ?></span>
                </div>
                <?php endforeach; ?>
                <div style="padding:12px 16px;text-align:center;">
                    <a href="view_customers.php" style="font-size:12px;color:#1a4480;">View all customers →</a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SLAB RATES INFO -->
        <div class="seb-card mt-3">
            <div class="seb-card-header"><i class="bi bi-bar-chart-fill"></i> Tariff Slabs</div>
            <div class="seb-card-body">
                <div class="slab-info">
                    <table style="width:100%;font-size:12px;">
                        <tr style="border-bottom:1px solid #d0dae5;">
                            <td style="padding:4px 0;color:#555;">0 – 100 Units</td>
                            <td style="text-align:right;font-weight:700;color:#1a4480;">₹3.00/unit</td>
                        </tr>
                        <tr style="border-bottom:1px solid #d0dae5;">
                            <td style="padding:4px 0;color:#555;">101 – 300 Units</td>
                            <td style="text-align:right;font-weight:700;color:#b8570a;">₹5.00/unit</td>
                        </tr>
                        <tr style="border-bottom:1px solid #d0dae5;">
                            <td style="padding:4px 0;color:#555;">Above 300 Units</td>
                            <td style="text-align:right;font-weight:700;color:#c62828;">₹7.00/unit</td>
                        </tr>
                        <tr style="border-bottom:1px solid #d0dae5;">
                            <td style="padding:4px 0;color:#555;">Fixed Charge</td>
                            <td style="text-align:right;font-weight:700;">₹150.00</td>
                        </tr>
                        <tr>
                            <td style="padding:4px 0;color:#555;">GST</td>
                            <td style="text-align:right;font-weight:700;">5%</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
