<?php
// login.php
require_once 'config.php';
require_once 'db_connect.php';

// Already logged in?
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password FROM admin WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            session_regenerate_id(true);
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — State Electricity Board</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&family=IBM+Plex+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Extra login animations */
        .login-box { animation: slideUp 0.5s ease-out; }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .login-emblem { animation: pulse 2s infinite; }
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(232,169,0,0.4); }
            50%       { box-shadow: 0 0 0 12px rgba(232,169,0,0); }
        }
        .floating-hint {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            color: rgba(255,255,255,0.35);
            font-size: 11px;
            text-align: center;
            z-index: 1;
            white-space: nowrap;
        }
        .login-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 18px 0;
            color: #bbb;
            font-size: 11px;
        }
        .login-divider::before, .login-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e0e7ef;
        }
        .input-label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #3a4a5a;
            margin-bottom: 6px;
            display: block;
        }
        .login-alert {
            background: #fff0f0;
            border: 1px solid #ffcdd2;
            border-left: 4px solid #c62828;
            border-radius: 4px;
            padding: 10px 14px;
            color: #c62828;
            font-size: 13px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .show-pw {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #888;
            cursor: pointer;
            padding: 0;
            font-size: 16px;
        }
        .show-pw:hover { color: #1a4480; }
    </style>
</head>
<body class="login-page">

    <!-- Background decoration -->
    <div style="position:absolute;top:0;left:0;right:0;bottom:0;overflow:hidden;z-index:0;">
        <div style="position:absolute;top:-100px;right:-100px;width:400px;height:400px;border-radius:50%;background:rgba(255,255,255,0.03);"></div>
        <div style="position:absolute;bottom:-150px;left:-80px;width:500px;height:500px;border-radius:50%;background:rgba(255,255,255,0.03);"></div>
        <div style="position:absolute;top:40%;left:20%;width:2px;height:100px;background:rgba(232,169,0,0.2);transform:rotate(30deg);"></div>
        <div style="position:absolute;top:20%;right:25%;width:2px;height:150px;background:rgba(232,169,0,0.15);transform:rotate(-20deg);"></div>
    </div>

    <div class="login-box">
        <!-- Header -->
        <div class="login-header">
            <div class="login-emblem">⚡</div>
            <div class="login-title">STATE ELECTRICITY BOARD</div>
            <div class="login-sub">GOVERNMENT ELECTRICITY DEPARTMENT</div>
            <div style="margin-top:10px;font-size:11px;color:#7ba8d4;letter-spacing:1px;">SECURE ADMIN ACCESS PORTAL</div>
        </div>

        <!-- Body -->
        <div class="login-body">
            <div style="text-align:center;margin-bottom:22px;">
                <div style="font-size:13px;color:#5a6a7a;">Enter your administrator credentials to continue</div>
            </div>

            <?php if ($error): ?>
            <div class="login-alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="login.php" autocomplete="off">
                <div style="margin-bottom:16px;">
                    <label class="input-label" for="username">
                        <i class="bi bi-person-fill"></i> Username
                    </label>
                    <div class="login-input-group">
                        <i class="bi bi-person login-input-icon"></i>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="login-input"
                            placeholder="Enter admin username"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div style="margin-bottom:22px;">
                    <label class="input-label" for="password">
                        <i class="bi bi-lock-fill"></i> Password
                    </label>
                    <div class="login-input-group" style="position:relative;">
                        <i class="bi bi-lock login-input-icon"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="login-input"
                            placeholder="Enter password"
                            required
                        >
                        <button type="button" class="show-pw" onclick="togglePw()" title="Show/Hide password">
                            <i class="bi bi-eye" id="pwEyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    <i class="bi bi-shield-lock-fill"></i>
                    &nbsp; SECURE LOGIN
                </button>
            </form>

            <div class="login-divider">Default Credentials</div>
            <div style="text-align:center;font-size:12px;color:#888;">
                <span style="background:#f0f4f8;padding:4px 12px;border-radius:3px;font-family:'IBM Plex Mono',monospace;">
                    admin &nbsp;/&nbsp; admin123
                </span>
            </div>
        </div>

        <!-- Footer bar -->
        <div class="login-footer-bar">
            &copy; <?= date('Y') ?> State Electricity Board — Government of India &nbsp;|&nbsp;
            Unauthorized access is strictly prohibited
        </div>
    </div>

    <div class="floating-hint">
        <i class="bi bi-shield-check"></i>
        256-bit SSL Encrypted Connection &nbsp;|&nbsp; <?= date('d M Y') ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePw() {
            const pw = document.getElementById('password');
            const icon = document.getElementById('pwEyeIcon');
            if (pw.type === 'password') {
                pw.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                pw.type = 'password';
                icon.className = 'bi bi-eye';
            }
        }
    </script>
</body>
</html>
