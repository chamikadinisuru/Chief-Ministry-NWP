<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Dashboard';

// Safe count helper
$countRows = function (string $sql) use ($conn): int {
    $res = @$conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        return (int)$row['c'];
    }
    return 0;
};

$totalNewsOnly      = $countRows("SELECT COUNT(*) AS c FROM news WHERE status=1 AND category='news'");
$totalNews          = $countRows("SELECT COUNT(*) AS c FROM news WHERE status=1");
$totalAnnouncements = $countRows("SELECT COUNT(*) AS c FROM news WHERE status=1 AND category='announcement'");
$totalGallery       = $countRows("SELECT COUNT(*) AS c FROM gallery WHERE status=1");
$totalDownloads     = $countRows("SELECT COUNT(*) AS c FROM downloads WHERE status=1");
$totalSliders       = $countRows("SELECT COUNT(*) AS c FROM sliders WHERE status=1");
$totalLeaders       = $countRows("SELECT COUNT(*) AS c FROM leadership WHERE status=1");
$totalOfficials     = $countRows("SELECT COUNT(*) AS c FROM ministry_officials WHERE status=1");
$totalCustomPages   = $countRows("SELECT COUNT(*) AS c FROM custom_pages WHERE status=1");
$totalQuickLinks    = $countRows("SELECT COUNT(*) AS c FROM quick_links WHERE status=1");

$totalTeam = $totalLeaders + $totalOfficials;
$distTotal = max(1, $totalNewsOnly + $totalAnnouncements + $totalGallery + $totalDownloads);

$pctNews = round(($totalNewsOnly / $distTotal) * 100, 1);
$pctAnn  = round(($totalAnnouncements / $distTotal) * 100, 1);
$pctGal  = round(($totalGallery / $distTotal) * 100, 1);
$pctDl   = max(0, round(100 - $pctNews - $pctAnn - $pctGal, 1));

$deg1 = round(($totalNewsOnly / $distTotal) * 360, 2);
$deg2 = round($deg1 + ($totalAnnouncements / $distTotal) * 360, 2);
$deg3 = round($deg2 + ($totalGallery / $distTotal) * 360, 2);

$barItems = [
    ['label' => 'News',      'val' => $totalNewsOnly],
    ['label' => 'Announce',  'val' => $totalAnnouncements],
    ['label' => 'Gallery',   'val' => $totalGallery],
    ['label' => 'Downloads', 'val' => $totalDownloads],
    ['label' => 'Pages',     'val' => $totalCustomPages],
    ['label' => 'Links',     'val' => $totalQuickLinks],
];
$barMax = max(1, max(array_column($barItems, 'val')));

$recentNews = $conn->query("SELECT * FROM news ORDER BY created_at DESC LIMIT 5");

include 'includes/admin-header.php';
?>

