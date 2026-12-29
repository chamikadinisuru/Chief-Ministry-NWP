<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$pageTitle = 'Procurement / Tenders';
$msg = '';
$err = '';

ensureProcurementsTable();

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        if ($r = $conn->query("SELECT attachment FROM procurements WHERE id=$delId")) {
            if ($row = $r->fetch_assoc()) {
                $f = '../uploads/procurement/' . basename((string)$row['attachment']);
                if (!empty($row['attachment']) && is_file($f)) {
                    @unlink($f);
                }
            }
        }
        $st = $conn->prepare("DELETE FROM procurements WHERE id=?");
        $st->bind_param('i', $delId);
        $st->execute();
        $st->close();
        $msg = 'Procurement notice deleted.';
    }
}

// Handle Status Toggle
if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    if ($togId > 0) {
        $st = $conn->prepare("UPDATE procurements SET status = 1 - status WHERE id=?");
        $st->bind_param('i', $togId);
        $st->execute();
        $st->close();
        $msg = 'Procurement notice visibility updated.';
    }
}

$nextProcRef = function () use ($conn): string {
    $yr = date('Y');
    $maxSeq = 0;
    $res = @$conn->query("SELECT ref_no FROM procurements WHERE ref_no LIKE 'NWP/CM/PROC/$yr/%'");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            if (preg_match('/\/(\d+)$/', (string)$r['ref_no'], $m)) {
                $n = (int)$m[1];
                if ($n > $maxSeq) $maxSeq = $n;
            }
        }
    }
    return sprintf('NWP/CM/PROC/%s/%02d', $yr, $maxSeq + 1);
};

// Handle Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_procurement'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $editId = (int)($_POST['proc_edit_id'] ?? 0);
    $refNo = trim((string)($_POST['ref_no'] ?? ''));
    if ($refNo === '') {
        $refNo = $nextProcRef();
    }
    $title = trim((string)($_POST['title'] ?? ''));
    $titleSi = trim((string)($_POST['title_si'] ?? ''));
    $titleTa = trim((string)($_POST['title_ta'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));
    $descSi = trim((string)($_POST['description_si'] ?? ''));
    $descTa = trim((string)($_POST['description_ta'] ?? ''));
    $closingDate = trim((string)($_POST['closing_date'] ?? ''));
    $closingDateDb = ($closingDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $closingDate)) ? $closingDate : date('Y-m-d');
    $status = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;

    $attachment = basename((string)($_POST['existing_attachment'] ?? ''));
    $attachmentName = trim((string)($_POST['existing_attachment_name'] ?? ''));
    $uploadDir = '../uploads/procurement/';

    if (!empty($_FILES['attachment']['name'])) {
        $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $up = safe_image_upload($_FILES['attachment'], $uploadDir, 'proc_');
            if ($up['error']) {
                $err = $up['error'];
            } elseif ($up['path']) {
                $attachment     = $up['path'];
                $attachmentName = mb_substr(trim(preg_replace('/\s+/', ' ', basename($_FILES['attachment']['name']))), 0, 255);
            }
        } else {
            $up = safe_document_upload($_FILES['attachment'], $uploadDir, 'proc_', ['pdf', 'doc', 'docx', 'xls', 'xlsx'], 20 * 1024 * 1024);
            if ($up['error']) {
                $err = $up['error'];
            } elseif ($up['path']) {
                $attachment     = $up['path'];
                $attachmentName = $up['name'] ?? '';
            }
        }
    }

    if ($err === '') {
        if ($title === '' && $titleSi === '' && $titleTa === '') {
            $err = 'Please enter a tender title in at least one language.';
        } else {
            $mainTitle = $title !== '' ? $title : ($titleSi !== '' ? $titleSi : $titleTa);
            if ($editId > 0) {
                $st = $conn->prepare("UPDATE procurements SET ref_no=?, title=?, title_si=?, title_ta=?, description=?, description_si=?, description_ta=?, closing_date=?, attachment=?, attachment_name=?, status=? WHERE id=?");
                $st->bind_param('ssssssssssii', $refNo, $mainTitle, $titleSi, $titleTa, $desc, $descSi, $descTa, $closingDateDb, $attachment, $attachmentName, $status, $editId);
                if ($st->execute()) {
                    $msg = 'Procurement notice updated successfully!';
                } else {
                    $err = 'Failed to update notice: ' . $conn->error;
                }
                $st->close();
            } else {
                $st = $conn->prepare("INSERT INTO procurements (ref_no, title, title_si, title_ta, description, description_si, description_ta, closing_date, attachment, attachment_name, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $st->bind_param('ssssssssssi', $refNo, $mainTitle, $titleSi, $titleTa, $desc, $descSi, $descTa, $closingDateDb, $attachment, $attachmentName, $status);
                if ($st->execute()) {
                    $msg = 'Procurement notice published!';
                } else {
                    $err = 'Failed to publish notice: ' . $conn->error;
                }
                $st->close();
            }
        }
    }
}

