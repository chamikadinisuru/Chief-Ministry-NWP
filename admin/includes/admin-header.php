<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin Panel' ?> - NWP CM Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --admin-primary: #6b1423;
            --admin-secondary: #8e1e31;
            --admin-dark: #2a060c;
            --admin-accent: #c8a415;
            --sidebar-width: 268px;
        }
        body {
            background:
                radial-gradient(circle at 85% 15%, rgba(142, 30, 49, 0.09) 0%, transparent 45%),
                radial-gradient(circle at 12% 82%, rgba(200, 164, 21, 0.07) 0%, transparent 45%),
                linear-gradient(135deg, #fdf4f5 0%, #fae8eb 52%, #f4d8dd 100%);
            background-attachment: fixed;
            font-family: 'Segoe UI', 'Iskoola Pota', 'Noto Sans Sinhala', system-ui, -apple-system, sans-serif;
            color: #18181b;
        }
        body.admin-lang-si,
        body.admin-lang-si .sidebar-link,
        body.admin-lang-si .admin-form-card .form-label,
        body.admin-lang-si .admin-form-card .form-control,
        body.admin-lang-si .admin-form-card .form-select,
        body.admin-lang-si .admin-table tbody td {
            font-family: 'Iskoola Pota', 'Noto Sans Sinhala', 'Segoe UI', sans-serif !important;
            font-size: 13.5px !important;
            line-height: 1.5;
        }
        body.admin-lang-si .admin-topbar .page-title { font-size: 1.2rem !important; }
        body.admin-lang-si .admin-form-card h4,
        body.admin-lang-si .admin-form-card h5,
        body.admin-lang-si .admin-table h5 { font-size: 1.05rem !important; }

        /* Sidebar */
        .admin-sidebar {
            position: fixed; top: 0; left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #4f0e1a 0%, #6b1423 55%, #2a060c 100%);
            color: white;
            z-index: 1050;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            transition: transform 0.3s;
            border-right: 1px solid rgba(200, 164, 21, 0.25);
            box-shadow: 4px 0 24px rgba(42, 6, 12, 0.22);
        }
        .admin-sidebar::-webkit-scrollbar { display: none; }
        .sidebar-brand {
            padding: 12px 14px 10px;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            text-align: center;
        }
        .sidebar-emblems {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 5px;
        }
        .sidebar-emblems img {
            height: 30px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.35));
        }
        .sidebar-brand h5 { color: #ffffff; margin: 0; font-size: 0.88rem; font-weight: 700; letter-spacing: 0.4px; text-transform: uppercase; }
        .sidebar-brand small { color: var(--admin-accent); font-size: 10px; letter-spacing: 0.8px; text-transform: uppercase; font-weight: 600; }
        .sidebar-profile-box {
            margin: 8px 12px 4px;
            padding: 7px 10px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.14);
            display: flex;
            align-items: center;
            gap: 9px;
        }
        .sidebar-profile-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(200, 164, 21, 0.22);
            border: 1px solid var(--admin-accent);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .sidebar-nav { padding: 4px 10px 10px; }
        .nav-section {
            padding: 6px 12px 2px;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 1.4px;
            color: rgba(255,255,255,0.45);
        }
        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 6.5px 13px;
            margin-bottom: 1px;
            color: rgba(255,255,255,0.84);
            text-decoration: none;
            font-size: 13px;
            border-radius: 9px;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .sidebar-link:hover, .sidebar-link.active {
            background: rgba(255,255,255,0.14);
            color: white;
            border-left-color: var(--admin-accent);
        }
        .sidebar-link i { width: 22px; margin-right: 9px; font-size: 14px; color: var(--admin-accent); }

        /* Main Content */
        .admin-main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: margin-left 0.3s;
        }
        .admin-topbar {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(107, 20, 35, 0.12);
            padding: 13px 26px;
            box-shadow: 0 4px 18px rgba(42, 6, 12, 0.06);
            position: sticky; top: 0; z-index: 1000;
            display: flex; align-items: center; justify-content: space-between;
        }
        .admin-topbar .page-title { font-size: 1.18rem; font-weight: 700; color: var(--admin-primary); margin: 0; }
        .admin-content { padding: 18px 22px; }
        .topbar-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 13px;
            border-radius: 24px;
            background: rgba(107, 20, 35, 0.08);
            border: 1px solid rgba(107, 20, 35, 0.16);
            color: var(--admin-primary);
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
        }
        .topbar-pill-danger {
            background: rgba(185, 28, 28, 0.08);
            border-color: rgba(185, 28, 28, 0.22);
            color: #991b1b;
        }
        .topbar-pill-danger:hover {
            background: #991b1b;
            color: #ffffff;
        }

        /* Glass Cards & Highlighted Inputs */
        .stat-card,
        .admin-form-card,
        .admin-table {
            background: rgba(255, 250, 251, 0.86) !important;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1.5px solid rgba(255, 255, 255, 0.92) !important;
            border-radius: 16px !important;
            box-shadow: 0 10px 28px rgba(107, 20, 35, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.96) !important;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .admin-form-card { padding: 18px 20px !important; }
        .admin-form-card h4 { font-size: 1.08rem; }
        .admin-form-card h5 { font-size: 0.98rem; }
        .admin-form-card h6 { font-size: 0.9rem; }
        .admin-form-card p,
        .admin-form-card .form-label { font-size: 12.5px; }
        .admin-form-card .form-control,
        .admin-form-card .form-select,
        .admin-table .form-control,
        .admin-table .form-select {
            background: rgba(255, 255, 255, 0.92) !important;
            border: 1.5px solid rgba(142, 30, 49, 0.24) !important;
            border-radius: 10px !important;
            font-size: 13px;
            padding: 6px 11px;
            color: #1e293b;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }
        .admin-form-card .form-control:hover,
        .admin-form-card .form-select:hover,
        .admin-table .form-control:hover,
        .admin-table .form-select:hover {
            border-color: rgba(142, 30, 49, 0.45) !important;
        }
        .admin-form-card .form-control:focus,
        .admin-form-card .form-select:focus,
        .admin-table .form-control:focus,
        .admin-table .form-select:focus {
            background: #ffffff !important;
            border-color: #6b1423 !important;
            box-shadow: 0 0 0 3.5px rgba(107, 20, 35, 0.16) !important;
        }
        .admin-table .input-group-text {
            border: 1.5px solid rgba(142, 30, 49, 0.24) !important;
            border-right: none !important;
            border-radius: 12px 0 0 12px !important;
            background: rgba(255, 255, 255, 0.92) !important;
        }
        .admin-table .input-group .form-control {
            border-left: none !important;
            border-radius: 0 12px 12px 0 !important;
        }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card .stat-icon {
            width: 55px; height: 55px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; color: white;
        }
        .dash-hero-card {
            border-radius: 16px;
            padding: 20px 22px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 28px rgba(42, 6, 12, 0.18);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .dash-hero-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 36px rgba(42, 6, 12, 0.26);
        }
        .dash-hero-num { font-size: 2rem; font-weight: 800; line-height: 1.1; margin-bottom: 6px; }
        .dash-hero-title { font-size: 0.96rem; font-weight: 700; margin-bottom: 2px; }
        .dash-hero-sub { font-size: 0.76rem; opacity: 0.82; margin-bottom: 14px; }
        .dash-hero-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            width: fit-content;
            transition: background 0.2s;
        }
        .dash-hero-btn:hover { background: rgba(255, 255, 255, 0.30); color: #ffffff; }
        .dash-hero-icon {
            position: absolute;
            right: 18px;
            bottom: 18px;
            font-size: 2.5rem;
            opacity: 0.22;
        }

        /* Tables (Glassmorphic Style) */
        .admin-table {
            overflow: hidden;
            padding: 6px 14px 12px;
        }
        .admin-table h5, .admin-table h6 { font-size: 0.96rem; }
        .admin-table .table-responsive {
            border-radius: 12px;
            overflow-x: auto;
        }
        .admin-table table {
            margin: 0;
            background: transparent !important;
            --bs-table-bg: transparent;
            --bs-table-hover-bg: rgba(107, 20, 35, 0.045);
        }
        .admin-table thead th {
            background: rgba(107, 20, 35, 0.07) !important;
            color: var(--admin-primary) !important;
            border: none !important;
            border-bottom: 1px solid rgba(107, 20, 35, 0.12) !important;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 10px 12px !important;
        }
        .admin-table tbody td {
            vertical-align: middle;
            font-size: 12.5px;
            padding: 10px 12px !important;
            color: #334155;
            background: rgba(255, 255, 255, 0.35);
            border-bottom: 1px solid rgba(107, 20, 35, 0.08) !important;
        }
        .admin-table tbody tr:last-child td {
            border-bottom: none !important;
        }
        .admin-form-card { padding: 24px; }
        .btn-primary {
            background-color: var(--admin-primary) !important;
            border-color: var(--admin-primary) !important;
        }
        .btn-primary:hover {
            background-color: var(--admin-secondary) !important;
            border-color: var(--admin-secondary) !important;
        }
        .btn-outline-primary {
            color: var(--admin-primary) !important;
            border-color: rgba(107, 20, 35, 0.4) !important;
        }
        .btn-outline-primary:hover {
            background-color: var(--admin-primary) !important;
            color: #ffffff !important;
        }

        /* Admin Topbar Dropdown (System Maroon + Gold Glass Theme) */
        .admin-topbar .dropdown-menu {
            background: rgba(255, 255, 255, 0.94) !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(107, 20, 35, 0.14) !important;
            border-top: 3px solid #c8a415 !important;
            border-radius: 14px !important;
            padding: 6px !important;
            box-shadow: 0 12px 30px rgba(42, 6, 12, 0.16) !important;
        }
        .admin-topbar .dropdown-item {
            border-radius: 9px;
            font-weight: 600;
            font-size: 13.5px;
            color: #334155;
            padding: 8px 14px;
            transition: background 0.18s, color 0.18s;
        }
        .admin-topbar .dropdown-item:hover:not(.active) {
            background: rgba(107, 20, 35, 0.08) !important;
            color: var(--admin-primary) !important;
        }
        .admin-topbar .dropdown-item.active,
        .admin-topbar .dropdown-item:active {
            background: linear-gradient(135deg, #6b1423 0%, #8e1e31 100%) !important;
            color: #ffffff !important;
        }

        /* Dynamic pulsing indicator for Auto-Translate buttons */
        [id^="btnAutoTr"],
        [id^="btnAutoTranslate"] {
            position: relative;
            overflow: hidden;
            border: 1.5px solid rgba(200, 164, 21, 0.75) !important;
            animation: autoTrPulse 2s ease-in-out infinite;
        }
        [id^="btnAutoTr"]::after,
        [id^="btnAutoTranslate"]::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 60%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
            animation: autoTrShine 2.6s ease-in-out infinite;
            pointer-events: none;
        }
        @keyframes autoTrPulse {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(200, 164, 21, 0.55), 0 4px 12px rgba(107, 20, 35, 0.22);
                transform: scale(1);
            }
            50% {
                box-shadow: 0 0 0 7px rgba(200, 164, 21, 0), 0 6px 18px rgba(107, 20, 35, 0.35);
                transform: scale(1.02);
            }
        }
        @keyframes autoTrShine {
            0% { left: -100%; }
            55%, 100% { left: 140%; }
        }

        /* Mobile Sidebar Toggle */
        .sidebar-toggle {
            display: none;
            background: none; border: none;
            font-size: 1.3rem; color: var(--admin-primary); cursor: pointer;
        }
        .sidebar-overlay {
            display: none; position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5); z-index: 1040;
        }

        @media (max-width: 991px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-sidebar.show { transform: translateX(0); }
            .admin-main { margin-left: 0; }
            .sidebar-toggle { display: block; }
            .sidebar-overlay.show { display: block; }
        }

        .badge-status-1 { background: #28a745; }
        .badge-status-0 { background: #dc3545; }
    </style>
</head>
<body class="<?= (defined('ADMIN_LANG') && ADMIN_LANG === 'si') ? 'admin-lang-si' : '' ?>">

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<div class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <div class="sidebar-emblems">
            <img src="../assets/images/sl_emblem.png" alt="SL Emblem">
            <img src="../assets/images/nwp_emblem.png" alt="NWP Emblem">
        </div>
        <h5>Chief Ministry</h5>
        <small>North Western Province</small>
    </div>
    <div class="sidebar-profile-box">
        <div class="sidebar-profile-avatar" style="overflow:hidden;">
            <?php if (!empty($_SESSION['admin_avatar']) && is_file(__DIR__ . '/../../uploads/admin/' . basename($_SESSION['admin_avatar']))): ?>
            <img src="../uploads/admin/<?= htmlspecialchars(basename($_SESSION['admin_avatar'])) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
            <?= strtoupper(substr((string)($_SESSION['admin_name'] ?? 'A'), 0, 1)) ?>
            <?php endif; ?>
        </div>
        <div style="min-width:0;">
            <div style="font-size:12.5px;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?>
            </div>
            <span style="display:inline-block;font-size:9.5px;font-weight:700;letter-spacing:0.6px;color:#1a0509;background:#c8a415;padding:1px 7px;border-radius:10px;">
                ADMIN PANEL
            </span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <span class="nav-section">Main</span>
        <a href="dashboard.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="announcements.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'announcements.php' ? 'active' : '' ?>">
            <i class="fas fa-bullhorn"></i> Live Announcements
        </a>
        <a href="public-notices.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'public-notices.php' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-list"></i> Announcements
        </a>
        <a href="news-updates.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'news-updates.php' ? 'active' : '' ?>">
            <i class="fas fa-newspaper"></i> News &amp; Updates
        </a>
        <a href="gallery.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'gallery.php' ? 'active' : '' ?>">
            <i class="fas fa-images"></i> Photo Gallery
        </a>
        <a href="downloads.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'downloads.php' ? 'active' : '' ?>">
            <i class="fas fa-file-download"></i> Public Downloads
        </a>
        <a href="procurement.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'procurement.php' ? 'active' : '' ?>">
            <i class="fas fa-gavel"></i> Procurement / Tenders
        </a>
        <a href="leadership.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'leadership.php' ? 'active' : '' ?>">
            <i class="fas fa-user-tie"></i> Leadership
        </a>

        <span class="nav-section">System</span>
        <a href="settings.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i> Site Settings
        </a>
        <a href="change-password.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'change-password.php' ? 'active' : '' ?>">
            <i class="fas fa-user-cog"></i> Profile &amp; Security
        </a>
        <a href="../index.php" class="sidebar-link" target="_blank">
            <i class="fas fa-globe"></i> View Website
        </a>
        <a href="logout.php" class="sidebar-link text-danger">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>

<!-- Main Content Wrapper -->
<div class="admin-main">
    <div class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="page-title"><?= $pageTitle ?? 'Dashboard' ?></h1>
        </div>
        <div class="d-flex align-items-center gap-2">
            <div class="dropdown">
                <button class="topbar-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="cursor:pointer;">
                    <i class="fas fa-globe"></i>
                    <span><?= ADMIN_LANG === 'si' ? 'සිංහල' : (ADMIN_LANG === 'ta' ? 'தமிழ்' : 'English') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="border-radius:12px;border-top:3px solid #c8a415;box-shadow:0 10px 28px rgba(42,6,12,0.18);">
                    <li><a class="dropdown-item <?= ADMIN_LANG === 'en' ? 'active' : '' ?>" href="<?= htmlspecialchars(adminLangUrl('en')) ?>">English</a></li>
                    <li><a class="dropdown-item <?= ADMIN_LANG === 'si' ? 'active' : '' ?>" href="<?= htmlspecialchars(adminLangUrl('si')) ?>">සිංහල</a></li>
                    <li><a class="dropdown-item <?= ADMIN_LANG === 'ta' ? 'active' : '' ?>" href="<?= htmlspecialchars(adminLangUrl('ta')) ?>">தமிழ்</a></li>
                </ul>
            </div>
            <span class="topbar-pill d-none d-md-inline-flex">
                <i class="fas fa-user-shield"></i><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?>
            </span>
            <a href="logout.php" class="topbar-pill topbar-pill-danger">
                <i class="fas fa-sign-out-alt"></i>Sign Out
            </a>
        </div>
    </div>
    <div class="admin-content">
