<?php
// ============================================
// db_connect.php - Database Connection (PDO)
// ============================================

define('DB_HOST', 'localhost'); // local DB host
define('DB_NAME', 'electricity_billing_demo'); // dummy database name
define('DB_USER', 'root'); // default XAMPP user
define('DB_PASS', ''); // default XAMPP password (empty)
define('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('<div style="font-family:Arial;background:#f44336;color:#fff;padding:20px;margin:20px;border-radius:5px;">
        <strong>Database Connection Failed:</strong><br>' . htmlspecialchars($e->getMessage()) . '
        <br><br>Please ensure MySQL is running and the database exists.
    </div>');
}
