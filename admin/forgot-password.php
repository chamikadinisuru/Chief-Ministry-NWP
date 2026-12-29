<?php
require_once 'includes/auth.php';
require_once '../includes/db.php';
require_once 'includes/mail-config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$msg = '';
$error = '';

// Ensure password_resets table exists
$conn->query("CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token_hash (token_hash)
)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $identity = trim((string)($_POST['identity'] ?? ''));
    if ($identity === '') {
        $error = 'Please enter your admin username or email address.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, full_name, email FROM admin_users WHERE username=? OR email=? LIMIT 1');
        $stmt->bind_param('ss', $identity, $identity);
        $stmt->execute();
        $res = $stmt->get_result();
        $admin = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$admin || empty($admin['email'])) {
            // Generic message to avoid leaking account existence unless SMTP fails
            $msg = 'If an account with a valid email matches, a password reset link has been sent.';
        } else {
            $rawToken  = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 1800); // 30 minutes
            $adminId   = (int)$admin['id'];

            $ins = $conn->prepare('INSERT INTO password_resets (admin_id, token_hash, expires_at) VALUES (?, ?, ?)');
            $ins->bind_param('iss', $adminId, $tokenHash, $expiresAt);
            $ins->execute();
            $ins->close();

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $dir    = rtrim(dirname($_SERVER['PHP_SELF'] ?? '/cmnew/admin/forgot-password.php'), '/\\');
            $resetUrl = $scheme . '://' . $host . $dir . '/reset-password.php?token=' . urlencode($rawToken);

            $htmlBody = '
                <div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;padding:24px;border:1px solid #e5d8db;border-radius:12px;">
                    <h2 style="color:#6b1423;margin-top:0;">NWP Chief Ministry - Admin Password Reset</h2>
                    <p>Hello <strong>' . htmlspecialchars($admin['full_name'] ?: $admin['username'], ENT_QUOTES, 'UTF-8') . '</strong>,</p>
                    <p>Click the button below to reset your admin panel password. This link expires in 30 minutes.</p>
                    <p style="text-align:center;margin:26px 0;">
                        <a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '"
                           style="background:#6b1423;color:#ffffff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;">
                            Reset Password
                        </a>
                    </p>
                    <p style="font-size:12px;color:#666;">If you did not request this, you can safely ignore this email.</p>
                </div>';

            $smtpErr = null;
            if (send_smtp_mail($admin['email'], 'Admin Password Reset - NWP Chief Ministry', $htmlBody, $smtpErr)) {
                $msg = 'A password reset link has been sent to your registered email address.';
            } else {
                $error = 'Could not send reset email: ' . htmlspecialchars((string)$smtpErr, ENT_QUOTES, 'UTF-8');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - NWP Chief Ministry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            position: relative;
            overflow: hidden;
            background: linear-gradient(-45deg, #1a0509, #6b1423, #141416, #8e1e31);
            background-size: 350% 350%;
            animation: bgGradientShift 14s ease infinite;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Times New Roman', Times, serif;
            padding: 16px;
        }
        @keyframes bgGradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .login-card {
            position: relative;
            z-index: 2;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.55);
            border-top: 4px solid #c8a415;
            border-radius: 18px;
            padding: 38px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.48);
        }
        .login-logo { text-align: center; margin-bottom: 22px; }
        .login-logo h4 { color: #6b1423; font-weight: 700; margin-top: 8px; }
        .btn-login {
            background: linear-gradient(135deg, #6b1423 0%, #470d17 100%);
            color: white;
            border: 1px solid rgba(200, 164, 21, 0.35);
            padding: 12px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 10px;
            width: 100%;
            transition: all 0.25s ease;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #8e1e31 0%, #6b1423 100%);
            border-color: #c8a415;
            color: white;
        }
        .form-control { border-radius: 8px; padding: 12px; }
        .form-control:focus { border-color: #6b1423; box-shadow: 0 0 0 3px rgba(107, 20, 35, 0.18); }
        .input-group-text { border-radius: 8px 0 0 8px; background: #faf7f8; color: #6b1423; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-logo">
        <div style="font-size:2.5rem;color:#6b1423;"><i class="fas fa-key"></i></div>
        <h4>Forgot Password</h4>
        <small class="text-muted">Enter your admin username or email to receive a reset link.</small>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-success small"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger small"><i class="fas fa-exclamation-circle me-2"></i><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="mb-4">
            <label class="form-label fw-semibold">Username or Email</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                <input type="text" class="form-control" name="identity"
                       value="<?= htmlspecialchars($_POST['identity'] ?? '') ?>"
                       placeholder="Enter username or email" required autofocus>
            </div>
        </div>
        <button type="submit" class="btn-login">
            <i class="fas fa-paper-plane me-2"></i>Send Reset Link
        </button>
    </form>

    <div class="text-center mt-4">
        <a href="login.php" class="text-decoration-none small fw-semibold" style="color:#6b1423;">
            <i class="fas fa-arrow-left me-1"></i>Back to Login
        </a>
    </div>
</div>
</body>
</html>
