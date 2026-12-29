<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$pageTitle = 'Announcements';
$msg = '';
$err = '';

// Ensure Tamil columns exist on news table
$chkTa = @$conn->query("SHOW COLUMNS FROM news LIKE 'title_ta'");
if ($chkTa && $chkTa->num_rows === 0) {
    @$conn->query("ALTER TABLE news ADD COLUMN title_ta VARCHAR(500) NULL AFTER title_si, ADD COLUMN content_ta TEXT NULL AFTER content_si");
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        if ($r = $conn->query("SELECT attachment FROM news WHERE id=$delId AND category='announcement'")) {
            if ($row = $r->fetch_assoc()) {
                if (!empty($row['attachment']) && is_file('../uploads/news/docs/' . basename($row['attachment']))) {
                    @unlink('../uploads/news/docs/' . basename($row['attachment']));
                }
            }
        }
        $st = $conn->prepare("DELETE FROM news WHERE id=? AND category='announcement'");
        $st->bind_param('i', $delId);
        $st->execute();
        $st->close();
        $msg = 'Public notice deleted successfully.';
    }
}

// Handle Status Toggle
if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    if ($togId > 0) {
        $st = $conn->prepare("UPDATE news SET status = 1 - status WHERE id=? AND category='announcement'");
        $st->bind_param('i', $togId);
        $st->execute();
        $st->close();
        $msg = 'Public notice visibility updated.';
    }
}

// Handle Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_public_notice'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $editId = (int)($_POST['notice_edit_id'] ?? 0);
    $title = trim((string)($_POST['notice_title'] ?? ''));
    $title_si = trim((string)($_POST['notice_title_si'] ?? ''));
    $title_ta = trim((string)($_POST['notice_title_ta'] ?? ''));
    $content = trim((string)($_POST['notice_content'] ?? ''));
    $content_si = trim((string)($_POST['notice_content_si'] ?? ''));
    $content_ta = trim((string)($_POST['notice_content_ta'] ?? ''));
    $status = (int)($_POST['notice_status'] ?? 1) === 1 ? 1 : 0;

    $attachment = trim((string)($_POST['existing_notice_attachment'] ?? ''));
    $attachmentName = trim((string)($_POST['existing_notice_attachment_name'] ?? ''));
    $attachmentSize = (int)($_POST['existing_notice_attachment_size'] ?? 0);
    $docsDir = '../uploads/news/docs/';

    if (!empty($_FILES['notice_attachment']['name'])) {
        $docUp = safe_document_upload($_FILES['notice_attachment'], $docsDir, 'news_doc_', ['pdf', 'doc', 'docx', 'xls', 'xlsx'], 20 * 1024 * 1024);
        if ($docUp['error']) {
            $err = $docUp['error'];
        } elseif ($docUp['path']) {
            $attachment     = $docUp['path'];
            $attachmentName = $docUp['name'] ?? '';
            $attachmentSize = (int)($_FILES['notice_attachment']['size'] ?? 0);
        }
    }

    if ($err === '') {
        if ($title === '' && $title_si === '' && $title_ta === '') {
            $err = 'Please enter a notice title in at least one language.';
        } else {
            $mainTitle = $title !== '' ? $title : ($title_si !== '' ? $title_si : $title_ta);
            if ($content === '') $content = $mainTitle;
            if ($content_si === '') $content_si = $title_si;
            if ($content_ta === '') $content_ta = $title_ta;

            if ($editId > 0) {
                $st = $conn->prepare("UPDATE news SET title=?, title_si=?, title_ta=?, content=?, content_si=?, content_ta=?, attachment=?, attachment_name=?, attachment_size=?, status=? WHERE id=? AND category='announcement'");
                $st->bind_param('ssssssssiii', $mainTitle, $title_si, $title_ta, $content, $content_si, $content_ta, $attachment, $attachmentName, $attachmentSize, $status, $editId);
                if ($st->execute()) {
                    $msg = 'Public notice updated successfully!';
                } else {
                    $err = 'Failed to update notice: ' . $conn->error;
                }
                $st->close();
            } else {
                $st = $conn->prepare("INSERT INTO news (title, title_si, title_ta, content, content_si, content_ta, category, attachment, attachment_name, attachment_size, status) VALUES (?, ?, ?, ?, ?, ?, 'announcement', ?, ?, ?, ?)");
                $st->bind_param('ssssssssii', $mainTitle, $title_si, $title_ta, $content, $content_si, $content_ta, $attachment, $attachmentName, $attachmentSize, $status);
                if ($st->execute()) {
                    $msg = 'Public notice published to Announcements!';
                } else {
                    $err = 'Failed to publish notice: ' . $conn->error;
                }
                $st->close();
            }
        }
    }
}