$items = getProcurements(false);
$defaultRefNo = $nextProcRef();
$defaultUploadDate = date('Y-m-d');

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

<!-- Add / Edit Procurement Card -->
<div class="admin-form-card mb-4" id="procFormCard">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-gavel me-2"></i><span id="procFormHeading">Publish Procurement / Tender</span></h4>
            <p class="text-muted small mb-0">Add bid invitations, tender notices, and procurement documents displayed on the Procurement page.</p>
        </div>
        <button type="button" id="btnAutoTranslateProc" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius:10px;">
            <i class="fas fa-sparkles me-1"></i> Auto-Translate Title &amp; Details
        </button>
    </div>

    <div id="procEditBanner" class="alert alert-warning d-none justify-content-between align-items-center py-2 px-3 mb-3" style="border-radius:10px;">
        <span><i class="fas fa-pen me-2"></i><strong>Editing Tender #<span id="procEditNum">0</span></strong></span>
        <button type="button" id="btnCancelProcEdit" class="btn btn-sm btn-outline-dark" style="border-radius:8px;">Cancel Edit</button>
    </div>

    <form method="POST" action="procurement.php" enctype="multipart/form-data" id="procCrudForm">
        <?= csrf_field() ?>
        <input type="hidden" name="save_procurement" value="1">
        <input type="hidden" name="proc_edit_id" id="procEditId" value="0">
        <input type="hidden" name="existing_attachment" id="procExistingAtt" value="">
        <input type="hidden" name="existing_attachment_name" id="procExistingAttName" value="">

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="p-3 h-100" style="background:rgba(255,255,255,0.65);border:1px solid rgba(107,20,35,0.12);border-radius:16px;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Reference Number <span class="text-muted">(Auto)</span></label>
                            <input type="text" class="form-control" name="ref_no" id="procRefNo" value="<?= htmlspecialchars($defaultRefNo) ?>" readonly style="background:rgba(107,20,35,0.04);font-weight:600;color:#6b1423;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Upload Date <span class="text-muted">(Auto)</span></label>
                            <input type="date" class="form-control" name="closing_date" id="procClosingDate" value="<?= htmlspecialchars($defaultUploadDate) ?>" readonly style="background:rgba(107,20,35,0.04);font-weight:600;color:#6b1423;">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tender Title (English)</label>
                            <input type="text" class="form-control" name="title" id="procTitleEn" placeholder="English title...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tender Title (Sinhala)</label>
                            <input type="text" class="form-control" name="title_si" id="procTitleSi" placeholder="සිංහල ශීර්ෂය...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tender Title (Tamil)</label>
                            <input type="text" class="form-control" name="title_ta" id="procTitleTa" placeholder="தமிழ் தலைப்பு...">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Details (English)</label>
                            <textarea class="form-control" name="description" id="procDescEn" rows="3" placeholder="Details / scope..."></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Details (Sinhala)</label>
                            <textarea class="form-control" name="description_si" id="procDescSi" rows="3" placeholder="විස්තරය..."></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Details (Tamil)</label>
                            <textarea class="form-control" name="description_ta" id="procDescTa" rows="3" placeholder="விவரம்..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="p-3 h-100 d-flex flex-column justify-content-between" style="background:rgba(255,255,255,0.65);border:1px solid rgba(107,20,35,0.12);border-radius:16px;">
                    <div>
                        <h6 class="fw-bold mb-3 pb-2 border-bottom" style="color:#6b1423;">
                            <i class="fas fa-paperclip me-2"></i>Tender Document
                        </h6>
                        <div class="p-3 mb-3 text-center" style="border:2px dashed rgba(107,20,35,0.25);border-radius:14px;background:rgba(107,20,35,0.03);">
                            <label class="form-label fw-semibold small d-block mb-2" style="color:#6b1423;">
                                Attach Bid / Tender File (PDF, DOCX, ZIP)
                            </label>
                            <input type="file" class="form-control" name="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.jpg,.jpeg,.png">
                            <small id="procCurrentAttNote" class="text-muted d-block mt-2"></small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Status</label>
                            <select class="form-select" name="status" id="procStatus">
                                <option value="1">Active (Visible)</option>
                                <option value="0">Hidden</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 pt-2">
                        <button type="button" id="btnResetProcForm" class="btn btn-light border px-3" style="border-radius:12px;">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:12px;">
                            <i class="fas fa-save me-2"></i><span id="procSubmitLabel">Publish Tender</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Glassmorphic Procurement CRUD Table -->
