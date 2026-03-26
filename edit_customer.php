<?php
// edit_customer.php
require_once 'config.php';
require_once 'db_connect.php';
requireLogin();

$pageTitle = 'Edit Customer';
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: view_customers.php'); exit; }

$customer = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
$customer->execute([$id]);
$customer = $customer->fetch();
if (!$customer) { setFlash('error', 'Customer not found.'); header('Location: view_customers.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name            = trim($_POST['name'] ?? '');
    $meter_number    = strtoupper(trim($_POST['meter_number'] ?? ''));
    $address         = trim($_POST['address'] ?? '');
    $mobile          = trim($_POST['mobile'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $connection_type = trim($_POST['connection_type'] ?? '');

    if (empty($name))            $errors[] = 'Name is required.';
    if (empty($meter_number))    $errors[] = 'Meter number is required.';
    if (empty($address))         $errors[] = 'Address is required.';
    if (!preg_match('/^[0-9]{10}$/', $mobile)) $errors[] = 'Mobile must be 10 digits.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';

    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM customers WHERE meter_number = ? AND id != ?');
        $chk->execute([$meter_number, $id]);
        if ($chk->fetch()) $errors[] = 'Meter number already assigned to another customer.';
    }

    if (empty($errors)) {
        $pdo->prepare('UPDATE customers SET name=?,meter_number=?,address=?,mobile=?,email=?,connection_type=? WHERE id=?')
            ->execute([$name, $meter_number, $address, $mobile, $email, $connection_type, $id]);
        setFlash('success', 'Customer updated successfully.');
        header('Location: view_customers.php');
        exit;
    }
    // Preserve post data
    $customer = array_merge($customer, $_POST, ['meter_number' => $meter_number]);
}

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h4><i class="bi bi-pencil-fill"></i> Edit Customer</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                <li class="breadcrumb-item"><a href="view_customers.php">Customers</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </nav>
    </div>
    <a href="view_customers.php" class="btn-seb-outline"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger seb-alert">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <div class="seb-card">
            <div class="seb-card-header"><i class="bi bi-person-vcard-fill"></i> Edit: <?= htmlspecialchars($customer['name']) ?></div>
            <div class="seb-card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="seb-form-label">Full Name *</label>
                            <input type="text" name="name" class="seb-form-control" value="<?= htmlspecialchars($customer['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Meter Number *</label>
                            <input type="text" name="meter_number" class="seb-form-control" value="<?= htmlspecialchars($customer['meter_number']) ?>" style="font-family:'IBM Plex Mono',monospace;text-transform:uppercase;" required>
                        </div>
                        <div class="col-12">
                            <label class="seb-form-label">Address *</label>
                            <textarea name="address" class="seb-form-control" rows="2"><?= htmlspecialchars($customer['address']) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Mobile *</label>
                            <input type="tel" name="mobile" class="seb-form-control" value="<?= htmlspecialchars($customer['mobile']) ?>" maxlength="10" required>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Email *</label>
                            <input type="email" name="email" class="seb-form-control" value="<?= htmlspecialchars($customer['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="seb-form-label">Connection Type *</label>
                            <select name="connection_type" class="seb-form-select" required>
                                <?php foreach (['Domestic','Commercial','Industrial','Agricultural'] as $t): ?>
                                <option value="<?= $t ?>" <?= $customer['connection_type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <hr>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn-seb-primary"><i class="bi bi-check-circle-fill"></i> Update Customer</button>
                                <a href="view_customers.php" class="btn-seb-outline"><i class="bi bi-x-circle"></i> Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
