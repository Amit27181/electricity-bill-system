<?php
/**
 * SMTP Connection Test Script
 *
 * This script tests your SMTP configuration without sending an actual email.
 * It helps diagnose email delivery issues.
 *
 * Access via: http://localhost/electricity-billing/test_smtp_connection.php
 */

require_once 'config.php';

// Start output buffer to capture debugging info
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>SMTP Connection Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 20px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .test-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .test-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
            border-bottom: 2px solid #0a2342;
            padding-bottom: 10px;
        }
        .result {
            margin: 10px 0;
            padding: 10px;
            border-radius: 4px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .config-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .label {
            font-weight: bold;
            min-width: 200px;
        }
        .value {
            font-family: monospace;
            color: #666;
        }
        .header {
            background: linear-gradient(135deg, #0a2342 0%, #1a4480 100%);
            color: #e8a900;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .button-group {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: #0a2342;
            color: white;
        }
        .btn-primary:hover {
            background: #1a4480;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>⚡ SMTP Configuration Test</h1>
        <p>Diagnostic tool to verify email configuration</p>
    </div>

    <?php
    // Test 1: Check configuration constants
    ?>
    <div class="test-container">
        <div class="test-title">1️⃣ Configuration Constants</div>
        
        <div class="config-row">
            <span class="label">SMTP Host:</span>
            <span class="value"><?= htmlspecialchars(SMTP_HOST) ?></span>
        </div>
        <div class="config-row">
            <span class="label">SMTP Port:</span>
            <span class="value"><?= SMTP_PORT ?></span>
        </div>
        <div class="config-row">
            <span class="label">SMTP Security:</span>
            <span class="value"><?= htmlspecialchars(SMTP_SECURE) ?></span>
        </div>
        <div class="config-row">
            <span class="label">SMTP Auth:</span>
            <span class="value"><?= SMTP_AUTH ? 'Enabled' : 'Disabled' ?></span>
        </div>
        <div class="config-row">
            <span class="label">From Email:</span>
            <span class="value"><?= htmlspecialchars(SMTP_FROM_EMAIL) ?></span>
        </div>
        <div class="config-row">
            <span class="label">From Name:</span>
            <span class="value"><?= htmlspecialchars(SMTP_FROM_NAME) ?></span>
        </div>
        <div class="config-row">
            <span class="label">Username:</span>
            <span class="value"><?= htmlspecialchars(SMTP_USERNAME) ?></span>
        </div>
        <div class="config-row">
            <span class="label">Password:</span>
            <span class="value">{{ <?= strlen(SMTP_PASSWORD) ?> characters }} (hidden for security)</span>
        </div>
        
        <?php
        // Check for common password issues
        $passwordLength = strlen(SMTP_PASSWORD);
        if ($passwordLength !== 16) {
            echo '<div class="result warning">⚠️ <strong>Warning:</strong> Gmail App Passwords must be exactly 16 characters. Current: ' . $passwordLength . ' characters.</div>';
            echo '<div class="result info">ℹ️ Get App Password: <a href="https://myaccount.google.com/apppasswords" target="_blank">https://myaccount.google.com/apppasswords</a></div>';
        }
        
        if (strpos(SMTP_PASSWORD, ' ') !== false) {
            echo '<div class="result error">❌ <strong>Error:</strong> Password contains spaces. Remove all spaces from Gmail App Password.</div>';
        }
        
        // Quick password update form
        if (isset($_POST['update_password'])) {
            $newPassword = trim($_POST['new_password']);
            if (!empty($newPassword)) {
                // Read current config
                $configContent = file_get_contents('config.php');
                
                // Replace password line
                $oldPasswordLine = "define('SMTP_PASSWORD', '" . SMTP_PASSWORD . "');";
                $newPasswordLine = "define('SMTP_PASSWORD', '" . $newPassword . "');";
                
                $updatedConfig = str_replace($oldPasswordLine, $newPasswordLine, $configContent);
                
                if (file_put_contents('config.php', $updatedConfig)) {
                    echo '<div class="result success">✅ Password updated successfully! Refresh this page to see changes.</div>';
                    echo '<script>location.reload();</script>';
                } else {
                    echo '<div class="result error">❌ Failed to update password. Check file permissions.</div>';
                }
            }
        }
        ?>
        
        <div style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 4px;">
            <h4 style="margin: 0 0 10px 0; color: #333;">Quick Password Update</h4>
            <form method="POST" style="display: flex; gap: 10px; align-items: center;">
                <input type="password" name="new_password" placeholder="Enter 16-character Gmail App Password" 
                       style="padding: 8px; border: 1px solid #ccc; border-radius: 4px; flex: 1;" required>
                <button type="submit" name="update_password" class="btn btn-primary" style="padding: 8px 15px;">Update Password</button>
            </form>
            <small style="color: #666;">This will update config.php with your new Gmail App Password</small>
        </div>
    </div>

    <?php
    // Test 2: Check PHPMailer installation
    ?>
    <div class="test-container">
        <div class="test-title">2️⃣ PHPMailer Installation</div>
        
        <?php
        $mailerFile = __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
        if (file_exists($mailerFile)) {
            echo '<div class="result success">✅ PHPMailer is installed: ' . $mailerFile . '</div>';
            
            // Try to load PHPMailer
            try {
                require_once __DIR__ . '/vendor/phpmailer/src/Exception.php';
                require_once __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
                require_once __DIR__ . '/vendor/phpmailer/src/SMTP.php';
                echo '<div class="result success">✅ PHPMailer libraries loaded successfully</div>';
                $phpmailerLoaded = true;
            } catch (Exception $e) {
                echo '<div class="result error">❌ Error loading PHPMailer: ' . htmlspecialchars($e->getMessage()) . '</div>';
                $phpmailerLoaded = false;
            }
        } else {
            echo '<div class="result error">❌ PHPMailer not found at: ' . $mailerFile . '</div>';
            echo '<div class="result warning">⚠️ Run: composer install</div>';
            $phpmailerLoaded = false;
        }
        ?>
    </div>

    <?php
    // Test 3: SMTP Connection Test - DISABLED (Automatic test disabled to prevent continuous emails)
    // Use Test 4 below instead for manual testing
    ?>
    <div class="test-container">
        <div class="test-title">3️⃣ SMTP Connection Test (Manual Only)</div>
        
        <?php
        echo '<div class="result info">ℹ️ <strong>Note:</strong> Automatic SMTP connection test has been disabled to prevent continuous emails.</div>';
        echo '<div class="result info">Use the <strong>"Send Test Email"</strong> section below (Test 4) to manually test your SMTP configuration.</div>';
        
        if ($phpmailerLoaded) {
            echo '<div class="result success">✅ PHPMailer is loaded and ready for testing</div>';
        } else {
            echo '<div class="result warning">⚠️ PHPMailer not loaded</div>';
        }
        ?>
    </div>

    <?php
    // Test 4: Send Test Email
    ?>
    <div class="test-container">
        <div class="test-title">4️⃣ Send Test Email</div>
        
        <?php
        if ($phpmailerLoaded && isset($_POST['test_email'])) {
            $testEmail = isset($_POST['test_email_address']) ? trim($_POST['test_email_address']) : '';
            
            if (empty($testEmail) || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
                echo '<div class="result error">❌ Invalid email address provided</div>';
            } else {
                try {
                    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                    
                    $mail->isSMTP();
                    $mail->Host = SMTP_HOST;
                    $mail->SMTPAuth = SMTP_AUTH;
                    $mail->Username = SMTP_USERNAME;
                    $mail->Password = SMTP_PASSWORD;
                    $mail->SMTPSecure = SMTP_SECURE;
                    $mail->Port = SMTP_PORT;
                    $mail->Timeout = 10;
                    $mail->ConnectTimeout = 10;
                    
                    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                    $mail->addAddress($testEmail);
                    
                    $mail->isHTML(true);
                    $mail->Subject = '✅ Test Email from State Electricity Board - ' . date('Y-m-d H:i:s');
                    $mail->Body = '
                    <html>
                    <body style="font-family: Arial;">
                        <h2>SMTP Configuration Test Email</h2>
                        <p>If you received this email, your SMTP configuration is working correctly!</p>
                        <p><strong>Sent at:</strong> ' . date('Y-m-d H:i:s') . '</p>
                        <p><strong>From:</strong> ' . htmlspecialchars(SMTP_FROM_EMAIL) . '</p>
                        <hr>
                        <p><em>This is an automated test email from your electricity billing system.</em></p>
                    </body>
                    </html>';
                    
                    $mail->send();
                    
                    echo '<div class="result success">✅ Test email sent successfully to: ' . htmlspecialchars($testEmail) . '</div>';
                    echo '<div class="result info">ℹ️ Please check your email (including spam folder) within a few minutes.</div>';
                    
                } catch (Exception $e) {
                    echo '<div class="result error">❌ Failed to send test email</div>';
                    echo '<div class="result error"><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
            }
        }
        ?>
        
        <form method="POST" style="margin-top: 15px;">
            <input type="email" name="test_email_address" placeholder="Enter your email address" required style="padding: 8px; width: 300px; border: 1px solid #ccc; border-radius: 4px;">
            <button type="submit" name="test_email" class="btn btn-primary" style="margin-left: 10px;">Send Test Email</button>
        </form>
    </div>

    <?php
    // Test 5: System Information
    ?>
    <div class="test-container">
        <div class="test-title">5️⃣ System Information</div>
        
        <div class="config-row">
            <span class="label">PHP Version:</span>
            <span class="value"><?= phpversion() ?></span>
        </div>
        <div class="config-row">
            <span class="label">OS:</span>
            <span class="value"><?= php_uname() ?></span>
        </div>
        <div class="config-row">
            <span class="label">PHP mail() function:</span>
            <span class="value"><?= ini_get('mail.host') ? ini_get('mail.host') : 'Not configured' ?></span>
        </div>
        <div class="config-row">
            <span class="label">Error Reporting:</span>
            <span class="value"><?= error_reporting() ?></span>
        </div>
        <div class="config-row">
            <span class="label">Log File:</span>
            <span class="value"><?= ini_get('error_log') ?: 'Default system log' ?></span>
        </div>
    </div>

    <?php
    // Test 6: Email Log File
    ?>
    <div class="test-container">
        <div class="test-title">6️⃣ Email Debug Log</div>
        
        <?php
        $logFile = __DIR__ . '/email_debug.log';
        if (file_exists($logFile)) {
            $logContent = file_get_contents($logFile);
            $lines = explode("\n", $logContent);
            $lastLines = array_filter(array_slice($lines, -50));
            
            if (!empty($lastLines)) {
                echo '<div class="result info" style="max-height: 400px; overflow-y: auto; font-size: 12px; background: #f9f9f9; font-family: monospace;">';
                echo '<strong>Last 50 lines from email_debug.log:</strong><br><br>';
                foreach (array_reverse($lastLines) as $line) {
                    echo htmlspecialchars($line) . '<br>';
                }
                echo '</div>';
            } else {
                echo '<div class="result warning">⚠️ Log file exists but is empty</div>';
            }
        } else {
            echo '<div class="result warning">⚠️ No email debug log found yet (will be created after first email send)</div>';
        }
        ?>
    </div>

    <div class="button-group">
        <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        <button onclick="location.reload()" class="btn btn-primary">🔄 Refresh Test</button>
    </div>

</body>
</html>

<?php
ob_end_flush();
?>
