<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Live Announcements';
$msg = '';
$error = '';

// Ensure Tamil columns exist on news table
$chkTa = @$conn->query("SHOW COLUMNS FROM news LIKE 'title_ta'");
if ($chkTa && $chkTa->num_rows === 0) {
    @$conn->query("ALTER TABLE news ADD COLUMN title_ta VARCHAR(500) NULL AFTER title_si, ADD COLUMN content_ta TEXT NULL AFTER content_si");
}

// Handle delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        $st = $conn->prepare("DELETE FROM news WHERE id=? AND category='announcement'");
        $st->bind_param('i', $delId);
        $st->execute();
        $st->close();
        $msg = 'Announcement deleted.';
    }
}

// Handle status toggle (Active / Hidden)
if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    if ($togId > 0) {
        $st = $conn->prepare("UPDATE news SET status = IF(status = 1, 0, 1) WHERE id=? AND category='announcement'");
        $st->bind_param('i', $togId);
        $st->execute();
        $st->close();
        $msg = 'Announcement visibility updated.';
    }
}

// Handle Publish or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $editId = (int)($_POST['edit_id'] ?? 0);
    $en = trim((string)($_POST['ann_en'] ?? ''));
    $si = trim((string)($_POST['ann_si'] ?? ''));
    $ta = trim((string)($_POST['ann_ta'] ?? ''));

    $attachment = trim((string)($_POST['existing_attachment'] ?? ''));
    $attachmentName = trim((string)($_POST['existing_attachment_name'] ?? ''));
    $attachmentSize = (int)($_POST['existing_attachment_size'] ?? 0);
    $docsDir = '../uploads/news/docs/';

    if (!empty($_FILES['ann_attachment']['name'])) {
        $docUp = safe_document_upload($_FILES['ann_attachment'], $docsDir, 'news_doc_', ['pdf', 'doc', 'docx', 'xls', 'xlsx'], 20 * 1024 * 1024);
        if ($docUp['error']) {
            $error = $docUp['error'];
        } elseif ($docUp['path']) {
            $attachment     = $docUp['path'];
            $attachmentName = $docUp['name'] ?? '';
            $attachmentSize = (int)($_FILES['ann_attachment']['size'] ?? 0);
        }
    }

    if ($error === '') {
        if ($en === '' && $si === '' && $ta === '') {
            $error = 'Please enter an announcement in at least one language.';
        } else {
            $mainTitle = $en !== '' ? $en : ($si !== '' ? $si : $ta);
            if ($editId > 0) {
                $st = $conn->prepare("UPDATE news SET title=?, title_si=?, title_ta=?, content=?, content_si=?, content_ta=?, attachment=?, attachment_name=?, attachment_size=? WHERE id=? AND category='announcement'");
                $st->bind_param('ssssssssii', $mainTitle, $si, $ta, $mainTitle, $si, $ta, $attachment, $attachmentName, $attachmentSize, $editId);
                if ($st->execute()) {
                    $msg = 'Announcement updated successfully!';
                } else {
                    $error = 'Failed to update announcement: ' . $conn->error;
                }
                $st->close();
            } else {
                $st = $conn->prepare("INSERT INTO news (title, title_si, title_ta, content, content_si, content_ta, attachment, attachment_name, attachment_size, category, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'announcement', 1)");
                $st->bind_param('ssssssssi', $mainTitle, $si, $ta, $mainTitle, $si, $ta, $attachment, $attachmentName, $attachmentSize);
                if ($st->execute()) {
                    $msg = 'Announcement published to Public Notices & Home Ticker!';
                } else {
                    $error = 'Failed to save announcement: ' . $conn->error;
                }
                $st->close();
            }
        }
    }
}

$editRow = null;
if (isset($_GET['edit']) && (int)$_GET['edit'] > 0) {
    $eid = (int)$_GET['edit'];
    $st = $conn->prepare("SELECT id, title, title_si, title_ta FROM news WHERE id=? AND category='announcement' LIMIT 1");
    $st->bind_param('i', $eid);
    $st->execute();
    $res = $st->get_result();
    if ($res && $res->num_rows > 0) {
        $editRow = $res->fetch_assoc();
    }
    $st->close();
}

