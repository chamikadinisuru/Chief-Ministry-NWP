<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Leadership';
$msg = '';
$err = '';

// Ensure multilingual columns exist on leadership table
$chkSi = @$conn->query("SHOW COLUMNS FROM leadership LIKE 'name_si'");
if ($chkSi && $chkSi->num_rows === 0) {
    @$conn->query("ALTER TABLE leadership ADD COLUMN name_si VARCHAR(255) NULL AFTER name, ADD COLUMN designation_si VARCHAR(255) NULL AFTER designation");
}
$chkTa = @$conn->query("SHOW COLUMNS FROM leadership LIKE 'name_ta'");
if ($chkTa && $chkTa->num_rows === 0) {
    @$conn->query("ALTER TABLE leadership ADD COLUMN name_ta VARCHAR(255) NULL AFTER name_si, ADD COLUMN designation_ta VARCHAR(255) NULL AFTER designation_si");
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        if ($r = $conn->query("SELECT image FROM leadership WHERE id=$delId")) {
            if ($row = $r->fetch_assoc()) {
                $f = '../uploads/leadership/' . basename((string)$row['image']);
                if (!empty($row['image']) && is_file($f)) {
                    @unlink($f);
                }
            }
        }
        $st = $conn->prepare("DELETE FROM leadership WHERE id=?");
        $st->bind_param('i', $delId);
        $st->execute();
        $st->close();
        $msg = 'Leadership member deleted.';
    }
}

// Handle Status Toggle
if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    if ($togId > 0) {
        $st = $conn->prepare("UPDATE leadership SET status = 1 - status WHERE id=?");
        $st->bind_param('i', $togId);
        $st->execute();
        $st->close();
        $msg = 'Leadership member visibility updated.';
    }
}

// Handle Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_leader'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $editId = (int)($_POST['leader_edit_id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $nameSi = trim((string)($_POST['name_si'] ?? ''));
    $nameTa = trim((string)($_POST['name_ta'] ?? ''));
    $desig = trim((string)($_POST['designation'] ?? ''));
    $desigSi = trim((string)($_POST['designation_si'] ?? ''));
    $desigTa = trim((string)($_POST['designation_ta'] ?? ''));
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $status = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;

    $image = basename((string)($_POST['existing_image'] ?? ''));
    if (!empty($_FILES['image']['name'])) {
        $up = safe_image_upload($_FILES['image'], '../uploads/leadership', 'leader_');
        if ($up['error']) {
            $err = $up['error'];
        } elseif ($up['path']) {
            $image = $up['path'];
        }
    }

    if ($err === '') {
        if ($name === '' && $nameSi === '' && $nameTa === '') {
            $err = 'Please enter the leader name in at least one language.';
        } else {
            $mainName = $name !== '' ? $name : ($nameSi !== '' ? $nameSi : $nameTa);
            $mainDesig = $desig !== '' ? $desig : ($desigSi !== '' ? $desigSi : $desigTa);

            if ($editId > 0) {
                $st = $conn->prepare("UPDATE leadership SET name=?, name_si=?, name_ta=?, designation=?, designation_si=?, designation_ta=?, image=?, sort_order=?, status=? WHERE id=?");
                $st->bind_param('sssssssiii', $mainName, $nameSi, $nameTa, $mainDesig, $desigSi, $desigTa, $image, $sortOrder, $status, $editId);
                if ($st->execute()) {
                    $msg = 'Leadership member updated successfully!';
                } else {
                    $err = 'Failed to update member: ' . $conn->error;
                }
                $st->close();
            } else {
                $st = $conn->prepare("INSERT INTO leadership (name, name_si, name_ta, designation, designation_si, designation_ta, image, sort_order, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $st->bind_param('sssssssii', $mainName, $nameSi, $nameTa, $mainDesig, $desigSi, $desigTa, $image, $sortOrder, $status);
                if ($st->execute()) {
                    $msg = 'Leadership member added successfully!';
                } else {
                    $err = 'Failed to add member: ' . $conn->error;
                }
                $st->close();
            }
        }
    }
}

