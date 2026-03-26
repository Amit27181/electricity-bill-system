<?php
// send_email.php
// PHPMailer email sending with PDF attachment

/**
 * Debug log function with consistent formatting
 */
function emailDebugLog(string $message): void {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[EMAIL DEBUG $timestamp] $message";
    error_log($logMessage);
    // Also log to a dedicated email log file for easier debugging
    @error_log($logMessage, 3, __DIR__ . '/email_debug.log');
}

/**
 * Send electricity bill email with PDF attachment
 * @param PDO $pdo
 * @param int $bill_id
 * @return bool
 */
function sendBillEmail(PDO $pdo, int $bill_id): bool {
    emailDebugLog("=== Starting email send for bill ID: $bill_id ===");
    
    // Fetch bill data
    $stmt = $pdo->prepare('
        SELECT b.*, c.name, c.meter_number, c.address, c.mobile, c.email, c.connection_type,
               mr.previous_reading, mr.current_reading, mr.units, mr.reading_date
        FROM bills b
        JOIN customers c ON c.id = b.customer_id
        JOIN meter_readings mr ON mr.id = b.reading_id
        WHERE b.id = ?
    ');
    $stmt->execute([$bill_id]);
    $bill = $stmt->fetch();

    if (!$bill) {
        emailDebugLog("ERROR: Bill ID $bill_id not found in database");
        return false;
    }
    
    if (empty($bill['email'])) {
        emailDebugLog("ERROR: No email address found for customer (ID: {$bill['customer_id']})");
        return false;
    }

    emailDebugLog("Bill found - Customer: {$bill['name']}, Email: {$bill['email']}");
    
    // Verify SMTP configuration
    emailDebugLog("SMTP Configuration Check:");
    emailDebugLog("  - Host: " . SMTP_HOST);
    emailDebugLog("  - Port: " . SMTP_PORT);
    emailDebugLog("  - Security: " . SMTP_SECURE);
    emailDebugLog("  - Auth: " . (SMTP_AUTH ? 'true' : 'false'));
    emailDebugLog("  - From Email: " . SMTP_FROM_EMAIL);
    emailDebugLog("  - Username: " . SMTP_USERNAME);
    emailDebugLog("  - Password Length: " . strlen(SMTP_PASSWORD) . " characters");
    
    // Generate PDF
    emailDebugLog("Generating PDF...");
    $pdfData = generateBillPDF($bill);
    emailDebugLog("PDF generated - Size: " . strlen($pdfData) . " bytes");

    // Try PHPMailer
    $mailerFile = __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
    if (!file_exists($mailerFile)) {
        emailDebugLog("WARNING: PHPMailer not found at $mailerFile, falling back to mail() function");
        return sendFallbackEmail($bill, $pdfData);
    }

    require_once __DIR__ . '/vendor/phpmailer/src/Exception.php';
    require_once __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/vendor/phpmailer/src/SMTP.php';

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Enable SMTP debug (0=off, 1=errors+messages, 2=messages, 3=low-level debug, 4=very detailed)
        $mail->SMTPDebug = 1;
        $mail->Debugoutput = function($message, $level) {
            emailDebugLog("PHPMailer Debug [$level]: " . trim($message));
        };

        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = SMTP_AUTH;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        
        // Set timeout for SMTP connection
        $mail->Timeout = 10;
        $mail->ConnectTimeout = 10;

        emailDebugLog("PHPMailer configuration applied");

        // Sender
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        emailDebugLog("From address set: {$mail->From}");

        // Recipient
        $mail->addAddress($bill['email'], $bill['name']);
        emailDebugLog("Recipient added: {$bill['email']}");

        // Attach PDF
        $pdfFilename = 'Bill_' . $bill['bill_number'] . '.pdf';
        $mail->addStringAttachment($pdfData, $pdfFilename, 'base64', 'application/pdf');
        emailDebugLog("PDF attachment added: $pdfFilename");

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your Electricity Bill — ' . $bill['bill_number'];
        $mail->Body    = getEmailBody($bill);
        $mail->AltBody = getEmailBodyPlain($bill);
        emailDebugLog("Email content prepared - Subject: {$mail->Subject}");

        emailDebugLog("Attempting to send email...");
        $mail->send();
        emailDebugLog("Email sent successfully!");

        // Mark email sent
        $pdo->prepare('UPDATE bills SET email_sent = 1 WHERE id = ?')->execute([$bill_id]);
        emailDebugLog("Database updated - email_sent flag set to 1");
        
        emailDebugLog("=== Email send completed successfully ===");
        return true;

    } catch (Exception $e) {
        emailDebugLog("ERROR: Exception occurred during email send");
        emailDebugLog("Exception Type: " . get_class($e));
        emailDebugLog("Error Code: " . $e->getCode());
        emailDebugLog("Error Message: " . $e->getMessage());
        emailDebugLog("Full Stack Trace: " . $e->getTraceAsString());
        emailDebugLog("=== Email send FAILED ===");
        return false;
    }
}

