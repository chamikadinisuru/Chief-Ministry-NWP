<?php
// NWP Website - One-Click Database Setup
// Run this once: http://localhost/cmnew/setup.php
// DELETE this file after setup!
// Hardened: only a logged-in admin may run the setup script.
require_once __DIR__ . '/admin/includes/auth.php';
requireLogin();

$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

$sql = file_get_contents('database.sql');
$queries = array_filter(array_map('trim', explode(';', $sql)));

$errors = [];
$success = 0;

foreach ($queries as $query) {
    if (empty($query)) continue;
    if (!$conn->query($query)) {
        $errors[] = $conn->error . " — " . substr($query, 0, 80);
    } else {
        $success++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup - NWP Website</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card shadow" style="max-width:600px;margin:auto">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">🏛️ NWP Chief Ministry - Database Setup</h4>
        </div>
        <div class="card-body">
            <?php if (empty($errors)): ?>
            <div class="alert alert-success">
                <h5>✅ Setup Complete!</h5>
                <p>Database created successfully. <?= $success ?> queries executed.</p>
            </div>
            <div class="alert alert-warning">
                <strong>⚠️ Important!</strong> Please delete <code>setup.php</code> after setup for security.
            </div>
            <h6>Default Admin Login:</h6>
            <ul>
                <li><strong>Username:</strong> admin</li>
                <li><strong>Password:</strong> password</li>
            </ul>
            <p class="text-danger"><strong>Change this password immediately after login!</strong></p>
            <div class="d-flex gap-2 mt-3">
                <a href="index.php" class="btn btn-primary">🌐 View Website</a>
                <a href="admin/login.php" class="btn btn-success">🔐 Admin Login</a>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <h5>⚠️ Setup completed with <?= count($errors) ?> warning(s):</h5>
                <?php foreach ($errors as $e): ?>
                <p class="small text-danger mb-1"><?= htmlspecialchars($e) ?></p>
                <?php endforeach; ?>
            </div>
            <?php if ($success > 0): ?>
            <p>Most queries (<?= $success ?>) ran OK. The site may still work.</p>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-primary">🌐 View Website</a>
                <a href="admin/login.php" class="btn btn-success">🔐 Admin Login</a>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="card-footer text-muted small">
            Admin: <strong>admin</strong> / Password: <strong>password</strong>
        </div>
    </div>
</div>
</body>
</html>
