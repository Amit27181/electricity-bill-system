<?php
// resend_email.php
require_once 'config.php';
require_once 'db_connect.php';
require_once 'send_email.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: view_bills.php'); exit; }

$result = sendBillEmail($pdo, $id);

if ($result) {
    setFlash('success', 'Bill email resent successfully! Check email_debug.log for details.');
} else {
    setFlash('error', 'Email send failed. <strong>Complete instructions:</strong> <br>
    1. Open test_smtp_connection.php to diagnose the issue<br>
    2. Verify Gmail App Password (16 characters, no spaces)<br>
    3. Check email_debug.log for detailed error messages<br>
    4. For more help, contact system administrator.');
}

header('Location: view_bills.php');
exit;