/**
 * Generate PDF as string using Dompdf
 */
function generateBillPDF(array $bill): string {
    // Check if Dompdf is available
    $dompdf_autoload = __DIR__ . '/vendor/dompdf/autoload.inc.php';

    if (file_exists($dompdf_autoload)) {
        require_once $dompdf_autoload;
        $dompdf = new Dompdf\Dompdf();
        $dompdf->loadHtml(getBillHTML($bill));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output();
    }

    // Fallback: return HTML as plain text PDF placeholder
    // In real deployment, install Dompdf via Composer
    return '%PDF-1.4 Placeholder - Install Dompdf for real PDF generation';
}

/**
 * Generate bill HTML for PDF
 */
function getBillHTML(array $bill): string {
    require_once __DIR__ . '/config.php';
    $words = numberToWords((float)$bill['total_amount']);
    $u = (int)$bill['units'];
    $s1 = min($u, 100); $s2 = max(0,min($u-100,200)); $s3 = max(0,$u-300);
    $dueDate = date('d-M-Y', strtotime($bill['bill_date'].' +15 days'));

    return '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  body{font-family:DejaVu Sans,Arial,sans-serif;font-size:11px;color:#000;margin:0;padding:0;}
  .header{background:#0a2342;color:#e8a900;text-align:center;padding:16px;border-bottom:4px solid #e8a900;}
  .org-name{font-size:18px;font-weight:bold;letter-spacing:3px;}
  .org-sub{font-size:9px;color:#aabbd0;letter-spacing:2px;margin-top:3px;}
  .receipt-title{font-size:14px;font-weight:bold;color:#fff;margin-top:6px;}
  .deco{height:6px;background:repeating-linear-gradient(90deg,#e8a900 0,#e8a900 20px,#0a2342 20px,#0a2342 40px);}
  .meta-row{display:table;width:100%;background:#f0f4f8;border-bottom:1px solid #ccc;padding:8px 16px;}
  .meta-cell{display:inline-block;margin-right:30px;padding:4px 0;}
  .label{font-size:8px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#5a6a7a;}
  .value{font-size:12px;font-weight:bold;color:#0a2342;}
  .sec-header{background:#1a4480;color:#fff;padding:4px 16px;font-size:9px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;}
  .info-table{width:100%;border-collapse:collapse;}
  .info-table td{padding:7px 16px;border-bottom:1px dashed #d8e2ec;border-right:1px dashed #d8e2ec;font-size:11px;}
  .charge-table{width:100%;border-collapse:collapse;margin:8px 16px;width:calc(100% - 32px);}
  .charge-table th{background:#f0f4f8;padding:6px 10px;text-align:left;font-size:10px;border-bottom:2px solid #ccc;}
  .charge-table td{padding:6px 10px;border-bottom:1px dashed #d8e2ec;}
  .amt{text-align:right;}
  .total-bar{background:#0a2342;color:#e8a900;padding:12px 16px;display:table;width:100%;}
  .total-lbl{font-size:14px;font-weight:bold;letter-spacing:2px;display:table-cell;}
  .total-val{font-size:20px;font-weight:bold;color:#fff;display:table-cell;text-align:right;}
  .words{background:#fffbe6;padding:8px 16px;border-top:1px solid #e8d800;font-size:10px;font-style:italic;}
  .footer{text-align:center;font-size:9px;color:#888;padding:8px 16px;font-style:italic;border-top:1px solid #ccc;}
</style>
</head>
<body>
<div class="header">
  <div class="org-name">&#9889; STATE ELECTRICITY BOARD</div>
  <div class="org-sub">GOVERNMENT ELECTRICITY DEPARTMENT</div>
  <div class="receipt-title">ELECTRICITY BILL / PAYMENT RECEIPT</div>
</div>
<div class="deco"></div>

<div style="padding:10px 16px;background:#f0f4f8;border-bottom:1px solid #ccc;">
  <table style="width:100%;"><tr>
    <td><span class="label">Bill Number</span><br><span class="value">'.$bill['bill_number'].'</span></td>
    <td><span class="label">Bill Date</span><br><span class="value">'.date('d-M-Y',strtotime($bill['bill_date'])).'</span></td>
    <td><span class="label">Reading Date</span><br><span class="value">'.date('d-M-Y',strtotime($bill['reading_date'])).'</span></td>
    <td><span class="label">Due Date</span><br><span class="value" style="color:#c62828;">'.$dueDate.'</span></td>
  </tr></table>
</div>

<div class="sec-header">Consumer Information</div>
<table class="info-table">
  <tr>
    <td><span class="label">Consumer Name</span><br><span class="value">'.htmlspecialchars($bill['name']).'</span></td>
    <td><span class="label">Meter Number</span><br><span class="value">'.htmlspecialchars($bill['meter_number']).'</span></td>
  </tr>
  <tr>
    <td colspan="2"><span class="label">Address</span><br><span class="value">'.htmlspecialchars($bill['address']).'</span></td>
  </tr>
  <tr>
    <td><span class="label">Mobile</span><br>'.htmlspecialchars($bill['mobile']).'</td>
    <td><span class="label">Connection Type</span><br>'.htmlspecialchars($bill['connection_type']).'</td>
  </tr>
</table>

<div class="sec-header">Meter Reading Details</div>
<div style="padding:8px 16px;">
<table style="width:100%;border-collapse:collapse;">
  <tr style="background:#f0f4f8;">
    <th style="padding:6px;border:1px solid #ccc;font-size:10px;">Previous Reading</th>
    <th style="padding:6px;border:1px solid #ccc;font-size:10px;">Current Reading</th>
    <th style="padding:6px;border:1px solid #ccc;font-size:10px;">Units Consumed</th>
  </tr>
  <tr>
    <td style="padding:8px;border:1px solid #ccc;text-align:center;font-size:14px;font-weight:bold;">'.$bill['previous_reading'].' kWh</td>
    <td style="padding:8px;border:1px solid #ccc;text-align:center;font-size:14px;font-weight:bold;">'.$bill['current_reading'].' kWh</td>
    <td style="padding:8px;border:1px solid #ccc;text-align:center;font-size:16px;font-weight:bold;color:#0a2342;">'.$bill['units'].' kWh</td>
  </tr>
</table>
</div>

<div class="sec-header">Bill Summary</div>
<div style="padding:8px 16px;">
<table class="charge-table">
  <thead><tr><th>Description</th><th>Details</th><th class="amt">Amount (&#8377;)</th></tr></thead>
  <tbody>
    <tr><td>Energy Charges</td><td>'.$bill['units'].' units @ slab rates</td><td class="amt">&#8377;'.number_format($bill['energy_charge'],2).'</td></tr>
    '.($s1>0?'<tr><td style="padding-left:20px;color:#555;">Slab 1: 0-100 units</td><td>'.$s1.' x &#8377;3.00</td><td class="amt">&#8377;'.number_format($s1*3,2).'</td></tr>':'').'
    '.($s2>0?'<tr><td style="padding-left:20px;color:#555;">Slab 2: 101-300 units</td><td>'.$s2.' x &#8377;5.00</td><td class="amt">&#8377;'.number_format($s2*5,2).'</td></tr>':'').'
    '.($s3>0?'<tr><td style="padding-left:20px;color:#555;">Slab 3: Above 300 units</td><td>'.$s3.' x &#8377;7.00</td><td class="amt">&#8377;'.number_format($s3*7,2).'</td></tr>':'').'
    <tr><td>Fixed / Meter Charge</td><td>Monthly fixed charges</td><td class="amt">&#8377;'.number_format($bill['fixed_charge'],2).'</td></tr>
    <tr><td>GST</td><td>5% on (Energy + Fixed)</td><td class="amt">&#8377;'.number_format($bill['gst'],2).'</td></tr>
  </tbody>
</table>
</div>

<div class="total-bar">
  <span class="total-lbl">TOTAL AMOUNT PAYABLE</span>
  <span class="total-val">&#8377; '.number_format($bill['total_amount'],2).'</span>
</div>
<div class="words">Amount in Words: <strong>'.htmlspecialchars($words).'</strong></div>

<div style="padding:10px 16px;border-top:1px dashed #ccc;">
  <strong>Due Date:</strong> '.$dueDate.' &nbsp;|&nbsp; Late payment surcharge of 2% applicable after due date.
</div>

<div class="footer">
  This is a computer generated bill and does not require a signature. | Helpline: 1912 (Toll Free) | State Electricity Board
</div>
<div class="deco"></div>
</body>
</html>';
}

/**
 * HTML email body
 */
function getEmailBody(array $bill): string {
    $dueDate = date('d M Y', strtotime($bill['bill_date'].' +15 days'));
    return '
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;font-size:14px;color:#333;background:#f0f4f8;margin:0;padding:20px;}
.wrap{max-width:600px;margin:0 auto;background:white;border:1px solid #c8d4e0;border-radius:6px;overflow:hidden;}
.header{background:#0a2342;color:white;padding:20px;text-align:center;}
.header h1{font-size:20px;margin:0;color:#e8a900;letter-spacing:2px;}
.header p{margin:4px 0 0;font-size:11px;color:#aabbd0;}
.body{padding:24px;}
.bill-box{background:#f8f9fa;border:1px solid #dde4ec;border-radius:4px;padding:16px;margin:16px 0;}
.bill-row{display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px dashed #dde4ec;font-size:13px;}
.total-row{display:flex;justify-content:space-between;padding:10px 0;font-size:16px;font-weight:bold;border-top:2px solid #0a2342;color:#0a2342;}
.footer{background:#f0f4f8;padding:14px;text-align:center;font-size:11px;color:#888;}
</style></head>
<body>
<div class="wrap">
<div class="header">
  <h1>⚡ STATE ELECTRICITY BOARD</h1>
  <p>GOVERNMENT ELECTRICITY DEPARTMENT</p>
</div>
<div class="body">
  <p>Dear <strong>'.htmlspecialchars($bill['name']).'</strong>,</p>
  <p>Please find attached your electricity bill for this billing period. The details are summarised below:</p>
  <div class="bill-box">
    <div class="bill-row"><span>Bill Number</span><span><strong>'.htmlspecialchars($bill['bill_number']).'</strong></span></div>
    <div class="bill-row"><span>Meter Number</span><span>'.htmlspecialchars($bill['meter_number']).'</span></div>
    <div class="bill-row"><span>Units Consumed</span><span>'.$bill['units'].' kWh</span></div>
    <div class="bill-row"><span>Bill Date</span><span>'.date('d M Y',strtotime($bill['bill_date'])).'</span></div>
    <div class="bill-row"><span>Due Date</span><span style="color:#c62828;font-weight:bold;">'.$dueDate.'</span></div>
    <div class="bill-row"><span>Energy Charges</span><span>&#8377;'.number_format($bill['energy_charge'],2).'</span></div>
    <div class="bill-row"><span>Fixed Charges</span><span>&#8377;'.number_format($bill['fixed_charge'],2).'</span></div>
    <div class="bill-row"><span>GST (5%)</span><span>&#8377;'.number_format($bill['gst'],2).'</span></div>
    <div class="total-row"><span>TOTAL PAYABLE</span><span>&#8377;'.number_format($bill['total_amount'],2).'</span></div>
  </div>
  <p style="color:#c62828;"><strong>&#9888; Please pay before '.$dueDate.' to avoid late payment charges.</strong></p>
  <p>For any queries, please call our helpline: <strong>1912</strong> (Toll Free)</p>
  <p>Regards,<br><strong>State Electricity Board</strong><br>Government Electricity Department</p>
</div>
<div class="footer">
  This is an automated email. Please do not reply. | Bill PDF is attached to this email.<br>
  &copy; '.date('Y').' State Electricity Board
</div>
</div>
</body></html>';
}

/**
 * Plain text email body
 */
function getEmailBodyPlain(array $bill): string {
    $dueDate = date('d M Y', strtotime($bill['bill_date'].' +15 days'));
    return "Dear {$bill['name']},

Please find attached your electricity bill.

Bill Number  : {$bill['bill_number']}
Meter Number : {$bill['meter_number']}
Units        : {$bill['units']} kWh
Bill Date    : ".date('d M Y',strtotime($bill['bill_date']))."
Due Date     : $dueDate
Total Amount : Rs.".number_format($bill['total_amount'],2)."

Please pay before $dueDate to avoid late payment surcharge.

For queries: 1912 (Toll Free)

Regards,
State Electricity Board
Government of India";
}

/**
 * Fallback email using PHP mail() (without attachment)
 */
function sendFallbackEmail(array $bill, string $pdfData): bool {
    emailDebugLog("=== Using fallback mail() function ===");
    
    if (empty($bill['email'])) {
        emailDebugLog("ERROR: No email address for fallback mail");
        return false;
    }
    
    $to      = $bill['email'];
    $subject = 'Your Electricity Bill — ' . $bill['bill_number'];
    $headers = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    $body = getEmailBodyPlain($bill);
    
    emailDebugLog("Fallback Email Details:");
    emailDebugLog("  - To: $to");
    emailDebugLog("  - Subject: $subject");
    emailDebugLog("  - Headers: " . str_replace("\r\n", " | ", $headers));
    
    $result = mail($to, $subject, $body, $headers);
    
    if ($result) {
        emailDebugLog("Fallback mail() returned true - email queued");
    } else {
        emailDebugLog("ERROR: Fallback mail() returned false - check mail server configuration");
    }
    
    return $result;
}