<div class="admin-table">
    <div class="py-3 px-1 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0" style="color:#6b1423;">Published Procurement Notices</h5>
            <span class="badge bg-light text-dark border" id="procCountBadge">0</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width:230px;">
                <span class="input-group-text bg-white bg-opacity-75"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="procSearch" class="form-control bg-white bg-opacity-75" placeholder="Search tender or ref...">
            </div>
            <select id="procStFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:125px;">
                <option value="all">All Status</option>
                <option value="1">Active</option>
                <option value="0">Hidden</option>
            </select>
        </div>
    </div>
    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0" id="procCrudTable">
            <thead>
                <tr>
                    <th style="width:55px;">#</th>
                    <th style="width:160px;">REF NO</th>
                    <th>TITLE</th>
                    <th style="width:125px;">UPLOAD DATE</th>
                    <th style="width:100px;">STATUS</th>
                    <th style="width:210px;">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($items)): ?>
                <?php $i=1; foreach ($items as $row): ?>
                <?php
                    $isActive = (int)($row['status'] ?? 1) === 1;
                    $curLang = defined('ADMIN_LANG') ? ADMIN_LANG : 'en';
                    $displayTitle = (string)$row['title'];
                    if ($curLang === 'si' && !empty($row['title_si'])) $displayTitle = (string)$row['title_si'];
                    elseif ($curLang === 'ta' && !empty($row['title_ta'])) $displayTitle = (string)$row['title_ta'];
                ?>
                <tr class="proc-crud-row"
                    data-status="<?= $isActive ? '1' : '0' ?>"
                    data-search="<?= htmlspecialchars(mb_strtolower(($row['ref_no'] ?? '') . ' ' . ($row['title'] ?? '') . ' ' . ($row['title_si'] ?? '') . ' ' . ($row['title_ta'] ?? '')), ENT_QUOTES) ?>">
                    <td class="fw-bold">#<?= $i++ ?></td>
                    <td><code><?= htmlspecialchars($row['ref_no'] ?: '—') ?></code></td>
                    <td class="fw-semibold text-dark">
                        <div><?= htmlspecialchars($displayTitle) ?></div>
                        <?php if (!empty($row['attachment'])): ?>
                        <a href="../uploads/procurement/<?= htmlspecialchars($row['attachment']) ?>" target="_blank" class="small text-decoration-none" style="color:#6b1423;">
                            <i class="fas fa-file-pdf me-1"></i>View Document
                        </a>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= !empty($row['closing_date']) ? htmlspecialchars($row['closing_date']) : '—' ?></td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-semibold <?= $isActive ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>" style="font-size:11px;">
                            <?= $isActive ? 'ACTIVE' : 'HIDDEN' ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm fw-semibold js-edit-proc"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-ref="<?= htmlspecialchars((string)$row['ref_no'], ENT_QUOTES) ?>"
                                    data-closing="<?= htmlspecialchars((string)($row['closing_date'] ?? ''), ENT_QUOTES) ?>"
                                    data-title="<?= htmlspecialchars((string)$row['title'], ENT_QUOTES) ?>"
                                    data-title-si="<?= htmlspecialchars((string)($row['title_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-title-ta="<?= htmlspecialchars((string)($row['title_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-desc="<?= htmlspecialchars((string)($row['description'] ?? ''), ENT_QUOTES) ?>"
                                    data-desc-si="<?= htmlspecialchars((string)($row['description_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-desc-ta="<?= htmlspecialchars((string)($row['description_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-status="<?= (int)$row['status'] ?>"
                                    data-att="<?= htmlspecialchars((string)($row['attachment'] ?? ''), ENT_QUOTES) ?>"
                                    data-att-name="<?= htmlspecialchars((string)($row['attachment_name'] ?? ''), ENT_QUOTES) ?>"
                                    style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Edit
                            </button>
                            <a href="procurement.php?toggle=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                <?= $isActive ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="procurement.php?delete=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               onclick="return confirm('Delete this procurement notice?');"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.20);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No procurement notices published yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const editId = document.getElementById('procEditId');
    const banner = document.getElementById('procEditBanner');
    const editNum = document.getElementById('procEditNum');
    const heading = document.getElementById('procFormHeading');
    const submitLbl = document.getElementById('procSubmitLabel');
    const attNote = document.getElementById('procCurrentAttNote');

    const titleFields = {
        en: document.getElementById('procTitleEn'),
        si: document.getElementById('procTitleSi'),
        ta: document.getElementById('procTitleTa')
    };
    const descFields = {
        en: document.getElementById('procDescEn'),
        si: document.getElementById('procDescSi'),
        ta: document.getElementById('procDescTa')
    };

    const defaultRefNo = <?= json_encode($defaultRefNo) ?>;
    const defaultUploadDate = <?= json_encode($defaultUploadDate) ?>;

    function resetProcForm() {
        editId.value = '0';
        document.getElementById('procCrudForm').reset();
        document.getElementById('procRefNo').value = defaultRefNo;
        document.getElementById('procClosingDate').value = defaultUploadDate;
        document.getElementById('procExistingAtt').value = '';
        document.getElementById('procExistingAttName').value = '';
        attNote.textContent = '';
        banner.classList.add('d-none');
        banner.classList.remove('d-flex');
        heading.textContent = 'Publish Procurement / Tender';
        submitLbl.textContent = 'Publish Tender';
    }

    document.querySelectorAll('.js-edit-proc').forEach(btn => {
        btn.addEventListener('click', () => {
            editId.value = btn.dataset.id;
            document.getElementById('procRefNo').value = btn.dataset.ref || '';
            document.getElementById('procClosingDate').value = btn.dataset.closing || '';
            titleFields.en.value = btn.dataset.title || '';
            titleFields.si.value = btn.dataset.titleSi || '';
            titleFields.ta.value = btn.dataset.titleTa || '';
            descFields.en.value = btn.dataset.desc || '';
            descFields.si.value = btn.dataset.descSi || '';
            descFields.ta.value = btn.dataset.descTa || '';
            document.getElementById('procStatus').value = btn.dataset.status || '1';
            document.getElementById('procExistingAtt').value = btn.dataset.att || '';
            document.getElementById('procExistingAttName').value = btn.dataset.attName || '';
            attNote.textContent = btn.dataset.att ? ('Current file: ' + btn.dataset.att + ' (leave empty to keep)') : '';

            editNum.textContent = btn.dataset.id;
            banner.classList.remove('d-none');
            banner.classList.add('d-flex');
            heading.textContent = 'Edit Procurement / Tender';
            submitLbl.textContent = 'Update Tender';
            document.getElementById('procFormCard').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    document.getElementById('btnCancelProcEdit')?.addEventListener('click', resetProcForm);
    document.getElementById('btnResetProcForm')?.addEventListener('click', resetProcForm);

    async function tr(text, sl, tl) {
        if (!text.trim()) return '';
        const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${tl}&dt=t&q=${encodeURIComponent(text)}`;
        const res = await fetch(url);
        if (!res.ok) throw new Error('Translation failed');
        const data = await res.json();
        return Array.isArray(data?.[0]) ? data[0].map(p => p[0] || '').join('') : text;
    }

    document.getElementById('btnAutoTranslateProc')?.addEventListener('click', async function () {
        const srcT = ['en', 'si', 'ta'].find(k => (titleFields[k].value || '').trim() !== '');
        const srcD = ['en', 'si', 'ta'].find(k => (descFields[k].value || '').trim() !== '');
        if (!srcT && !srcD) { alert('Please enter a title or details in at least one language first.'); return; }
        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
        try {
            if (srcT) {
                const t = titleFields[srcT].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcT).map(async k => {
                    titleFields[k].value = await tr(t, srcT, k);
                }));
            }
            if (srcD) {
                const d = descFields[srcD].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcD).map(async k => {
                    descFields[k].value = await tr(d, srcD, k);
                }));
            }
        } catch (e) {
            alert('Auto-translate requires an active internet connection.');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    const searchEl = document.getElementById('procSearch');
    const stEl = document.getElementById('procStFilter');
    const rows = Array.from(document.querySelectorAll('#procCrudTable tbody tr.proc-crud-row'));
    const countEl = document.getElementById('procCountBadge');

    function filterProc() {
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

    searchEl?.addEventListener('input', filterProc);
    stEl?.addEventListener('change', filterProc);
    filterProc();
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