$notices = $conn->query("SELECT * FROM news WHERE category='announcement' ORDER BY created_at DESC");

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if ($err): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($err) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Add / Edit Public Notice Section -->
<div class="admin-form-card mb-4" id="noticeFormCard">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-clipboard-list me-2"></i><span id="noticeFormHeading">Add Announcement</span></h4>
            <p class="text-muted small mb-0">Publish or edit announcements displayed in the Announcements section on the public website.</p>
        </div>
        <button type="button" id="btnAutoTranslateNotice" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius:10px;">
            <i class="fas fa-sparkles me-1"></i> Auto-Translate Title &amp; Content
        </button>
    </div>

    <div id="noticeEditBanner" class="alert alert-warning d-none justify-content-between align-items-center py-2 px-3 mb-3" style="border-radius:10px;">
        <span><i class="fas fa-pen me-2"></i><strong>Editing Notice #<span id="noticeEditNum">0</span></strong></span>
        <button type="button" id="btnCancelNoticeEdit" class="btn btn-sm btn-outline-dark" style="border-radius:8px;">Cancel Edit</button>
    </div>

    <form method="POST" action="public-notices.php" enctype="multipart/form-data" id="noticeCrudForm">
        <?= csrf_field() ?>
        <input type="hidden" name="save_public_notice" value="1">
        <input type="hidden" name="notice_edit_id" id="noticeEditId" value="0">
        <input type="hidden" name="existing_notice_attachment" id="existingNoticeAtt" value="">
        <input type="hidden" name="existing_notice_attachment_name" id="existingNoticeAttName" value="">
        <input type="hidden" name="existing_notice_attachment_size" id="existingNoticeAttSize" value="0">

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Notice Title (English)</label>
                <input type="text" class="form-control" name="notice_title" id="noticeTitleEn" placeholder="Enter English notice title...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Notice Title (Sinhala)</label>
                <input type="text" class="form-control" name="notice_title_si" id="noticeTitleSi" placeholder="සිංහල නිවේදන ශීර්ෂය...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Notice Title (Tamil)</label>
                <input type="text" class="form-control" name="notice_title_ta" id="noticeTitleTa" placeholder="தமிழ் அறிவிப்பு தலைப்பு...">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Details (English)</label>
                <textarea class="form-control" name="notice_content" id="noticeContentEn" rows="3" placeholder="English notice details (optional)..."></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Details (Sinhala)</label>
                <textarea class="form-control" name="notice_content_si" id="noticeContentSi" rows="3" placeholder="සිංහල විස්තරය (අත්‍යවශ්‍ය නොවේ)..."></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Details (Tamil)</label>
                <textarea class="form-control" name="notice_content_ta" id="noticeContentTa" rows="3" placeholder="தமிழ் விவரம்..."></textarea>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Status</label>
                <select class="form-select" name="notice_status" id="noticeStatus">
                    <option value="1">Active (Visible)</option>
                    <option value="0">Hidden</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold small">PDF / Circular Attachment (Optional)</label>
                <input type="file" class="form-control" name="notice_attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar">
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
                    <i class="fas fa-save me-2"></i><span id="noticeSubmitLabel">Publish Notice</span>
                </button>
                <span class="small text-muted"><i class="fas fa-bolt text-warning me-1"></i>Updates appear immediately in Public Notices on the home page</span>
            </div>
        </div>
    </form>
</div>

