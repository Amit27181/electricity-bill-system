<?php
// test_email.php — Email Test File (FIXED)
// Yeh file project folder mein rakho aur browser mein kholo:
// http://localhost/electricity-billing/test_email.php
// Use ke baad DELETE kar do!

require_once 'config.php';

// Autoload pehle load karo
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

echo '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Email Test</title>
<style>
body{font-family:Arial,sans-serif;max-width:700px;margin:30px auto;padding:20px;background:#f0f4f8;}
.card{background:white;border-radius:6px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,0.1);}
h2{color:#0a2342;border-bottom:3px solid #e8a900;padding-bottom:10px;}
h3{color:#1a4480;margin-top:24px;}
.ok{background:#e8f5e9;border-left:4px solid #2e7d32;padding:12px 16px;border-radius:4px;margin:8px 0;color:#1b5e20;}
.fail{background:#ffebee;border-left:4px solid #c62828;padding:12px 16px;border-radius:4px;margin:8px 0;color:#b71c1c;}
.info{background:#e3f2fd;border-left:4px solid #1565c0;padding:12px 16px;border-radius:4px;margin:8px 0;color:#0d47a1;}
code{background:#f5f5f5;padding:3px 8px;border-radius:3px;font-size:13px;}
input[type=email]{padding:8px 12px;border:1px solid #ccc;border-radius:4px;width:260px;font-size:14px;}
button{background:#1a4480;color:white;border:none;padding:9px 18px;border-radius:4px;cursor:pointer;font-size:14px;}
</style></head><body><div class="card">
<h2>&#9889; SEB Email Test Panel</h2>';

// CHECK 1: Composer
echo '<h3>&#128204; Check 1: PHPMailer Installed?</h3>';
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    echo '<div class="fail">&#10060; Composer install nahi hua!<br><br>
    CMD mein yeh run karo:<br>
    <code>cd C:\xampp\htdocs\electricity-billing</code><br><br>
    <code>composer require phpmailer/phpmailer dompdf/dompdf</code></div>';
    echo '</div></body></html>';
    exit;
}
echo '<div class="ok">&#10003; Composer autoload mila!</div>';

if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo '<div class="fail">&#10060; PHPMailer class nahi mili!<br>
    CMD: <code>composer require phpmailer/phpmailer</code></div>';
    echo '</div></body></html>';
    exit;
}
echo '<div class="ok">&#10003; PHPMailer ready hai!</div>';

// CHECK 2: Config
echo '<h3>&#128204; Check 2: Email Config</h3>';
$configOk = true;

if (SMTP_USERNAME === 'YAHAN_APNI_GMAIL@gmail.com' || empty(SMTP_USERNAME)) {
    echo '<div class="fail">&#10060; config.php mein Gmail set nahi ki! SMTP_USERNAME khaali hai.</div>';
    $configOk = false;
} else {
    echo '<div class="ok">&#10003; Gmail: <strong>' . htmlspecialchars(SMTP_USERNAME) . '</strong></div>';
}

if (SMTP_PASSWORD === 'YAHAN_APP_PASSWORD_DAALO' || empty(SMTP_PASSWORD)) {
    echo '<div class="fail">&#10060; App Password set nahi! SMTP_PASSWORD khaali hai.</div>';
    $configOk = false;
} else {
    $len = strlen(str_replace(' ', '', SMTP_PASSWORD));
    echo '<div class="ok">&#10003; Password set hai (' . $len . ' chars)</div>';
    if ($len !== 16) {
        echo '<div class="fail">&#9888; App Password 16 characters ka hona chahiye! Abhi: ' . $len . '</div>';
    }
}

// CHECK 3: Send Email
echo '<h3>&#128204; Check 3: Test Email Bhejo</h3>';
$testTo = trim($_GET['to'] ?? '');

if (!$testTo) {
    echo '<div class="info">Apni email daalo aur test karo:<br><br>
    <form method="GET">
        <input type="email" name="to" placeholder="apki@email.com" required>
        &nbsp;<button type="submit">&#9993; Email Bhejo</button>
    </form></div>';
} elseif (!$configOk) {
    echo '<div class="fail">&#10060; Pehle config.php mein Gmail aur App Password set karo!</div>';
} else {
    echo '<div class="info">&#8987; Bheja ja raha hai: <strong>' . htmlspecialchars($testTo) . '</strong></div>';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($testTo);
        $mail->isHTML(true);
        $mail->Subject = 'Test Email — State Electricity Board';
        $mail->Body    = '<div style="font-family:Arial;padding:20px;border:2px solid #0a2342;border-radius:6px;max-width:400px;">
            <h2 style="color:#0a2342;">&#9889; State Electricity Board</h2>
            <p style="color:#2e7d32;font-size:16px;"><strong>&#10003; Email System Working!</strong></p>
            <p>Yeh test email hai. Agar aaya toh system bilkul sahi hai!</p>
            <p style="color:#888;font-size:12px;">State Electricity Board | Government of India</p>
        </div>';
        $mail->AltBody = 'Test email from SEB. Email working correctly!';
        $mail->send();

        echo '<div class="ok" style="font-size:15px;">
        &#10003; <strong>EMAIL SEND HO GAYI!</strong><br><br>
        <strong>' . htmlspecialchars($testTo) . '</strong> check karo inbox mein!<br>
        (Spam folder bhi dekh lena)<br><br>
        &#127881; System poora ready hai! Ab bills ki email automatically jayegi.
        </div>';

    } catch (PHPMailer\PHPMailer\Exception $e) {
        echo '<div class="fail">&#10060; <strong>Email nahi gayi!</strong><br><br>
        Error: <code>' . htmlspecialchars($mail->ErrorInfo) . '</code><br><br>
        <strong>Fix:</strong><br>
        &bull; App Password 16 chars ka hona chahiye<br>
        &bull; 2-Step Verification ON karo Gmail mein<br>
        &bull; SMTP_USERNAME aur SMTP_FROM_EMAIL same Gmail ID honi chahiye<br>
        &bull; Internet check karo</div>';
    }
}

// CHECK 4: Dompdf
echo '<h3>&#128204; Check 4: PDF (Dompdf)</h3>';
if (class_exists('Dompdf\Dompdf')) {
    echo '<div class="ok">&#10003; Dompdf ready hai — PDF download kaam karega!</div>';
} else {
    echo '<div class="fail">&#10060; Dompdf nahi mila!<br>
    CMD: <code>composer require dompdf/dompdf</code></div>';
}

echo '<br><hr><p style="color:#888;font-size:12px;">&#9888; Kaam ho jaye to yeh file DELETE kar do!</p>
<p><a href="dashboard.php" style="color:#1a4480;">&#8592; Dashboard</a></p>
</div></body></html>';
