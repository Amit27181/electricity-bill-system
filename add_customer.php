<?php
// add_customer.php
require_once 'config.php';
require_once 'db_connect.php';
requireLogin();

$pageTitle = 'Add Customer';
$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    $name            = trim($_POST['name'] ?? '');
    $meter_number    = strtoupper(trim($_POST['meter_number'] ?? ''));
    $address         = trim($_POST['address'] ?? '');
    $mobile          = trim($_POST['mobile'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $connection_type = trim($_POST['connection_type'] ?? '');

    if (empty($name))            $errors[] = 'Customer name is required.';
    if (empty($meter_number))    $errors[] = 'Meter/Consumer number is required.';
    if (empty($address))         $errors[] = 'Address is required.';
    if (empty($mobile))          $errors[] = 'Mobile number is required.';
    if (!preg_match('/^[0-9]{10}$/', $mobile)) $errors[] = 'Mobile number must be exactly 10 digits.';
    if (empty($email))           $errors[] = 'Email address is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (empty($connection_type)) $errors[] = 'Connection type is required.';

    if (empty($errors)) {
        // Check duplicate meter
        $chk = $pdo->prepare('SELECT id FROM customers WHERE meter_number = ?');
        $chk->execute([$meter_number]);
        if ($chk->fetch()) {
            $errors[] = 'Meter number "' . htmlspecialchars($meter_number) . '" already exists.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO customers (name, meter_number, address, mobile, email, connection_type) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$name, $meter_number, $address, $mobile, $email, $connection_type]);
        setFlash('success', 'Customer "' . $name . '" added successfully! Meter No: ' . $meter_number);
        header('Location: view_customers.php');
        exit;
    }
}

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h4><i class="bi bi-person-plus-fill"></i> Add New Customer</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                <li class="breadcrumb-item"><a href="view_customers.php">Customers</a></li>
                <li class="breadcrumb-item active">Add Customer</li>
            </ol>
        </nav>
    </div>
    <a href="view_customers.php" class="btn-seb-outline">
        <i class="bi bi-arrow-left"></i> Back to List
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger seb-alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">
                <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="seb-card">
            <div class="seb-card-header">
                <i class="bi bi-person-vcard-fill"></i> Customer Information
            </div>
            <div class="seb-card-body">
                <form method="POST" action="add_customer.php">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="seb-form-label">Customer Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="seb-form-control"
                                   placeholder="e.g. Ramesh Kumar"
                                   value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Consumer / Meter Number <span class="text-danger">*</span></label>
                            <input type="text" name="meter_number" class="seb-form-control"
                                   placeholder="e.g. MTR-0001"
                                   value="<?= htmlspecialchars($old['meter_number'] ?? '') ?>"
                                   style="font-family:'IBM Plex Mono',monospace;text-transform:uppercase;" required>
                            <small class="text-muted">Must be unique. Will be auto-uppercased.</small>
                        </div>
                        <div class="col-12">
                            <label class="seb-form-label">Address <span class="text-danger">*</span></label>
                            <textarea name="address" class="seb-form-control" rows="2"
                                      placeholder="Full address including city, state, PIN"><?= htmlspecialchars($old['address'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Mobile Number <span class="text-danger">*</span></label>
                            <input type="tel" name="mobile" class="seb-form-control"
                                   placeholder="10-digit mobile number"
                                   value="<?= htmlspecialchars($old['mobile'] ?? '') ?>"
                                   maxlength="10" pattern="[0-9]{10}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="seb-form-control"
                                   placeholder="customer@example.com"
                                   value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                            <small class="text-muted">Bill will be emailed to this address.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Connection Type <span class="text-danger">*</span></label>
                            <select name="connection_type" class="seb-form-select" required>
                                <option value="">-- Select Type --</option>
                                <?php foreach (['Domestic','Commercial','Industrial','Agricultural'] as $t): ?>
                                <option value="<?= $t ?>" <?= (($old['connection_type'] ?? '') === $t) ? 'selected' : '' ?>>
                                    <?= $t ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Registration Date</label>
                            <input type="text" class="seb-form-control" value="<?= date('d M Y') ?>" disabled style="background:#f5f5f5;">
                            <small class="text-muted">Auto-set to today's date.</small>
                        </div>
                        <div class="col-12">
                            <hr>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn-seb-primary">
                                    <i class="bi bi-person-check-fill"></i> Save Customer
                                </button>
                                <a href="view_customers.php" class="btn-seb-outline">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
