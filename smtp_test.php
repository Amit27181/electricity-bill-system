<?php
/**
 * Simple SMTP Connection Test Script
 * Run from command line: php smtp_test.php
 */

require_once 'config.php';

echo "=== SMTP Connection Test ===\n\n";

echo "Configuration:\n";
echo "  Host: " . SMTP_HOST . "\n";
echo "  Port: " . SMTP_PORT . "\n";
echo "  Security: " . SMTP_SECURE . "\n";
echo "  Auth: " . (SMTP_AUTH ? 'true' : 'false') . "\n";
echo "  Username: " . SMTP_USERNAME . "\n";
echo "  Password Length: " . strlen(SMTP_PASSWORD) . " characters\n\n";

echo "Testing PHPMailer...\n";

// Check if PHPMailer is available
$mailerFile = __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
if (!file_exists($mailerFile)) {
    echo "❌ PHPMailer not found at: $mailerFile\n";
    echo "Run: composer install\n";
    exit(1);
}

require_once __DIR__ . '/vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/src/SMTP.php';

echo "✅ PHPMailer loaded\n";

try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    // Enable debug output
    $mail->SMTPDebug = 2;
    $mail->Debugoutput = 'echo';

    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = SMTP_AUTH;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_SECURE;
    $mail->Port = SMTP_PORT;
    $mail->Timeout = 10;
    $mail->ConnectTimeout = 10;

    echo "\n🔄 Attempting SMTP connection...\n";

    // Set up minimal email
    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
    $mail->addAddress(SMTP_FROM_EMAIL, 'SMTP Test');
    $mail->Subject = 'SMTP Test - ' . date('Y-m-d H:i:s');
    $mail->Body = 'This is a test email to verify SMTP connection.';

    $mail->send();

    echo "\n✅ SUCCESS: Email sent successfully!\n";
    echo "✅ SMTP connection and authentication working\n";

} catch (Exception $e) {
    echo "\n❌ FAILED: " . $e->getMessage() . "\n";

    if (strpos($e->getMessage(), 'connect') !== false) {
        echo "Issue: Connection problem - check host/port\n";
    } elseif (strpos($e->getMessage(), 'auth') !== false || strpos($e->getMessage(), '535') !== false) {
        echo "Issue: Authentication problem - check Gmail App Password\n";
        echo "Get App Password: https://myaccount.google.com/apppasswords\n";
    }

    echo "\nTroubleshooting:\n";
    echo "1. Verify Gmail App Password (16 chars, no spaces)\n";
    echo "2. Check internet connection\n";
    echo "3. Verify port 587 is not blocked by firewall\n";
    echo "4. Try different SMTP settings if needed\n";
}

echo "\n=== Test Complete ===\n";
?>