<?php
// view_customers.php
require_once 'config.php';
require_once 'db_connect.php';
requireLogin();

$pageTitle = 'All Customers';

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    // Check no bills linked
    $chk = $pdo->prepare('SELECT COUNT(*) FROM bills WHERE customer_id = ?');
    $chk->execute([$did]);
    if ($chk->fetchColumn() > 0) {
        setFlash('error', 'Cannot delete: This customer has existing bills.');
    } else {
        $pdo->prepare('DELETE FROM customers WHERE id = ?')->execute([$did]);
        setFlash('success', 'Customer deleted successfully.');
    }
    header('Location: view_customers.php');
    exit;
}

// Search / filter
$search = trim($_GET['search'] ?? '');
$type   = trim($_GET['type'] ?? '');
$params = [];
$where  = 'WHERE 1=1';

if ($search) {
    $where   .= ' AND (name LIKE ? OR meter_number LIKE ? OR mobile LIKE ? OR email LIKE ?)';
    $params   = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]);
}
if ($type) {
    $where  .= ' AND connection_type = ?';
    $params[] = $type;
}

$stmt = $pdo->prepare("SELECT * FROM customers $where ORDER BY created_at DESC");
$stmt->execute($params);
$customers = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h4><i class="bi bi-people-fill"></i> Customer Management</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                <li class="breadcrumb-item active">All Customers</li>
            </ol>
        </nav>
    </div>
    <a href="add_customer.php" class="btn-seb-primary">
        <i class="bi bi-person-plus-fill"></i> Add Customer
    </a>
</div>

<!-- Filters -->
<div class="seb-card mb-3">
    <div class="seb-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="seb-form-label">Search</label>
                <input type="text" name="search" class="seb-form-control"
                       placeholder="Name, Meter No., Mobile, Email..."
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="seb-form-label">Connection Type</label>
                <select name="type" class="seb-form-select">
                    <option value="">All Types</option>
                    <?php foreach (['Domestic','Commercial','Industrial','Agricultural'] as $t): ?>
                    <option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-seb-primary w-100">
                    <i class="bi bi-search"></i> Search
                </button>
            </div>
            <div class="col-md-2">
                <a href="view_customers.php" class="btn-seb-outline w-100">
                    <i class="bi bi-x"></i> Clear
                </a>
            </div>
        </form>
    </div>
</div>

<div class="seb-card">
    <div class="seb-card-header">
        <i class="bi bi-list-ul"></i> Customer List
        <span class="ms-auto" style="font-size:12px;font-weight:400;">
            <?= count($customers) ?> record<?= count($customers) !== 1 ? 's' : '' ?> found
        </span>
    </div>
    <div class="seb-card-body p-0">
        <?php if (empty($customers)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-person-slash" style="font-size:48px;"></i>
            <div class="mt-3 fs-5">No customers found</div>
            <div class="mt-1 small">
                <?= $search || $type ? 'Try adjusting your search filters.' : 'Click "Add Customer" to add the first one.' ?>
            </div>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="seb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer Name</th>
                        <th>Meter Number</th>
                        <th>Mobile</th>
                        <th>Email</th>
                        <th>Type</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $i => $c): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td>
                            <strong><?= htmlspecialchars($c['name']) ?></strong>
                            <div style="font-size:11px;color:#888;margin-top:2px;"><?= htmlspecialchars(substr($c['address'],0,40)) ?>...</div>
                        </td>
                        <td><span style="font-family:'IBM Plex Mono',monospace;font-size:13px;background:#e8f0fe;padding:2px 8px;border-radius:3px;color:#1a4480;"><?= htmlspecialchars($c['meter_number']) ?></span></td>
                        <td><?= htmlspecialchars($c['mobile']) ?></td>
                        <td style="font-size:12px;"><?= htmlspecialchars($c['email']) ?></td>
                        <td><span class="seb-badge badge-<?= strtolower($c['connection_type']) ?>"><?= $c['connection_type'] ?></span></td>
                        <td><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <a href="edit_customer.php?id=<?= $c['id'] ?>" class="btn-sm-act btn-edit" title="Edit">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>
                                <a href="meter_reading.php?customer_id=<?= $c['id'] ?>" class="btn-sm-act btn-bill" title="Meter Reading">
                                    <i class="bi bi-speedometer"></i>
                                </a>
                                <a href="view_customers.php?delete=<?= $c['id'] ?>"
                                   class="btn-sm-act btn-delete confirm-delete" title="Delete">
                                    <i class="bi bi-trash-fill"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
