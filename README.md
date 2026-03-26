# ⚡ State Electricity Board — Bill Management System
**A fully working Government-style Electricity Billing Web Application**

---

## 📋 REQUIREMENTS
- XAMPP (Apache + MySQL + PHP 8.0+)
- Composer (for PHPMailer + Dompdf)
- Gmail account (for email)

---

## 🚀 STEP-BY-STEP SETUP

### STEP 1: Place Files
Copy the entire `electricity-billing/` folder to:
```
C:\xampp\htdocs\electricity-billing\
```

### STEP 2: Create Database
1. Start XAMPP → Start **Apache** and **MySQL**
2. Open browser → Go to `http://localhost/phpmyadmin`
3. Click **"New"** (left sidebar) → Create database named `electricity_billing_demo`
4. Select `electricity_billing_demo` database
5. Click **"Import"** tab
6. Choose file → Select `database.sql` from this project
7. Click **"Go"** — Database is ready!

### STEP 3: Install Composer Dependencies (PHPMailer + Dompdf)

**Download Composer first:**
- Windows: https://getcomposer.org/Composer-Setup.exe
- Run the installer

**Then in Command Prompt:**
```bash
cd C:\xampp\htdocs\electricity-billing
composer install
```

This installs:
- `phpmailer/phpmailer` — for sending emails with PDF
- `dompdf/dompdf` — for generating PDF bills

### STEP 4: Configure Email (Gmail SMTP)

**Get Gmail App Password:**
1. Go to https://myaccount.google.com
2. Security → 2-Step Verification (enable if not done)
3. App passwords → Create new → Name it "SEB Billing"
4. Copy the 16-character password

**Edit `config.php`:**
```php
define('SMTP_USERNAME', 'your_email@gmail.com');  // Your Gmail
define('SMTP_PASSWORD', 'xxxx xxxx xxxx xxxx');    // App Password (no spaces)
define('SMTP_FROM_EMAIL', 'your_email@gmail.com'); // Same Gmail
```

### STEP 5: Launch Application
Open browser → Go to: `http://localhost/electricity-billing/login.php`

**Default Login:**
- Username: `admin`
- Password: `admin123`

---

## 📁 PROJECT STRUCTURE

```
electricity-billing/
├── login.php               ← Login page (secure)
├── logout.php              ← Logout handler
├── dashboard.php           ← Admin dashboard with stats
├── add_customer.php        ← Add new customer
├── edit_customer.php       ← Edit customer
├── view_customers.php      ← List & manage customers
├── meter_reading.php       ← Enter meter readings
├── generate_bill.php       ← Generate bills
├── view_bills.php          ← View all bills
├── print_bill.php          ← Print-ready bill receipt
├── download_bill.php       ← Download bill as PDF
├── resend_email.php        ← Resend bill email
├── send_email.php          ← Email + PDF logic
├── db_connect.php          ← PDO database connection
├── config.php              ← App config + helper functions
├── composer.json           ← Composer dependencies
├── database.sql            ← Full SQL dump
├── includes/
│   ├── header.php          ← Navigation header
│   └── footer.php          ← Footer
├── assets/
│   ├── css/style.css       ← Government-style CSS
│   └── js/main.js          ← JavaScript
└── vendor/                 ← PHPMailer + Dompdf (after composer install)
```

---

## 🔐 SECURITY FEATURES
- Password hashing with `password_hash()` (bcrypt)
- Session-based authentication
- Auto-redirect to login if not authenticated
- PDO prepared statements (SQL injection protection)
- Input validation and sanitization
- CSRF awareness via session handling

---

## 💡 BILL CALCULATION LOGIC

| Slab          | Units        | Rate per Unit |
|---------------|--------------|---------------|
| Slab 1        | 0 – 100      | ₹3.00         |
| Slab 2        | 101 – 300    | ₹5.00         |
| Slab 3        | Above 300    | ₹7.00         |
| Fixed Charge  | (monthly)    | ₹150.00       |
| GST           | 5%           | on subtotal   |

**Example: 250 units**
- Slab 1: 100 × 3 = ₹300
- Slab 2: 150 × 5 = ₹750
- Energy Total: ₹1,050
- Fixed: ₹150
- GST: (1050+150) × 5% = ₹60
- **Total: ₹1,260**

---

## 📧 EMAIL FEATURE
When a bill is generated, the system automatically:
1. Generates a PDF of the bill (using Dompdf)
2. Emails it to the customer's registered email
3. Subject: `Your Electricity Bill — BILL-YYYYMM-XXXXXX`
4. Attaches the PDF as `Bill_BILL-XXXXXXX.pdf`

You can also **resend** any bill email from the Bills list.

---

## 🔄 CHANGE ADMIN PASSWORD
Run in phpMyAdmin → SQL tab:
```sql
UPDATE admin SET password = '$2y$10$YOUR_HASH' WHERE username = 'admin';
```

To generate a hash, run this PHP code once:
```php
echo password_hash('your_new_password', PASSWORD_DEFAULT);
```

---

## ❓ TROUBLESHOOTING

**Database connection failed:**
- Ensure MySQL is running in XAMPP
- Check DB_USER/DB_PASS in `db_connect.php` (default: root / empty)

**Email not sending:**
- Verify Gmail App Password in `config.php`
- Make sure 2FA is enabled on your Gmail
- Check spam folder
- Run `composer install` to install PHPMailer

**PDF not downloading:**
- Run `composer install` to install Dompdf
- Check PHP error log at `C:\xampp\php\logs\php_error_log`

**Vendor folder missing:**
- Run `composer install` in the project folder

---

## 📞 SUPPORT
- SEB Helpline: 1912 (Toll Free)
- Built with PHP 8.0+, Bootstrap 5.3, MySQL