<!-- Glassmorphic Public Notices CRUD Table -->
<div class="admin-table">
    <div class="py-3 px-1 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0" style="color:#6b1423;">Published Announcements</h5>
            <span class="badge bg-light text-dark border" id="noticeCountBadge">0</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width:230px;">
                <span class="input-group-text bg-white bg-opacity-75"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="noticeSearch" class="form-control bg-white bg-opacity-75" placeholder="Search notice title...">
            </div>
            <select id="noticeStFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:125px;">
                <option value="all">All Status</option>
                <option value="1">Active</option>
                <option value="0">Hidden</option>
            </select>
        </div>
    </div>
    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0" id="noticeCrudTable">
            <thead>
                <tr>
                    <th style="width:55px;">#</th>
                    <th>TITLE</th>
                    <th style="width:105px;">STATUS</th>
                    <th style="width:120px;">DATE</th>
                    <th style="width:210px;">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($notices && $notices->num_rows > 0): ?>
                <?php $i=1; while ($row = $notices->fetch_assoc()): ?>
                <?php $isActive = (int)($row['status'] ?? 1) === 1; ?>
                <tr class="notice-crud-row"
                    data-status="<?= $isActive ? '1' : '0' ?>"
                    data-search="<?= htmlspecialchars(mb_strtolower(($row['title'] ?? '') . ' ' . ($row['title_si'] ?? '') . ' ' . ($row['title_ta'] ?? '')), ENT_QUOTES) ?>">
                    <td class="fw-bold">#<?= $i++ ?></td>
                    <td style="line-height:1.45;">
                        <?php
                            $curLang = defined('ADMIN_LANG') ? ADMIN_LANG : 'en';
                            $displayTitle = (string)$row['title'];
                            if ($curLang === 'si' && !empty($row['title_si'])) {
                                $displayTitle = (string)$row['title_si'];
                            } elseif ($curLang === 'ta' && !empty($row['title_ta'])) {
                                $displayTitle = (string)$row['title_ta'];
                            }
                        ?>
                        <div class="fw-semibold text-dark"><?= htmlspecialchars($displayTitle) ?></div>
                        <?php $att = newsAttachment($row); if ($att): $attMeta = attachmentMeta($att['ext']); ?>
                        <span class="badge bg-light text-dark border mt-1" style="font-size:10.5px;">
                            <i class="<?= htmlspecialchars($attMeta['icon']) ?>" style="color:<?= htmlspecialchars($attMeta['color']) ?>"></i>
                            <?= htmlspecialchars($attMeta['label']) ?>
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-semibold <?= $isActive ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>" style="font-size:11px;">
                            <?= $isActive ? 'ACTIVE' : 'HIDDEN' ?>
                        </span>
                    </td>
                    <td class="small"><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm fw-semibold js-edit-notice"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-title="<?= htmlspecialchars((string)$row['title'], ENT_QUOTES) ?>"
                                    data-title-si="<?= htmlspecialchars((string)($row['title_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-title-ta="<?= htmlspecialchars((string)($row['title_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-content="<?= htmlspecialchars((string)($row['content'] ?? ''), ENT_QUOTES) ?>"
                                    data-content-si="<?= htmlspecialchars((string)($row['content_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-content-ta="<?= htmlspecialchars((string)($row['content_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-status="<?= (int)$row['status'] ?>"
                                    data-att="<?= htmlspecialchars((string)($row['attachment'] ?? ''), ENT_QUOTES) ?>"
                                    data-att-name="<?= htmlspecialchars((string)($row['attachment_name'] ?? ''), ENT_QUOTES) ?>"
                                    data-att-size="<?= (int)($row['attachment_size'] ?? 0) ?>"
                                    style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Edit
                            </button>
                            <a href="public-notices.php?toggle=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                <?= $isActive ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="public-notices.php?delete=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               onclick="return confirm('Delete this public notice?');"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.20);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No public notices published yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const editId = document.getElementById('noticeEditId');
    const editBanner = document.getElementById('noticeEditBanner');
    const editNum = document.getElementById('noticeEditNum');
    const heading = document.getElementById('noticeFormHeading');
    const submitLbl = document.getElementById('noticeSubmitLabel');

    const titleFields = {
        en: document.getElementById('noticeTitleEn'),
        si: document.getElementById('noticeTitleSi'),
        ta: document.getElementById('noticeTitleTa')
    };
    const contentFields = {
        en: document.getElementById('noticeContentEn'),
        si: document.getElementById('noticeContentSi'),
        ta: document.getElementById('noticeContentTa')
    };

    function resetForm() {
        editId.value = '0';
        document.getElementById('noticeCrudForm').reset();
        document.getElementById('existingNoticeAtt').value = '';
        document.getElementById('existingNoticeAttName').value = '';
        document.getElementById('existingNoticeAttSize').value = '0';
        editBanner.classList.add('d-none');
        editBanner.classList.remove('d-flex');
        heading.textContent = 'Add Announcement';
        submitLbl.textContent = 'Publish Notice';
    }

    document.querySelectorAll('.js-edit-notice').forEach(btn => {
        btn.addEventListener('click', () => {
            editId.value = btn.dataset.id;
            titleFields.en.value = btn.dataset.title || '';
            titleFields.si.value = btn.dataset.titleSi || '';
            titleFields.ta.value = btn.dataset.titleTa || '';
            contentFields.en.value = btn.dataset.content || '';
            contentFields.si.value = btn.dataset.contentSi || '';
            contentFields.ta.value = btn.dataset.contentTa || '';
            document.getElementById('noticeStatus').value = btn.dataset.status || '1';
            document.getElementById('existingNoticeAtt').value = btn.dataset.att || '';
            document.getElementById('existingNoticeAttName').value = btn.dataset.attName || '';
            document.getElementById('existingNoticeAttSize').value = btn.dataset.attSize || '0';

            editNum.textContent = btn.dataset.id;
            editBanner.classList.remove('d-none');
            editBanner.classList.add('d-flex');
            heading.textContent = 'Edit Public Notice';
            submitLbl.textContent = 'Update Notice';
            document.getElementById('noticeFormCard').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    document.getElementById('btnCancelNoticeEdit')?.addEventListener('click', resetForm);

    async function tr(text, sl, tl) {
        if (!text.trim()) return '';
        const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${tl}&dt=t&q=${encodeURIComponent(text)}`;
        const res = await fetch(url);
        if (!res.ok) throw new Error('Translation failed');
        const data = await res.json();
        return Array.isArray(data?.[0]) ? data[0].map(p => p[0] || '').join('') : text;
    }

    document.getElementById('btnAutoTranslateNotice')?.addEventListener('click', async function () {
        const srcTitle = ['en', 'si', 'ta'].find(k => (titleFields[k].value || '').trim() !== '');
        const srcContent = ['en', 'si', 'ta'].find(k => (contentFields[k].value || '').trim() !== '');
        if (!srcTitle && !srcContent) {
            alert('Please type a title or details in at least one language first.');
            return;
        }
        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
        try {
            if (srcTitle) {
                const tText = titleFields[srcTitle].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcTitle).map(async k => {
                    titleFields[k].value = await tr(tText, srcTitle, k);
                }));
            }
            if (srcContent) {
                const cText = contentFields[srcContent].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcContent).map(async k => {
                    contentFields[k].value = await tr(cText, srcContent, k);
                }));
            }
        } catch (e) {
            alert('Auto-translate requires an active internet connection.');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    const searchEl = document.getElementById('noticeSearch');
    const stEl = document.getElementById('noticeStFilter');
    const rows = Array.from(document.querySelectorAll('#noticeCrudTable tbody tr.notice-crud-row'));
    const countEl = document.getElementById('noticeCountBadge');

    function filterNotices() {
        const q = (searchEl?.value || '').trim().toLowerCase();
        const st = stEl?.value || 'all';
        let vis = 0;
        rows.forEach(r => {
            const okQ = !q || (r.dataset.search || '').includes(q);
            const okSt = st === 'all' || r.dataset.status === st;
            const show = okQ && okSt;
            r.style.display = show ? '' : 'none';
            if (show) vis++;
        });
        if (countEl) countEl.textContent = `${vis} / ${rows.length}`;
    }

    searchEl?.addEventListener('input', filterNotices);
    stEl?.addEventListener('change', filterNotices);
    filterNotices();
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
