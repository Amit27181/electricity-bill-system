<?php
// includes/header.php
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?>State Electricity Board</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&family=IBM+Plex+Sans:wght@300;400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- TOP GOVERNMENT HEADER -->
<div class="gov-topbar">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-auto">
                <div class="d-flex align-items-center gap-3">
                    <div class="gov-emblem">⚡</div>
                    <div>
                        <div class="gov-title">STATE ELECTRICITY BOARD</div>
                        <div class="gov-subtitle">Government Electricity Department — Admin Portal</div>
                    </div>
                </div>
            </div>
            <div class="col text-end">
                <span class="gov-date-badge">
                    <i class="bi bi-calendar3"></i>
                    <?= date('d M Y, l') ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- NAVIGATION -->
<nav class="seb-navbar navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-lightning-charge-fill"></i> SEB Admin
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= in_array(basename($_SERVER['PHP_SELF']), ['add_customer.php','view_customers.php','edit_customer.php']) ? 'active' : '' ?>"
                       href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-people-fill"></i> Customers
                    </a>
                    <ul class="dropdown-menu seb-dropdown">
                        <li><a class="dropdown-item" href="view_customers.php"><i class="bi bi-list-ul"></i> All Customers</a></li>
                        <li><a class="dropdown-item" href="add_customer.php"><i class="bi bi-person-plus-fill"></i> Add Customer</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'meter_reading.php' ? 'active' : '' ?>" href="meter_reading.php">
                        <i class="bi bi-speedometer"></i> Meter Reading
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'generate_bill.php' ? 'active' : '' ?>" href="generate_bill.php">
                        <i class="bi bi-receipt-cutoff"></i> Generate Bill
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'view_bills.php' ? 'active' : '' ?>" href="view_bills.php">
                        <i class="bi bi-collection-fill"></i> All Bills
                    </a>
                </li>
            </ul>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle admin-badge" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                        <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end seb-dropdown">
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- MAIN CONTENT STARTS -->
<div class="main-wrapper">
    <div class="container-fluid py-4 px-4">

        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : 'warning') ?> alert-dismissible fade show seb-alert" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
            <?= htmlspecialchars($flash['msg']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
