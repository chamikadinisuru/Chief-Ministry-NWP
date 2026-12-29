<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Profile & Security';
$msg = '';
$aid = (int)($_SESSION['admin_id'] ?? 0);

// Ensure profile columns exist on admin_users
$profileCols = [
    'full_name'   => "ALTER TABLE admin_users ADD COLUMN full_name VARCHAR(150) NULL",
    'designation' => "ALTER TABLE admin_users ADD COLUMN designation VARCHAR(150) NULL",
    'email'       => "ALTER TABLE admin_users ADD COLUMN email VARCHAR(150) NULL",
    'phone'       => "ALTER TABLE admin_users ADD COLUMN phone VARCHAR(50) NULL",
    'avatar'      => "ALTER TABLE admin_users ADD COLUMN avatar VARCHAR(255) NULL",
];
foreach ($profileCols as $col => $ddl) {
    $chk = @$conn->query("SHOW COLUMNS FROM admin_users LIKE '$col'");
    if ($chk && $chk->num_rows === 0) {
        @$conn->query($ddl);
    }
}

// Fetch current admin row
$adminRow = [];
if ($aid > 0) {
    $st = $conn->prepare("SELECT * FROM admin_users WHERE id=? LIMIT 1");
    $st->bind_param('i', $aid);
    $st->execute();
    $res = $st->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $adminRow = $row;
    }
    $st->close();
}

// Handle Remove Avatar
if (isset($_GET['remove_avatar']) && $aid > 0) {
    $old = basename((string)($adminRow['avatar'] ?? ''));
    if ($old !== '' && is_file('../uploads/admin/' . $old)) {
        @unlink('../uploads/admin/' . $old);
    }
    $st = $conn->prepare("UPDATE admin_users SET avatar='' WHERE id=?");
    $st->bind_param('i', $aid);
    $st->execute();
    $st->close();
    $_SESSION['admin_avatar'] = '';
    $adminRow['avatar'] = '';
    $msg = 'success:Profile photo removed.';
}

// Handle Profile Details & Photo Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $desig    = trim((string)($_POST['designation'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $avatar   = basename((string)($adminRow['avatar'] ?? ''));

    if (!empty($_FILES['avatar']['name'])) {
        $dir = '../uploads/admin/';
        $up = safe_image_upload($_FILES['avatar'], $dir, 'admin_' . $aid . '_');
        if ($up['error']) {
            $msg = 'error:' . $up['error'];
        } elseif ($up['path']) {
            if ($avatar !== '' && is_file($dir . $avatar)) { @unlink($dir . $avatar); }
            $avatar = $up['path'];
        }
    }

    if ($msg === '' && $aid > 0) {
        $st = $conn->prepare("UPDATE admin_users SET full_name=?, designation=?, email=?, phone=?, avatar=? WHERE id=?");
        $st->bind_param('sssssi', $fullName, $desig, $email, $phone, $avatar, $aid);
        if ($st->execute()) {
            if ($fullName !== '') {
                $_SESSION['admin_name'] = $fullName;
            }
            $_SESSION['admin_avatar'] = $avatar;
            $adminRow['full_name'] = $fullName;
            $adminRow['designation'] = $desig;
            $adminRow['email'] = $email;
            $adminRow['phone'] = $phone;
            $adminRow['avatar'] = $avatar;
            $msg = 'success:Profile details updated successfully!';
        } else {
            $msg = 'error:Failed to update profile: ' . $conn->error;
        }
        $st->close();
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_password'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($current === '' || $new === '' || $confirm === '') {
        $msg = 'error:All password fields are required.';
    } elseif ($new !== $confirm) {
        $msg = 'error:New passwords do not match.';
    } elseif (strlen($new) < 8) {
        $msg = 'error:Password must be at least 8 characters.';
    } else {
        $st = $conn->prepare('SELECT password FROM admin_users WHERE id=? LIMIT 1');
        $st->bind_param('i', $aid);
        $st->execute();
        $r = $st->get_result();
        $row = $r ? $r->fetch_assoc() : null;
        $st->close();
        if ($row && password_verify($current, $row['password'])) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $st = $conn->prepare('UPDATE admin_users SET password=? WHERE id=?');
            $st->bind_param('si', $hash, $aid);
            $st->execute();
            $st->close();
            $msg = 'success:Password changed successfully!';
        } else {
            $msg = 'error:Current password is incorrect.';
        }
    }
}