$announcements = $conn->query("SELECT id, title, title_si, title_ta, attachment, attachment_name, attachment_size, status, created_at FROM news WHERE category='announcement' ORDER BY created_at DESC");

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="admin-form-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color:#6b1423;">Alerts &amp; Live Ticker Broadcast</h4>
            <p class="text-muted small mb-0">This text scrolls in real-time across the top ribbon of the public portal in 3 languages.</p>
        </div>
        <button type="button" id="btnAutoTranslateAll" class="btn btn-primary px-3 py-2 fw-semibold" style="border-radius:10px;">
            <i class="fas fa-sparkles me-1"></i> Auto-Translate All Languages
        </button>
    </div>

    <div class="p-3 mb-4 d-flex align-items-center gap-2 small"
         style="background:#fef9e7;border:1px solid #f2d06b;border-radius:10px;color:#5c4508;">
        <i class="fas fa-globe text-primary" style="color:#6b1423 !important;"></i>
        <span><strong>Smart Single-Language Input &amp; Auto-Translation</strong> — Type in ANY one language below. It automatically translates across Sinhala, English, and Tamil!</span>
    </div>

    <form method="POST" action="announcements.php" enctype="multipart/form-data" id="announcementForm">
        <?= csrf_field() ?>
        <input type="hidden" name="edit_id" id="editId" value="<?= (int)($editRow['id'] ?? 0) ?>">
        <input type="hidden" name="existing_attachment" id="existingAnnAtt" value="">
        <input type="hidden" name="existing_attachment_name" id="existingAnnAttName" value="">
        <input type="hidden" name="existing_attachment_size" id="existingAnnAttSize" value="0">

        <div id="editModeBanner" class="alert alert-warning d-flex justify-content-between align-items-center py-2 px-3 mb-3 <?= $editRow ? '' : 'd-none' ?>" style="border-radius:10px;">
            <span><i class="fas fa-pen me-2"></i><strong>Editing Announcement #<span id="editNumLabel"><?= (int)($editRow['id'] ?? 0) ?></span></strong></span>
            <button type="button" id="btnCancelEdit" class="btn btn-sm btn-outline-dark" style="border-radius:8px;">Cancel Edit</button>
        </div>

        <!-- English -->
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label fw-bold small text-uppercase mb-0" style="color:#475569;letter-spacing:0.5px;">
                    GB &nbsp;ENGLISH ANNOUNCEMENT
                </label>
                <button type="button" class="btn btn-sm btn-light border js-tr-from" data-src="en" style="font-size:12px;border-radius:8px;">
                    <i class="fas fa-magic me-1 text-warning"></i>Translate from English
                </button>
            </div>
            <textarea class="form-control" name="ann_en" id="annEn" rows="2"
                      placeholder="Enter English announcement..."><?= htmlspecialchars((string)($editRow['title'] ?? '')) ?></textarea>
        </div>

        <!-- Sinhala -->
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label fw-bold small text-uppercase mb-0" style="color:#475569;letter-spacing:0.5px;">
                    LK &nbsp;SINHALA ANNOUNCEMENT
                </label>
                <button type="button" class="btn btn-sm btn-light border js-tr-from" data-src="si" style="font-size:12px;border-radius:8px;">
                    <i class="fas fa-magic me-1 text-warning"></i>Translate from Sinhala
                </button>
            </div>
            <textarea class="form-control" name="ann_si" id="annSi" rows="2"
                      placeholder="සිංහල නිවේදනය ඇතුළත් කරන්න..."><?= htmlspecialchars((string)($editRow['title_si'] ?? '')) ?></textarea>
        </div>

        <!-- Tamil -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label fw-bold small text-uppercase mb-0" style="color:#475569;letter-spacing:0.5px;">
                    LK &nbsp;TAMIL ANNOUNCEMENT
                </label>
                <button type="button" class="btn btn-sm btn-light border js-tr-from" data-src="ta" style="font-size:12px;border-radius:8px;">
                    <i class="fas fa-magic me-1 text-warning"></i>Translate from Tamil
                </button>
            </div>
            <textarea class="form-control" name="ann_ta" id="annTa" rows="2"
                      placeholder="தமிழ் அறிவிப்பை உள்ளிடவும்..."><?= htmlspecialchars((string)($editRow['title_ta'] ?? '')) ?></textarea>
        </div>

        <div class="mb-4">
            <label class="form-label fw-bold small text-uppercase mb-1" style="color:#475569;letter-spacing:0.5px;">
                <i class="fas fa-paperclip me-1"></i> PDF / Document Attachment (Optional)
            </label>
            <input type="file" class="form-control" name="ann_attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar">
            <small class="text-muted">Attaches a downloadable PDF/Circular to the Public Notices card on the home page.</small>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <button type="submit" id="btnSubmitAnn" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
                <i class="fas fa-save me-2"></i><span id="btnSubmitLabel"><?= $editRow ? 'Update Announcement' : 'Save &amp; Publish Announcement' ?></span>
            </button>
            <span class="small text-muted">
                <i class="fas fa-bolt text-warning me-1"></i>Updates show immediately in Public Notices &amp; Home Ticker
            </span>
        </div>
    </form>
