<?php
require_once 'includes/auth.php';
require_once '../includes/db.php';

$token = trim((string)($_GET['token'] ?? ''));
$error = '';
$success = '';
$resetRow = null;

if ($token !== '') {
    $tokenHash = hash('sha256', $token);
    $stmt = $conn->prepare('SELECT pr.id, pr.admin_id, pr.expires_at, pr.used FROM password_resets pr WHERE pr.token_hash=? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $res = $stmt->get_result();
        $resetRow = $res ? $res->fetch_assoc() : null;
        $stmt->close();
    }
}

$validToken = $resetRow && (int)$resetRow['used'] === 0 && strtotime($resetRow['expires_at']) > time();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $newPass = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (strlen($newPass) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($newPass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hashed  = password_hash($newPass, PASSWORD_DEFAULT);
        $adminId = (int)$resetRow['admin_id'];
        $resetId = (int)$resetRow['id'];

        $up = $conn->prepare('UPDATE admin_users SET password=? WHERE id=?');
        $up->bind_param('si', $hashed, $adminId);
        $up->execute();
        $up->close();

        $mk = $conn->prepare('UPDATE password_resets SET used=1 WHERE id=?');
        $mk->bind_param('i', $resetId);
        $mk->execute();
        $mk->close();

        $success = 'Your password has been reset successfully. You can now log in.';
        $validToken = false;
    }
} elseif (!$validToken && !$success) {
    $error = 'This password reset link is invalid or has expired.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - NWP Chief Ministry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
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
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #8e1e31 0%, #6b1423 100%);
            border-color: #c8a415;
            color: white;
        }
        .form-control { border-radius: 8px; padding: 12px; }
        .input-group-text { border-radius: 8px 0 0 8px; background: #faf7f8; color: #6b1423; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-logo">
        <div style="font-size:2.5rem;color:#6b1423;"><i class="fas fa-lock-open"></i></div>
        <h4>Reset Password</h4>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success small"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
    <a href="login.php" class="btn-login text-center d-block text-decoration-none mt-3">Go to Login</a>
    <?php elseif ($error): ?>
    <div class="alert alert-danger small"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($validToken): ?>
    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label fw-semibold">New Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" class="form-control" name="new_password" id="newPass" placeholder="Min 6 characters" required>
                <button type="button" class="input-group-text bg-white js-toggle-pw" data-target="newPass" style="border-radius:0 8px 8px 0;cursor:pointer;">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label fw-semibold">Confirm Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" class="form-control" name="confirm_password" id="confirmPass" placeholder="Repeat password" required>
                <button type="button" class="input-group-text bg-white js-toggle-pw" data-target="confirmPass" style="border-radius:0 8px 8px 0;cursor:pointer;">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
        </div>
        <button type="submit" class="btn-login">Update Password</button>
    </form>
    <?php endif; ?>

    <?php if (!$success): ?>
    <div class="text-center mt-4">
        <a href="login.php" class="text-decoration-none small fw-semibold" style="color:#6b1423;">
            <i class="fas fa-arrow-left me-1"></i>Back to Login
        </a>
    </div>
    <?php endif; ?>
</div>
<script>
document.querySelectorAll('.js-toggle-pw').forEach(btn => {
    btn.addEventListener('click', () => {
        const inp = document.getElementById(btn.dataset.target);
        const icon = btn.querySelector('i');
        const isPw = inp.type === 'password';
        inp.type = isPw ? 'text' : 'password';
        icon.className = isPw ? 'fas fa-eye-slash' : 'fas fa-eye';
    });
});
</script>
</body>
</html>
