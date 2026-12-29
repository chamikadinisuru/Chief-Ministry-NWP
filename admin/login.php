<?php
require_once 'includes/auth.php';
require_once '../includes/db.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$maxAttempts = 5;
$lockSeconds = 15 * 60;
$lockedUntil = (int)($_SESSION['login_locked_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail();
    }

    if ($lockedUntil > time()) {
        $error = 'Too many failed attempts. Please try again in ' . ceil(($lockedUntil - time()) / 60) . ' minutes.';
    } else {
        if ($lockedUntil !== 0 && $lockedUntil <= time()) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_locked_until'] = 0;
        }

        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Please enter username and password.';
        } else {
            $stmt = $conn->prepare('SELECT id, username, full_name, password FROM admin_users WHERE username=? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id']   = (int)$admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_user'] = $admin['username'];
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_locked_until'] = 0;
                header('Location: dashboard.php');
                exit();
            }

            $_SESSION['login_attempts'] = (int)($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= $maxAttempts) {
                $_SESSION['login_locked_until'] = time() + $lockSeconds;
                $_SESSION['login_attempts'] = 0;
                $error = 'Too many failed attempts. Please try again in 15 minutes.';
            } else {
                $error = 'Invalid username or password.';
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
    <title>Admin Login - NWP Chief Ministry</title>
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
        body::before,
        body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            filter: blur(70px);
            pointer-events: none;
            z-index: 0;
        }
        body::before {
            width: 380px;
            height: 380px;
            background: radial-gradient(circle, rgba(200, 164, 21, 0.28) 0%, transparent 70%);
            top: -80px;
            left: -80px;
            animation: orbFloat1 11s ease-in-out infinite alternate;
        }
        body::after {
            width: 440px;
            height: 440px;
            background: radial-gradient(circle, rgba(168, 32, 54, 0.42) 0%, transparent 70%);
            bottom: -110px;
            right: -90px;
            animation: orbFloat2 13s ease-in-out infinite alternate;
        }
        @keyframes orbFloat1 {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(90px, 70px) scale(1.18); }
        }
        @keyframes orbFloat2 {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(-80px, -60px) scale(1.15); }
        }
        .login-card {
            position: relative;
            z-index: 2;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.55);
            border-top: 4px solid #c8a415;
            border-radius: 18px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.48);
        }
        .login-logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .login-logo .logo-icon {
            font-size: 3rem;
            color: #6b1423;
        }
        .login-logo h4 {
            color: #6b1423;
            font-weight: 700;
            margin-top: 10px;
        }
        .login-logo small { color: #5c5c66; }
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
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(107, 20, 35, 0.35);
        }
        .form-control { border-radius: 8px; padding: 12px; }
        .form-control:focus { border-color: #6b1423; box-shadow: 0 0 0 3px rgba(107, 20, 35, 0.18); }
        .input-group-text { border-radius: 8px 0 0 8px; background: #faf7f8; color: #6b1423; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-logo">
        <div class="logo-icon">🏛️</div>
        <h4>NWP Chief Ministry</h4>
        <small>Admin Panel Login</small>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label fw-semibold">Username</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                <input type="text" class="form-control" name="username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       placeholder="Enter username" required autofocus>
            </div>
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label fw-semibold mb-0">Password</label>
                <a href="forgot-password.php" class="small text-decoration-none fw-semibold" style="color:#6b1423;">Forgot Password?</a>
            </div>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                <input type="password" class="form-control" name="password" id="loginPassword"
                       placeholder="Enter password" required>
                <button type="button" class="input-group-text bg-white" id="togglePassword"
                        aria-label="Show password" style="border-radius:0 8px 8px 0;cursor:pointer;">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
        </div>
        <button type="submit" class="btn-login mt-2">
            <i class="fas fa-sign-in-alt me-2"></i>Login
        </button>
    </form>

    <p class="text-center text-muted small mt-4 mb-0">
        <i class="fas fa-shield-alt me-1"></i>Secure Admin Access
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePassword')?.addEventListener('click', function () {
    const pw = document.getElementById('loginPassword');
    const icon = this.querySelector('i');
    const show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
});
</script>
</body>
</html>