</div>

<!-- Current Announcements -->
<div class="admin-table">
    <div class="py-3 px-1 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0" style="color:#6b1423;">Current Announcements</h5>
            <span class="badge bg-light text-dark border" id="annCountBadge">0</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width:240px;">
                <span class="input-group-text bg-white bg-opacity-75"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="annSearch" class="form-control bg-white bg-opacity-75" placeholder="Search Sinhala, English, Tamil...">
            </div>
            <select id="annStatusFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:130px;">
                <option value="all">All Status</option>
                <option value="1">Active</option>
                <option value="0">Hidden</option>
            </select>
        </div>
    </div>
    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0" id="annTable">
            <thead>
                <tr>
                    <th style="width:60px;">#</th>
                    <th style="min-width:190px;">SINHALA</th>
                    <th style="min-width:210px;">ENGLISH</th>
                    <th style="min-width:220px;">TAMIL</th>
                    <th style="width:110px;">STATUS</th>
                    <th style="width:210px;">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($announcements && $announcements->num_rows > 0): ?>
                <?php $i=1; while ($row = $announcements->fetch_assoc()): ?>
                <?php $isActive = (int)($row['status'] ?? 1) === 1; ?>
                <tr class="ann-row"
                    data-status="<?= $isActive ? '1' : '0' ?>"
                    data-search="<?= htmlspecialchars(mb_strtolower(($row['title'] ?? '') . ' ' . ($row['title_si'] ?? '') . ' ' . ($row['title_ta'] ?? '')), ENT_QUOTES) ?>">
                    <td class="fw-bold" style="color:#0f172a;">#<?= $i++ ?></td>
                    <td style="line-height:1.55;"><?= nl2br(htmlspecialchars((string)($row['title_si'] ?? ''))) ?></td>
                    <td style="line-height:1.55;"><?= nl2br(htmlspecialchars((string)$row['title'])) ?></td>
                    <td style="line-height:1.55;"><?= nl2br(htmlspecialchars((string)($row['title_ta'] ?? ''))) ?></td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-semibold <?= $isActive ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>"
                              style="font-size:11px;letter-spacing:0.5px;">
                            <?= $isActive ? 'ACTIVE' : 'HIDDEN' ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm fw-semibold js-edit-ann"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-en="<?= htmlspecialchars((string)$row['title'], ENT_QUOTES) ?>"
                                    data-si="<?= htmlspecialchars((string)($row['title_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-ta="<?= htmlspecialchars((string)($row['title_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-att="<?= htmlspecialchars((string)($row['attachment'] ?? ''), ENT_QUOTES) ?>"
                                    data-att-name="<?= htmlspecialchars((string)($row['attachment_name'] ?? ''), ENT_QUOTES) ?>"
                                    data-att-size="<?= (int)($row['attachment_size'] ?? 0) ?>"
                                    style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:5px 12px;font-size:12.5px;">
                                Edit
                            </button>
                            <a href="announcements.php?toggle=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:5px 12px;font-size:12.5px;">
                                <?= $isActive ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="announcements.php?delete=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               onclick="return confirm('Delete this announcement?');"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.20);border-radius:8px;padding:5px 12px;font-size:12.5px;">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr id="annEmptyRow"><td colspan="6" class="text-center text-muted py-4">No announcements published yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const fields = {
        en: document.getElementById('annEn'),
        si: document.getElementById('annSi'),
        ta: document.getElementById('annTa')
    };
    const editIdInput = document.getElementById('editId');
    const editBanner = document.getElementById('editModeBanner');
    const editNumLabel = document.getElementById('editNumLabel');
    const btnSubmitLabel = document.getElementById('btnSubmitLabel');
    const btnCancelEdit = document.getElementById('btnCancelEdit');

    function resetEditMode() {
        editIdInput.value = '0';
        fields.en.value = '';
        fields.si.value = '';
        fields.ta.value = '';
        document.getElementById('existingAnnAtt').value = '';
        document.getElementById('existingAnnAttName').value = '';
        document.getElementById('existingAnnAttSize').value = '0';
        editBanner.classList.add('d-none');
        btnSubmitLabel.textContent = 'Save & Publish Announcement';
    }

    document.querySelectorAll('.js-edit-ann').forEach(btn => {
        btn.addEventListener('click', () => {
            editIdInput.value = btn.dataset.id;
            fields.en.value = btn.dataset.en || '';
            fields.si.value = btn.dataset.si || '';
            fields.ta.value = btn.dataset.ta || '';
            document.getElementById('existingAnnAtt').value = btn.dataset.att || '';
            document.getElementById('existingAnnAttName').value = btn.dataset.attName || '';
            document.getElementById('existingAnnAttSize').value = btn.dataset.attSize || '0';
            editNumLabel.textContent = btn.dataset.id;
            editBanner.classList.remove('d-none');
            btnSubmitLabel.textContent = 'Update Announcement';
            document.getElementById('announcementForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
            fields.en.focus();
        });
    });

    btnCancelEdit?.addEventListener('click', resetEditMode);

    // Dynamic search & status filter
    const searchInput = document.getElementById('annSearch');
    const statusFilter = document.getElementById('annStatusFilter');
    const rows = Array.from(document.querySelectorAll('#annTable tbody tr.ann-row'));
    const countBadge = document.getElementById('annCountBadge');

    function filterTable() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const st = statusFilter?.value || 'all';
        let visible = 0;
        rows.forEach(row => {
            const matchText = !q || (row.dataset.search || '').includes(q);
            const matchStatus = st === 'all' || row.dataset.status === st;
            const show = matchText && matchStatus;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (countBadge) countBadge.textContent = `${visible} / ${rows.length}`;
    }

    searchInput?.addEventListener('input', filterTable);
    statusFilter?.addEventListener('change', filterTable);
    filterTable();

    async function tr(text, sl, tl) {
        const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${tl}&dt=t&q=${encodeURIComponent(text)}`;
        const res = await fetch(url);
        if (!res.ok) throw new Error('Translation failed');
        const data = await res.json();
        return Array.isArray(data?.[0]) ? data[0].map(p => p[0] || '').join('') : text;
    }

    async function translateFrom(srcLang, btn) {
        const text = (fields[srcLang]?.value || '').trim();
        if (!text) {
            alert('Please enter text in the ' + srcLang.toUpperCase() + ' box first.');
            return;
        }
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
        try {
            const targets = Object.keys(fields).filter(k => k !== srcLang);
            await Promise.all(targets.map(async (tl) => {
                fields[tl].value = await tr(text, srcLang, tl);
            }));
        } catch (e) {
            alert('Auto-translate requires an active internet connection.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }

    document.querySelectorAll('.js-tr-from').forEach(btn => {
        btn.addEventListener('click', () => translateFrom(btn.dataset.src, btn));
    });

    document.getElementById('btnAutoTranslateAll')?.addEventListener('click', function () {
        const src = ['en', 'si', 'ta'].find(k => (fields[k].value || '').trim() !== '');
        if (!src) {
            alert('Please type an announcement in at least one language box first.');
            return;
        }
        translateFrom(src, this);
    });
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
