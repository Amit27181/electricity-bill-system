<?php
// ============================================
// config.php - Application Configuration
// ============================================

// Application Settings
define('APP_NAME', 'State Electricity Board');
define('APP_SHORT', 'SEB');
define('APP_TAGLINE', 'Government Electricity Department');
define('BASE_URL', 'http://localhost/electricity-billing/');

// Bill Settings
define('FIXED_CHARGE', 150.00);
define('GST_RATE', 5);      // 5%

// Slab Rates
define('SLAB1_LIMIT', 100);
define('SLAB1_RATE', 3.00);
define('SLAB2_LIMIT', 300);
define('SLAB2_RATE', 5.00);
define('SLAB3_RATE', 7.00);

// ============================================
// SMTP Configuration (Gmail)
// ============================================
// NOTE: Sensitive credentials sanitized for public repository.
// Set these in a local `.env` or config when deploying.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_AUTH', true);
define('SMTP_USERNAME', 'your_email@example.com'); // dummy placeholder
define('SMTP_PASSWORD', 'your_email_password'); // dummy placeholder
define('SMTP_FROM_NAME', 'State Electricity Board');
define('SMTP_FROM_EMAIL', 'your_email@example.com'); // dummy placeholder

// ============================================
// Session Configuration
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// Helper: Require Login
// ============================================
function requireLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

// ============================================
// Helper: Bill Number Generator
// ============================================
function generateBillNumber() {
    return 'BILL-' . date('Ym') . '-' . strtoupper(substr(uniqid(), -6));
}

// ============================================
// Helper: Calculate Energy Charge
// ============================================
function calculateEnergyCharge(int $units): float {
    $charge = 0.0;
    if ($units <= SLAB1_LIMIT) {
        $charge = $units * SLAB1_RATE;
    } elseif ($units <= SLAB2_LIMIT) {
        $charge  = SLAB1_LIMIT * SLAB1_RATE;
        $charge += ($units - SLAB1_LIMIT) * SLAB2_RATE;
    } else {
        $charge  = SLAB1_LIMIT * SLAB1_RATE;
        $charge += (SLAB2_LIMIT - SLAB1_LIMIT) * SLAB2_RATE;
        $charge += ($units - SLAB2_LIMIT) * SLAB3_RATE;
    }
    return $charge;
}

// ============================================
// Flash message helpers
// ============================================
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