$list = $conn->query("SELECT * FROM leadership ORDER BY sort_order ASC, id ASC");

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

<!-- Add / Edit Leadership Member Card -->
<div class="admin-form-card mb-4" id="leaderFormCard">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-user-tie me-2"></i><span id="leaderFormHeading">Add Leadership Member</span></h4>
            <p class="text-muted small mb-0">Manage the Executive Leadership cards displayed on the home page.</p>
        </div>
        <button type="button" id="btnAutoTranslateLeader" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius:10px;">
            <i class="fas fa-sparkles me-1"></i> Auto-Translate Name &amp; Designation
        </button>
    </div>

    <div id="leaderEditBanner" class="alert alert-warning d-none justify-content-between align-items-center py-2 px-3 mb-3" style="border-radius:10px;">
        <span><i class="fas fa-pen me-2"></i><strong>Editing Member #<span id="leaderEditNum">0</span></strong></span>
        <button type="button" id="btnCancelLeaderEdit" class="btn btn-sm btn-outline-dark" style="border-radius:8px;">Cancel Edit</button>
    </div>

    <form method="POST" action="leadership.php" enctype="multipart/form-data" id="leaderCrudForm">
        <?= csrf_field() ?>
        <input type="hidden" name="save_leader" value="1">
        <input type="hidden" name="leader_edit_id" id="leaderEditId" value="0">
        <input type="hidden" name="existing_image" id="leaderExistingImg" value="">

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Full Name (English)</label>
                <input type="text" class="form-control" name="name" id="leaderNameEn" placeholder="e.g. Mr. Tissa Kumarasiri Warnasuriya">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Full Name (Sinhala)</label>
                <input type="text" class="form-control" name="name_si" id="leaderNameSi" placeholder="සම්පූර්ණ නම...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Full Name (Tamil)</label>
                <input type="text" class="form-control" name="name_ta" id="leaderNameTa" placeholder="முழுப் பெயர்...">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Designation (English)</label>
                <input type="text" class="form-control" name="designation" id="leaderDesigEn" placeholder="e.g. Hon. Governor">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Designation (Sinhala)</label>
                <input type="text" class="form-control" name="designation_si" id="leaderDesigSi" placeholder="තනතුර...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Designation (Tamil)</label>
                <input type="text" class="form-control" name="designation_ta" id="leaderDesigTa" placeholder="பதவி...">
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold small">Profile Photo <small class="text-muted">(Square recommended)</small></label>
                <input type="file" class="form-control" name="image" accept="image/*" id="leaderImgInput">
                <div id="leaderImgPreview" class="mt-2"></div>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Display Order</label>
                <input type="number" class="form-control" name="sort_order" id="leaderOrder" value="1">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Status</label>
                <select class="form-select" name="status" id="leaderStatus">
                    <option value="1">Active (Visible)</option>
                    <option value="0">Hidden</option>
                </select>
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
                    <i class="fas fa-save me-2"></i><span id="leaderSubmitLabel">Add Leadership Member</span>
                </button>
                <span class="small text-muted"><i class="fas fa-bolt text-warning me-1"></i>Updates appear immediately in Executive Leadership on the home page</span>
            </div>
        </div>
    </form>
</div>