$curAvatar = trim((string)($adminRow['avatar'] ?? $_SESSION['admin_avatar'] ?? ''));

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<?php [$type, $text] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
    <i class="fas fa-<?= $type === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i><?= htmlspecialchars($text) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Card 1: Officer Profile & Photo -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <h5 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-user-circle me-2"></i>Officer Profile &amp; Photo</h5>
            <p class="text-muted small mb-4">Update your administrator profile picture and contact details.</p>

            <form method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="save_profile" value="1">

                <div class="d-flex align-items-center gap-3 mb-4 p-3" style="background:rgba(107,20,35,0.04);border:1px solid rgba(107,20,35,0.12);border-radius:16px;">
                    <div style="width:76px;height:76px;border-radius:50%;overflow:hidden;border:3px solid #c8a415;flex-shrink:0;background:#6b1423;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.7rem;font-weight:700;" id="avatarPreviewBox">
                        <?php if ($curAvatar !== '' && is_file('../uploads/admin/' . basename($curAvatar))): ?>
                        <img src="../uploads/admin/<?= htmlspecialchars(basename($curAvatar)) ?>" alt="Profile" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                        <?= strtoupper(substr((string)($adminRow['full_name'] ?: ($adminRow['username'] ?? 'A')), 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <label class="form-label fw-semibold small mb-0">Profile Photo</label>
                            <?php if ($curAvatar !== '' && is_file('../uploads/admin/' . basename($curAvatar))): ?>
                            <a href="change-password.php?remove_avatar=1"
                               onclick="return confirm('Remove current profile photo?');"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.22);border-radius:8px;padding:2px 10px;font-size:11.5px;">
                                <i class="fas fa-trash-alt me-1"></i>Remove Photo
                            </a>
                            <?php endif; ?>
                        </div>
                        <input type="file" class="form-control form-control-sm" name="avatar" accept="image/*" id="avatarInput">
                        <small class="text-muted" style="font-size:11.5px;">JPG, PNG, WEBP (square recommended)</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Username</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars((string)($adminRow['username'] ?? 'admin')) ?>" readonly style="background:rgba(107,20,35,0.04) !important;">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Full Name</label>
                        <input type="text" class="form-control" name="full_name" placeholder="Administrator Name" value="<?= htmlspecialchars((string)($adminRow['full_name'] ?? $_SESSION['admin_name'] ?? '')) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Designation / Role</label>
                        <input type="text" class="form-control" name="designation" placeholder="e.g. System Administrator" value="<?= htmlspecialchars((string)($adminRow['designation'] ?? '')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Email Address</label>
                        <input type="email" class="form-control" name="email" placeholder="admin@nwp.gov.lk" value="<?= htmlspecialchars((string)($adminRow['email'] ?? '')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Phone Number</label>
                        <input type="text" class="form-control" name="phone" placeholder="037-XXXXXXX" value="<?= htmlspecialchars((string)($adminRow['phone'] ?? '')) ?>">
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
                            <i class="fas fa-save me-2"></i>Save Profile Details
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Card 2: Security & Password Change -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <h5 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-shield-alt me-2"></i>Security &amp; Change Password</h5>
            <p class="text-muted small mb-4">Keep your admin account secure by using a strong password (minimum 8 characters).</p>

            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="save_password" value="1">

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Current Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" name="current_password" id="pwCurrent" required placeholder="Enter current password...">
                        <button class="btn btn-light border js-toggle-pw" type="button" data-target="pwCurrent" style="border-radius:0 12px 12px 0;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">New Password <span class="text-muted">(min 8 chars)</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control" name="new_password" id="pwNew" required minlength="8" placeholder="Enter new password...">
                        <button class="btn btn-light border js-toggle-pw" type="button" data-target="pwNew" style="border-radius:0 12px 12px 0;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold small">Confirm New Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" name="confirm_password" id="pwConfirm" required minlength="8" placeholder="Re-enter new password...">
                        <button class="btn btn-light border js-toggle-pw" type="button" data-target="pwConfirm" style="border-radius:0 12px 12px 0;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
                    <i class="fas fa-key me-2"></i>Update Password
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('avatarInput')?.addEventListener('change', function () {
    if (this.files?.[0]) {
        const r = new FileReader();
        r.onload = e => {
            document.getElementById('avatarPreviewBox').innerHTML = `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
        };
        r.readAsDataURL(this.files[0]);
    }
});

document.querySelectorAll('.js-toggle-pw').forEach(btn => {
    btn.addEventListener('click', () => {
        const inp = document.getElementById(btn.dataset.target);
        if (!inp) return;
        const isPw = inp.type === 'password';
        inp.type = isPw ? 'text' : 'password';
        btn.innerHTML = `<i class="fas fa-eye${isPw ? '-slash' : ''}"></i>`;
    });
});
</script>

<?php include 'includes/admin-footer.php'; ?>