<style>
    .live-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 20px;
        background: rgba(13, 138, 114, 0.10);
        border: 1px solid rgba(13, 138, 114, 0.24);
        color: #065f4e;
        font-size: 11.5px;
        font-weight: 700;
    }
    .live-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #0d8a72;
        display: inline-block;
    }
    .mini-metric-box {
        background: #ffffff;
        border: 1px solid rgba(107, 20, 35, 0.12);
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        height: 100%;
        box-shadow: 0 3px 12px rgba(42, 6, 12, 0.04);
    }
    .mini-metric-label { font-size: 12.5px; color: #5c5c66; font-weight: 600; margin-bottom: 6px; }
    .mini-metric-val { font-size: 1.75rem; font-weight: 800; color: #18181b; line-height: 1.1; }
    .mini-metric-sub { font-size: 11px; color: #6b1423; font-weight: 600; margin-top: 4px; }
    .mini-metric-icon {
        width: 36px; height: 36px; border-radius: 10px;
        background: #6b1423; color: #ffffff;
        display: flex; align-items: center; justify-content: center;
        font-size: 14px; flex-shrink: 0;
    }
    .donut-wrap {
        position: relative;
        width: 156px;
        height: 156px;
        border-radius: 50%;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .donut-hole {
        width: 104px;
        height: 104px;
        border-radius: 50%;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: inset 0 2px 8px rgba(0,0,0,0.06);
    }
    .bar-chart-grid {
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        gap: 12px;
        height: 175px;
        padding: 16px 10px 0;
        border-bottom: 1px solid rgba(107, 20, 35, 0.14);
    }
    .bar-col {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        height: 100%;
        justify-content: flex-end;
    }
    .bar-val { font-size: 11.5px; font-weight: 700; color: #6b1423; margin-bottom: 4px; }
    .bar-fill {
        width: 100%;
        max-width: 34px;
        border-radius: 8px 8px 0 0;
        background: linear-gradient(180deg, #8e1e31 0%, #6b1423 100%);
        transition: height 0.4s ease;
        min-height: 6px;
    }
    .bar-lbl { font-size: 11px; color: #5c5c66; font-weight: 600; margin-top: 8px; text-align: center; }
</style>

<!-- Welcome Header -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color:#6b1423;">Welcome, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?> ðŸ‘‹</h4>
        <p class="text-muted small mb-0">North Western Province Chief Ministry â€” Content &amp; Portal Overview</p>
    </div>
    <span class="live-pill"><span class="live-dot"></span> LIVE PORTAL</span>
</div>

<!-- 4 Colored Hero Action Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="dash-hero-card" style="background:linear-gradient(135deg,#6b1423 0%,#380912 100%);">
            <div>
                <div class="dash-hero-num"><?= $totalNews ?></div>
                <div class="dash-hero-title">News &amp; Articles</div>
                <div class="dash-hero-sub">Published news &amp; updates</div>
            </div>
            <a href="news-updates.php" class="dash-hero-btn">Manage <i class="fas fa-arrow-right"></i></a>
            <i class="fas fa-newspaper dash-hero-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dash-hero-card" style="background:linear-gradient(135deg,#d98a0f 0%,#a86505 100%);">
            <div>
                <div class="dash-hero-num"><?= $totalAnnouncements ?></div>
                <div class="dash-hero-title">Announcements</div>
                <div class="dash-hero-sub">Public notices &amp; circulars</div>
            </div>
            <a href="public-notices.php" class="dash-hero-btn">Review <i class="fas fa-arrow-right"></i></a>
            <i class="fas fa-bullhorn dash-hero-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dash-hero-card" style="background:linear-gradient(135deg,#8e1e31 0%,#540e1a 100%);">
            <div>
                <div class="dash-hero-num"><?= $totalGallery ?></div>
                <div class="dash-hero-title">Gallery Photos</div>
                <div class="dash-hero-sub">Media &amp; event albums</div>
            </div>
            <a href="gallery.php" class="dash-hero-btn">View <i class="fas fa-arrow-right"></i></a>
            <i class="fas fa-images dash-hero-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dash-hero-card" style="background:linear-gradient(135deg,#0d8a72 0%,#065f4e 100%);">
            <div>
                <div class="dash-hero-num"><?= $totalDownloads ?></div>
                <div class="dash-hero-title">Public Downloads</div>
                <div class="dash-hero-sub">Forms, lists &amp; documents</div>
            </div>
            <a href="downloads.php" class="dash-hero-btn">Explore <i class="fas fa-arrow-right"></i></a>
            <i class="fas fa-file-download dash-hero-icon"></i>
        </div>
    </div>
</div>

<!-- Two Visual Chart Cards -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h6 class="fw-bold mb-0" style="color:#18181b;">Content by Classification</h6>
                    <small class="text-muted">Distribution across main public modules</small>
                </div>
                <span class="live-pill"><span class="live-dot"></span> Live Distribution</span>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-around gap-4 py-2">
                <div class="donut-wrap" style="background:conic-gradient(#d98a0f 0deg <?= $deg1 ?>deg, #6b1423 <?= $deg1 ?>deg <?= $deg2 ?>deg, #0d8a72 <?= $deg2 ?>deg <?= $deg3 ?>deg, #8e1e31 <?= $deg3 ?>deg 360deg);">
                    <div class="donut-hole">
                        <div style="font-size:1.55rem;font-weight:800;color:#18181b;line-height:1;"><?= $totalNewsOnly + $totalAnnouncements + $totalGallery + $totalDownloads ?></div>
                        <small class="text-muted fw-semibold" style="font-size:10px;letter-spacing:0.6px;">ITEMS</small>
                    </div>
                </div>
                <div class="flex-grow-1" style="min-width:190px;">
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span><i class="fas fa-circle me-2" style="color:#d98a0f;font-size:9px;"></i>News Articles</span>
                        <strong><?= $totalNewsOnly ?> (<?= $pctNews ?>%)</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span><i class="fas fa-circle me-2" style="color:#6b1423;font-size:9px;"></i>Announcements</span>
                        <strong><?= $totalAnnouncements ?> (<?= $pctAnn ?>%)</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span><i class="fas fa-circle me-2" style="color:#0d8a72;font-size:9px;"></i>Gallery Photos</span>
                        <strong><?= $totalGallery ?> (<?= $pctGal ?>%)</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small">
                        <span><i class="fas fa-circle me-2" style="color:#8e1e31;font-size:9px;"></i>Downloads</span>
                        <strong><?= $totalDownloads ?> (<?= $pctDl ?>%)</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <h6 class="fw-bold mb-0" style="color:#18181b;">Publications by Module</h6>
                    <small class="text-muted">Active item volume across website sections</small>
                </div>
                <span class="live-pill"><span class="live-dot"></span> Live Count</span>
            </div>
            <div class="bar-chart-grid">
                <?php foreach ($barItems as $b):
                    $hPct = round(($b['val'] / $barMax) * 100);
                    if ($b['val'] > 0 && $hPct < 12) $hPct = 12;
                ?>
                <div class="bar-col">
                    <div class="bar-val"><?= $b['val'] ?></div>
                    <div class="bar-fill" style="height:<?= $hPct ?>%;"></div>
                    <div class="bar-lbl"><?= $b['label'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent News Table -->
<div class="admin-table">
    <div class="py-3 px-1 mb-2 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0" style="color:#6b1423;"><i class="fas fa-newspaper me-2"></i>Recent News &amp; Announcements</h6>
        <a href="news-updates.php" class="btn btn-sm btn-outline-primary">Manage All</a>
    </div>
    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentNews && $recentNews->num_rows > 0): ?>
                <?php $i=1; while ($row = $recentNews->fetch_assoc()): ?>
                <tr>
                    <td class="fw-bold">#<?= $i++ ?></td>
                    <td><?= htmlspecialchars(mb_substr($row['title'], 0, 65)) ?>...</td>
                    <td><span class="badge rounded-pill px-2 py-1" style="background:rgba(107,20,35,0.12);color:#6b1423;font-size:11px;text-transform:uppercase;"><?= htmlspecialchars($row['category']) ?></span></td>
                    <td><span class="badge rounded-pill px-3 py-2 fw-semibold <?= $row['status'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>" style="font-size:11px;"><?= $row['status'] ? 'ACTIVE' : 'HIDDEN' ?></span></td>
                    <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                    <td>
                        <a href="news-updates.php" class="btn btn-sm fw-semibold" style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                            Manage
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No news added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/admin-footer.php'; ?>