<!-- Glassmorphic Leadership CRUD Table -->
<div class="admin-table">
    <div class="py-3 px-1 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0" style="color:#6b1423;">Executive Leadership Members</h5>
            <span class="badge bg-light text-dark border" id="leaderCountBadge">0</span>
        </div>
        <select id="leaderStFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:125px;">
            <option value="all">All Status</option>
            <option value="1">Active</option>
            <option value="0">Hidden</option>
        </select>
    </div>
    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0" id="leaderCrudTable">
            <thead>
                <tr>
                    <th style="width:55px;">#</th>
                    <th style="width:75px;">PHOTO</th>
                    <th>NAME</th>
                    <th>DESIGNATION</th>
                    <th style="width:80px;">ORDER</th>
                    <th style="width:100px;">STATUS</th>
                    <th style="width:210px;">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list && $list->num_rows > 0): ?>
                <?php $i=1; while ($row = $list->fetch_assoc()): ?>
                <?php
                    $isActive = (int)($row['status'] ?? 1) === 1;
                    $curLang = defined('ADMIN_LANG') ? ADMIN_LANG : 'en';
                    $dispName = (string)$row['name'];
                    $dispDesig = (string)$row['designation'];
                    if ($curLang === 'si' && !empty($row['name_si'])) $dispName = (string)$row['name_si'];
                    elseif ($curLang === 'ta' && !empty($row['name_ta'])) $dispName = (string)$row['name_ta'];
                    if ($curLang === 'si' && !empty($row['designation_si'])) $dispDesig = (string)$row['designation_si'];
                    elseif ($curLang === 'ta' && !empty($row['designation_ta'])) $dispDesig = (string)$row['designation_ta'];
                ?>
                <tr class="leader-crud-row" data-status="<?= $isActive ? '1' : '0' ?>">
                    <td class="fw-bold">#<?= $i++ ?></td>
                    <td>
                        <?php if (!empty($row['image'])): ?>
                        <img src="../uploads/leadership/<?= htmlspecialchars($row['image']) ?>" alt=""
                             style="width:48px;height:48px;object-fit:cover;border-radius:50%;border:2px solid rgba(200,164,21,0.75);"
                             onerror="this.style.opacity='0.3'">
                        <?php else: ?>
                        <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="fw-semibold text-dark"><?= htmlspecialchars($dispName) ?></td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2" style="background:rgba(200,164,21,0.18);color:#6b1423;border:1px solid rgba(200,164,21,0.4);font-size:11.5px;">
                            <?= htmlspecialchars($dispDesig) ?>
                        </span>
                    </td>
                    <td><?= (int)$row['sort_order'] ?></td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-semibold <?= $isActive ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>" style="font-size:11px;">
                            <?= $isActive ? 'ACTIVE' : 'HIDDEN' ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm fw-semibold js-edit-leader"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-name="<?= htmlspecialchars((string)$row['name'], ENT_QUOTES) ?>"
                                    data-name-si="<?= htmlspecialchars((string)($row['name_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-name-ta="<?= htmlspecialchars((string)($row['name_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-desig="<?= htmlspecialchars((string)$row['designation'], ENT_QUOTES) ?>"
                                    data-desig-si="<?= htmlspecialchars((string)($row['designation_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-desig-ta="<?= htmlspecialchars((string)($row['designation_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-order="<?= (int)$row['sort_order'] ?>"
                                    data-status="<?= (int)$row['status'] ?>"
                                    data-img="<?= htmlspecialchars((string)($row['image'] ?? ''), ENT_QUOTES) ?>"
                                    style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Edit
                            </button>
                            <a href="leadership.php?toggle=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                <?= $isActive ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="leadership.php?delete=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               onclick="return confirm('Delete this leadership member?');"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.20);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No leadership members added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const imgInput = document.getElementById('leaderImgInput');
    const preview = document.getElementById('leaderImgPreview');
    imgInput?.addEventListener('change', function () {
        if (this.files?.[0]) {
            const r = new FileReader();
            r.onload = e => {
                preview.innerHTML = `<img src="${e.target.result}" style="width:68px;height:68px;object-fit:cover;border-radius:50%;border:2px solid #c8a415;">`;
            };
            r.readAsDataURL(this.files[0]);
        }
    });

    const editId = document.getElementById('leaderEditId');
    const banner = document.getElementById('leaderEditBanner');
    const editNum = document.getElementById('leaderEditNum');
    const heading = document.getElementById('leaderFormHeading');
    const submitLbl = document.getElementById('leaderSubmitLabel');

    const nameFields = {
        en: document.getElementById('leaderNameEn'),
        si: document.getElementById('leaderNameSi'),
        ta: document.getElementById('leaderNameTa')
    };
    const desigFields = {
        en: document.getElementById('leaderDesigEn'),
        si: document.getElementById('leaderDesigSi'),
        ta: document.getElementById('leaderDesigTa')
    };

    function resetForm() {
        editId.value = '0';
        document.getElementById('leaderCrudForm').reset();
        document.getElementById('leaderExistingImg').value = '';
        preview.innerHTML = '';
        banner.classList.add('d-none');
        banner.classList.remove('d-flex');
        heading.textContent = 'Add Leadership Member';
        submitLbl.textContent = 'Add Leadership Member';
    }

    document.querySelectorAll('.js-edit-leader').forEach(btn => {
        btn.addEventListener('click', () => {
            editId.value = btn.dataset.id;
            nameFields.en.value = btn.dataset.name || '';
            nameFields.si.value = btn.dataset.nameSi || '';
            nameFields.ta.value = btn.dataset.nameTa || '';
            desigFields.en.value = btn.dataset.desig || '';
            desigFields.si.value = btn.dataset.desigSi || '';
            desigFields.ta.value = btn.dataset.desigTa || '';
            document.getElementById('leaderOrder').value = btn.dataset.order || '0';
            document.getElementById('leaderStatus').value = btn.dataset.status || '1';
            document.getElementById('leaderExistingImg').value = btn.dataset.img || '';
            if (btn.dataset.img) {
                preview.innerHTML = `<img src="../uploads/leadership/${btn.dataset.img}" style="width:68px;height:68px;object-fit:cover;border-radius:50%;border:2px solid #c8a415;">`;
            } else {
                preview.innerHTML = '';
            }

            editNum.textContent = btn.dataset.id;
            banner.classList.remove('d-none');
            banner.classList.add('d-flex');
            heading.textContent = 'Edit Leadership Member';
            submitLbl.textContent = 'Update Leadership Member';
            document.getElementById('leaderFormCard').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    document.getElementById('btnCancelLeaderEdit')?.addEventListener('click', resetForm);

    async function tr(text, sl, tl) {
        if (!text.trim()) return '';
        const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${tl}&dt=t&q=${encodeURIComponent(text)}`;
        const res = await fetch(url);
        if (!res.ok) throw new Error('Translation failed');
        const data = await res.json();
        return Array.isArray(data?.[0]) ? data[0].map(p => p[0] || '').join('') : text;
    }

    document.getElementById('btnAutoTranslateLeader')?.addEventListener('click', async function () {
        const srcN = ['en', 'si', 'ta'].find(k => (nameFields[k].value || '').trim() !== '');
        const srcD = ['en', 'si', 'ta'].find(k => (desigFields[k].value || '').trim() !== '');
        if (!srcN && !srcD) { alert('Please enter a name or designation in at least one language first.'); return; }
        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
        try {
            if (srcN) {
                const n = nameFields[srcN].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcN).map(async k => {
                    nameFields[k].value = await tr(n, srcN, k);
                }));
            }
            if (srcD) {
                const d = desigFields[srcD].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcD).map(async k => {
                    desigFields[k].value = await tr(d, srcD, k);
                }));
            }
        } catch (e) {
            alert('Auto-translate requires an active internet connection.');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    const stEl = document.getElementById('leaderStFilter');
    const rows = Array.from(document.querySelectorAll('#leaderCrudTable tbody tr.leader-crud-row'));
    const countEl = document.getElementById('leaderCountBadge');

    function filterLeaders() {
        const st = stEl?.value || 'all';
        let vis = 0;
        rows.forEach(r => {
            const show = st === 'all' || r.dataset.status === st;
            r.style.display = show ? '' : 'none';
            if (show) vis++;
        });
        if (countEl) countEl.textContent = `${vis} / ${rows.length}`;
    }

    stEl?.addEventListener('change', filterLeaders);
    filterLeaders();
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
